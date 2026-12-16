@php
    use App\Support\Money;
    use App\Support\Service;
@endphp

<x-layout title="Storico">
<div class="mx-auto max-w-[1240px] px-3.5 pb-24 pt-3.5 sm:px-6 sm:pt-5 lg:px-8">
    <x-bar-header active="history" />

    <h1 class="reveal mt-6 font-display text-[42px] uppercase leading-none sm:mt-8 sm:text-[56px]" style="--i:1">Storico</h1>
    <p class="reveal mt-2 text-[15px] text-muted" style="--i:2">Le giornate delle ultime settimane: prenotazioni, prodotti e incasso.</p>

    @if ($days->isEmpty())
        <p class="reveal mt-8 rounded-[28px] border border-dashed border-line-strong p-12 text-center text-muted" style="--i:3">Ancora nessuna prenotazione registrata.</p>
    @else
        @php($totals = ['orders' => $days->sum('orders'), 'items' => $days->sum('items'), 'revenue' => $days->sum('revenue')])
        <section class="mt-6 grid grid-cols-3 gap-3 sm:gap-4">
            @foreach ([['Prenotazioni', $totals['orders'], null], ['Prodotti', $totals['items'], null], ['Incasso', $totals['revenue'], 'euro0']] as [$label, $value, $format])
                <div class="reveal rounded-[24px] border border-line bg-surface p-4 sm:p-6" style="--i:{{ $loop->index + 3 }}">
                    <p class="text-[13px] text-muted sm:text-[14px]">{{ $label }}</p>
                    <p x-data class="mt-1 font-display text-[32px] leading-none sm:text-[52px]" x-countup="{{ $value }}" @if ($format) data-format="{{ $format }}" @endif>0</p>
                </div>
            @endforeach
        </section>

        <ul class="mt-6 space-y-2.5">
            @foreach ($days as $day)
                <li x-data="{ open: false }" class="reveal overflow-hidden rounded-[24px] border border-line bg-surface" style="--i:{{ min($loop->index + 6, 18) }}">
                    <button type="button" @click="open = !open" class="flex w-full items-center gap-4 p-4 text-left sm:p-5" :aria-expanded="open">
                        <div class="w-[120px] shrink-0 sm:w-[190px]">
                            <p class="font-wide text-[15px] font-bold">{{ Service::dateLabel($day['date']) }}</p>
                            <p class="text-[12.5px] text-muted">{{ $day['orders'] }} prenotazioni · {{ $day['items'] }} prodotti</p>
                        </div>
                        <div class="hidden h-2.5 flex-1 overflow-hidden rounded-full bg-raised sm:block">
                            <div class="grow-x h-full rounded-full bg-brand" style="width: {{ round($day['revenue'] / $maxRevenue * 100) }}%; --i:{{ $loop->index }}"></div>
                        </div>
                        <p class="ml-auto font-wide text-[17px] font-extrabold sm:ml-0 sm:w-[90px] sm:text-right">{{ Money::format($day['revenue'], false) }}</p>
                        <x-icon name="chevron-down" class="size-5 shrink-0 text-muted transition-transform duration-300" ::class="open && 'rotate-180'" />
                    </button>
                    <div class="grid transition-[grid-template-rows] duration-500 ease-[cubic-bezier(.16,1,.3,1)]" :class="open ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'">
                        <div class="overflow-hidden">
                            <div class="border-t border-line px-4 py-4 sm:px-5">
                                <p class="text-[12px] font-semibold uppercase tracking-[.1em] text-muted">I più ordinati</p>
                                <ul class="mt-2 grid gap-x-6 gap-y-1.5 sm:grid-cols-2">
                                    @foreach ($day['top'] as $top)
                                        <li class="flex justify-between text-[14px]"><span>{{ $top['name'] }}</span><span class="font-wide font-bold">{{ $top['qty'] }}</span></li>
                                    @endforeach
                                </ul>
                                <p class="mt-3 text-[12.5px] text-muted">{{ $day['delivered'] }} di {{ $day['orders'] }} ritirate</p>
                            </div>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
</x-layout>
