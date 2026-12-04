<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AvatarUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_a_php_file_renamed_to_jpg_is_rejected(): void
    {
        $user = User::factory()->create();
        $upload = $this->uploadFromBytes('<?php system($_GET["cmd"]); ?>', 'avatar.jpg', 'image/jpeg');

        $this->actingAs($user)
            ->post(route('profile.avatar.store'), ['avatar' => $upload])
            ->assertSessionHasErrors('avatar');

        $this->assertNull($user->fresh()->avatar_path);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_a_real_image_with_php_code_appended_is_neutralised(): void
    {
        $user = User::factory()->create();
        $payload = '<?php system($_GET["cmd"]); ?>';
        $upload = $this->uploadFromBytes($this->pngBytes().$payload, 'shell.php.jpg', 'image/jpeg');

        $this->actingAs($user)
            ->post(route('profile.avatar.store'), ['avatar' => $upload])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.show'));

        $path = $user->fresh()->avatar_path;

        // Random name with a fixed extension: the client's file name is never used.
        $this->assertMatchesRegularExpression('#^avatars/[0-9a-f-]{36}\.jpg$#', $path);
        Storage::disk('local')->assertExists($path);

        // The stored file is a freshly encoded JPEG and the payload is gone.
        $stored = Storage::disk('local')->get($path);
        $this->assertStringStartsWith("\xFF\xD8\xFF", $stored);
        $this->assertStringNotContainsString('<?php', $stored);
        $this->assertStringNotContainsString('system(', $stored);

        // Nothing was written inside the public web root.
        $this->assertFileDoesNotExist(public_path('uploads/shell.php.jpg'));
    }

    public function test_a_php_extension_is_rejected_even_with_image_content(): void
    {
        $user = User::factory()->create();
        $upload = $this->uploadFromBytes($this->pngBytes(), 'avatar.php', 'image/png');

        $this->actingAs($user)
            ->post(route('profile.avatar.store'), ['avatar' => $upload])
            ->assertSessionHasErrors('avatar');

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_svg_files_are_rejected(): void
    {
        $user = User::factory()->create();
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';

        $this->actingAs($user)
            ->post(route('profile.avatar.store'), ['avatar' => $this->uploadFromBytes($svg, 'avatar.svg', 'image/svg+xml')])
            ->assertSessionHasErrors('avatar');
    }

    public function test_a_valid_avatar_is_served_with_safe_headers(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('profile.avatar.store'), [
            'avatar' => $this->uploadFromBytes($this->pngBytes(), 'me.png', 'image/png'),
        ])->assertSessionHasNoErrors();

        $response = $this->actingAs($user)->get(route('users.avatar', $user));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/jpeg');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_uploading_a_new_avatar_removes_the_old_file(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('profile.avatar.store'), ['avatar' => $this->uploadFromBytes($this->pngBytes(), 'a.png', 'image/png')]);
        $first = $user->fresh()->avatar_path;

        $this->actingAs($user)->post(route('profile.avatar.store'), ['avatar' => $this->uploadFromBytes($this->pngBytes(), 'b.png', 'image/png')]);
        $second = $user->fresh()->avatar_path;

        $this->assertNotSame($first, $second);
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($second);
    }

    /**
     * A real file on disk, so MIME detection runs on the actual bytes
     * (UploadedFile::fake() would infer the MIME type from the file name).
     */
    private function uploadFromBytes(string $bytes, string $clientName, string $clientMime): UploadedFile
    {
        $tmp = tempnam(sys_get_temp_dir(), 'upl');
        file_put_contents($tmp, $bytes);

        return new UploadedFile($tmp, $clientName, $clientMime, null, true);
    }

    private function pngBytes(): string
    {
        $image = imagecreatetruecolor(64, 64);
        imagefill($image, 0, 0, imagecolorallocate($image, 245, 165, 36));

        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();
        imagedestroy($image);

        return $png;
    }
}
