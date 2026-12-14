<?php

namespace Tests\Feature;

use App\Models\Order;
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

    public function test_only_one_order_per_day(): void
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
}
