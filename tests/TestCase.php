<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    protected function kirimCheckoutProduk(string $alamat, array $pilihan = [], ?int $produkLangsung = null): TestResponse
    {
        $ringkasanUrl = $produkLangsung === null
            ? route('checkout.index', $pilihan)
            : route('checkout.langsung', ['produk' => $produkLangsung, ...$pilihan]);
        $simpanUrl = $produkLangsung === null
            ? route('checkout.store')
            : route('checkout.langsung.store', $produkLangsung);
        $ringkasan = $this->get($ringkasanUrl)->assertOk()->viewData('ringkasan');

        return $this->post($simpanUrl, [
            ...$pilihan,
            'alamat_pengiriman' => $alamat,
            'ringkasan' => $ringkasan,
        ]);
    }
}
