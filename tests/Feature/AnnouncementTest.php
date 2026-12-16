<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnnouncementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductSeeder::class);
        Carbon::setTestNow(Carbon::parse('2026-12-14 09:00', 'Europe/Rome'));
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-14 09:00', 'Europe/Rome'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function student(): User
    {
        return User::create(['name' => 'Mario Rossi', 'email' => 'm.rossi@donboscosandona.it', 'role' => 'student']);
    }

    private function bar(): User
    {
        return User::create(['name' => 'Luigina', 'email' => 'bar@donboscosandona.it', 'role' => 'bar']);
    }

    public function test_students_see_current_announcements_with_their_name(): void
    {
        Announcement::create(['title' => 'Ciao {nome}, oggi niente pizzette', 'tone' => 'warning']);
        Announcement::create(['title' => 'Avviso scaduto', 'tone' => 'info', 'ends_on' => '2026-12-13']);
        Announcement::create(['title' => 'Avviso futuro', 'tone' => 'info', 'starts_on' => '2026-12-15']);
        Announcement::create(['title' => 'Avviso nascosto', 'tone' => 'info', 'is_active' => false]);

        $this->actingAs($this->student())->get(route('menu'))
            ->assertOk()
            ->assertSee('Ciao Mario, oggi niente pizzette')
            ->assertDontSee('Avviso scaduto')
            ->assertDontSee('Avviso futuro')
            ->assertDontSee('Avviso nascosto');
    }

    public function test_menu_has_no_popup_without_announcements(): void
    {
        $this->actingAs($this->student())->get(route('menu'))
            ->assertOk()
            ->assertDontSee('Avvisi dal bar');
    }

    public function test_bar_can_publish_edit_hide_and_delete(): void
    {
        $bar = $this->bar();

        $this->actingAs($bar)->post(route('bar.announcements.store'), [
            'title' => 'Nuove bibite', 'body' => 'Arriva il tè al limone', 'tone' => 'promo',
        ])->assertRedirect();
        $a = Announcement::sole();
        $this->assertTrue($a->is_active);

        $this->actingAs($bar)->put(route('bar.announcements.update', $a), [
            'title' => 'Nuove bibite!', 'tone' => 'promo', 'ends_on' => '2026-12-20',
        ])->assertRedirect();
        $this->assertSame('Nuove bibite!', $a->fresh()->title);

        $this->actingAs($bar)->post(route('bar.announcements.toggle', $a))->assertRedirect();
        $this->assertFalse($a->fresh()->is_active);

        $this->actingAs($bar)->delete(route('bar.announcements.destroy', $a))->assertRedirect();
        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_end_date_must_follow_start_date(): void
    {
        $this->actingAs($this->bar())->post(route('bar.announcements.store'), [
            'title' => 'Date sbagliate', 'tone' => 'info', 'starts_on' => '2026-12-20', 'ends_on' => '2026-12-10',
        ])->assertSessionHasErrors('ends_on');
    }

    public function test_students_cannot_manage_announcements(): void
    {
        $this->actingAs($this->student())->get(route('bar.announcements'))->assertForbidden();
    }

    public function test_bar_page_renders(): void
    {
        Announcement::create(['title' => 'Prova', 'tone' => 'info']);

        $this->actingAs($this->bar())->get(route('bar.announcements'))->assertOk()->assertSee('Prova');
    }
}
