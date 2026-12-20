<?php

namespace App\Media;

use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

final class MediaUploadValidator
{
    public function validate(string $source, Media $media, int $maxBytes = 5 * 1024 * 1024): void
    {
        $size = is_file($source) ? filesize($source) : false;
        $mime = is_file($source) ? (new \finfo(FILEINFO_MIME_TYPE))->file($source) : false;
        $extension = strtolower(pathinfo($media->file_name, PATHINFO_EXTENSION));
        if ($size === false || $size < 1 || $size > $maxBytes) {
            $this->reject('Dosya boş, okunamıyor veya izin verilen dosya boyutunu aşıyor.');
        }
        if ($media->collection_name === 'documents') {
            if ($extension !== 'pdf' || $mime !== 'application/pdf' || ! str_starts_with((string) file_get_contents($source, false, null, 0, 8), '%PDF-')) {
                $this->reject('Geçerli bir PDF belgesi yükleyin.');
            }

            return;
        }
        $types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        if (($types[$extension] ?? null) !== $mime) {
            $this->reject('Dosyanın içeriği ve uzantısı JPEG, PNG veya WebP biçimiyle eşleşmelidir.');
        }
        $image = @getimagesize($source);
        if ($image === false || $image[0] < 1 || $image[1] < 1 || $image[0] > 5000 || $image[1] > 5000) {
            $this->reject('Geçerli, en fazla 5000 × 5000 piksel bir görsel yükleyin.');
        }
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));
        if ($limit > 0 && memory_get_usage(true) + $image[0] * $image[1] * 8 + 16 * 1024 * 1024 > $limit) {
            $this->reject('Görselin piksel boyutu işleyicinin bellek bütçesini aşıyor. Daha küçük bir görsel yükleyin.');
        }
        $decoded = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($source),
            'image/png' => @imagecreatefrompng($source),
            'image/webp' => @imagecreatefromwebp($source),
        };
        if ($decoded === false) {
            $this->reject('Görsel dosyası bozuk veya çözümlenemiyor.');
        }
        unset($decoded);
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['media' => $message]);
    }
}
