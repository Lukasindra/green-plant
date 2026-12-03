<?php

namespace App\Services;

use App\Models\PesananJasa;
use App\Models\PesananProduk;
use App\Support\CatatanPesanan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsAppService
{
    public function kirim(PesananProduk|PesananJasa $pesanan, string $jenis): void
    {
        $nomor = preg_replace('/\D/', '', (string) $pesanan->customer?->akun?->no_hp);
        if (str_starts_with($nomor, '0')) {
            $nomor = '62'.substr($nomor, 1);
        }
        if (! preg_match('/\A[1-9]\d{7,14}\z/', $nomor)) {
            return;
        }

        $konteks = ['tipe' => $pesanan->getTable(), 'pesanan_id' => $pesanan->id, 'jenis' => $jenis];
        if (config('services.whatsapp.driver') === 'log') {
            Log::info('Notifikasi WhatsApp pesanan disimulasikan.', $konteks);

            return;
        }

        $versi = (string) config('services.whatsapp.api_version');
        $pengirim = (string) config('services.whatsapp.phone_number_id');
        $token = (string) config('services.whatsapp.token');
        $template = (string) config('services.whatsapp.template');
        if (config('services.whatsapp.driver') !== 'http' || ! preg_match('/\Av\d+\.\d+\z/', $versi)
            || ! ctype_digit($pengirim) || blank($token) || blank($template)) {
            Log::warning('Konfigurasi WhatsApp belum lengkap.', $konteks);

            return;
        }

        try {
            $respons = Http::withToken($token)->acceptJson()->connectTimeout(5)->timeout(12)
                ->post("https://graph.facebook.com/{$versi}/{$pengirim}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to' => $nomor,
                    'type' => 'template',
                    'template' => [
                        'name' => $template,
                        'language' => ['code' => config('services.whatsapp.language')],
                        'components' => [[
                            'type' => 'body',
                            'parameters' => [
                                ['type' => 'text', 'text' => $pesanan->invoice_number ?: $pesanan->kode],
                                ['type' => 'text', 'text' => CatatanPesanan::label($jenis)],
                            ],
                        ]],
                    ],
                ]);
            if (! $respons->successful()) {
                Log::warning('Provider menolak notifikasi WhatsApp pesanan.', [...$konteks, 'http_status' => $respons->status()]);
            }
        } catch (Throwable) {
            Log::warning('Provider WhatsApp tidak dapat dihubungi.', $konteks);
        }
    }
}
