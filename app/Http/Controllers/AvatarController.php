<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ImageSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * How a "shell.php renamed to avatar.jpg" can never run:
 *
 *  1. Validation looks at the real content (finfo MIME sniffing), not at the
 *     client's file name or Content-Type. PHP source is text/x-php -> rejected.
 *  2. Files that ARE images but carry a payload (polyglots, code in EXIF or
 *     appended after the image) are decoded with GD and re-encoded to a fresh
 *     JPEG, so only pixel data survives.
 *  3. The stored name is a random UUID with a fixed .jpg extension. The
 *     client's file name is never used.
 *  4. Files live on the private "local" disk (storage/app/private), outside the
 *     web root, so the web server can never execute them. They are streamed
 *     back through this controller with a fixed image/jpeg Content-Type and
 *     "X-Content-Type-Options: nosniff".
 *  5. Defence in depth at the web server: Nginx only passes /index.php to
 *     PHP-FPM (see docker/nginx.conf).
 */
class AvatarController extends Controller
{
    private const DISK = 'local';

    public function store(Request $request, ImageSanitizer $sanitizer): RedirectResponse
    {
        $request->validate([
            'avatar' => [
                'required',
                'file',
                'image', // jpg, jpeg, png, bmp, gif, webp (no SVG) detected from content
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:2048', // KB
                'dimensions:max_width=4096,max_height=4096',
            ],
        ]);

        try {
            $jpeg = $sanitizer->toJpeg((string) file_get_contents($request->file('avatar')->getRealPath()));
        } catch (RuntimeException) {
            throw ValidationException::withMessages(['avatar' => 'The avatar must be a valid image.']);
        }

        $path = 'avatars/'.Str::uuid().'.jpg';
        Storage::disk(self::DISK)->put($path, $jpeg);

        $user = $request->user();
        $previous = $user->avatar_path;

        $user->forceFill(['avatar_path' => $path])->save();

        if ($previous) {
            Storage::disk(self::DISK)->delete($previous);
        }

        return redirect()->route('profile.show')->with('status', 'Profile picture updated.');
    }

    public function show(User $user): BinaryFileResponse
    {
        $disk = Storage::disk(self::DISK);

        abort_unless($user->avatar_path && $disk->exists($user->avatar_path), 404);

        return response()->file($disk->path($user->avatar_path), [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'",
            'Content-Disposition' => 'inline; filename="avatar.jpg"',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
