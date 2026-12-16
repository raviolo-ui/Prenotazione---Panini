<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Order;
use App\Models\PrepStatus;
use App\Models\Product;
use App\Models\User;
use App\Support\Service;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ProductSeeder::class);

        $domain = config('panini.domain');

        User::updateOrCreate(['email' => "bar@{$domain}"], ['name' => 'Luigina', 'role' => User::ROLE_BAR]);
        User::updateOrCreate(['email' => "m.rossi@{$domain}"], ['name' => 'Mario Rossi', 'role' => User::ROLE_STUDENT]);

        if (app()->isProduction()) {
            return;
        }

        $this->seedDemoOrders($domain);
        $this->seedDemoAnnouncements();
    }

    private function seedDemoAnnouncements(): void
    {
        Announcement::updateOrCreate(['title' => 'Salve Studenti, arriva la Focaccia Fumè!'], [
            'body' => "Provola filante, pancetta croccante e funghi: da questa settimana la trovi nel listino.",
            'tone' => 'promo',
        ]);
        Announcement::updateOrCreate(['title' => 'Venerdì il bar chiude alle 11:30'], [
            'body' => 'Per l\'assemblea d\'istituto il ritiro è anticipato alla prima ricreazione.',
            'tone' => 'warning',
        ]);
    }

    /** Ordini finti per vedere il pannello bar e lo storico pieni. */
    private function seedDemoOrders(string $domain): void
    {
        mt_srand(14);

        $first = ['Giulia', 'Luca', 'Sofia', 'Marco', 'Aurora', 'Matteo', 'Alice', 'Leonardo', 'Emma', 'Francesco', 'Giorgia',
            'Alessandro', 'Chiara', 'Tommaso', 'Martina', 'Riccardo', 'Anna', 'Lorenzo', 'Beatrice', 'Gabriele', 'Sara', 'Edoardo',
            'Elisa', 'Pietro', 'Greta', 'Filippo', 'Noemi', 'Samuele', 'Ginevra', 'Nicolò', 'Irene', 'Davide', 'Camilla', 'Andrea',
            'Viola', 'Jacopo', 'Rebecca', 'Simone', 'Asia', 'Federico'];
        $last = ['Zanin', 'Bortolin', 'Favaro', 'Pavan', 'Marchetto', 'Furlan', 'Basso', 'Tonon', 'Zanella', 'Boscolo', 'Cester',
            'Dal Bo', 'Mason', 'Trevisan', 'Gobbo', 'Pizzolato', 'Bincoletto', 'Sartori', 'Visentin', 'Rizzo'];

        $students = collect($first)->map(function ($name, $i) use ($last, $domain) {
            $surname = $last[$i % count($last)];
            $email = mb_strtolower(mb_substr($name, 0, 1).'.'.str_replace(' ', '', $surname)).($i >= count($last) ? '2' : '')."@{$domain}";

            return User::updateOrCreate(['email' => $email], ['name' => "{$name} {$surname}", 'role' => User::ROLE_STUDENT]);
        });

        $items = Product::kind(Product::KIND_ITEM)->get();
        $menu = Product::kind(Product::KIND_MENU)->first();
        $drinks = Product::kind(Product::KIND_DRINK)->get();
        $weights = ['Margherita' => 6, 'Piadina cotto' => 4, 'Caliente' => 3, 'Rustico Piccante' => 3, 'Cotoletta' => 2, 'Hot Dog' => 2, 'Italiana' => 2];
        $pool = $items->flatMap(fn ($p) => array_fill(0, $weights[$p->name] ?? 1, $p))->values();
        $notes = [null, null, null, null, null, null, 'ben calda', 'senza salse', 'tagliata a metà'];

        $today = Service::today();
        $days = collect(range(0, 14))
            ->map(fn ($n) => $today->subDays($n))
            ->filter(fn (CarbonImmutable $d) => $d->isWeekday() || $d->isSameDay($today))
            ->take(10);

        foreach ($days as $day) {
            $isToday = $day->isSameDay($today);
            $count = $isToday ? 34 : mt_rand(22, 40);
            $people = $students->shuffle()->take($count)->values();

            foreach ($people as $n => $student) {
                // Circa un ordine su tre è per la pausa pranzo.
                $lunch = $n % 3 === 2;
                $lines = [];
                if ($menu && mt_rand(1, 100) <= 15) {
                    $drink = $drinks->random();
                    $lines[] = ['product' => $menu, 'drink' => $drink, 'qty' => 1];
                }
                $extra = $lines ? mt_rand(0, 1) : mt_rand(1, 2);
                for ($i = 0; $i < $extra; $i++) {
                    $lines[] = ['product' => $pool[mt_rand(0, $pool->count() - 1)], 'drink' => null, 'qty' => mt_rand(1, 100) <= 12 ? 2 : 1];
                }

                $order = Order::create([
                    'user_id' => $student->id,
                    'service_date' => $day->toDateString(),
                    'slot' => $lunch ? 'pranzo' : 'ricreazione',
                    'number' => $n + 1,
                    'total_cents' => collect($lines)->sum(fn ($l) => $l['product']->price_cents * $l['qty']),
                    'note' => $notes[mt_rand(0, count($notes) - 1)],
                    'delivered_at' => match (true) {
                        ! $isToday => $lunch ? $day->setTime(13, mt_rand(20, 34)) : $day->setTime(11, mt_rand(0, 14)),
                        $n < 10 && ! $lunch => $day->setTime(11, mt_rand(0, 14)),
                        default => null,
                    },
                ]);

                foreach ($lines as $l) {
                    $order->items()->create([
                        'product_id' => $l['product']->id,
                        'drink_product_id' => $l['drink']?->id,
                        'name' => $l['product']->displayLabel().($l['product']->gift ? " (+ {$l['product']->gift})" : ''),
                        'drink_name' => $l['drink']?->name,
                        'quantity' => $l['qty'],
                        'unit_price_cents' => $l['product']->price_cents,
                    ]);
                }
            }
        }

        // Alcuni prodotti di oggi già pronti.
        foreach (['Rustico Piccante', 'Cotoletta', 'Hot Dog'] as $name) {
            if ($p = $items->firstWhere('name', $name)) {
                PrepStatus::create(['service_date' => $today->toDateString(), 'slot' => 'ricreazione', 'product_id' => $p->id, 'ready_at' => now()]);
            }
        }
    }
}
