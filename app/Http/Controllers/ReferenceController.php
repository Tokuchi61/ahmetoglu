<?php

namespace App\Http\Controllers;

use App\Models\Reference;
use Illuminate\View\View;

final class ReferenceController
{
    public function __invoke(): View
    {
        return view('reference.index', ['references' => Reference::where('is_active', true)->orderBy('sort_order')->orderBy('id')->paginate(12)]);
    }
}
