<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Order;
use App\Models\Product;
use App\Support\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(Request $request): View
    {
        return $this->render($request);
    }

    /** Il listino con il carrello già pieno di un ordine di oggi, da modificare. */
    public function edit(Request $request, Order $order): View|RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        if (! $order->isEditable()) {
            return redirect()->route('orders.index')
                ->with('error', 'Le modifiche '.Service::forPhrase($order->slot).' sono chiuse alle '.Service::cutoffLabel($order->slot).'.');
        }

        return $this->render($request, $order);
    }

    private function render(Request $request, ?Order $editing = null): View
    {
        $products = Product::query()->kind(Product::KIND_ITEM)->available()->ordered()->get();

        $offer = Product::query()->kind(Product::KIND_MENU)->available()
            ->orderByDesc('is_featured')->ordered()->first();

        $drinks = Product::query()->kind(Product::KIND_DRINK)->available()->ordered()->get();

        $todayOrders = Order::query()
            ->whereBelongsTo($request->user())
            ->forDate(Service::today())
            ->bySlot()
            ->with('items')
            ->get();

        // Per ogni fascia: aperta? Lo studente ha già ordinato?
        $slots = collect(Service::slotsInfo())->map(fn ($s) => $s + [
            'taken' => $todayOrders->contains('slot', $s['key']),
        ]);

        // Fascia scelta all'inizio: quella dell'ordine in modifica, quella chiesta
        // nell'indirizzo (?fascia=pranzo) o la prima ancora disponibile.
        $free = $slots->filter(fn ($s) => $s['open'] && ! $s['taken']);
        $slot = $editing?->slot
            ?? data_get($free->firstWhere('key', $request->query('fascia')), 'key')
            ?? data_get($free->first(), 'key')
            ?? Service::defaultSlot();

        return view('menu.index', [
            'products' => $products,
            'offer' => $offer,
            'drinks' => $drinks,
            'categories' => $products->pluck('category')->filter()->unique()->values(),
            'todayOrders' => $todayOrders,
            'editing' => $editing?->load('items'),
            'slots' => $slots->values(),
            'slot' => $slot,
            'notices' => Announcement::query()->current()->latest()->get()
                ->map->toPopupArray($request->user())->values(),
            'clock' => Service::clock(),
            'canOrder' => $editing !== null || $free->isNotEmpty(),
        ]);
    }
}
