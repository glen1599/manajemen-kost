<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Support\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);

        // Tamu yang membuka halaman terlindungi diarahkan ke /masuk,
        // pengguna yang sudah login diarahkan ke halaman sesuai perannya.
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()->homeUrl());
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Semua error REST API memakai format { success: false, message, errors? }.
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error('Data yang dikirim tidak valid.', 422, $e->errors());
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error('Token tidak ada atau sudah kedaluwarsa. Silakan masuk kembali.', 401);
            }
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $status = $e->getStatusCode();
            $defaults = [
                403 => 'Anda tidak memiliki akses ke data ini.',
                404 => 'Data tidak ditemukan.',
                405 => 'Metode HTTP tidak didukung untuk alamat ini.',
                429 => 'Terlalu banyak permintaan. Coba lagi sebentar lagi.',
            ];

            // Pesan bawaan framework (bahasa Inggris) diganti pesan Indonesia.
            $message = $e->getMessage();
            if ($message === '' || $message === 'This action is unauthorized.' || str_starts_with($message, 'No query results') || str_starts_with($message, 'The route')) {
                $message = $defaults[$status] ?? 'Permintaan tidak dapat diproses.';
            }

            return ApiResponse::error($message, $status);
        });
    })->create();
