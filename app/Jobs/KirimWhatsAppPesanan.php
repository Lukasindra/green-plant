<?php

namespace App\Jobs;

use App\Models\PesananJasa;
use App\Models\PesananProduk;
use App\Services\WhatsAppService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class KirimWhatsAppPesanan implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $tipe, public int $pesananId, public string $jenis) {}

    public function handle(WhatsAppService $layanan): void
    {
        $model = $this->tipe === 'produk' ? PesananProduk::class : PesananJasa::class;
        $pesanan = $model::with('customer.akun')->find($this->pesananId);
        if ($pesanan?->customer?->whatsapp_opt_in) {
            $layanan->kirim($pesanan, $this->jenis);
        }
    }
}
