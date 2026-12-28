<?php

declare(strict_types=1);

namespace AegisOne\Http\Controllers\Base;

use Illuminate\View\View;
use AegisOne\Http\Controllers\Controller;

class IndexController extends Controller
{
    /**
     * Returns listing of user's servers.
     */
    public function index(): View
    {
        return view('templates/base.core');
    }
}
