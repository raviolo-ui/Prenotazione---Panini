@php
    $config = [
        'data' => $data,
        'dataUrl' => route('bar.data'),
        'prepUrl' => route('bar.prep', ['product' => '__ID__']),
        'deliverUrl' => route('bar.deliver', ['order' => '__ID__']),
    ];
@endphp

<x-layout title="Pannello bar">
<div x-data="barBoard(@js($config))" class="mx-auto max-w-[1240px] px-3.5 pb-32 pt-3.5 sm:px-6 sm:pt-5 lg:px-8 lg:pb-16">
    <x-bar-header active="dashboard" print />

    {{-- Titolo --}}
    <div class="mt-5 flex flex-wrap items-end justify-between gap-4 sm:mt-7">
        <div>
            <span class="reveal inline-flex items-center gap-2 rounded-full bg-raised px-3 py-1.5 text-[12.5px] text-muted" style="--i:1">
                <span class="size-1.5 rounded-full" :class="slotInfo.open ? 'live-dot bg-lime text-lime' : 'bg-brand'"></span>
                <span class="sm:hidden" x-text="(slotInfo.open ? 'Aperte fino alle ' : 'Chiuse alle ') + slotInfo.cutoffLabel + ' · ritiro alle ' + slotInfo.pickupLabel"></span>
                <span class="hidden sm:inline" x-text="slotInfo.label + ': prenotazioni ' + (slotInfo.open ? 'aperte fino alle ' : 'chiuse alle ') + slotInfo.cutoffLabel + ' · ritiro alle ' + slotInfo.pickupLabel"></span>
            </span>
            <h1 class="reveal mt-3 font-display text-[40px] uppercase leading-none sm:text-[54px]" style="--i:2" x-text="d.service.dateLabel">{{ $data['service']['dateLabel'] }}</h1>
        </div>
        <button type="button" onclick="window.print()" class="reveal press hidden items-center gap-2.5 rounded-full bg-cream px-6 py-3.5 text-[14.5px] font-semibold text-ink hover:shadow-[var(--shadow-float)] lg:flex print:hidden" style="--i:3">
            <x-icon name="print" class="size-[18px]" /> Stampa riepilogo
        </button>
    </div>

    {{-- Fascia di ritiro --}}
    <div x-data="slider" x-effect="slot; $nextTick(() => move())" class="reveal relative mt-5 flex w-full rounded-full border border-line bg-surface p-1 sm:inline-flex sm:w-auto print:hidden" style="--i:3" role="tablist" aria-label="Fascia di ritiro">
        <span class="absolute inset-y-1 left-0 rounded-full bg-brand transition-all duration-500 ease-[cubic-bezier(.16,1,.3,1)]" :style="style"></span>
        <template x-for="s in d.service.slots" :key="s.key">
            <button type="button" role="tab" @click="setSlot(s.key)" :data-active="slot === s.key" :aria-selected="slot === s.key"
                    class="relative flex flex-1 items-center justify-center gap-2 rounded-full px-5 py-3 text-[14.5px] font-semibold whitespace-nowrap transition-colors duration-300 sm:flex-none sm:py-2.5"
                    :class="slot === s.key ? 'text-ink' : 'text-muted hover:text-fg'">
                <span x-text="s.label + ' · ' + s.pickupLabel"></span>
                <span class="rounded-full px-2 py-0.5 text-[12px] font-bold transition-colors" :class="slot === s.key ? 'bg-ink text-brand' : 'bg-raised text-fg'" x-text="s.todo" :title="s.todo + ' da consegnare'"></span>
            </button>
        </template>
    </div>
    <p class="mt-2 hidden text-[13px] text-muted print:block" x-text="slotInfo.label + ' · ritiro alle ' + slotInfo.pickupLabel"></p>

    {{-- Numeri --}}
    <section class="mt-5 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <div class="reveal order-2 rounded-[26px] border border-line bg-surface p-5 sm:p-6 lg:order-1" style="--i:3">
            <p class="text-[14px] text-muted">Prenotazioni</p>
            <p class="mt-1 font-display text-[48px] leading-none sm:text-[56px]" x-countup="stats.orders">0</p>
            <p class="mt-2 text-[13px] text-muted"><span x-text="stats.delivered"></span> <span class="hidden lg:inline">già</span> consegnate</p>
        </div>
        <div class="reveal order-1 rounded-[26px] bg-brand p-5 text-ink sm:p-6 lg:order-2" style="--i:4">
            <p class="text-[14px] font-semibold">Da scaldare</p>
            <p class="mt-1 font-display text-[48px] leading-none sm:text-[56px]">
                <span class="lg:hidden" x-countup="hotLeft">0</span><span class="hidden lg:inline" x-countup="stats.hotTotal">0</span>
            </p>
            <p class="mt-2 text-[13px] font-semibold">
                <span class="lg:hidden" x-text="`su ${stats.hotTotal} · ${stats.hotReady} pronti`"></span>
                <span class="hidden lg:inline" x-text="`${stats.hotReady} già pronti`"></span>
            </p>
        </div>
        <div class="reveal order-3 hidden rounded-[26px] border border-line bg-surface p-6 lg:block" style="--i:5">
            <p class="text-[14px] text-muted">Panini in tutto</p>
            <p class="mt-1 font-display text-[56px] leading-none" x-countup="stats.food">0</p>
            <p class="mt-2 text-[13px] text-muted" x-text="`+ ${stats.drinks} bibite dai menù`"></p>
        </div>
        <div class="reveal order-4 hidden rounded-[26px] border border-line bg-surface p-6 lg:block" style="--i:6">
            <p class="text-[14px] text-muted">Incasso previsto</p>
            <p class="mt-1 font-display text-[56px] leading-none" x-countup="stats.revenue" data-format="euro0">0 €</p>
            <p class="mt-2 text-[13px] text-muted">pagamento al ritiro</p>
        </div>
    </section>

    {{-- Avanzamento (telefono) --}}
    <div class="reveal mt-4 h-2.5 overflow-hidden rounded-full bg-raised lg:hidden" style="--i:5">
        <div class="h-full rounded-full bg-lime transition-[width] duration-700 ease-[cubic-bezier(.16,1,.3,1)]" :style="`width: ${progress}%`"></div>
    </div>

    <div class="mt-6 grid items-start gap-4 lg:grid-cols-[360px_1fr]">

        {{-- ============================ DA SCALDARE ============================ --}}
        <section :class="view === 'prep' ? '' : 'max-lg:hidden'" class="reveal rounded-[28px] lg:border lg:border-line lg:bg-surface lg:p-5 print:block! print:border" style="--i:6">
            <div class="mb-4 flex items-end justify-between">
                <h2 class="font-display text-[30px] uppercase leading-none">Da scaldare</h2>
                <span class="hidden text-[13px] text-muted lg:inline">per quantità</span>
            </div>

            <div class="space-y-2.5 lg:space-y-2">
                <template x-for="item in hot" :key="item.productId">
                    <div data-vt :style="`--vt: h-${item.productId}`"
                         class="flex items-center gap-4 rounded-[22px] border border-line bg-surface p-3 pl-5 transition-colors duration-300 lg:rounded-2xl lg:border-transparent lg:bg-raised/70 lg:py-2.5 lg:pl-4"
                         :class="item.ready && 'max-lg:bg-surface/60'">
                        <span class="w-11 font-display text-[40px] leading-none tabular-nums transition-colors duration-300 lg:w-9 lg:text-[30px]"
                              :class="item.ready ? 'text-subtle' : 'text-brand'" x-text="item.qty"></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[17px] font-semibold lg:text-[14.5px]">
                                <span class="strike" :class="item.ready && 'is-struck text-subtle'" x-text="item.label"></span>
                            </p>
                            <p x-show="item.inMenu" class="text-[13px] text-muted lg:text-[12px]"><span class="hidden lg:inline">di cui </span><span x-text="item.inMenu"></span> nel menù con bibita</p>
                        </div>
                        <button type="button" @click="togglePrep(item)" :disabled="busy['p' + item.productId]"
                                class="press flex h-14 min-w-[94px] items-center justify-center gap-1.5 rounded-full px-5 text-[16px] font-semibold lg:h-10 lg:min-w-[78px] lg:px-4 lg:text-[13.5px] print:hidden"
                                :class="item.ready ? 'bg-leaf text-ink hover:brightness-110' : 'bg-fg text-canvas lg:border lg:border-line-strong lg:bg-transparent lg:text-fg lg:hover:bg-fg lg:hover:text-canvas'">
                            <template x-if="item.ready">
                                <span class="flex items-center gap-1.5"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>Pronti</span>
                            </template>
                            <template x-if="!item.ready"><span>Fatto</span></template>
                        </button>
                    </div>
                </template>

                <p x-show="!hot.length" class="rounded-2xl border border-dashed border-line-strong p-8 text-center text-[14px] text-muted">Niente da scaldare per ora.</p>
            </div>

            <div x-show="d.cold.length" class="mt-4 rounded-[22px] border border-line bg-surface p-5 lg:mt-5 lg:rounded-none lg:border-0 lg:border-t lg:border-dashed lg:border-line-strong lg:bg-transparent lg:px-0 lg:pb-0">
                <h3 class="text-[12px] font-semibold uppercase tracking-[.1em] text-muted">Freddi e bibite</h3>
                <ul class="mt-3 space-y-2">
                    <template x-for="c in d.cold" :key="c.label">
                        <li class="flex justify-between text-[16px] lg:text-[14.5px]">
                            <span x-text="c.label"></span><span class="font-wide font-bold" x-text="c.qty"></span>
                        </li>
                    </template>
                </ul>
            </div>
        </section>

        {{-- ============================ PRENOTAZIONI ============================ --}}
        <section :class="view === 'orders' ? '' : 'max-lg:hidden'" class="reveal rounded-[28px] lg:border lg:border-line lg:bg-surface lg:p-5 print:block! print:border" style="--i:7">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <h2 class="font-display text-[34px] uppercase leading-none lg:text-[30px]">Prenotazioni</h2>
                <label class="relative block lg:w-[230px] print:hidden">
                    <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 size-[18px] -translate-y-1/2 text-muted" />
                    <input type="search" x-model="q" placeholder="Cerca nome o n° ordine"
                           class="h-14 w-full rounded-full border border-line bg-surface pl-11 pr-4 text-[15px] placeholder:text-subtle focus:border-brand focus:outline-none lg:h-11 lg:bg-canvas lg:text-[13.5px]">
                </label>
            </div>

            <div x-data="slider" x-effect="tab; $nextTick(() => move())" class="relative mt-4 flex w-full rounded-full border border-line bg-surface p-1 lg:inline-flex lg:w-auto lg:border-0 lg:bg-canvas print:hidden">
                <span class="absolute inset-y-1 left-0 rounded-full bg-cream transition-all duration-500 ease-[cubic-bezier(.16,1,.3,1)]" :style="style"></span>
                <template x-for="t in [['todo', 'Da consegnare', toDeliver.length], ['done', 'Consegnate', delivered.length], ['all', 'Tutte', d.orders.length]]" :key="t[0]">
                    <button type="button" @click="setTab(t[0])" :data-active="tab === t[0]"
                            class="relative flex-1 rounded-full px-4 py-2.5 text-[14px] font-medium whitespace-nowrap transition-colors duration-300 lg:flex-none lg:py-2 lg:text-[13.5px]"
                            :class="tab === t[0] ? 'text-ink font-semibold' : 'text-muted hover:text-fg'">
                        <span x-text="t[1]"></span><span class="lg:hidden" x-show="t[0] !== 'all'" x-text="' ' + t[2]"></span><span class="hidden lg:inline" x-text="' · ' + t[2]"></span>
                    </button>
                </template>
            </div>

            {{-- Tabella (desktop) --}}
            <div class="mt-4 hidden overflow-hidden rounded-2xl border border-line lg:block print:block">
                <table class="w-full text-left text-[14px]">
                    <thead class="bg-raised/60 text-[11px] uppercase tracking-[.1em] text-muted">
                        <tr>
                            <th class="w-16 px-5 py-3.5 font-semibold">N°</th>
                            <th class="py-3.5 pr-4 font-semibold">Studente</th>
                            <th class="py-3.5 pr-4 font-semibold">Ordine</th>
                            <th class="py-3.5 pr-4 text-right font-semibold">Totale</th>
                            <th class="py-3.5 pr-5 text-right font-semibold print:hidden">Ritiro</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="o in filtered" :key="o.id">
                            <tr data-vt :style="`--vt: o-${o.id}`" class="border-t border-line bg-surface transition-colors hover:bg-raised/40">
                                <td class="px-5 py-4 font-wide text-[16px] font-bold" x-text="o.number"></td>
                                <td class="py-4 pr-4">
                                    <p class="font-semibold" x-text="o.name"></p>
                                    <p class="text-[12px] text-muted" x-text="o.email"></p>
                                </td>
                                <td class="py-4 pr-4">
                                    <p x-text="o.summary"></p>
                                    <p x-show="o.note" class="mt-0.5 text-[12px] text-brand" x-text="`Nota: ${o.note}`"></p>
                                </td>
                                <td class="whitespace-nowrap py-4 pr-4 text-right font-wide font-bold" x-text="euro(o.total)"></td>
                                <td class="py-4 pr-5 text-right print:hidden">
                                    <button type="button" @click="deliver(o)" :disabled="busy['o' + o.id]"
                                            class="press group/btn inline-flex h-9 items-center gap-1.5 rounded-full px-4 text-[13px] font-semibold"
                                            :class="o.delivered ? 'bg-leaf/20 text-leaf dark:text-lime hover:bg-raised hover:text-fg' : 'bg-brand text-ink hover:bg-brand-hover'">
                                        <template x-if="!o.delivered"><span>Consegna</span></template>
                                        <template x-if="o.delivered">
                                            <span class="flex items-center gap-1.5">
                                                <span class="group-hover/btn:hidden">✓ <span x-text="o.deliveredAt"></span></span>
                                                <span class="hidden group-hover/btn:inline">Annulla</span>
                                            </span>
                                        </template>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
                <p x-show="!filtered.length" class="border-t border-line p-10 text-center text-[14px] text-muted"
                   x-text="q ? 'Nessuna prenotazione trovata.' : (tab === 'todo' ? 'Tutto consegnato. Ottimo lavoro!' : 'Nessuna prenotazione.')"></p>
            </div>

            {{-- Schede (telefono) --}}
            <div class="mt-4 space-y-3 lg:hidden print:hidden">
                <template x-for="o in filtered" :key="o.id">
                    <article data-vt :style="`--vt: m-${o.id}`" class="rounded-[26px] border border-line bg-surface p-4 sm:p-5">
                        <div class="flex items-center gap-3.5">
                            <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-raised font-wide text-[20px] font-bold" x-text="o.number"></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[17px] font-semibold" x-text="o.name"></p>
                                <p class="truncate text-[13px] text-muted" x-text="o.email"></p>
                            </div>
                            <span class="font-wide text-[19px] font-extrabold" x-text="euro(o.total)"></span>
                        </div>
                        <p class="mt-3 text-[15.5px] leading-snug" x-text="o.summary"></p>
                        <p x-show="o.note" class="mt-2 inline-block rounded-full bg-brand/15 px-3 py-1 text-[13px] font-semibold text-brand" x-text="`Nota: ${o.note}`"></p>
                        <button type="button" @click="deliver(o)" :disabled="busy['o' + o.id]"
                                class="press mt-3.5 flex h-14 w-full items-center justify-center gap-2 rounded-full font-wide text-[16px] font-bold"
                                :class="o.delivered ? 'bg-raised text-muted' : 'bg-brand text-ink hover:bg-brand-hover'">
                            <span x-text="o.delivered ? `Consegnato alle ${o.deliveredAt} · Annulla` : 'Consegna'"></span>
                        </button>
                    </article>
                </template>
                <p x-show="!filtered.length" class="rounded-[26px] border border-dashed border-line-strong p-10 text-center text-[14px] text-muted"
                   x-text="q ? 'Nessuna prenotazione trovata.' : (tab === 'todo' ? 'Tutto consegnato. Ottimo lavoro!' : 'Nessuna prenotazione.')"></p>
            </div>

            <p class="mt-4 hidden text-[13px] text-muted lg:block" x-text="`Mostrate ${filtered.length} di ${tab === 'todo' ? toDeliver.length : tab === 'done' ? delivered.length : d.orders.length} · ordinate per numero`"></p>
        </section>
    </div>

    {{-- Barra in basso (telefono) --}}
    <nav x-data="slider" x-effect="view; $nextTick(() => move())"
         class="fixed inset-x-3 bottom-[max(0.75rem,env(safe-area-inset-bottom))] z-30 flex rounded-full border border-line-strong bg-surface/85 p-1.5 shadow-[var(--shadow-float)] backdrop-blur-xl lg:hidden print:hidden">
        <span class="absolute inset-y-1.5 left-0 rounded-full bg-brand transition-all duration-500 ease-[cubic-bezier(.16,1,.3,1)]" :style="style"></span>
        <button type="button" @click="setView('prep')" :data-active="view === 'prep'"
                class="relative flex h-14 flex-1 items-center justify-center gap-2.5 rounded-full font-wide text-[15px] font-bold transition-colors duration-300"
                :class="view === 'prep' ? 'text-ink' : 'text-muted'">
            Da scaldare
            <span class="rounded-full px-2.5 py-0.5 text-[12px] transition-colors" :class="view === 'prep' ? 'bg-ink text-brand' : 'bg-raised text-fg'" x-text="hotLeft"></span>
        </button>
        <button type="button" @click="setView('orders')" :data-active="view === 'orders'"
                class="relative flex h-14 flex-1 items-center justify-center gap-2.5 rounded-full font-wide text-[15px] font-bold transition-colors duration-300"
                :class="view === 'orders' ? 'text-ink' : 'text-muted'">
            Prenotazioni
            <span class="rounded-full px-2.5 py-0.5 text-[12px] transition-colors" :class="view === 'orders' ? 'bg-ink text-brand' : 'bg-raised text-fg'" x-text="toDeliver.length"></span>
        </button>
    </nav>
</div>
</x-layout>
