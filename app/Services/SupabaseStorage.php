<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class SupabaseStorage
{
    public function upload(UploadedFile $file): string
    {
        ['url' => $url, 'key' => $key, 'bucket' => $bucket] = $this->configuration();
        $path = 'products/'.$file->hashName();

        $this->request($key)
            ->withBody($file->getContent(), $file->getMimeType() ?? 'application/octet-stream')
            ->post($this->objectUrl($url, $bucket, $path))
            ->throw();

        return $this->publicUrl($url, $bucket, $path);
    }

    public function delete(string $publicUrl): void
    {
        ['url' => $url, 'key' => $key, 'bucket' => $bucket] = $this->configuration();
        $prefix = $this->publicUrlPrefix($url, $bucket);

        if (! str_starts_with($publicUrl, $prefix)) {
            throw ValidationException::withMessages([
                'foto' => 'Foto tidak cocok dengan konfigurasi Supabase Storage.',
            ]);
        }

        $path = rawurldecode(substr($publicUrl, strlen($prefix)));

        $this->request($key)
            ->delete($url.'/storage/v1/object/'.rawurlencode($bucket), [
                'prefixes' => [$path],
            ])
            ->throw();
    }

    /**
     * @return array{url: string, key: string, bucket: string}
     */
    private function configuration(): array
    {
        $url = rtrim((string) config('services.supabase.url'), '/');
        $key = (string) config('services.supabase.service_role_key');
        $bucket = (string) config('services.supabase.storage_bucket');

        if (
            filter_var($url, FILTER_VALIDATE_URL) === false
            || parse_url($url, PHP_URL_SCHEME) !== 'https'
            || $key === ''
            || $bucket === ''
        ) {
            throw ValidationException::withMessages([
                'foto' => 'Konfigurasi Supabase Storage belum lengkap atau tidak valid.',
            ]);
        }

        return [
            'url' => $url,
            'key' => $key,
            'bucket' => $bucket,
        ];
    }

    private function request(string $key): PendingRequest
    {
        return Http::acceptJson()
            ->withToken($key)
            ->withHeaders(['apikey' => $key])
            ->connectTimeout(5)
            ->timeout(20);
    }

    private function objectUrl(string $url, string $bucket, string $path): string
    {
        return $url.'/storage/v1/object/'.rawurlencode($bucket).'/'.$this->encodePath($path);
    }

    private function publicUrl(string $url, string $bucket, string $path): string
    {
        return $this->publicUrlPrefix($url, $bucket).$this->encodePath($path);
    }

    private function publicUrlPrefix(string $url, string $bucket): string
    {
        return $url.'/storage/v1/object/public/'.rawurlencode($bucket).'/';
    }

    private function encodePath(string $path): string
    {
        return implode('/', array_map('rawurlencode', explode('/', $path)));
    }
}
