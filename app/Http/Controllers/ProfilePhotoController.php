<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfilePhotoRequest;
use App\Support\Images\AvatarImageProcessor;
use App\Support\Images\InvalidImageException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class ProfilePhotoController extends Controller
{
    private const DISK = 'avatars';

    public function update(UpdateProfilePhotoRequest $request, AvatarImageProcessor $processor): RedirectResponse
    {
        try {
            $jpeg = $processor->process($request->file('photo'));
        } catch (InvalidImageException) {
            throw ValidationException::withMessages([
                'photo' => 'The photo must be a real JPEG, PNG or WebP image.',
            ]);
        }

        $user = $request->user();
        $disk = Storage::disk(self::DISK);

        $path = $user->id.'/'.Str::random(40).'.jpg';
        $disk->put($path, $jpeg);

        $previous = $user->avatar_path;
        $user->forceFill(['avatar_path' => $path])->save();

        if ($previous && $previous !== $path) {
            $disk->delete($previous);
        }

        return redirect()->route('profile.show')->with('status', 'Profile picture updated.');
    }

    public function show(Request $request): Response
    {
        $path = $request->user()->avatar_path;
        $disk = Storage::disk(self::DISK);

        abort_if(! $path || ! $disk->exists($path), 404);

        return response($disk->get($path), 200, [
            'Content-Type' => 'image/jpeg',
            'Content-Disposition' => 'inline; filename="avatar.jpg"',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->avatar_path) {
            Storage::disk(self::DISK)->delete($user->avatar_path);
            $user->forceFill(['avatar_path' => null])->save();
        }

        return redirect()->route('profile.show')->with('status', 'Profile picture removed.');
    }
}
