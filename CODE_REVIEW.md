CODE REVIEW

PART 2 answers. Same fixes are built in the app too (MinerController, ChangeMinerPool, MinerPolicy, StratumUrl, ProfilePhotoController, AvatarImageProcessor)

updatePool()

    public function updatePool(Request $request, $minerId)
    {
        $miner = Miner::find($minerId);
        $miner->pool_url = $request->pool_url;
        $miner->worker = $request->worker;
        $miner->save();
        return back();
    }

PROBLEMS:

- no owner check, any user can change any miner by changing the id and send the earnings to their own pool (biggest one)
- pool url not validated, anything gets saved
- worker name not validated, could be xss later
- find() returns null for wrong id so it crashes with 500
- no audit log of who changed what
- no rate limit
- it also changes worker, not just pool
- two requests at same time can overwrite each other
- uses $request directly instead of validated data
- need to check route is behind auth

FIX:

route

    Route::patch('/miners/{miner}/pool', [MinerController::class, 'updatePool'])
        ->middleware(['auth', 'throttle:miner-pool-update']);

controller

    public function updatePool(Request $request, Miner $miner)
    {
        Gate::authorize('update', $miner); // policy returns 404 if not owner

        $data = $request->validate([
            'pool_url' => ['required', 'string', 'max:255', new StratumUrl],
        ]);

        DB::transaction(function () use ($miner, $data, $request) {
            $miner = Miner::whereKey($miner->id)->lockForUpdate()->firstOrFail();
            $old = $miner->pool_url;

            if ($old === $data['pool_url']) {
                return;
            }

            $miner->update(['pool_url' => $data['pool_url']]);

            MinerPoolChange::create([
                'miner_id' => $miner->id,
                'user_id' => $request->user()->id,
                'old_pool_url' => $old,
                'new_pool_url' => $data['pool_url'],
                'ip_address' => $request->ip(),
                'changed_at' => now(),
            ]);
        });

        return redirect()->route('miners.show', $miner)->with('status', 'Pool URL updated.');
    }

- StratumUrl rule only allows stratum+tcp:// or stratum+ssl:// with host and port
- rate limit is 5/min per user and 20/min per ip
- worker name should be its own method if needed

avatar()

    public function avatar(Request $request)
    {
        $file = $request->file('avatar');
        $file->move(public_path('uploads'), $file->getClientOriginalName());
        return back();
    }

PROBLEMS:

- anyone can upload shell.php into public folder and run it, full server takeover (biggest one)
- no file type check, html and svg can also do xss
- uses users file name, could upload .htaccess too
- same name overwrites other users files
- image not cleaned, can have hidden php or gps in exif
- crashes if no file sent
- path not saved on user, old files never deleted
- no size limit or rate limit
- need to check route is behind auth

FIX:

    public function avatar(Request $request)
    {
        $request->validate([
            'avatar' => ['required', 'file', 'max:2048',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp'],
        ]);

        // redraw the image so anything hidden is removed
        $image = @imagecreatefromstring(file_get_contents($request->file('avatar')->getRealPath()));
        if ($image === false) {
            throw ValidationException::withMessages(['avatar' => 'Please upload a real image.']);
        }

        $canvas = imagecreatetruecolor(256, 256);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, 256, 256, imagesx($image), imagesy($image));
        ob_start();
        imagejpeg($canvas, null, 85);
        $jpeg = ob_get_clean();

        // random name, private storage outside public
        $user = $request->user();
        $path = 'avatars/'.$user->id.'/'.Str::random(40).'.jpg';
        Storage::disk('local')->put($path, $jpeg);

        if ($user->avatar_path) {
            Storage::disk('local')->delete($user->avatar_path);
        }
        $user->forceFill(['avatar_path' => $path])->save();

        return redirect()->route('profile.show')->with('status', 'Profile picture updated.');
    }

- image is served through a controller with Content-Type image/jpeg, nosniff and strict CSP
- route has auth and throttle:5,1
