<?php

namespace App\Services;

use App\Models\Catalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class CatalogService
{
    public function validate(Catalog $catalog): void
    {
        if ($catalog->source === 'url') {
            if (! filter_var($catalog->external_url, FILTER_VALIDATE_URL) || ! in_array(parse_url($catalog->external_url, PHP_URL_SCHEME), ['http', 'https'], true)) {
                throw ValidationException::withMessages(['external_url' => 'Geçerli bir HTTP veya HTTPS adresi girin.']);
            }

            return;
        }
        if (! $this->localPath($catalog)) {
            $field = $catalog->source === 'folder' ? 'folder_path' : 'upload_path';
            throw ValidationException::withMessages([$field => 'Mevcut ve geçerli bir PDF dosyası seçin.']);
        }
    }

    public function localPath(Catalog $catalog): ?string
    {
        [$disk,$folder,$path] = match ($catalog->source) {
            'upload' => ['local', 'catalog-pdfs', $catalog->upload_path],
            'folder' => ['public', 'pdf', $catalog->folder_path],
            default => [null, null, null],
        };
        if (! is_string($path) || ! preg_match('~^'.preg_quote($folder ?? '', '~').'/[^/\\\\\x00-\x1F]+\.pdf$~iD', $path)) {
            return null;
        }
        $storage = Storage::disk($disk);
        $root = realpath($storage->path($folder));
        $file = realpath($storage->path($path));

        return $root && $file && dirname($file) === $root && is_file($file) && (new \finfo(FILEINFO_MIME_TYPE))->file($file) === 'application/pdf' ? $file : null;
    }

    public function response(Catalog $catalog, string $mode): BinaryFileResponse|RedirectResponse
    {
        abort_unless($catalog->is_active, 404);
        if ($catalog->source === 'url') {
            abort_unless(filter_var($catalog->external_url, FILTER_VALIDATE_URL) && in_array(parse_url($catalog->external_url, PHP_URL_SCHEME), ['http', 'https'], true), 404);

            return redirect()->away($catalog->external_url, 302, ['Referrer-Policy' => 'no-referrer', 'Cache-Control' => 'private, no-store']);
        }
        $file = $this->localPath($catalog);
        abort_unless($file, 404);
        $headers = ['Content-Type' => 'application/pdf', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex'];

        return $mode === 'download' ? response()->download($file, $catalog->pdfFilename(), $headers) : response()->file($file, $headers)->setContentDisposition('inline', $catalog->pdfFilename());
    }
}
