{{-- Barra in alto lato studente. Con "cart" il pulsante Carrello apre il carrello del listino. --}}
@props(['active' => 'menu', 'cart' => false])
<header class="reveal sticky top-2 z-30 sm:top-3 print:hidden" style="--i:0">
    <div class="flex items-center gap-2 rounded-full border border-line bg-surface/80 p-1.5 pl-1.5 backdrop-blur-xl sm:gap-3 sm:p-2">
        <a href="{{ route('menu') }}" class="flex min-w-0 items-center gap-2.5 pr-1">
            <x-logo />
            <span class="truncate font-wide text-[15px] font-bold whitespace-nowrap">Don Bosco <span class="font-medium text-muted max-[440px]:hidden">San Donà</span></span>
        </a>

        <nav x-data="slider" class="relative ml-1 hidden rounded-full bg-raised p-1 md:flex">
            <span class="absolute inset-y-1 left-0 rounded-full bg-cream shadow-sm transition-all duration-500 ease-[cubic-bezier(.16,1,.3,1)]" :style="style"></span>
            <a href="{{ route('menu') }}" data-active="{{ $active === 'menu' ? 'true' : 'false' }}"
               class="relative rounded-full px-4 py-2 text-[13.5px] font-medium transition-colors {{ $active === 'menu' ? 'text-ink' : 'text-muted hover:text-fg' }}">Panini</a>
            <a href="{{ route('orders.index') }}" data-active="{{ $active === 'orders' ? 'true' : 'false' }}"
               class="relative rounded-full px-4 py-2 text-[13.5px] font-medium transition-colors {{ $active === 'orders' ? 'text-ink' : 'text-muted hover:text-fg' }}">I miei ordini</a>
        </nav>

        <div class="ml-auto flex shrink-0 items-center gap-1.5 sm:gap-2">
            <x-user-menu :links="[
                ['href' => route('menu'), 'label' => 'Panini', 'icon' => 'grid', 'active' => $active === 'menu'],
                ['href' => route('orders.index'), 'label' => 'I miei ordini', 'icon' => 'receipt', 'active' => $active === 'orders'],
            ]" />
            <x-theme-toggle />

            @if ($cart)
                <button type="button" @click="sheet = true" data-cart-target
                        class="press hidden items-center gap-3 rounded-full bg-brand py-1.5 pl-5 pr-1.5 font-wide text-[14px] font-bold text-ink hover:bg-brand-hover md:flex">
                    Carrello
                    <span data-cart-count class="grid size-8 place-items-center rounded-full bg-ink text-[13px] text-cream" x-text="count">0</span>
                </button>

                {{-- telefono: borsa con il numero di prodotti --}}
                <button type="button" @click="sheet = true" data-cart-target
                        class="press relative grid size-10 place-items-center rounded-full bg-brand text-ink hover:bg-brand-hover md:hidden"
                        aria-label="Apri il carrello">
                    <x-icon name="bag" class="size-5" />
                    <span data-cart-count x-cloak x-show="count > 0" x-text="count"
                          class="absolute -right-1 -top-1 grid h-5 min-w-5 place-items-center rounded-full bg-ink px-1 font-wide text-[11px] font-bold text-cream ring-2 ring-surface"></span>
                </button>
            @else
                <a href="{{ route('menu') }}" class="press hidden items-center gap-2 rounded-full bg-brand px-5 py-2.5 font-wide text-[14px] font-bold text-ink hover:bg-brand-hover md:flex">
                    Ordina <x-icon name="chevron-right" class="size-4" />
                </a>
            @endif
        </div>
    </div>
</header>
