<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // "/" = portal aplikasi BPS Murung Raya, "/simpel/..." = seluruh SIMPEL (termasuk
        // login). Semua link SIMPEL memakai route()/url(), jadi otomatis ikut awalan ini.
        then: function () {
            Route::middleware('web')->group(base_path('routes/portal.php'));
            Route::middleware('web')->prefix('simpel')->group(base_path('routes/web.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureUserHasRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Kiriman form melebihi post_max_size PHP (biasanya karena foto dokumentasi terlalu
        // besar/banyak). Tampilkan pesan yang bisa dipahami user, bukan halaman error mentah.
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, Request $request) {
            $batas = ini_get('post_max_size');
            $pesan = "Data yang dikirim terlalu besar (batas server {$batas}). Kurangi jumlah foto yang diunggah sekaligus, lalu simpan lagi.";
            if ($request->expectsJson()) {
                return response()->json(['message' => $pesan], 413);
            }

            return response()->view('errors.413', ['exception' => $e], 413);
        });

        // Permintaan AJAX (auto save, export PDF, hapus foto, dsb.): pesan error bawaan Laravel
        // berbahasa Inggris ("CSRF token mismatch.", "Server Error", ...) diganti kalimat
        // sederhana + solusinya, karena pesan ini ditampilkan apa adanya di notifikasi.
        // Error validasi (422) tidak diubah — pesannya sudah dari lang/id/validation.php.
        $exceptions->render(function (\Throwable $e, Request $request) {
            if (! $request->expectsJson() || $e instanceof \Illuminate\Validation\ValidationException) {
                return null;
            }
            $status = match (true) {
                $e instanceof \Illuminate\Session\TokenMismatchException => 419,
                $e instanceof \Illuminate\Auth\AuthenticationException => 401,
                $e instanceof \Illuminate\Auth\Access\AuthorizationException => 403,
                $e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException => 404,
                $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface => $e->getStatusCode(),
                default => 500,
            };
            // Saat development (APP_DEBUG) error server tetap ditampilkan detail untuk debugging.
            if ($status >= 500 && config('app.debug')) {
                return null;
            }
            $pesanAsli = $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface ? trim($e->getMessage()) : '';
            $pesan = match ($status) {
                401 => 'Sesi login Anda sudah berakhir. Silakan muat ulang halaman lalu masuk kembali.',
                403 => $pesanAsli !== '' && $pesanAsli !== 'Forbidden' ? $pesanAsli : 'Anda tidak memiliki izin untuk melakukan tindakan ini.',
                404 => 'Data tidak ditemukan, mungkin sudah dihapus. Silakan muat ulang halaman.',
                413 => null,
                419 => 'Sesi halaman sudah berakhir karena terlalu lama dibiarkan. Silakan muat ulang halaman (F5), lalu ulangi.',
                422 => $pesanAsli !== '' ? $pesanAsli : null,
                429 => 'Terlalu banyak permintaan dalam waktu singkat. Tunggu sebentar lalu coba lagi.',
                503 => 'SIMPEL sedang dalam pemeliharaan. Silakan coba lagi dalam beberapa menit.',
                default => $status >= 500
                    ? 'Terjadi gangguan di server. Silakan coba lagi; jika masih gagal, hubungi admin.'
                    : ($pesanAsli !== '' ? $pesanAsli : 'Permintaan tidak dapat diproses. Silakan muat ulang halaman lalu coba lagi.'),
            };

            return $pesan === null ? null : response()->json(['message' => $pesan], $status);
        });
    })->create();
