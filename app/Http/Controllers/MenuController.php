<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Order;
use App\Models\Product;
use App\Support\Service;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::query()->kind(Product::KIND_ITEM)->available()->ordered()->get();

        $offer = Product::query()->kind(Product::KIND_MENU)->available()
            ->orderByDesc('is_featured')->ordered()->first();

        $drinks = Product::query()->kind(Product::KIND_DRINK)->available()->ordered()->get();

        $todayOrder = Order::query()
            ->whereBelongsTo($request->user())
            ->forDate(Service::today())
            ->with('items')
            ->first();

        return view('menu.index', [
            'products' => $products,
            'offer' => $offer,
            'drinks' => $drinks,
            'categories' => $products->pluck('category')->filter()->unique()->values(),
            'todayOrder' => $todayOrder,
            'notices' => Announcement::query()->current()->latest()->get()
                ->map->toPopupArray($request->user())->values(),
            'clock' => Service::clock(),
            'isOpen' => Service::isOpen(),
        ]);
    }
}
