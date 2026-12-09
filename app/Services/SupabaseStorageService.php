<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Unggah dan hapus foto katalog (produk/jasa) ke bucket publik Supabase Storage.
 *
 * Jika SUPABASE_URL atau SUPABASE_SERVICE_ROLE_KEY tidak diisi, layanan tidak aktif
 * dan pemanggil otomatis memakai penyimpanan lokal (aman untuk localhost & unit test).
 */
class SupabaseStorageService
{
    public function aktif(): bool
    {
        return $this->baseUrl() !== ''
            && $this->serviceRoleKey() !== ''
            && $this->bucket() !== '';
    }

    public function unggah(UploadedFile $file, string $folder): string
    {
        $folderBersih = trim($folder, '/');
        $namaFile = $file->hashName();
        $pathObjek = $folderBersih !== '' ? "{$folderBersih}/{$namaFile}" : $namaFile;

        $endpoint = sprintf(
            '%s/storage/v1/object/%s/%s',
            $this->baseUrl(),
            rawurlencode($this->bucket()),
            $pathObjek
        );

        try {
            $response = Http::timeout(15)
                ->withHeaders([
                    'Authorization' => 'Bearer '.$this->serviceRoleKey(),
                    'apikey' => $this->serviceRoleKey(),
                    'x-upsert' => 'true',
                ])
                ->withBody($file->get(), $file->getMimeType() ?: 'application/octet-stream')
                ->post($endpoint);
        } catch (\Throwable $e) {
            Log::warning('Gagal terhubung ke Supabase Storage saat unggah foto.', [
                'path' => $pathObjek,
                'error' => $e->getMessage(),
            ]);

            throw ValidationException::withMessages([
                'foto' => 'Foto gagal diunggah ke penyimpanan. Silakan coba lagi.',
            ]);
        }

        if (! $response->successful()) {
            Log::warning('Supabase Storage menolak unggahan foto.', [
                'path' => $pathObjek,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw ValidationException::withMessages([
                'foto' => 'Foto gagal diunggah ke penyimpanan. Silakan coba lagi.',
            ]);
        }

        return sprintf(
            '%s/storage/v1/object/public/%s/%s',
            $this->baseUrl(),
            rawurlencode($this->bucket()),
            $pathObjek
        );
    }

    public function hapus(?string $fotoUrl): void
    {
        if (! $this->aktif() || ! is_string($fotoUrl) || $fotoUrl === '') {
            return;
        }

        $prefix = sprintf(
            '%s/storage/v1/object/public/%s/',
            $this->baseUrl(),
            rawurlencode($this->bucket())
        );

        if (! str_starts_with($fotoUrl, $prefix)) {
            return;
        }

        $pathObjek = ltrim(substr($fotoUrl, strlen($prefix)), '/');
        if ($pathObjek === '') {
            return;
        }

        $endpoint = sprintf(
            '%s/storage/v1/object/%s/%s',
            $this->baseUrl(),
            rawurlencode($this->bucket()),
            $pathObjek
        );

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'Authorization' => 'Bearer '.$this->serviceRoleKey(),
                    'apikey' => $this->serviceRoleKey(),
                ])
                ->delete($endpoint);

            if (! $response->successful() && $response->status() !== 404) {
                Log::warning('Gagal menghapus foto lama di Supabase Storage.', [
                    'path' => $pathObjek,
                    'status' => $response->status(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Koneksi gagal saat menghapus foto lama di Supabase Storage.', [
                'path' => $pathObjek,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('services.supabase.url', ''), '/');
    }

    private function serviceRoleKey(): string
    {
        return trim((string) config('services.supabase.service_role_key', ''));
    }

    private function bucket(): string
    {
        return trim((string) config('services.supabase.bucket', 'produk'), '/');
    }
}
