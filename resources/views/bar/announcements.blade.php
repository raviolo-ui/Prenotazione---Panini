@php
    use App\Models\Announcement;

    $forms = $announcements->mapWithKeys(fn ($a) => [$a->id => [
        'id' => $a->id,
        'title' => $a->title,
        'body' => $a->body,
        'tone' => $a->tone,
        'starts_on' => $a->starts_on?->toDateString(),
        'ends_on' => $a->ends_on?->toDateString(),
        'is_active' => $a->is_active,
    ]]);
    $blank = ['id' => null, 'title' => '', 'body' => '', 'tone' => 'info', 'starts_on' => null, 'ends_on' => null, 'is_active' => true];

    // Dopo un errore di validazione riapre il modulo con i dati inseriti.
    $start = $errors->any()
        ? array_merge($blank, $forms[old('_id')] ?? [], collect(old())->only(['title', 'body', 'tone', 'starts_on', 'ends_on'])->all(), ['id' => old('_id') ? (int) old('_id') : null])
        : $blank;

    $toneIcons = ['info' => 'info', 'warning' => 'alert', 'promo' => 'sparkle'];
    $toneDots = ['info' => 'bg-cream', 'warning' => 'bg-brand', 'promo' => 'bg-lime'];
    $input = 'mt-1.5 w-full rounded-2xl border border-line bg-raised/60 px-4 py-3 text-[14.5px] placeholder:text-subtle focus:border-brand focus:outline-none';
    $lbl = 'text-[12px] font-semibold uppercase tracking-[.08em] text-muted';
@endphp

