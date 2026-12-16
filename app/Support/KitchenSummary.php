<?php

namespace App\Support;

use App\Models\Order;
use App\Models\PrepStatus;
use App\Models\Product;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Riepilogo della giornata per il bar: cosa scaldare, freddi e bibite, numeri.
 */
class KitchenSummary
{
    public static function for(CarbonInterface $date, ?string $slot = null): array
    {
        $orders = Order::query()
            ->forDate($date)
            ->when($slot, fn ($q) => $q->where('slot', $slot))
            ->with(['user', 'items.product.includes'])
            ->orderBy('number')
            ->get();

        $ready = PrepStatus::query()
            ->whereDate('service_date', $date)
            ->when($slot, fn ($q) => $q->where('slot', $slot))
            ->whereNotNull('ready_at')
            ->pluck('product_id')
            ->flip();

        $hot = [];   // product_id => [label, qty, inMenu]
        $cold = [];  // label => qty
        $food = 0;
        $drinks = 0;

        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                $product = $item->product;
                $qty = $item->quantity;

                // Un menù conta come il prodotto che contiene, più la bibita.
                $inMenu = $product?->kind === Product::KIND_MENU;
                $foodProduct = $inMenu ? $product->includes : $product;

                if ($inMenu && $item->drink_name) {
                    $cold[$item->drink_name] = ($cold[$item->drink_name] ?? 0) + $qty;
                    $drinks += $qty;
                }

                if (! $foodProduct) {
                    $cold[$item->name] = ($cold[$item->name] ?? 0) + $qty;
                    $food += $qty;

                    continue;
                }

                if ($foodProduct->kind === Product::KIND_DRINK) {
                    $cold[$foodProduct->displayLabel()] = ($cold[$foodProduct->displayLabel()] ?? 0) + $qty;

                    continue;
                }

                $food += $qty;

                if (! $foodProduct->is_hot) {
                    $cold[$foodProduct->displayLabel()] = ($cold[$foodProduct->displayLabel()] ?? 0) + $qty;

                    continue;
                }

                $hot[$foodProduct->id] ??= [
                    'productId' => $foodProduct->id,
                    'label' => $foodProduct->displayLabel(),
                    'qty' => 0,
                    'inMenu' => 0,
                    'ready' => $ready->has($foodProduct->id),
                ];
                $hot[$foodProduct->id]['qty'] += $qty;
                if ($inMenu) {
                    $hot[$foodProduct->id]['inMenu'] += $qty;
                }
            }
        }

        $hot = collect($hot)
            ->sortBy([['ready', 'asc'], ['qty', 'desc'], ['label', 'asc']])
            ->values();

        $cold = collect($cold)
            ->map(fn ($qty, $label) => ['label' => $label, 'qty' => $qty])
            ->sortByDesc('qty')
            ->values();

        $hotTotal = (int) $hot->sum('qty');
        $hotReady = (int) $hot->where('ready', true)->sum('qty');

        return [
            'hot' => $hot->all(),
            'cold' => $cold->all(),
            'orders' => $orders->map->toBarArray()->all(),
            'stats' => [
                'orders' => $orders->count(),
                'delivered' => $orders->filter->isDelivered()->count(),
                'hotTotal' => $hotTotal,
                'hotReady' => $hotReady,
                'food' => $food,
                'drinks' => $drinks,
                'revenue' => (int) $orders->sum('total_cents'),
            ],
        ];
    }

    /** Totali compatti per lo storico. */
    public static function totals(Collection $orders): array
    {
        return [
            'orders' => $orders->count(),
            'items' => (int) $orders->sum(fn (Order $o) => $o->items->sum('quantity')),
            'revenue' => (int) $orders->sum('total_cents'),
        ];
    }
}
