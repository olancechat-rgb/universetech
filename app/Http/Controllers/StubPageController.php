<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class StubPageController extends Controller
{
    public function __invoke(Request $request)
    {
        $page = str_replace('-', ' ', $request->path());

        return view('stub', [
            'page' => $page,
            'title' => ucwords($page),
        ]);
    }
}
