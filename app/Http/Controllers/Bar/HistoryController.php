<?php

namespace App\Http\Controllers\Bar;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Service;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function index(): View
    {
        $orders = Order::query()
            ->with('items')
            ->where('service_date', '>=', Service::today()->subDays(45)->toDateString())
            ->orderByDesc('service_date')
            ->get();

        $days = $orders
            ->groupBy(fn (Order $o) => $o->service_date->toDateString())
            ->map(function ($dayOrders, $date) {
                $top = $dayOrders->flatMap->items
                    ->groupBy('name')
                    ->map(fn ($items, $name) => ['name' => $name, 'qty' => (int) $items->sum('quantity')])
                    ->sortByDesc('qty')
                    ->take(5)
                    ->values();

                return [
                    'date' => CarbonImmutable::parse($date),
                    'orders' => $dayOrders->count(),
                    'delivered' => $dayOrders->filter->isDelivered()->count(),
                    'items' => (int) $dayOrders->sum(fn ($o) => $o->items->sum('quantity')),
                    'revenue' => (int) $dayOrders->sum('total_cents'),
                    'top' => $top,
                ];
            })
            ->values();

        return view('bar.history', [
            'days' => $days,
            'maxRevenue' => max(1, (int) $days->max('revenue')),
        ]);
    }
}
