<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Support\Service;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = Order::query()
            ->whereBelongsTo($request->user())
            ->with('items')
            ->orderByDesc('service_date')
            ->limit(30)
            ->get();

        [$today, $past] = $orders->partition(fn (Order $o) => $o->service_date->isSameDay(Service::today()));
        $today = $today->sortBy(fn (Order $o) => array_search($o->slot, Service::slotKeys()))->values();

        // Fasce in cui si può ancora prenotare e lo studente non ha ancora ordinato.
        $freeSlots = collect(Service::slotsInfo())
            ->filter(fn ($s) => $s['open'] && ! $today->contains('slot', $s['key']))
            ->values();

        return view('orders.index', [
            'today' => $today,
            'past' => $past->values(),
            'freeSlots' => $freeSlots,
            'justOrdered' => session('just_ordered'),
            'justUpdated' => session('just_updated'),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate(['slot' => ['nullable', 'string', Rule::in(Service::slotKeys())]]);
        $slot = $request->input('slot') ?: Service::defaultSlot();

        $data = $this->validateCart($request, $slot);
        $user = $request->user();
        $today = Service::today();

        if (Order::query()->whereBelongsTo($user)->forDate($today)->where('slot', $slot)->exists()) {
            throw ValidationException::withMessages(['items' => 'Hai già un ordine '.Service::forPhrase($slot).': modificalo da "I miei ordini".']);
        }

        $lines = $this->buildLines($data['items']);
        $total = $this->totalOf($lines);

        $order = $this->createWithNumber(function (int $number) use ($user, $today, $slot, $total, $data, $lines) {
            $order = Order::create([
                'user_id' => $user->id,
                'service_date' => $today->toDateString(),
                'slot' => $slot,
                'number' => $number,
                'total_cents' => $total,
                'note' => $data['note'] ?? null,
            ]);

            $this->saveLines($order, $lines);

            return $order;
        }, $today->toDateString());

        session()->flash('just_ordered', $order->id);

        return response()->json([
            'number' => $order->number,
            'redirect' => route('orders.index'),
        ], 201);
    }

    /** Sostituisce il contenuto dell'ordine di oggi, mantenendo lo stesso numero. */
    public function update(Request $request, Order $order): JsonResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        $data = $this->validateCart($request, $order->slot);

        if (! $order->isEditable()) {
            throw ValidationException::withMessages(['items' => 'Questo ordine non si può più modificare.']);
        }

        $lines = $this->buildLines($data['items']);

        DB::transaction(function () use ($order, $data, $lines) {
            $order->items()->delete();
            $this->saveLines($order, $lines);
            $order->update([
                'total_cents' => $this->totalOf($lines),
                'note' => $data['note'] ?? null,
            ]);
        });

        session()->flash('just_updated', $order->id);

        return response()->json([
            'number' => $order->number,
            'redirect' => route('orders.index'),
        ]);
    }

    public function destroy(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        if (! $order->isEditable()) {
            return back()->with('error', 'Questo ordine non si può più annullare.');
        }

        $order->delete();

        return redirect()->route('menu')->with('status', 'Ordine annullato. Puoi farne uno nuovo.');
    }

    /** Valida il carrello e controlla che le prenotazioni siano aperte. */
    private function validateCart(Request $request, string $slot): array
    {
        $max = config('panini.max_quantity', 10);

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', "max:{$max}"],
            'items.*.drink_id' => ['nullable', 'integer'],
            'note' => ['nullable', 'string', 'max:200'],
        ], [
            'items.required' => 'Il carrello è vuoto.',
        ]);

        if (! Service::isOpen($slot)) {
            throw ValidationException::withMessages(['items' => 'Le prenotazioni '.Service::forPhrase($slot).' sono chiuse alle '.Service::cutoffLabel($slot).'.']);
        }

        return $data;
    }

    /** Unisce righe uguali e controlla prodotti e bibite. */
    private function buildLines(array $items): array
    {
        $max = config('panini.max_quantity', 10);
        $ids = collect($items)->flatMap(fn ($i) => [$i['product_id'], $i['drink_id'] ?? null])->filter()->unique();
        $products = Product::query()->available()->whereIn('id', $ids)->get()->keyBy('id');

        $lines = [];
        foreach ($items as $row) {
            $product = $products->get($row['product_id']);
            if (! $product || $product->kind === Product::KIND_DRINK) {
                throw ValidationException::withMessages(['items' => 'Un prodotto nel carrello non è più disponibile.']);
            }

            $drink = null;
            if ($product->kind === Product::KIND_MENU) {
                $drink = $products->get($row['drink_id'] ?? 0);
                if (! $drink || $drink->kind !== Product::KIND_DRINK) {
                    throw ValidationException::withMessages(['items' => "Scegli la bibita per «{$product->name}»."]);
                }
            }

            $key = $product->id.'-'.($drink?->id ?? 0);
            $lines[$key] ??= ['product' => $product, 'drink' => $drink, 'quantity' => 0];
            $lines[$key]['quantity'] = min($max, $lines[$key]['quantity'] + $row['quantity']);
        }

        return $lines;
    }

    private function totalOf(array $lines): int
    {
        return collect($lines)->sum(fn ($l) => $l['product']->price_cents * $l['quantity']);
    }

    private function saveLines(Order $order, array $lines): void
    {
        foreach ($lines as $line) {
            $order->items()->create([
                'product_id' => $line['product']->id,
                'drink_product_id' => $line['drink']?->id,
                'name' => $line['product']->displayLabel().($line['product']->gift ? " (+ {$line['product']->gift})" : ''),
                'drink_name' => $line['drink']?->name,
                'quantity' => $line['quantity'],
                'unit_price_cents' => $line['product']->price_cents,
            ]);
        }
    }

    /** Assegna il numero progressivo del giorno, riprovando in caso di conflitto. */
    private function createWithNumber(callable $create, string $date): Order
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(function () use ($create, $date) {
                    $number = (int) Order::query()->whereDate('service_date', $date)->max('number') + 1;

                    return $create($number);
                });
            } catch (QueryException $e) {
                if ($attempt >= 3) {
                    throw $e;
                }
            }
        }
    }
}
