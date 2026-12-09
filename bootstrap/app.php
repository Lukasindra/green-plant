<?php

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
        // Percayai header reverse proxy (Railway, Cloudflare, dll.) agar deteksi HTTPS/IP akurat.
        $middleware->trustProxies(at: '*');

        // Pasang header keamanan HTTP (CSP, HSTS, X-Frame-Options, nosniff, dll.) secara global.
        $middleware->append(\App\Http\Middleware\HeaderKeamanan::class);

        $middleware->alias([
            'role' => \App\Http\Middleware\PastikanPeran::class,
        ]);

        // Webhook Midtrans dipanggil server, bukan browser: tidak ada token CSRF.
        $middleware->validateCsrfTokens(except: [
            'midtrans/notifikasi',
            'api/midtrans/notification',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
