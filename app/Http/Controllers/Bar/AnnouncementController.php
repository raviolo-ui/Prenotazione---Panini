<?php

namespace App\Http\Controllers\Bar;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        return view('bar.announcements', [
            'announcements' => Announcement::query()->orderByDesc('is_active')->latest()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $announcement = Announcement::create($this->validated($request));

        return back()->with('status', "Avviso «{$announcement->title}» pubblicato.");
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $announcement->update($this->validated($request));

        return back()->with('status', "Avviso «{$announcement->title}» aggiornato.");
    }

    public function toggle(Announcement $announcement): RedirectResponse
    {
        $announcement->update(['is_active' => ! $announcement->is_active]);

        return back()->with('status', $announcement->is_active ? 'Avviso di nuovo visibile.' : 'Avviso nascosto.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return back()->with('status', 'Avviso eliminato.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:80'],
            'body' => ['nullable', 'string', 'max:400'],
            'tone' => ['required', Rule::in(array_keys(Announcement::TONES))],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
        ], [
            'ends_on.after_or_equal' => 'La data di fine deve venire dopo quella di inizio.',
        ]);
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
