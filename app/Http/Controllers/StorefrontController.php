<?php

namespace App\Http\Controllers;

use App\Models\AppRelease;
use App\Models\Package;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function home(): View
    {
        $packages = Package::query()
            ->active()
            ->ordered()
            ->get();

        $latestRelease = AppRelease::latestRelease();

        return view('storefront.home', [
            'packages' => $packages,
            'latestRelease' => $latestRelease,
        ]);
    }
}
