# Part 2 – Code review

## The original code

```php
public function updatePool(Request $request, $minerId)
{
    $miner = Miner::find($minerId);
    $miner->pool_url = $request->pool_url;
    $miner->worker = $request->worker;
    $miner->save();
    return back();
}

public function avatar(Request $request)
{
    $file = $request->file('avatar');
    $file->move(public_path('uploads'), $file->getClientOriginalName());
    return back();
}
```

## Problems in `updatePool`

| # | Severity | Problem |
|---|----------|---------|
| 1 | **Critical** | **No authorization (IDOR).** Any logged-in user can change any miner by changing the ID in the URL, so an attacker can point every miner on the platform at their own pool and take their hashrate. |
| 2 | High | **No validation.** `pool_url` can be empty, `null`, `http://…`, `javascript:…` or 10 MB of text. `worker` is equally unchecked. |
| 3 | High | **No audit trail.** A pool change redirects money; there is no record of who changed what, when, or from where. |
| 4 | Medium | **No rate limiting.** The endpoint can be hammered or used to brute-force through miner IDs. |
| 5 | Medium | **`Miner::find()` can return `null`.** An unknown ID causes a 500 error (`Attempt to assign property on null`) instead of a 404, and the error page leaks a stack trace if `APP_DEBUG` is on. |
| 6 | Medium | **The endpoint changes more than it should.** The task is "change the pool URL"; this also overwrites `worker`, and the column is probably called `worker_name`, so it may write to a column that doesn't exist (SQL error) or silently do nothing. |
| 7 | Low | **No transaction.** Once an audit log is added, the update and the log must succeed or fail together. |
| 8 | Low | **`back()` depends on the `Referer` header.** The redirect target is controlled by the client and unpredictable. Redirect to a named route. |
| 9 | Low | The route needs the `auth` middleware and a `PATCH`/`PUT` verb with CSRF protection. That isn't visible here, so it should be checked in the routes file. |

## Problems in `avatar`

| # | Severity | Problem |
|---|----------|---------|
| 1 | **Critical** | **Remote code execution.** Nothing stops `shell.php` from being uploaded. It is saved under `public/uploads/shell.php` with its original name, and visiting `/uploads/shell.php` runs it. |
| 2 | **Critical** | **Stored inside the web root.** Even with an image check, anything under `public/` is served directly, and with a common Nginx config (`location ~ \.php$`) any `.php` file there is executed. |
| 3 | High | **The client's file name is trusted.** It allows dangerous extensions (`.php`, `.phtml`, `.phar`, `.htaccess`, `x.php.jpg` on misconfigured servers). It also lets one user overwrite another user's avatar (or any other file in `uploads/`) just by using the same name. |
| 4 | High | **No content validation.** There is no check for type, size or dimensions. SVG/HTML files would be served from the app's own domain and run JavaScript (stored XSS). A huge file can fill the disk. |
| 5 | Medium | **No sanitising.** Real images can carry hidden payloads (polyglots, code in EXIF comments) and private metadata such as GPS location. |
| 6 | Medium | **The avatar is never linked to the user.** Nothing is saved on the `User`, so the upload is useless, and old files are never deleted. |
| 7 | Low | **A missing file causes a 500 error.** `$file` is `null` when no file is sent. |
| 8 | Low | **No rate limit.** Uploads can be used to fill the disk. |

## Fixed version

Routes:

```php
Route::middleware('auth')->group(function () {
    Route::patch('/miners/{miner}/pool', [MinerController::class, 'updatePool'])
        ->middleware('throttle:pool-updates') // 5/min per user, see AppServiceProvider
        ->name('miners.pool.update');

    Route::post('/profile/avatar', [AvatarController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('profile.avatar.store');
});
```

Controllers:

```php
// Route model binding: unknown ID -> 404 instead of a 500 on null.
public function updatePool(Request $request, Miner $miner): RedirectResponse
{
    Gate::authorize('update', $miner); // MinerPolicy: $user->id === $miner->user_id, else 403

    $validated = $request->validate([
        'pool_url' => ['required', 'string', 'max:255', new StratumUrl], // stratum+tcp:// or stratum+ssl://, host and port
    ]);

    $oldPoolUrl = $miner->pool_url;

    DB::transaction(function () use ($request, $miner, $oldPoolUrl, $validated) {
        $miner->update(['pool_url' => $validated['pool_url']]); // only the field this endpoint is for

        PoolChangeLog::create([
            'user_id' => $request->user()->id,
            'miner_id' => $miner->id,
            'old_pool_url' => $oldPoolUrl,
            'new_pool_url' => $validated['pool_url'],
            'ip_address' => $request->ip(),
        ]);
    });

    return redirect()->route('miners.index')->with('status', 'Pool URL updated.');
}

public function avatar(Request $request, ImageSanitizer $sanitizer): RedirectResponse
{
    $request->validate([
        'avatar' => [
            'required', 'file', 'image',                  // MIME detected from the bytes (finfo), not the name
            'mimes:jpg,jpeg,png,webp',                    // no SVG, no .php
            'mimetypes:image/jpeg,image/png,image/webp',
            'max:2048',
            'dimensions:max_width=4096,max_height=4096',
        ],
    ]);

    // Decode and re-encode: only pixels survive, any embedded code or EXIF is dropped.
    $jpeg = $sanitizer->toJpeg(file_get_contents($request->file('avatar')->getRealPath()));

    // Random name, fixed extension, private disk outside public/.
    $path = 'avatars/'.Str::uuid().'.jpg';
    Storage::disk('local')->put($path, $jpeg);

    $user = $request->user();
    $previous = $user->avatar_path;
    $user->forceFill(['avatar_path' => $path])->save();

    if ($previous) {
        Storage::disk('local')->delete($previous);
    }

    return redirect()->route('profile.show')->with('status', 'Profile picture updated.');
}
```

The avatar is served through `AvatarController@show` with a fixed `Content-Type: image/jpeg` and `X-Content-Type-Options: nosniff`, and Nginx only executes `index.php` (see `docker/nginx.conf`). The full, tested versions are in `app/Http/Controllers/MinerController.php` and `app/Http/Controllers/AvatarController.php`.
