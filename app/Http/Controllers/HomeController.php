<?php

namespace App\Http\Controllers;

use App\Services\HomeService;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(HomeService $home): View
    {
        return view('home.index', $home->getContent());
    }
}
