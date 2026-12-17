<?php

namespace App\Http\Controllers;

use App\Services\PageService;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function show(string $slug, PageService $pages): View
    {
        return view('page.show', $pages->getDetail($slug));
    }
}
