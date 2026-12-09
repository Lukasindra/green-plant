<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menambahkan HTTP security headers standar OWASP (termasuk CSP berbasis nonce
 * tanpa unsafe-inline pada script-src) dan menyembunyikan header X-Powered-By.
 */
class HeaderKeamanan
{
    public function handle(Request $request, Closure $next): Response
    {
        $pakaiCsp = ! is_file(public_path('hot'));
        $nonce = $pakaiCsp ? Vite::useCspNonce() : null;

        /** @var Response $response */
        $response = $next($request);

        if (function_exists('header_remove') && ! headers_sent()) {
            header_remove('X-Powered-By');
        }

        $response->headers->remove('X-Powered-By');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        $response->headers->set('X-Content-Type-Options', 'nosniff', false);
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()', false);
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups', false);
        $response->headers->set('Cross-Origin-Resource-Policy', 'same-origin', false);

        if ($request->isSecure() && ! app()->environment(['local', 'testing'])) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains', false);
        }

        // Lewati CSP hanya saat Vite dev server (HMR) aktif di lokal.
        if ($pakaiCsp && $nonce !== null) {
            $response->headers->set('Content-Security-Policy', $this->kebijakanCsp($nonce), false);
        }

        return $response;
    }

    private function kebijakanCsp(string $nonce): string
    {
        return implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'self'",
            "form-action 'self'",
            "script-src 'self' 'nonce-{$nonce}' https://app.sandbox.midtrans.com https://app.midtrans.com",
            "style-src 'self' 'unsafe-inline'",
            "font-src 'self' data:",
            "img-src 'self' data: blob: https://*.supabase.co https://*.midtrans.com",
            "connect-src 'self' https://api.sandbox.midtrans.com https://api.midtrans.com https://app.sandbox.midtrans.com https://app.midtrans.com",
            "frame-src 'self' https://app.sandbox.midtrans.com https://app.midtrans.com",
        ]);
    }
}
