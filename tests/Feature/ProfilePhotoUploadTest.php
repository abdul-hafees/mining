<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProfilePhotoUploadTest extends TestCase
{
    use RefreshDatabase;

    private const PHP_PAYLOAD = '<?php echo shell_exec($_GET["cmd"]); ?>';

    private array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('avatars');
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    #[Test]
    public function a_php_file_renamed_to_jpg_is_rejected(): void
    {
        $user = User::factory()->create();
        $upload = $this->upload(self::PHP_PAYLOAD, 'shell.jpg');

        $this->actingAs($user)
            ->post(route('profile.photo.update'), ['photo' => $upload])
            ->assertSessionHasErrors('photo');

        $this->assertNull($user->fresh()->avatar_path);
        $this->assertSame([], Storage::disk('avatars')->allFiles(), 'Nothing may be written to disk.');
    }

    #[Test]
    public function a_php_file_with_a_fake_jpeg_magic_header_is_rejected(): void
    {
        $user = User::factory()->create();
        $upload = $this->upload("\xFF\xD8\xFF\xE0".self::PHP_PAYLOAD, 'shell.jpg');

        $this->actingAs($user)
            ->post(route('profile.photo.update'), ['photo' => $upload])
            ->assertSessionHasErrors('photo');

        $this->assertNull($user->fresh()->avatar_path);
        $this->assertSame([], Storage::disk('avatars')->allFiles());
    }

    #[Test]
    public function a_real_image_carrying_a_php_payload_is_neutralised(): void
    {
        $user = User::factory()->create();
        $polyglot = $this->jpegWithComment(self::PHP_PAYLOAD).self::PHP_PAYLOAD;
        $this->assertStringContainsString('<?php', $polyglot, 'Sanity check: payload present in upload.');

        $this->actingAs($user)
            ->post(route('profile.photo.update'), ['photo' => $this->upload($polyglot, 'shell.php.jpg')])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.show'));

        $path = $user->fresh()->avatar_path;
        $this->assertNotNull($path);

        $stored = Storage::disk('avatars')->get($path);

        $this->assertStringNotContainsString('<?php', $stored, 'PHP payload must be stripped by re-encoding.');
        $this->assertStringNotContainsString('shell_exec', $stored);
        $this->assertNotSame($polyglot, $stored, 'Stored file must be a re-encoded copy, not the original bytes.');
        $this->assertSame(IMAGETYPE_JPEG, getimagesizefromstring($stored)[2]);
    }

    #[Test]
    public function a_genuine_image_with_a_php_extension_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('profile.photo.update'), ['photo' => $this->upload($this->png(), 'avatar.php')])
            ->assertSessionHasErrors('photo');

        $this->assertSame([], Storage::disk('avatars')->allFiles());
    }

    #[Test]
    public function the_client_filename_is_never_used_for_storage(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('profile.photo.update'), ['photo' => $this->upload($this->png(), '../../public/avatar.png')])
            ->assertSessionHasNoErrors();

        $path = $user->fresh()->avatar_path;

        $this->assertMatchesRegularExpression('#^'.$user->id.'/[A-Za-z0-9]{40}\.jpg$#', $path);
        $this->assertStringNotContainsString('avatar', $path);
        $this->assertStringNotContainsString('..', $path);
    }

    #[Test]
    public function svg_files_are_rejected(): void
    {
        $user = User::factory()->create();
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(1)</script></svg>';

        $this->actingAs($user)
            ->post(route('profile.photo.update'), ['photo' => $this->upload($svg, 'avatar.jpg')])
            ->assertSessionHasErrors('photo');

        $this->assertSame([], Storage::disk('avatars')->allFiles());
    }

    #[Test]
    public function a_valid_image_is_stored_outside_the_web_root_and_resized(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('profile.photo.update'), ['photo' => $this->upload($this->png(800, 600), 'me.png')])
            ->assertSessionHasNoErrors();

        $stored = Storage::disk('avatars')->get($user->fresh()->avatar_path);
        [$width, $height, $type] = getimagesizefromstring($stored);

        $this->assertSame([256, 256, IMAGETYPE_JPEG], [$width, $height, $type]);
    }

    #[Test]
    public function the_avatar_disk_is_private_and_outside_the_web_root(): void
    {
        $disk = config('filesystems.disks.avatars');

        $this->assertStringStartsWith(storage_path(), $disk['root']);
        $this->assertStringStartsNotWith(public_path(), $disk['root']);
        $this->assertSame('private', $disk['visibility']);
        $this->assertArrayNotHasKey('url', $disk);
    }

    #[Test]
    public function the_avatar_is_served_with_a_fixed_content_type_and_nosniff(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('profile.photo.update'), ['photo' => $this->upload($this->png(), 'me.png')]);

        $this->get(route('profile.photo.show'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; sandbox");
    }

    #[Test]
    public function uploading_a_new_photo_deletes_the_previous_one(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('profile.photo.update'), ['photo' => $this->upload($this->png(), 'a.png')]);
        $first = $user->fresh()->avatar_path;

        $this->post(route('profile.photo.update'), ['photo' => $this->upload($this->png(), 'b.png')]);
        $second = $user->fresh()->avatar_path;

        $this->assertNotSame($first, $second);
        Storage::disk('avatars')->assertMissing($first);
        Storage::disk('avatars')->assertExists($second);
    }

    #[Test]
    public function guests_cannot_upload_or_view_avatars(): void
    {
        $this->post(route('profile.photo.update'), ['photo' => $this->upload($this->png(), 'a.png')])
            ->assertRedirect(route('login'));

        $this->get(route('profile.photo.show'))->assertRedirect(route('login'));
    }

    private function upload(string $contents, string $clientName): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upl');
        file_put_contents($path, $contents);
        $this->tempFiles[] = $path;

        return new UploadedFile($path, $clientName, 'image/jpeg', null, true);
    }

    private function png(int $width = 64, int $height = 64): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 30, 120, 200));

        ob_start();
        imagepng($image);

        return ob_get_clean();
    }

    private function jpegWithComment(string $comment): string
    {
        $image = imagecreatetruecolor(64, 64);
        imagefill($image, 0, 0, imagecolorallocate($image, 200, 50, 50));

        ob_start();
        imagejpeg($image);
        $jpeg = ob_get_clean();

        $segment = "\xFF\xFE".pack('n', strlen($comment) + 2).$comment;

        return substr($jpeg, 0, 2).$segment.substr($jpeg, 2);
    }
}
