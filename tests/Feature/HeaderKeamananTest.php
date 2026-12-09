<?php

namespace Tests\Feature;

use Tests\TestCase;

class HeaderKeamananTest extends TestCase
{
    public function test_halaman_publik_memiliki_header_keamanan_lengkap(): void
    {
        $response = $this->withoutVite()->get(route('tentang'));

        $response->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin-allow-popups')
            ->assertHeaderMissing('X-Powered-By');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString('https://*.supabase.co', $csp);
        $this->assertStringContainsString('https://*.midtrans.com', $csp);
    }

    public function test_hsts_tidak_dikirim_di_environment_testing_atau_http(): void
    {
        $this->withoutVite()
            ->get(route('tentang'))
            ->assertOk()
            ->assertHeaderMissing('Strict-Transport-Security');
    }
}
