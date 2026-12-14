<?php

namespace App\Http\Controllers\Bar;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PrepStatus;
use App\Models\Product;
use App\Support\KitchenSummary;
use App\Support\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('bar.dashboard', [
            'data' => $this->payload(),
        ]);
    }

    public function data(): JsonResponse
    {
        return response()->json($this->payload());
    }

    /** "Fatto" / "Pronti" su un prodotto della lista Da scaldare. */
    public function togglePrep(Product $product): JsonResponse
    {
        $today = Service::today()->toDateString();
        $status = PrepStatus::query()->whereDate('service_date', $today)->where('product_id', $product->id)->first()
            ?? new PrepStatus(['service_date' => $today, 'product_id' => $product->id]);
        $status->ready_at = $status->ready_at ? null : now();
        $status->save();

        return response()->json($this->payload());
    }

    /** Segna l'ordine come consegnato (o annulla la consegna). */
    public function toggleDelivered(Order $order): JsonResponse
    {
        $order->delivered_at = $order->delivered_at ? null : now();
        $order->save();

        return response()->json($this->payload());
    }

    private function payload(): array
    {
        return KitchenSummary::for(Service::today()) + [
            'service' => [
                'dateLabel' => Service::dateLabel(),
                'cutoff' => Service::cutoffLabel(),
                'pickup' => Service::pickupLabel(),
                'open' => Service::isOpen(),
            ],
        ];
    }
}