<x-layout title="Avvisi">
<div x-data="{
        forms: @js($forms),
        blank: @js($blank),
        f: @js($start),
        edit(id) { this.f = { ...this.forms[id] }; this.$nextTick(() => this.$refs.title.focus()); window.scrollTo({ top: 0, behavior: 'smooth' }) },
        reset() { this.f = { ...this.blank } },
        get preview() { return (s) => (s || '').replace(/\{nome\}/gi, 'Mario') },
     }"
     class="mx-auto max-w-[1240px] px-3.5 pb-24 pt-3.5 sm:px-6 sm:pt-5 lg:px-8">

    <x-bar-header active="announcements" />

    <div class="mt-6 sm:mt-8">
        <h1 class="reveal font-display text-[42px] uppercase leading-none sm:text-[56px]" style="--i:1">Avvisi</h1>
        <p class="reveal mt-2 max-w-2xl text-[15px] text-muted" style="--i:2">
            Compaiono in un pop-up ogni volta che uno studente apre il sito, dal computer o dal telefono. Scrivi <code class="rounded-md bg-raised px-1.5 py-0.5 text-fg">{nome}</code> per salutarlo per nome.
        </p>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-[minmax(0,420px)_1fr] lg:items-start">

        {{-- ============================== MODULO ============================== --}}
        <form method="POST" class="reveal rounded-[28px] border border-line bg-surface p-5 sm:p-6 lg:sticky lg:top-24" style="--i:3"
              :action="f.id ? @js(route('bar.announcements.update', ['announcement' => '__ID__'])).replace('__ID__', f.id) : @js(route('bar.announcements.store'))">
            @csrf
            <template x-if="f.id"><input type="hidden" name="_method" value="PUT"></template>
            <input type="hidden" name="_id" :value="f.id">
            <input type="hidden" name="is_active" :value="f.is_active ? 1 : 0">

            <div class="flex items-center justify-between">
                <h2 class="font-display text-[28px] uppercase leading-none" x-text="f.id ? 'Modifica avviso' : 'Nuovo avviso'"></h2>
                <button type="button" x-show="f.id" x-cloak @click="reset()" class="text-[13px] text-muted underline-offset-4 hover:text-fg hover:underline">Annulla</button>
            </div>

            @if ($errors->any())
                <div class="mt-4 rounded-2xl bg-danger/10 px-4 py-3 text-[13.5px] text-danger">
                    @foreach ($errors->all() as $error) <p>{{ $error }}</p> @endforeach
                </div>
            @endif

            <div class="mt-5 grid grid-cols-3 gap-1 rounded-full bg-raised p-1">
                @foreach (Announcement::TONES as $tone => $label)
                    <label class="cursor-pointer">
                        <input type="radio" name="tone" value="{{ $tone }}" x-model="f.tone" class="peer sr-only">
                        <span class="flex items-center justify-center gap-1.5 rounded-full py-2 text-[13.5px] font-medium text-muted transition-all peer-checked:bg-cream peer-checked:text-ink">
                            <span class="size-2 rounded-full {{ $toneDots[$tone] }}"></span>{{ $label }}
                        </span>
                    </label>
                @endforeach
            </div>

            <label class="mt-4 block"><span class="{{ $lbl }}">Titolo</span>
                <input x-ref="title" name="title" x-model="f.title" required maxlength="80" placeholder="Ciao {nome}, oggi niente pizzette!" class="{{ $input }}"></label>

            <label class="mt-4 block"><span class="{{ $lbl }}">Testo <span class="font-normal normal-case tracking-normal">· facoltativo</span></span>
                <textarea name="body" x-model="f.body" maxlength="400" rows="3" placeholder="Il forno è in manutenzione: tornano domani." class="{{ $input }} resize-none"></textarea></label>

            <div class="mt-4 grid grid-cols-2 gap-3">
                <label class="block"><span class="{{ $lbl }}">Dal</span>
                    <input type="date" name="starts_on" x-model="f.starts_on" class="{{ $input }}"></label>
                <label class="block"><span class="{{ $lbl }}">Al</span>
                    <input type="date" name="ends_on" x-model="f.ends_on" class="{{ $input }}"></label>
            </div>
            <p class="mt-2 text-[12.5px] text-subtle">Lascia vuote le date per mostrarlo da subito e senza scadenza.</p>

            {{-- anteprima --}}
            <div class="mt-5 rounded-[22px] border border-dashed border-line-strong p-4">
                <p class="{{ $lbl }}">Anteprima</p>
                <div class="mt-3 flex gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-2xl"
                          :class="{ 'bg-cream text-ink': f.tone === 'info', 'bg-brand text-ink': f.tone === 'warning', 'bg-lime text-ink': f.tone === 'promo' }">
                        <x-icon name="info" class="size-5" x-show="f.tone === 'info'" />
                        <x-icon name="alert" class="size-5" x-show="f.tone === 'warning'" x-cloak />
                        <x-icon name="sparkle" class="size-5" x-show="f.tone === 'promo'" x-cloak />
                    </span>
                    <div class="min-w-0">
                        <p class="font-wide text-[15px] font-bold leading-snug" x-text="preview(f.title) || 'Titolo dell’avviso'"></p>
                        <p class="mt-1 text-[13.5px] leading-snug text-muted" x-show="f.body" x-text="preview(f.body)"></p>
                    </div>
                </div>
            </div>

            <button class="press mt-5 flex w-full items-center justify-center gap-2 rounded-full bg-brand py-3.5 font-wide text-[15px] font-bold text-ink hover:bg-brand-hover">
                <x-icon name="megaphone" class="size-[18px]" />
                <span x-text="f.id ? 'Salva modifiche' : 'Pubblica avviso'"></span>
            </button>
        </form>

        {{-- ============================== ELENCO ============================== --}}
        <section>
            @forelse ($announcements as $a)
                <article class="reveal mb-3 flex gap-4 rounded-[24px] border border-line bg-surface p-4 transition-opacity sm:p-5 {{ $a->isCurrent() ? '' : 'opacity-60' }}"
                         style="--i:{{ min($loop->index + 4, 14) }}">
                    <span class="grid size-11 shrink-0 place-items-center rounded-2xl {{ ['info' => 'bg-cream', 'warning' => 'bg-brand', 'promo' => 'bg-lime'][$a->tone] ?? 'bg-cream' }} text-ink">
                        <x-icon :name="$toneIcons[$a->tone] ?? 'info'" class="size-5" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2 text-[12px] text-muted">
                            <span class="font-semibold uppercase tracking-[.08em]">{{ Announcement::TONES[$a->tone] ?? '' }}</span>
                            <span>·</span>
                            <span>{{ $a->periodLabel() }}</span>
                            @if (! $a->is_active)
                                <span class="rounded-full bg-raised px-2 py-0.5 font-medium">Nascosto</span>
                            @elseif (! $a->isCurrent())
                                <span class="rounded-full bg-raised px-2 py-0.5 font-medium">Fuori periodo</span>
                            @else
                                <span class="rounded-full bg-lime/15 px-2 py-0.5 font-medium text-lime">Visibile</span>
                            @endif
                        </div>
                        <h3 class="mt-1 font-wide text-[16px] font-bold leading-snug">{{ $a->title }}</h3>
                        @if ($a->body)
                            <p class="mt-1 text-[14px] leading-snug text-muted">{{ $a->body }}</p>
                        @endif
                    </div>
                    <div class="flex shrink-0 flex-col gap-1.5 sm:flex-row sm:items-start">
                        <button type="button" @click="edit({{ $a->id }})" class="press grid size-9 place-items-center rounded-full hover:bg-raised" aria-label="Modifica">
                            <x-icon name="edit" class="size-4" />
                        </button>
                        <form method="POST" action="{{ route('bar.announcements.toggle', $a) }}">
                            @csrf
                            <button class="press grid size-9 place-items-center rounded-full hover:bg-raised" aria-label="{{ $a->is_active ? 'Nascondi' : 'Mostra' }}">
                                <x-icon :name="$a->is_active ? 'eye' : 'eye-off'" class="size-4" />
                            </button>
                        </form>
                        <form method="POST" action="{{ route('bar.announcements.destroy', $a) }}" onsubmit="return confirm('Eliminare questo avviso?')">
                            @csrf @method('DELETE')
                            <button class="press grid size-9 place-items-center rounded-full text-danger hover:bg-danger/10" aria-label="Elimina">
                                <x-icon name="trash" class="size-4" />
                            </button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="reveal grid place-items-center rounded-[28px] border border-dashed border-line-strong p-12 text-center" style="--i:4">
                    <x-icon name="megaphone" class="size-8 text-subtle" />
                    <p class="mt-3 font-wide text-[16px] font-bold">Nessun avviso</p>
                    <p class="mt-1 text-[14px] text-muted">Scrivi il primo: per esempio un cambio d'orario o un prodotto nuovo.</p>
                </div>
            @endforelse
        </section>
    </div>
</div>
</x-layout>
