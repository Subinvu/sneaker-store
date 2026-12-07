<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Sneaker;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $heroBanners = Banner::active()
            ->where('position', 'hero')
            ->get();

        $brands = Brand::withCount(['sneakers' => fn ($q) => $q->where('status', 'active')])
            ->orderBy('name')
            ->get();

        $featuredSneakers = Sneaker::active()
            ->featured()
            ->with(['brand', 'category', 'variants.color'])
            ->latest('id')
            ->take(8)
            ->get();

        $saleSneakers = Sneaker::active()
            ->whereNotNull('sale_price')
            ->with(['brand', 'category', 'variants.color'])
            ->latest('id')
            ->take(4)
            ->get();

        return view('shop.home', compact('heroBanners', 'brands', 'featuredSneakers', 'saleSneakers'));
    }
}
