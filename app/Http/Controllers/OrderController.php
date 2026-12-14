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

        $today = $orders->first(fn (Order $o) => $o->service_date->isSameDay(Service::today()));

        return view('orders.index', [
            'today' => $today,
            'past' => $orders->reject(fn (Order $o) => $o->is($today))->values(),
            'canCancel' => $today && ! $today->isDelivered() && Service::isOpen(),
            'justOrdered' => session('just_ordered', false),
        ]);
    }

    public function store(Request $request): JsonResponse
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

        if (! Service::isOpen()) {
            throw ValidationException::withMessages(['items' => 'Le prenotazioni di oggi sono chiuse alle '.Service::cutoffLabel().'.']);
        }

        $user = $request->user();
        $today = Service::today();

        if (Order::query()->whereBelongsTo($user)->forDate($today)->exists()) {
            throw ValidationException::withMessages(['items' => 'Hai già un ordine per oggi: annullalo da "I miei ordini" se vuoi cambiarlo.']);
        }

        $ids = collect($data['items'])->flatMap(fn ($i) => [$i['product_id'], $i['drink_id'] ?? null])->filter()->unique();
        $products = Product::query()->available()->whereIn('id', $ids)->get()->keyBy('id');

        // Unisce righe uguali e controlla prodotti e bibite.
        $lines = [];
        foreach ($data['items'] as $row) {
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

        $total = collect($lines)->sum(fn ($l) => $l['product']->price_cents * $l['quantity']);

        $order = $this->createWithNumber(function (int $number) use ($user, $today, $total, $data, $lines) {
            $order = Order::create([
                'user_id' => $user->id,
                'service_date' => $today->toDateString(),
                'number' => $number,
                'total_cents' => $total,
                'note' => $data['note'] ?? null,
            ]);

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

            return $order;
        }, $today->toDateString());

        session()->flash('just_ordered', true);

        return response()->json([
            'number' => $order->number,
            'redirect' => route('orders.index'),
        ], 201);
    }

    public function destroy(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        if ($order->isDelivered() || ! $order->service_date->isSameDay(Service::today()) || ! Service::isOpen()) {
            return back()->with('error', 'Questo ordine non si può più annullare.');
        }

        $order->delete();

        return redirect()->route('menu')->with('status', 'Ordine annullato. Puoi farne uno nuovo.');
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
