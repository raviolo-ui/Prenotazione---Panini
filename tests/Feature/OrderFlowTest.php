<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PrepStatus;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class OrderFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductSeeder::class);
        // Lunedì 14 dicembre 2026, ore 9:00: prenotazioni aperte.
        $this->at('2026-12-14 09:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function at(string $time): void
    {
        Carbon::setTestNow(Carbon::parse($time, 'Europe/Rome'));
        CarbonImmutable::setTestNow(CarbonImmutable::parse($time, 'Europe/Rome'));
    }

    private function student(): User
    {
        return User::create(['name' => 'Mario Rossi', 'email' => 'm.rossi@donboscosandona.it', 'role' => 'student']);
    }

    private function fakeGoogle(string $email): void
    {
        $google = (new SocialiteUser)->map(['id' => '123', 'name' => 'Prova Utente', 'email' => $email, 'avatar' => null]);
        Socialite::shouldReceive('driver->user')->andReturn($google);
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/panini')->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('Accedi con Google');
    }

    public function test_school_account_can_log_in(): void
    {
        $this->fakeGoogle('p.utente@donboscosandona.it');

        $this->get(route('auth.google.callback'))->assertRedirect(route('menu'));
        $this->assertAuthenticated();
    }

    public function test_personal_gmail_is_rejected(): void
    {
        $this->fakeGoogle('qualcuno@gmail.com');

        $this->get(route('auth.google.callback'))->assertRedirect(route('login.wrong'));
        $this->assertGuest();
        $this->get(route('login.wrong'))->assertOk()->assertSee('qualcuno@gmail.com');
    }

    public function test_bar_email_gets_bar_role(): void
    {
        $this->fakeGoogle('bar@donboscosandona.it');

        $this->get(route('auth.google.callback'))->assertRedirect(route('bar.dashboard'));
        $this->assertTrue(User::where('email', 'bar@donboscosandona.it')->first()->isBar());
    }

    public function test_student_can_place_an_order(): void
    {
        $menu = Product::kind('menu')->first();
        $pizzetta = Product::where('name', 'Margherita')->first();
        $coca = Product::where('name', 'Coca-Cola')->first();

        $this->actingAs($this->student())
            ->postJson(route('orders.store'), [
                'items' => [
                    ['product_id' => $menu->id, 'quantity' => 1, 'drink_id' => $coca->id],
                    ['product_id' => $pizzetta->id, 'quantity' => 1],
                ],
            ])
            ->assertCreated()
            ->assertJson(['number' => 1]);

        $order = Order::with('items')->first();
        $this->assertSame(700, $order->total_cents);
        $this->assertSame('Menù Piadina e Bibita (Coca-Cola), Pizzetta Margherita', $order->summary());
    }

    public function test_menu_requires_a_drink(): void
    {
        $menu = Product::kind('menu')->first();

        $this->actingAs($this->student())
            ->postJson(route('orders.store'), ['items' => [['product_id' => $menu->id, 'quantity' => 1]]])
            ->assertUnprocessable();
    }

    public function test_orders_close_at_cutoff(): void
    {
        $this->at('2026-12-14 10:01');
        $pizzetta = Product::where('name', 'Margherita')->first();

        $this->actingAs($this->student())
            ->postJson(route('orders.store'), ['items' => [['product_id' => $pizzetta->id, 'quantity' => 1]]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items');
    }

    public function test_same_slot_cannot_be_ordered_twice(): void
    {
        $pizzetta = Product::where('name', 'Margherita')->first();
        $payload = ['items' => [['product_id' => $pizzetta->id, 'quantity' => 1]]];
        $student = $this->student();

        $this->actingAs($student)->postJson(route('orders.store'), $payload)->assertCreated();
        $this->actingAs($student)->postJson(route('orders.store'), $payload)->assertUnprocessable();
    }

    public function test_bar_sees_kitchen_summary_and_delivers(): void
    {
        $pizzetta = Product::where('name', 'Margherita')->first();
        $student = $this->student();
        $this->actingAs($student)->postJson(route('orders.store'), ['items' => [['product_id' => $pizzetta->id, 'quantity' => 2]]]);

        $bar = User::create(['name' => 'Luigina', 'email' => 'bar@donboscosandona.it', 'role' => 'bar']);
        $order = Order::first();

        $this->actingAs($bar)->getJson(route('bar.data'))
            ->assertOk()
            ->assertJsonPath('stats.hotTotal', 2)
            ->assertJsonPath('hot.0.label', 'Pizzetta Margherita');

        $this->actingAs($bar)->postJson(route('bar.deliver', $order))->assertJsonPath('stats.delivered', 1);
        $this->actingAs($bar)->postJson(route('bar.prep', $pizzetta))->assertJsonPath('stats.hotReady', 2);
    }

    public function test_students_cannot_open_bar_panel(): void
    {
        $this->actingAs($this->student())->get(route('bar.dashboard'))->assertForbidden();
    }

    public function test_student_can_edit_today_order_before_cutoff(): void
    {
        $student = $this->student();
        $first = Product::where('name', 'Caliente')->first();
        $second = Product::where('name', 'Campagnolo')->first();

        $this->actingAs($student)->postJson(route('orders.store'), [
            'items' => [['product_id' => $first->id, 'quantity' => 1]],
        ])->assertCreated();
        $order = Order::first();

        $this->get(route('orders.index'))->assertSee('Modifica ordine');
        $this->get(route('orders.edit', $order))->assertOk()->assertSee("Stai modificando l'ordine n° {$order->number}", false);

        $this->putJson(route('orders.update', $order), [
            'items' => [['product_id' => $second->id, 'quantity' => 2]],
            'note' => 'ben calda',
        ])->assertOk()->assertJson(['number' => $order->number]);

        $order->refresh()->load('items');
        $this->assertSame(1, Order::count());
        $this->assertSame('ben calda', $order->note);
        $this->assertSame($second->price_cents * 2, $order->total_cents);
        $this->assertSame([$second->id], $order->items->pluck('product_id')->all());
    }

    public function test_order_cannot_be_edited_after_cutoff_or_by_others(): void
    {
        $student = $this->student();
        $product = Product::where('name', 'Caliente')->first();
        $this->actingAs($student)->postJson(route('orders.store'), [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated();
        $order = Order::first();
        $payload = ['items' => [['product_id' => $product->id, 'quantity' => 3]]];

        $other = User::create(['name' => 'Luca Bianchi', 'email' => 'l.bianchi@donboscosandona.it', 'role' => 'student']);
        $this->actingAs($other)->putJson(route('orders.update', $order), $payload)->assertForbidden();

        $this->at('2026-12-14 10:05');
        $this->actingAs($student)->putJson(route('orders.update', $order), $payload)->assertUnprocessable();
        $this->get(route('orders.edit', $order))->assertRedirect(route('orders.index'));
        $this->get(route('orders.index'))->assertDontSee('Modifica ordine');
        $this->assertSame(1, $order->refresh()->items()->sum('quantity'));
    }

    public function test_lunch_orders_stay_open_until_their_own_cutoff(): void
    {
        $pizzetta = Product::where('name', 'Margherita')->first();
        $payload = ['items' => [['product_id' => $pizzetta->id, 'quantity' => 1]]];
        $student = $this->student();

        // 10:30: la ricreazione è chiusa, la pausa pranzo no.
        $this->at('2026-12-14 10:30');
        $this->actingAs($student)->postJson(route('orders.store'), $payload)->assertUnprocessable();
        $this->actingAs($student)->postJson(route('orders.store'), $payload + ['slot' => 'pranzo'])->assertCreated();
        $this->assertSame('pranzo', Order::first()->slot);

        $this->get(route('orders.index'))->assertSee('Pausa pranzo · ritiro alle 13:20')->assertSee('Modifica ordine');

        // 12:01: chiusa anche la pausa pranzo.
        $this->at('2026-12-14 12:01');
        $other = User::create(['name' => 'Luca Bianchi', 'email' => 'l.bianchi@donboscosandona.it', 'role' => 'student']);
        $this->actingAs($other)->postJson(route('orders.store'), $payload + ['slot' => 'pranzo'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items' => 'pausa pranzo']);
    }

    public function test_one_order_per_slot(): void
    {
        $pizzetta = Product::where('name', 'Margherita')->first();
        $payload = ['items' => [['product_id' => $pizzetta->id, 'quantity' => 1]]];
        $student = $this->student();

        $this->actingAs($student)->postJson(route('orders.store'), $payload + ['slot' => 'ricreazione'])->assertJson(['number' => 1]);
        $this->actingAs($student)->postJson(route('orders.store'), $payload + ['slot' => 'pranzo'])->assertJson(['number' => 2]);
        $this->actingAs($student)->postJson(route('orders.store'), $payload + ['slot' => 'pranzo'])->assertUnprocessable();
        $this->actingAs($student)->postJson(route('orders.store'), $payload + ['slot' => 'merenda'])->assertJsonValidationErrors('slot');

        $this->assertSame(2, Order::count());
        $this->get(route('menu'))->assertSee('Ricreazione · n° 1 confermato')->assertSee('Pausa pranzo · n° 2 confermato');
    }

    public function test_lunch_order_can_be_edited_after_break_cutoff(): void
    {
        $pizzetta = Product::where('name', 'Margherita')->first();
        $student = $this->student();
        $this->actingAs($student)->postJson(route('orders.store'), [
            'items' => [['product_id' => $pizzetta->id, 'quantity' => 1]], 'slot' => 'pranzo',
        ])->assertCreated();
        $order = Order::first();

        $this->at('2026-12-14 11:00');
        $this->get(route('orders.edit', $order))->assertOk();
        $this->putJson(route('orders.update', $order), [
            'items' => [['product_id' => $pizzetta->id, 'quantity' => 2]], 'slot' => 'ricreazione',
        ])->assertOk();
        $this->assertSame('pranzo', $order->refresh()->slot);
        $this->assertSame(2 * $pizzetta->price_cents, $order->total_cents);
    }

    public function test_bar_works_one_slot_at_a_time(): void
    {
        $pizzetta = Product::where('name', 'Margherita')->first();
        $hotDog = Product::where('name', 'Hot Dog')->first();
        $this->actingAs($this->student())->postJson(route('orders.store'), ['items' => [['product_id' => $pizzetta->id, 'quantity' => 1]], 'slot' => 'ricreazione']);
        $luca = User::create(['name' => 'Luca Bianchi', 'email' => 'l.bianchi@donboscosandona.it', 'role' => 'student']);
        $this->actingAs($luca)->postJson(route('orders.store'), ['items' => [['product_id' => $hotDog->id, 'quantity' => 3]], 'slot' => 'pranzo']);

        $bar = User::create(['name' => 'Luigina', 'email' => 'bar@donboscosandona.it', 'role' => 'bar']);

        // Alle 9 il bar lavora sulla ricreazione.
        $this->actingAs($bar)->getJson(route('bar.data'))
            ->assertJsonPath('service.slot', 'ricreazione')
            ->assertJsonPath('stats.orders', 1)
            ->assertJsonPath('service.slots.1.orders', 1);

        $this->actingAs($bar)->getJson(route('bar.data', ['fascia' => 'pranzo']))
            ->assertJsonPath('stats.orders', 1)
            ->assertJsonPath('orders.0.name', 'Luca Bianchi')
            ->assertJsonPath('hot.0.qty', 3);

        // "Pronti" vale solo per la fascia scelta.
        $this->actingAs($bar)->postJson(route('bar.prep', ['product' => $hotDog, 'fascia' => 'pranzo']))->assertJsonPath('stats.hotReady', 3);
        $this->assertNull(PrepStatus::where('slot', 'ricreazione')->first());

        // Dopo la ricreazione il pannello passa da solo alla pausa pranzo.
        $this->at('2026-12-14 11:45');
        $this->actingAs($bar)->getJson(route('bar.data'))->assertJsonPath('service.slot', 'pranzo');
    }
}
