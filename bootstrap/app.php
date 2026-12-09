<?php

use App\Support\ErrorAlerter;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Tidak ada halaman login umum: pemain tanpa akun, staf masuk lewat panel.
        $middleware->redirectGuestsTo('/admin/login');

        // Webhook payment gateway diverifikasi lewat signature, bukan token CSRF.
        $middleware->validateCsrfTokens(except: ['webhooks/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Kirim ringkasan error ke WA admin (dibatasi), selain tetap tercatat di log.
        $exceptions->report(fn (Throwable $e) => ErrorAlerter::report($e));

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
