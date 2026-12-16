@props(['active' => 'dashboard', 'print' => false])
@php($user = auth()->user())
<header class="reveal sticky top-2 z-30 sm:top-3 print:hidden" style="--i:0">
    <div class="flex items-center gap-2 rounded-full border border-line bg-surface/80 p-1.5 backdrop-blur-xl sm:gap-3 sm:p-2">
        <a href="{{ route('bar.dashboard') }}" class="flex items-center gap-2.5 pr-1">
            <x-logo />
            <span class="leading-tight">
                <span class="block font-wide text-[15px] font-bold">Pannello bar</span>
                <span class="block text-[12px] text-muted lg:hidden">{{ $user->firstName() }}</span>
            </span>
        </a>

        <nav x-data="slider" class="relative ml-2 hidden rounded-full bg-raised p-1 lg:flex">
            <span class="absolute inset-y-1 left-0 rounded-full bg-cream shadow-sm transition-all duration-500 ease-[cubic-bezier(.16,1,.3,1)]" :style="style"></span>
            @foreach ([['bar.dashboard', 'dashboard', 'Ordini di oggi'], ['bar.products', 'products', 'Listino'], ['bar.history', 'history', 'Storico'], ['bar.announcements', 'announcements', 'Avvisi']] as [$route, $key, $label])
                <a href="{{ route($route) }}" data-active="{{ $active === $key ? 'true' : 'false' }}"
                   class="relative rounded-full px-4 py-2 text-[13.5px] font-medium transition-colors {{ $active === $key ? 'text-ink' : 'text-muted hover:text-fg' }}">{{ $label }}</a>
            @endforeach
        </nav>

        <div class="ml-auto flex items-center gap-1.5 sm:gap-2">
            <div class="hidden lg:block">
                <x-user-menu />
            </div>
            <x-theme-toggle />
            @if ($print)
                <button type="button" onclick="window.print()" class="press grid size-10 place-items-center rounded-full border border-line-strong hover:bg-raised lg:hidden" aria-label="Stampa riepilogo">
                    <x-icon name="print" class="size-[18px]" />
                </button>
            @endif
            <div class="lg:hidden">
                <x-user-menu :links="[
                    ['href' => route('bar.dashboard'), 'label' => 'Ordini di oggi', 'icon' => 'receipt', 'active' => $active === 'dashboard'],
                    ['href' => route('bar.products'), 'label' => 'Listino', 'icon' => 'grid', 'active' => $active === 'products'],
                    ['href' => route('bar.history'), 'label' => 'Storico', 'icon' => 'history', 'active' => $active === 'history'],
                    ['href' => route('bar.announcements'), 'label' => 'Avvisi', 'icon' => 'megaphone', 'active' => $active === 'announcements'],
                ]" />
            </div>
            <form method="POST" action="{{ route('logout') }}" class="hidden lg:block">
                @csrf
                <button class="press rounded-full border border-line-strong px-5 py-2.5 text-[13.5px] font-medium hover:bg-raised">Esci</button>
            </form>
        </div>
    </div>
</header>
