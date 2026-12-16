@php
    use App\Support\Service;

    $user = auth()->user();
    $shop = [
        'products' => $products->map->toMenuArray()->values(),
        'offer' => $offer?->toMenuArray(),
        'drinks' => $drinks->map(fn ($d) => ['id' => $d->id, 'name' => $d->name, 'image' => $d->imageUrl()])->values(),
        'slots' => $slots,
        'slot' => $slot,
        'ignoreCutoff' => $clock['ignoreCutoff'],
        'storeUrl' => $editing ? route('orders.update', $editing) : route('orders.store'),
        'method' => $editing ? 'PUT' : 'POST',
        'editing' => (bool) $editing,
        // In modifica il carrello parte dall'ordine salvato.
        'cart' => $editing ? $editing->items
            ->filter(fn ($i) => $i->product_id && $products->concat([$offer])->filter()->contains('id', $i->product_id))
            ->map(fn ($i) => ['id' => $i->product_id, 'drinkId' => $i->drink_product_id, 'qty' => $i->quantity])
            ->values() : null,
        'note' => $editing?->note,
        'storageKey' => 'panini-cart-'.$user->id.'-'.Service::today()->toDateString(),
        'max' => config('panini.max_quantity'),
    ];
    $filters = collect(['Tutto'])->merge($categories);
    $tones = [
        'lime' => 'bg-lime text-ink',
        'light' => 'bg-cream text-ink',
        'brand' => 'bg-brand text-ink',
    ];
@endphp

