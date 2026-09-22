<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $owner = $request->user();
        abort_unless($owner instanceof User, 401);

        $apps = $owner->apps()
            ->withCount(['collections', 'files'])
            ->orderBy('name')
            ->get();

        return view('home', ['apps' => $apps]);
    }
}
