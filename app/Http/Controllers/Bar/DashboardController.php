<?php

namespace App\Http\Controllers\Bar;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PrepStatus;
use App\Models\Product;
use App\Support\KitchenSummary;
use App\Support\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        return view('bar.dashboard', [
            'data' => $this->payload($this->slot($request)),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        return response()->json($this->payload($this->slot($request)));
    }

    /** "Fatto" / "Pronti" su un prodotto della lista Da scaldare della fascia. */
    public function togglePrep(Request $request, Product $product): JsonResponse
    {
        $slot = $this->slot($request);
        $today = Service::today()->toDateString();
        $status = PrepStatus::query()->whereDate('service_date', $today)->where('slot', $slot)->where('product_id', $product->id)->first()
            ?? new PrepStatus(['service_date' => $today, 'slot' => $slot, 'product_id' => $product->id]);
        $status->ready_at = $status->ready_at ? null : now();
        $status->save();

        return response()->json($this->payload($slot));
    }

    /** Segna l'ordine come consegnato (o annulla la consegna). */
    public function toggleDelivered(Request $request, Order $order): JsonResponse
    {
        $order->delivered_at = $order->delivered_at ? null : now();
        $order->save();

        return response()->json($this->payload($this->slot($request)));
    }

    /** La fascia scelta (?fascia=pranzo), altrimenti quella su cui si lavora adesso. */
    private function slot(Request $request): string
    {
        $slot = $request->query('fascia');

        return in_array($slot, Service::slotKeys(), true) ? $slot : Service::currentBarSlot();
    }

    private function payload(string $slot): array
    {
        $counts = Order::query()->forDate(Service::today())
            ->selectRaw('slot, count(*) as total, sum(case when delivered_at is null then 1 else 0 end) as todo')
            ->groupBy('slot')->get()->keyBy('slot');

        return KitchenSummary::for(Service::today(), $slot) + [
            'service' => [
                'dateLabel' => Service::dateLabel(),
                'slot' => $slot,
                'slots' => collect(Service::slotsInfo())->map(fn ($s) => $s + [
                    'orders' => (int) ($counts[$s['key']]->total ?? 0),
                    'todo' => (int) ($counts[$s['key']]->todo ?? 0),
                ])->all(),
            ],
        ];
    }
}
