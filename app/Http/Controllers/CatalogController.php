<?php

namespace App\Http\Controllers;

use App\Models\Catalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class CatalogController
{
    public function index(): View
    {
        return view('catalog.index', ['catalogs' => Catalog::where('is_active', true)->orderBy('sort_order')->orderBy('id')->paginate(12)]);
    }

    public function show(Catalog $catalog): View
    {
        abort_unless($catalog->is_active, 404);

        return view('catalog.show', compact('catalog'));
    }

    public function file(Catalog $catalog, string $mode): BinaryFileResponse|RedirectResponse
    {
        abort_unless($catalog->is_active, 404);
        if ($catalog->source === 'url') {
            $url = $catalog->external_url;
            abort_unless(filter_var($url, FILTER_VALIDATE_URL) && in_array(parse_url($url, PHP_URL_SCHEME), ['https', 'http'], true), 404);

            return redirect()->away($url, 302, ['Referrer-Policy' => 'no-referrer', 'Cache-Control' => 'private, no-store']);
        }
        [$diskName,$folder,$relative] = match ($catalog->source) {
            'upload' => ['local', 'catalog-pdfs', $catalog->upload_path],
            'folder' => ['public', 'pdf', $catalog->folder_path],
            default => abort(404),
        };
        abort_unless(is_string($relative) && preg_match('~^'.preg_quote($folder, '~').'/[^/\\\\\x00-\x1F]+\.pdf$~iD', $relative) === 1, 404);
        $disk = Storage::disk($diskName);
        $root = realpath($disk->path($folder));
        $file = realpath($disk->path($relative));
        abort_unless($root && $file && dirname($file) === $root && is_file($file) && (new \finfo(FILEINFO_MIME_TYPE))->file($file) === 'application/pdf', 404);
        $filename = (Str::slug($catalog->name) ?: 'katalog').'.pdf';
        $headers = ['Content-Type' => 'application/pdf', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex'];

        return $mode === 'download' ? response()->download($file, $filename, $headers) : response()->file($file, $headers);
    }
}
