<?php

namespace App\Http\Controllers;

use App\Models\Catalog;
use App\Services\CatalogService;
use Illuminate\Http\RedirectResponse;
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

    public function file(Catalog $catalog, string $mode, CatalogService $catalogs): BinaryFileResponse|RedirectResponse
    {
        return $catalogs->response($catalog, $mode);
    }
}
