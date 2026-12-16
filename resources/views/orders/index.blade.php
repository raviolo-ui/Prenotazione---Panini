@php
    use App\Support\Service;
@endphp

<x-layout title="I miei ordini">
<div class="mx-auto max-w-[1240px] px-3.5 pb-24 pt-3.5 sm:px-6 sm:pt-5 lg:px-8">
    <x-student-header active="orders" />

    <div class="mx-auto mt-6 max-w-[760px] sm:mt-10">

        @php
            $highlight = $today->firstWhere('id', $justOrdered ?? $justUpdated);
            $pickups = collect(Service::slotKeys())->map(fn ($k) => Service::pickupLabel($k))->implode(' o alle ');
        @endphp

        @if ($highlight)
            <div class="reveal mb-6 flex items-center gap-4" style="--i:1">
                <span class="relative grid size-16 shrink-0 place-items-center">
                    <span class="ring absolute inset-0 rounded-full bg-lime/30"></span>
                    <span class="relative grid size-16 place-items-center rounded-full bg-lime text-ink">
                        <svg class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path class="draw" d="M20 6 9 17l-5-5"/></svg>
                    </span>
                </span>
                <div>
                    <h1 class="font-display text-[38px] uppercase leading-none sm:text-[48px]">{{ $justUpdated ? 'Ordine modificato' : 'Ordine confermato' }}</h1>
                    <p class="mt-1 text-[15px] text-muted">Ti aspettiamo al banco {{ $highlight->pickupPhrase() }}.</p>
                </div>
            </div>
        @else
            <h1 class="reveal font-display text-[42px] uppercase leading-none sm:text-[56px]" style="--i:1">I miei ordini</h1>
            <p class="reveal mt-2 text-[15px] text-muted" style="--i:2">{{ Service::dateLabel() }} · ritiro alle {{ $pickups }}</p>
        @endif

        {{-- Ordini di oggi: uno scontrino per fascia --}}
        @if ($today->isNotEmpty())
            @foreach ($today as $o)
            <article class="reveal relative mt-6 overflow-hidden rounded-[32px] border border-line bg-surface {{ $highlight?->is($o) ? 'ring-2 ring-lime/60' : '' }}" style="--i:{{ 3 + $loop->index }}">
                <div class="grid sm:grid-cols-[220px_1fr]">
                    <div class="relative flex flex-col justify-between gap-6 p-6 sm:p-8 {{ $o->isDelivered() ? 'bg-raised' : 'bg-brand text-ink' }}">
                        <div>
                            <p class="text-[13px] font-semibold opacity-80">Numero ordine</p>
                            <p class="font-display text-[96px] leading-[.9] sm:text-[120px]">{{ $o->number }}</p>
                        </div>
                        <p class="text-[13px] font-medium leading-snug opacity-80">Dillo al banco insieme al tuo nome.</p>

                        {{-- dentellatura dello scontrino --}}
                        <span class="absolute -bottom-3 left-0 right-0 flex justify-around sm:-right-3 sm:bottom-0 sm:left-auto sm:top-0 sm:flex-col" aria-hidden="true">
                            @for ($i = 0; $i < 9; $i++)
                                <span class="size-6 rounded-full bg-surface"></span>
                            @endfor
                        </span>
                    </div>

                    <div class="p-6 pt-8 sm:p-8">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            @if ($o->isDelivered())
                                <span class="inline-flex items-center gap-2 rounded-full bg-lime/15 px-3 py-1.5 text-[13px] font-semibold text-leaf dark:text-lime">
                                    <x-icon name="check" class="size-4" /> {{ $o->slotLabel() }} · consegnato alle {{ $o->delivered_at->format('H:i') }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-2 rounded-full bg-brand/15 px-3 py-1.5 text-[13px] font-semibold text-brand">
                                    <span class="live-dot size-1.5 rounded-full bg-brand text-brand"></span> {{ $o->slotLabel() }} · ritiro alle {{ $o->pickupLabel() }}
                                </span>
                            @endif
                            <span class="text-[13px] text-muted">Oggi · a nome di {{ auth()->user()->name }}</span>
                        </div>

                        <ul class="mt-6 divide-y divide-line">
                            @foreach ($o->items as $item)
                                <li class="reveal flex items-baseline justify-between gap-4 py-3" style="--i:{{ $loop->index + 5 }}">
                                    <span class="text-[15px]">
                                        <span class="font-wide font-bold">{{ $item->quantity }}×</span>
                                        {{ $item->name }}
                                        @if ($item->drink_name)
                                            <span class="text-muted">· {{ $item->drink_name }}</span>
                                        @endif
                                    </span>
                                    <span class="whitespace-nowrap text-[14px] text-muted">{{ $item->subtotal() }}</span>
                                </li>
                            @endforeach
                        </ul>

                        @if ($o->note)
                            <p class="mt-3 inline-flex items-center gap-2 rounded-full bg-brand/10 px-3 py-1.5 text-[13px] text-brand">
                                <x-icon name="note" class="size-4" /> {{ $o->note }}
                            </p>
                        @endif

                        <div class="mt-6 flex flex-wrap items-end justify-between gap-4 border-t border-dashed border-line-strong pt-5">
                            <div>
                                <p class="text-[13px] text-muted">Totale · pagamento al ritiro</p>
                                <p class="font-wide text-[30px] font-extrabold leading-tight">{{ $o->total() }}</p>
                            </div>

                            @if ($o->isEditable())
                                <form method="POST" action="{{ route('orders.destroy', $o) }}" x-data="{ sure: false }" class="flex items-center gap-2">
                                    @csrf @method('DELETE')
                                    <div x-show="!sure" class="flex items-center gap-2">
                                        <button type="button" @click="sure = true" class="press rounded-full px-3 py-2.5 text-[13.5px] font-medium text-muted hover:text-danger">
                                            Annulla
                                        </button>
                                        <a href="{{ route('orders.edit', $o) }}" class="press inline-flex items-center gap-2 rounded-full bg-brand px-5 py-2.5 text-[13.5px] font-semibold text-ink hover:bg-brand-hover">
                                            <x-icon name="edit" class="size-4" /> Modifica ordine
                                        </a>
                                    </div>
                                    <div x-cloak x-show="sure" x-transition:enter="transition duration-300" x-transition:enter-start="opacity-0 translate-x-3" class="flex items-center gap-2">
                                        <span class="text-[13.5px] text-muted">Annullare l'ordine?</span>
                                        <button type="button" @click="sure = false" class="press rounded-full px-3 py-2.5 text-[13.5px] text-muted hover:text-fg">No</button>
                                        <button class="press rounded-full bg-danger px-4 py-2.5 text-[13.5px] font-semibold text-white">Sì, annulla</button>
                                    </div>
                                </form>
                            @endif
                        </div>

                        @if ($o->isEditable())
                            <p class="mt-4 flex items-center gap-2 text-[12.5px] text-muted">
                                <x-icon name="clock" class="size-3.5" /> Puoi modificarlo o annullarlo fino alle {{ Service::cutoffLabel($o->slot) }}.
                            </p>
                        @elseif (! $o->isDelivered())
                            <p class="mt-4 text-[12.5px] text-muted">Dalle {{ Service::cutoffLabel($o->slot) }} l'ordine non si può più cambiare.</p>
                        @endif
                    </div>
                </div>
            </article>
            @endforeach

            {{-- Si può ancora prenotare per un'altra fascia --}}
            @foreach ($freeSlots as $free)
                <a href="{{ route('menu', ['fascia' => $free['key']]) }}" class="reveal press group mt-4 flex items-center gap-4 rounded-[26px] border border-dashed border-line-strong p-4 hover:border-brand/60 hover:bg-brand/[.05] sm:p-5" style="--i:{{ 4 + $today->count() }}">
                    <span class="grid size-11 shrink-0 place-items-center rounded-full bg-raised text-brand transition-colors group-hover:bg-brand group-hover:text-ink"><x-icon name="plus" class="size-5" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-wide text-[15px] font-bold">Ordina anche {{ Service::forPhrase($free['key']) }}</span>
                        <span class="block text-[13px] text-muted">Ritiro alle {{ $free['pickupLabel'] }} · prenota entro le {{ $free['cutoffLabel'] }}</span>
                    </span>
                    <x-icon name="chevron-right" class="size-5 text-muted transition-transform group-hover:translate-x-1" />
                </a>
            @endforeach
        @else
            <div class="reveal mt-6 flex flex-col items-center rounded-[32px] border border-dashed border-line-strong px-6 py-14 text-center" style="--i:3">
                <span class="float grid size-16 place-items-center rounded-full bg-raised text-muted"><x-icon name="receipt" class="size-7" /></span>
                <p class="mt-5 font-wide text-[18px] font-bold">Nessun ordine per oggi</p>
                <p class="mt-1 max-w-md text-[14.5px] text-muted">
                    @foreach (Service::slotKeys() as $k)
                        Entro le {{ Service::cutoffLabel($k) }} per ritirare {{ Service::pickupPhrase($k) }}{{ $loop->last ? '.' : ';' }}
                    @endforeach
                </p>
                <a href="{{ route('menu') }}" class="press mt-6 inline-flex items-center gap-2 rounded-full bg-brand px-6 py-3.5 font-wide text-[15px] font-bold text-ink hover:bg-brand-hover">
                    Vai al listino <x-icon name="chevron-right" class="size-4" />
                </a>
            </div>
        @endif

        {{-- Storico personale --}}
        @if ($past->isNotEmpty())
            <h2 class="reveal mt-12 font-display text-[28px] uppercase leading-none" style="--i:6">Ordini precedenti</h2>
            <ul class="mt-4 space-y-2">
                @foreach ($past as $order)
                    <li class="reveal flex items-center gap-4 rounded-[22px] border border-line bg-surface p-4" style="--i:{{ min($loop->index + 7, 16) }}">
                        <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-raised font-wide text-[15px] font-bold">{{ $order->number }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-[13px] text-muted">{{ Service::dateLabel($order->service_date->toImmutable()) }} · {{ $order->slotLabel() }}</p>
                            <p class="truncate text-[14.5px]">{{ $order->summary() }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-wide text-[15px] font-bold">{{ $order->total() }}</p>
                            <p class="text-[12px] {{ $order->isDelivered() ? 'text-leaf dark:text-lime' : 'text-muted' }}">{{ $order->isDelivered() ? 'Ritirato' : 'Non ritirato' }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
</x-layout>