<x-layout title="Panini">
<div x-data="shop(@js($shop))" @service-closed.window="onClosed($event.detail)" @keydown.escape.window="sheet = false; drinkSheet = false"
     class="mx-auto max-w-[1240px] px-3.5 pb-36 pt-3.5 sm:px-6 sm:pt-5 lg:px-8">

    <x-student-header active="menu" cart />

    {{-- ============================== HERO ============================== --}}
    <section class="mt-3.5 grid gap-3.5 sm:mt-6 sm:gap-4 lg:grid-cols-[1.72fr_1fr]">
        <div class="reveal relative isolate flex min-h-[240px] flex-col overflow-hidden rounded-[28px] border border-line bg-surface p-6 sm:min-h-[340px] sm:p-9 lg:min-h-[430px] lg:p-11" style="--i:1">
            <div class="aurora -right-32 -top-40 -z-10 size-[420px] bg-brand/[.14]"></div>

            <div class="inline-flex w-fit items-center gap-2 rounded-full bg-raised px-3 py-1.5 text-[12.5px] text-muted">
                <span class="live-dot size-1.5 rounded-full bg-lime text-lime"></span>
                <span><span class="hidden sm:inline">{{ Service::dateLabel() }} · </span>Ritiro alle {{ collect($slots)->pluck('pickupLabel')->implode(' o alle ') }}</span>
            </div>

            <h1 class="mt-6 font-display text-[clamp(3.6rem,15vw,5.2rem)] uppercase leading-[.88] sm:mt-auto sm:text-[clamp(5rem,9vw,7.4rem)]">
                <span class="mask-line" style="--i:1"><span>Prenota.</span></span>
                <span class="mask-line text-brand" style="--i:2"><span>Ritira.</span></span>
                <span class="mask-line" style="--i:3"><span>Mangia.</span></span>
            </h1>

            <p class="reveal mt-7 hidden max-w-[440px] text-[15.5px] leading-relaxed text-muted sm:block md:max-w-[55%]" style="--i:6">
                Scegli dal listino del bar, metti nel carrello e conferma: al banco troverai tutto pronto a tuo nome.
            </p>

            {{-- vetrina: tre piatti che galleggiano (da tablet in su) --}}
            @php
                $showcase = $products->filter->imageUrl()
                    ->sortBy(fn ($p) => array_search($p->name, ['Campagnolo', 'Margherita', 'Hot Dog']) === false ? 99 : array_search($p->name, ['Campagnolo', 'Margherita', 'Hot Dog']))
                    ->take(3)->values();
                $plates = [
                    ['right-[5%] top-[7%] size-[clamp(130px,14vw,190px)]', '0s', 4],
                    ['right-[27%] top-[47%] size-[clamp(80px,7.5vw,104px)]', '-1.6s', 5],
                    ['right-[4%] bottom-[7%] size-[clamp(100px,10vw,140px)]', '-3.1s', 6],
                ];
            @endphp
            @foreach ($showcase as $i => $p)
                <div class="plate reveal pointer-events-none absolute -z-[5] hidden md:block {{ $plates[$i][0] }}" style="--i:{{ $plates[$i][2] }}; --fd: {{ $plates[$i][1] }}" aria-hidden="true">
                    <div class="plate-in size-full overflow-hidden rounded-full bg-[#eee5d5] shadow-[0_24px_60px_-18px_rgba(0,0,0,.75)] ring-1 ring-white/10">
                        <img src="{{ $p->imageUrl() }}" alt="" class="size-full scale-[1.18] object-cover">
                    </div>
                </div>
            @endforeach
        </div>

        <div class="grid gap-3.5 sm:grid-cols-2 sm:gap-4 lg:grid-cols-1 lg:grid-rows-[auto_1fr]">

            {{-- Conto alla rovescia --}}
            <div x-data="countdown(@js($clock))" class="reveal" style="--i:2">
                {{-- telefono: barra compatta --}}
                <div class="flex items-center gap-3 rounded-full bg-brand py-2 pl-4 pr-2 text-ink sm:hidden">
                    <x-icon name="clock" class="size-5" />
                    <p class="text-[15px] font-semibold">
                        <span x-text="shut ? 'Prenotazioni chiuse alle' : 'Entro le'">Entro le</span>
                        <span class="font-wide text-[17px] font-extrabold" x-text="current.cutoffLabel">{{ $clock['slots'][0]['cutoffLabel'] }}</span>
                        <span class="text-[13px] font-medium opacity-75" x-show="!shut" x-text="'· ' + current.label.toLowerCase()"></span>
                    </p>
                    <span class="ml-auto rounded-full bg-ink px-4 py-2 font-wide text-[13px] font-bold text-brand" :class="urgent && 'urgent'" x-text="label"></span>
                </div>

                {{-- tablet e desktop: scheda --}}
                <div class="hidden h-full flex-col rounded-[28px] bg-brand p-6 text-ink sm:flex lg:min-h-[190px]">
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-[14px] font-semibold">
                            <span x-text="shut ? 'Prenotazioni chiuse alle' : 'Prenotazioni chiudono alle'">Prenotazioni chiudono alle</span>
                            <span x-show="!shut" class="block text-[12.5px] font-medium opacity-75" x-text="'per la ' + current.label.toLowerCase() + ' delle ' + current.pickupLabel"></span>
                        </p>
                        <span class="rounded-full bg-ink px-3 py-1.5 font-wide text-[12px] font-bold text-brand" :class="urgent && 'urgent'" x-text="label"></span>
                    </div>
                    <p class="mt-2 font-display text-[64px] leading-none tracking-tight sm:text-[72px]" x-text="current.cutoffLabel">{{ $clock['slots'][0]['cutoffLabel'] }}</p>
                    <p x-show="next" x-cloak class="mt-1 text-[12.5px] font-medium opacity-75" x-text="next && ('Poi ' + next.label.toLowerCase() + ': entro le ' + next.cutoffLabel)"></p>
                    <div class="mt-auto flex gap-1.5 pt-5" aria-hidden="true">
                        <template x-for="i in segments" :key="i">
                            <span class="h-[7px] flex-1 rounded-full transition-colors duration-700" :class="i <= filled ? 'bg-ink' : 'bg-ink/20'"></span>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Offerta del giorno --}}
            @if ($offer)
                <article class="reveal group flex gap-4 rounded-[28px] bg-offer p-2.5 text-offer-fg sm:p-3" style="--i:3">
                    <div class="relative aspect-square w-[42%] max-w-[180px] shrink-0 overflow-hidden rounded-[20px] bg-offer-photo sm:aspect-[4/5]">
                        @if ($offer->imageUrl())
                            <img src="{{ $offer->imageUrl() }}" alt="" class="size-full bg-[#eee5d5] object-contain transition-transform duration-700 group-hover:scale-105">
                        @else
                            <div class="grid size-full place-items-center">
                                <span class="font-display text-[80px] uppercase leading-none text-offer-fg/[.08] transition-transform duration-700 group-hover:-rotate-6 group-hover:scale-110">M</span>
                            </div>
                        @endif
                    </div>
                    <div class="flex min-w-0 flex-1 flex-col py-1.5 pr-1.5">
                        <span class="w-fit rounded-full bg-ink px-2.5 py-1 text-[11.5px] font-semibold text-lime">Offerta del giorno</span>
                        <h2 class="mt-2.5 font-wide text-[19px] font-extrabold leading-[1.1] sm:text-[21px]">{{ $offer->name }}</h2>
                        <p class="mt-1.5 text-[13px] leading-snug text-offer-muted">{{ $offer->description }}</p>
                        <div class="mt-auto flex items-center justify-between pt-3">
                            <span class="font-wide text-[21px] font-extrabold">{{ $offer->price() }}</span>
                            <button type="button" @click="add({{ $offer->id }}, $event)" :aria-disabled="!anyAvailable"
                                    class="press relative grid size-12 place-items-center rounded-full bg-offer-btn text-offer-btn-fg hover:scale-105 aria-disabled:opacity-40 aria-disabled:hover:scale-100"
                                    aria-label="Aggiungi {{ $offer->name }}">
                                <x-icon name="plus" class="size-5" />
                                <span x-cloak x-show="qty({{ $offer->id }})" x-transition.scale
                                      class="absolute -right-1 -top-1 grid size-6 place-items-center rounded-full bg-brand font-wide text-[11px] font-bold text-ink"
                                      x-text="qty({{ $offer->id }})"></span>
                            </button>
                        </div>
                    </div>
                </article>
            @endif
        </div>
    </section>

    {{-- Ordini già fatti oggi --}}
    @if ($editing)
        <div class="reveal mt-3.5 flex items-center gap-4 rounded-[24px] border border-brand/35 bg-brand/[.08] p-4 sm:mt-4 sm:p-5" style="--i:4">
            <span class="grid size-11 shrink-0 place-items-center rounded-full bg-brand text-ink"><x-icon name="edit" class="size-5" /></span>
            <span class="min-w-0 flex-1">
                <span class="block font-wide text-[15px] font-bold">Stai modificando l'ordine n° {{ $editing->number }} · {{ $editing->slotLabel() }}</span>
                <span class="block text-[13px] text-muted">Cambia il carrello e salva entro le {{ Service::cutoffLabel($editing->slot) }}. Il numero resta lo stesso.</span>
            </span>
            <a href="{{ route('orders.index') }}" class="press shrink-0 rounded-full border border-line-strong px-4 py-2.5 text-[13.5px] font-medium hover:bg-raised">Lascia com'è</a>
        </div>
    @elseif ($todayOrders->isNotEmpty())
        <div class="mt-3.5 grid gap-3 sm:mt-4 {{ $todayOrders->count() > 1 ? 'md:grid-cols-2' : '' }}">
            @foreach ($todayOrders as $o)
                <a href="{{ route('orders.index') }}" class="reveal group flex items-center gap-4 rounded-[24px] border border-lime/30 bg-lime/[.08] p-4 sm:p-5" style="--i:{{ 4 + $loop->index }}">
                    <span class="grid size-11 shrink-0 place-items-center rounded-full bg-lime text-ink"><x-icon name="check" class="size-5" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-wide text-[15px] font-bold">{{ $o->slotLabel() }} · n° {{ $o->number }} confermato</span>
                        <span class="block truncate text-[13px] text-muted">{{ $o->summary() }} · {{ $o->total() }}</span>
                    </span>
                    <x-icon name="chevron-right" class="size-5 text-muted transition-transform group-hover:translate-x-1" />
                </a>
            @endforeach
        </div>
    @endif

    {{-- ============================== LISTINO ============================== --}}
    <section class="mt-6 sm:mt-10">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            {{-- filtri telefono/tablet --}}
            <div class="reveal no-scrollbar -mx-3.5 flex gap-2 overflow-x-auto px-3.5 sm:-mx-6 sm:px-6 lg:hidden" style="--i:4">
                @foreach ($filters as $cat)
                    <button type="button" @click="setFilter(@js($cat))"
                            class="press shrink-0 rounded-full border px-5 py-3 text-[15px] font-medium"
                            :class="filter === @js($cat) ? 'border-transparent bg-cream text-ink' : 'border-line bg-surface text-fg'">{{ $cat }}</button>
                @endforeach
            </div>

            <h2 class="reveal font-display text-[34px] uppercase leading-none sm:text-[42px]" style="--i:5">
                Il listino <span class="text-subtle">/ <span x-text="visibleCount">{{ $products->count() }}</span></span>
            </h2>

            {{-- filtri desktop con indicatore che scivola --}}
            <div x-data="slider" x-effect="filter; $nextTick(() => move())" class="reveal relative hidden rounded-full border border-line bg-surface p-1 lg:flex" style="--i:5">
                <span class="absolute inset-y-1 left-0 rounded-full bg-cream transition-all duration-500 ease-[cubic-bezier(.16,1,.3,1)]" :style="style"></span>
                @foreach ($filters as $cat)
                    <button type="button" @click="setFilter(@js($cat))" :data-active="filter === @js($cat)"
                            class="relative rounded-full px-4 py-2 text-[13.5px] font-medium transition-colors duration-300"
                            :class="filter === @js($cat) ? 'text-ink' : 'text-muted hover:text-fg'">{{ $cat }}</button>
                @endforeach
            </div>
        </div>

        <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-3.5 lg:grid-cols-4 min-[1180px]:grid-cols-5">
            @forelse ($products as $p)
                <article x-show="shows(@js($p->category))" data-vt style="--vt: p-{{ $p->id }}; --i: {{ min($loop->index + 5, 16) }}"
                         x-data="{ ex: false, info: false, t: null, poke() { this.ex = true; clearTimeout(this.t); this.t = setTimeout(() => this.ex = false, 2800) } }"
                         class="reveal group relative flex flex-col rounded-[24px] border bg-surface p-2 transition-[border-color,box-shadow,translate] duration-300 hover:-translate-y-1 hover:shadow-[var(--shadow-float)]"
                         :class="qty({{ $p->id }}) ? 'border-brand ring-1 ring-brand' : 'border-line'"
                         @click.outside="info = false">

                    <div class="photo-ph ing-host relative aspect-square overflow-hidden rounded-[18px] sm:aspect-[1/0.92]">
                        @if ($p->imageUrl())
                            <img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}" loading="lazy" class="size-full object-cover transition-transform duration-700 group-hover:scale-105">
                        @else
                            <div class="grid size-full place-items-center">
                                <span class="font-display text-[clamp(5rem,22vw,7rem)] uppercase leading-none text-fg/[.06] transition-transform duration-700 ease-[cubic-bezier(.16,1,.3,1)] group-hover:-rotate-6 group-hover:scale-110">{{ mb_substr($p->name, 0, 1) }}</span>
                            </div>
                        @endif

                        @if ($p->badge)
                            <span class="absolute left-2 top-2 rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $tones[$p->badge_tone] ?? $tones['light'] }}">
                                @if ($p->gift)
                                    <span class="sm:hidden">+ {{ ucfirst($p->gift) }}</span><span class="hidden sm:inline">{{ $p->badge }}</span>
                                @else
                                    {{ $p->badge }}
                                @endif
                            </span>
                        @endif

                        {{-- ingredienti: si aprono passando col mouse, o toccando "i" sul telefono --}}
                        @if ($ingredients = $p->ingredientList())
                            <div class="ing" :class="info && 'is-open'" @click="info = false">
                                <p class="ing-title" style="--d: 0">Ingredienti</p>
                                <ul class="mt-2 flex flex-wrap gap-1.5">
                                    @foreach ($ingredients as $ingredient)
                                        <li style="--d: {{ $loop->iteration }}">{{ $ingredient }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            <button type="button" @click.stop="info = !info" :aria-expanded="info"
                                    class="press absolute right-2 top-2 z-10 grid size-8 place-items-center rounded-full bg-ink/55 text-cream backdrop-blur-md [@media(hover:hover)]:hidden"
                                    aria-label="Ingredienti di {{ $p->name }}">
                                <x-icon name="info" class="size-4" x-show="!info" />
                                <x-icon name="x" class="size-4" x-cloak x-show="info" />
                            </button>
                        @endif
                    </div>

                    <div class="flex flex-1 flex-col px-2 pb-1.5 pt-3">
                        <p class="order-2 text-[12.5px] text-muted sm:order-1 sm:text-[11.5px]">{{ $p->category }}</p>
                        <h3 class="order-1 font-wide text-[15px] font-bold leading-tight sm:order-2 sm:mt-0.5 sm:text-[16px]">{{ $p->name }}</h3>
                        <p class="order-3 mt-1 hidden text-[12.5px] leading-snug text-muted sm:line-clamp-2">{{ $p->description }}</p>

                        <div class="relative order-4 mt-auto flex h-14 items-end justify-between gap-2 pt-3">
                            <span class="pb-2 font-wide text-[16px] font-bold sm:text-[16.5px]">{{ $p->price() }}</span>

                            {{-- pulsante + --}}
                            <button type="button" x-show="!qty({{ $p->id }})" @click="add({{ $p->id }}, $event)" :aria-disabled="!anyAvailable"
                                    class="press grid size-10 place-items-center rounded-full bg-brand text-ink hover:scale-110 hover:bg-brand-hover aria-disabled:bg-raised aria-disabled:text-subtle aria-disabled:hover:scale-100 aria-disabled:hover:bg-raised"
                                    aria-label="Aggiungi {{ $p->name }}">
                                <x-icon name="plus" class="size-5" />
                            </button>

                            {{-- stepper desktop/tablet --}}
                            <div x-cloak x-show="qty({{ $p->id }})"
                                 x-transition:enter="transition duration-300 ease-[cubic-bezier(.16,1,.3,1)]" x-transition:enter-start="opacity-0 scale-x-50"
                                 class="hidden origin-right items-center gap-1 rounded-full bg-raised p-0.5 sm:flex">
                                <button type="button" @click="remove({{ $p->id }})" class="press grid size-9 place-items-center rounded-full hover:bg-line-strong" aria-label="Togli uno">
                                    <x-icon name="minus" class="size-4" />
                                </button>
                                <span class="min-w-5 text-center font-wide text-[14px] font-bold tabular-nums" x-text="qty({{ $p->id }})"></span>
                                <button type="button" @click="add({{ $p->id }}, $event)" class="press grid size-9 place-items-center rounded-full bg-brand text-ink hover:bg-brand-hover" aria-label="Aggiungi uno">
                                    <x-icon name="plus" class="size-4" />
                                </button>
                            </div>

                            {{-- telefono: "1×" che si apre in stepper --}}
                            <button type="button" x-cloak x-show="qty({{ $p->id }}) && !ex" @click="poke()"
                                    x-transition:enter="transition duration-300 ease-[cubic-bezier(.34,1.56,.64,1)]" x-transition:enter-start="opacity-0 scale-50"
                                    class="press grid size-10 place-items-center rounded-full bg-raised font-wide text-[13px] font-bold sm:hidden">
                                <span x-text="qty({{ $p->id }}) + '×'"></span>
                            </button>
                            <div x-cloak x-show="qty({{ $p->id }}) && ex"
                                 x-transition:enter="transition duration-300 ease-[cubic-bezier(.16,1,.3,1)]" x-transition:enter-start="opacity-0 scale-x-75"
                                 x-transition:leave="transition duration-200" x-transition:leave-end="opacity-0 scale-x-75"
                                 class="absolute inset-x-0 bottom-0 flex origin-right items-center justify-between rounded-full bg-raised p-0.5 sm:hidden!">
                                <button type="button" @click="remove({{ $p->id }}); poke()" class="press grid size-9 place-items-center rounded-full" aria-label="Togli uno">
                                    <x-icon name="minus" class="size-4" />
                                </button>
                                <span class="font-wide text-[14px] font-bold tabular-nums" x-text="qty({{ $p->id }})"></span>
                                <button type="button" @click="add({{ $p->id }}, $event); poke()" class="press grid size-9 place-items-center rounded-full bg-brand text-ink" aria-label="Aggiungi uno">
                                    <x-icon name="plus" class="size-4" />
                                </button>
                            </div>
                        </div>
                    </div>
                </article>
            @empty
                <p class="col-span-full rounded-[24px] border border-dashed border-line-strong p-10 text-center text-muted">Il listino di oggi non è ancora disponibile.</p>
            @endforelse
        </div>
    </section>

    {{-- ============================== BARRA CARRELLO ============================== --}}
    <div x-cloak x-show="count > 0"
         x-transition:enter="transition duration-500 ease-[cubic-bezier(.16,1,.3,1)]" x-transition:enter-start="translate-y-[140%] opacity-0"
         x-transition:leave="transition duration-300 ease-in" x-transition:leave-end="translate-y-[140%] opacity-0"
         class="pointer-events-none fixed inset-x-0 bottom-0 z-30 px-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] sm:pb-6">
        <div data-cart-target class="pointer-events-auto mx-auto flex max-w-[700px] items-center gap-3 rounded-[28px] border border-line-strong bg-surface/85 p-2 pl-5 shadow-[var(--shadow-float)] backdrop-blur-xl sm:rounded-full">
            <button type="button" @click="sheet = true" class="min-w-0 flex-1 py-1 text-left">
                <span class="block truncate text-[12.5px] text-muted">
                    <span data-cart-count class="inline-block" x-text="count === 1 ? '1 prodotto' : count + ' prodotti'"></span><span class="hidden sm:inline" x-text="' · ' + current.label.toLowerCase() + ', ritiro alle ' + current.pickupLabel"></span>
                </span>
                <span class="block truncate font-wide text-[22px] font-extrabold leading-tight sm:hidden" x-text="euro(total)"></span>
                <span class="hidden truncate text-[14px] font-medium sm:block" x-text="summary"></span>
            </button>
            <div x-show="slots.length > 1 && !editing" class="hidden shrink-0 items-center rounded-full bg-raised p-1 sm:flex" role="group" aria-label="Fascia di ritiro">
                <template x-for="s in slots" :key="s.key">
                    <button type="button" @click="pickSlot(s.key)" :aria-pressed="slot === s.key" :title="s.label + ' · ' + slotNote(s)"
                            class="rounded-full px-3 py-1.5 text-[12.5px] font-semibold whitespace-nowrap transition-colors duration-300"
                            :class="slot === s.key ? 'bg-cream text-ink' : (available(s) ? 'text-muted hover:text-fg' : 'text-subtle line-through')"
                            x-text="'Ore ' + s.pickupLabel"></button>
                </template>
            </div>
            <span class="hidden font-wide text-[20px] font-extrabold sm:block" x-text="euro(total)"></span>
            <button type="button" @click="sheet = true" class="press h-14 shrink-0 rounded-full bg-brand px-6 font-wide text-[16px] font-bold text-ink hover:bg-brand-hover sm:hidden">
                Vai al carrello
            </button>
            <button type="button" @click="submit()" :disabled="submitting || !canOrder"
                    class="press hidden h-[52px] shrink-0 items-center gap-2 rounded-full bg-brand px-7 font-wide text-[15px] font-bold text-ink hover:bg-brand-hover disabled:opacity-60 sm:flex">
                <svg x-show="submitting" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                <span x-text="submitting ? 'Invio…' : submitLabel">Conferma ordine</span>
            </button>
        </div>
    </div>

    {{-- ============================== CARRELLO (pannello) ============================== --}}
    <div x-cloak x-show="sheet" class="fixed inset-0 z-50" role="dialog" aria-modal="true" aria-label="Carrello">
        <div x-show="sheet" x-transition.opacity.duration.300ms @click="sheet = false" class="absolute inset-0 bg-black/55 backdrop-blur-sm"></div>

        <div x-show="sheet"
             x-transition:enter="transition duration-500 ease-[cubic-bezier(.16,1,.3,1)]" x-transition:enter-start="translate-y-full sm:translate-y-0 sm:translate-x-[110%]"
             x-transition:leave="transition duration-300 ease-[cubic-bezier(.7,0,.84,0)]" x-transition:leave-end="translate-y-full sm:translate-y-0 sm:translate-x-[110%]"
             class="absolute inset-x-0 bottom-0 flex max-h-[90dvh] flex-col rounded-t-[32px] border border-line bg-surface sm:inset-y-3 sm:left-auto sm:right-3 sm:max-h-none sm:w-[440px] sm:rounded-[32px]">

            <div class="mx-auto mt-2.5 h-1.5 w-12 rounded-full bg-line-strong sm:hidden"></div>

            <div class="flex items-center justify-between px-6 pb-2 pt-4 sm:pt-6">
                <h2 class="font-display text-[34px] uppercase leading-none">Il tuo carrello</h2>
                <button type="button" @click="sheet = false" class="press grid size-10 place-items-center rounded-full border border-line-strong hover:bg-raised" aria-label="Chiudi">
                    <x-icon name="x" class="size-[18px]" />
                </button>
            </div>
            <p class="px-6 text-[13.5px] text-muted">Ritiro al banco a nome di <span class="text-fg">{{ $user->name }}</span></p>

            {{-- Fascia di ritiro --}}
            <div class="mt-4 px-4">
                <p class="px-2 text-[12px] font-semibold uppercase tracking-[.1em] text-muted">Quando lo ritiri?</p>
                <div class="mt-2 grid grid-cols-2 gap-2" role="radiogroup" aria-label="Fascia di ritiro">
                    <template x-for="s in slots" :key="s.key">
                        <button type="button" role="radio" @click="pickSlot(s.key)" :aria-checked="slot === s.key" :aria-disabled="!available(s)"
                                class="press relative rounded-[20px] border-2 p-3 pl-3.5 text-left transition-[border-color,background-color,opacity] duration-300"
                                :class="slot === s.key ? 'border-brand bg-brand/10' : (available(s) ? 'border-line hover:border-line-strong' : 'border-line opacity-45')">
                            <span class="flex items-center justify-between gap-2">
                                <span class="truncate text-[13px] font-semibold" x-text="s.label"></span>
                                <span class="grid size-[18px] shrink-0 place-items-center rounded-full border-2 transition-colors duration-300" :class="slot === s.key ? 'border-brand' : 'border-line-strong'">
                                    <span class="size-2 rounded-full bg-brand transition-transform duration-300" :class="slot === s.key ? 'scale-100' : 'scale-0'"></span>
                                </span>
                            </span>
                            <span class="mt-0.5 block font-wide text-[21px] font-extrabold leading-tight" x-text="'Ore ' + s.pickupLabel"></span>
                            <span class="block truncate text-[12px] text-muted" x-text="slotNote(s)"></span>
                        </button>
                    </template>
                </div>
            </div>

            <div class="mt-4 flex-1 overflow-y-auto px-4">
                <template x-if="!cart.length">
                    <div class="grid place-items-center px-6 py-16 text-center">
                        <span class="grid size-16 place-items-center rounded-full bg-raised text-muted"><x-icon name="bag" class="size-7" /></span>
                        <p class="mt-4 font-wide text-[16px] font-bold">Il carrello è vuoto</p>
                        <p class="mt-1 text-[14px] text-muted">Aggiungi qualcosa dal listino.</p>
                    </div>
                </template>

                <ul class="space-y-2">
                    <template x-for="line in cart" :key="line.id + '-' + (line.drinkId || 0)">
                        <li
                            class="toast-in flex items-center gap-3 rounded-[20px] bg-raised/70 p-2.5">
                            <span class="photo-ph grid size-14 shrink-0 place-items-center overflow-hidden rounded-2xl">
                                <template x-if="find(line.id)?.image"><img :src="find(line.id).image" alt="" class="size-full object-cover"></template>
                                <template x-if="!find(line.id)?.image"><span class="font-display text-[28px] uppercase text-fg/15" x-text="find(line.id)?.name.charAt(0)"></span></template>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-wide text-[14.5px] font-bold" x-text="find(line.id)?.label"></p>
                                <p class="text-[12.5px] text-muted">
                                    <template x-if="line.drinkId"><span x-text="'con ' + drinkName(line.drinkId) + ' · '"></span></template>
                                    <span x-text="euro(find(line.id)?.price * line.qty)"></span>
                                </p>
                            </div>
                            <div class="flex items-center gap-1 rounded-full bg-surface p-0.5">
                                <button type="button" @click="dec(line)" class="press grid size-8 place-items-center rounded-full hover:bg-raised" aria-label="Togli uno">
                                    <x-icon name="minus" class="size-4" />
                                </button>
                                <span class="min-w-5 text-center font-wide text-[13.5px] font-bold tabular-nums" x-text="line.qty"></span>
                                <button type="button" @click="inc(line)" class="press grid size-8 place-items-center rounded-full bg-brand text-ink" aria-label="Aggiungi uno">
                                    <x-icon name="plus" class="size-4" />
                                </button>
                            </div>
                        </li>
                    </template>
                </ul>

                <label x-show="cart.length" class="mt-4 block px-1 pb-4">
                    <span class="text-[12px] font-semibold uppercase tracking-[.1em] text-muted">Nota per il bar</span>
                    <textarea x-model="note" rows="2" maxlength="200" placeholder="Es. ben calda, tagliata a metà…"
                              class="mt-2 w-full resize-none rounded-2xl border border-line bg-raised/60 px-4 py-3 text-[14.5px] placeholder:text-subtle focus:border-brand focus:outline-none focus:ring-0"></textarea>
                </label>
            </div>

            <div class="border-t border-line p-4 pb-[max(1rem,env(safe-area-inset-bottom))] sm:p-6">
                <p x-show="error" x-text="error" class="mb-3 rounded-2xl bg-danger/10 px-4 py-2.5 text-[13.5px] text-danger"></p>
                <div class="mb-4 flex items-end justify-between px-1">
                    <div>
                        <p class="text-[13px] text-muted">Totale · pagamento al ritiro</p>
                        <p class="font-wide text-[28px] font-extrabold leading-tight" x-text="euro(total)"></p>
                    </div>
                    <button type="button" x-show="cart.length" @click="clear()" class="text-[13px] text-muted underline-offset-4 hover:text-fg hover:underline">Svuota</button>
                </div>
                <button type="button" @click="submit()" :disabled="!cart.length || submitting || !canOrder"
                        class="press flex h-14 w-full items-center justify-center gap-2 rounded-full bg-brand font-wide text-[17px] font-bold text-ink hover:bg-brand-hover disabled:opacity-50">
                    <svg x-show="submitting" class="size-5 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                    <span x-text="!canOrder ? blockedLabel : (submitting ? 'Invio in corso…' : submitLabel)">Conferma ordine</span>
                </button>
            </div>
        </div>
    </div>

    {{-- ============================== AVVISI DEL BAR ============================== --}}
    @if ($notices->isNotEmpty())
        <div x-data="notices(@js($notices), @js('panini-notices-'.$user->id))" x-cloak x-show="open"
             @keydown.escape.window="open && close()" @keydown.arrow-right.window="open && go(index + 1)" @keydown.arrow-left.window="open && go(index - 1)"
             class="fixed inset-0 z-[70] grid items-end p-0 sm:place-items-center sm:p-6" role="dialog" aria-modal="true" aria-labelledby="notice-title">
            <div x-show="open" x-transition.opacity.duration.400ms @click="close()" class="absolute inset-0 bg-black/60 backdrop-blur-md"></div>

            <div x-show="open"
                 x-transition:enter="transition duration-700 ease-[cubic-bezier(.34,1.56,.64,1)]" x-transition:enter-start="translate-y-full opacity-60 sm:translate-y-10 sm:scale-90 sm:opacity-0"
                 x-transition:leave="transition duration-300 ease-[cubic-bezier(.4,0,1,1)]" x-transition:leave-end="translate-y-full sm:translate-y-4 sm:scale-95 sm:opacity-0"
                 class="relative w-full overflow-hidden rounded-t-[32px] border border-line bg-surface shadow-[var(--shadow-float)] sm:max-w-[440px] sm:rounded-[32px]">

                {{-- bagliore colorato in alto, cambia col tipo di avviso --}}
                <div class="pointer-events-none absolute -top-24 left-1/2 h-48 w-[120%] -translate-x-1/2 rounded-full blur-3xl transition-colors duration-700"
                     :class="{ 'bg-cream/15': current.tone === 'info', 'bg-brand/30': current.tone === 'warning', 'bg-lime/25': current.tone === 'promo' }"></div>

                <div class="relative px-6 pb-[max(1.5rem,env(safe-area-inset-bottom))] pt-6 sm:px-7 sm:pb-7">
                    <div class="flex items-center justify-between">
                        <p class="text-[13px] text-muted">
                            Avvisi dal bar
                            <span x-show="items.length > 1" x-text="'· ' + (index + 1) + ' di ' + items.length"></span>
                        </p>
                        <button type="button" @click="close()" class="press grid size-9 place-items-center rounded-full border border-line-strong hover:bg-raised" aria-label="Chiudi">
                            <x-icon name="x" class="size-4" />
                        </button>
                    </div>

                    <div x-ref="swap" class="is-anim mt-5">
                        <div class="relative size-14">
                            <span class="nt-halo absolute inset-0 rounded-[20px]"
                                  :class="{ 'bg-cream/40': current.tone === 'info', 'bg-brand/50': current.tone === 'warning', 'bg-lime/50': current.tone === 'promo' }"></span>
                            <span class="nt-icon relative grid size-14 place-items-center rounded-[20px] text-ink transition-colors duration-500"
                                  :class="{ 'bg-cream': current.tone === 'info', 'bg-brand': current.tone === 'warning', 'bg-lime': current.tone === 'promo' }">
                                <x-icon name="info" class="size-6" x-show="current.tone === 'info'" />
                                <x-icon name="alert" class="size-6" x-show="current.tone === 'warning'" />
                                <x-icon name="sparkle" class="size-6" x-show="current.tone === 'promo'" />
                            </span>
                        </div>

                        <p class="nt-in mt-5 text-[12px] font-semibold uppercase tracking-[.14em]" style="--n: 0"
                           :class="{ 'text-muted': current.tone === 'info', 'text-brand': current.tone === 'warning', 'text-lime': current.tone === 'promo' }"
                           x-text="current.toneLabel"></p>
                        <h2 id="notice-title" class="nt-in mt-1.5 font-wide text-[22px] font-extrabold leading-tight sm:text-[24px]" style="--n: 1" x-text="current.title"></h2>
                        <p class="nt-in mt-2 whitespace-pre-line text-[15px] leading-relaxed text-muted" style="--n: 2" x-show="current.body" x-text="current.body"></p>
                    </div>

                    <div class="mt-7 flex items-center gap-3">
                        <div class="flex flex-1 items-center gap-1.5" x-show="items.length > 1">
                            <template x-for="(n, i) in items" :key="n.key">
                                <button type="button" @click="go(i)" :aria-label="'Avviso ' + (i + 1)"
                                        class="h-2 rounded-full transition-all duration-500 ease-[cubic-bezier(.16,1,.3,1)]"
                                        :class="i === index ? 'w-7 bg-fg' : 'w-2 bg-line-strong hover:bg-muted'"></button>
                            </template>
                        </div>
                        <button type="button" @click="next()"
                                class="press ml-auto flex items-center gap-2 rounded-full bg-brand px-6 py-3.5 font-wide text-[15px] font-bold text-ink hover:bg-brand-hover"
                                :class="items.length > 1 ? '' : 'w-full justify-center'">
                            <span x-text="index < items.length - 1 ? 'Avanti' : 'Ho capito'"></span>
                            <x-icon name="chevron-right" class="size-4" x-show="index < items.length - 1" />
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ============================== SCELTA BIBITA ============================== --}}
    <div x-cloak x-show="drinkSheet" class="fixed inset-0 z-[60] grid items-end sm:place-items-center" role="dialog" aria-modal="true" aria-label="Scegli la bibita">
        <div x-show="drinkSheet" x-transition.opacity.duration.300ms @click="drinkSheet = false" class="absolute inset-0 bg-black/55 backdrop-blur-sm"></div>
        <div x-show="drinkSheet"
             x-transition:enter="transition duration-500 ease-[cubic-bezier(.16,1,.3,1)]" x-transition:enter-start="translate-y-full sm:translate-y-6 sm:opacity-0 sm:scale-95"
             x-transition:leave="transition duration-200" x-transition:leave-end="translate-y-full sm:translate-y-0 sm:opacity-0 sm:scale-95"
             class="relative w-full rounded-t-[32px] border border-line bg-surface p-6 pb-[max(1.5rem,env(safe-area-inset-bottom))] sm:max-w-md sm:rounded-[32px]">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-[13px] text-muted" x-text="drinkFor?.name"></p>
                    <h2 class="font-display text-[34px] uppercase leading-none">Scegli la bibita</h2>
                </div>
                <button type="button" @click="drinkSheet = false" class="press grid size-10 shrink-0 place-items-center rounded-full border border-line-strong hover:bg-raised" aria-label="Chiudi">
                    <x-icon name="x" class="size-[18px]" />
                </button>
            </div>
            <div class="mt-5 grid grid-cols-2 gap-2">
                <template x-for="(drink, i) in drinks" :key="drink.id">
                    <button type="button" @click="chooseDrink(drink)" :style="`--i:${i}`"
                            class="press reveal flex items-center gap-3 rounded-2xl border border-line bg-raised/60 p-2 pr-3 text-left text-[15px] font-semibold hover:border-brand hover:bg-brand/10">
                        <span class="photo-ph grid size-12 shrink-0 place-items-center overflow-hidden rounded-xl">
                            <template x-if="drink.image"><img :src="drink.image" alt="" class="size-full object-cover"></template>
                        </span>
                        <span x-text="drink.name"></span>
                    </button>
                </template>
            </div>
            <p class="mt-4 text-[13px] text-muted">La bibita è compresa nel prezzo del menù.</p>
        </div>
    </div>
</div>
</x-layout>
