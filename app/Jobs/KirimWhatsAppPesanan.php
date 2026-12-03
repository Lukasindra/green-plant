<?php

namespace App\Jobs;

use App\Models\PesananJasa;
use App\Models\PesananProduk;
use App\Services\WhatsAppService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class KirimWhatsAppPesanan implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120, 600];

    public function __construct(public string $tipe, public int $pesananId, public string $jenis) {}

    public function handle(WhatsAppService $layanan): void
    {
        $model = $this->tipe === 'produk' ? PesananProduk::class : PesananJasa::class;
        $pesanan = $model::with('customer.akun')->find($this->pesananId);
        if ($pesanan?->customer?->whatsapp_opt_in) {
            $layanan->kirim($pesanan, $this->jenis);
        }
    }

    public function failed(?Throwable $e): void
    {
        Log::error('Notifikasi WhatsApp gagal setelah percobaan terakhir.', [
            'tipe' => $this->tipe,
            'pesanan_id' => $this->pesananId,
            'jenis' => $this->jenis,
            'exception' => $e ? $e::class : null,
        ]);
    }
}
