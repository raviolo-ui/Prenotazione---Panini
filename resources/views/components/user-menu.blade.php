{{-- Avatar con menu a tendina (link + esci) --}}
@props(['links' => []])
@php($user = auth()->user())
<div x-data="{ open: false }" class="relative" @keydown.escape.window="open = false" @click.outside="open = false">
    <button type="button" @click="open = !open" class="press flex items-center gap-2.5 rounded-full p-0.5 pr-0.5 text-left lg:pr-3 hover:bg-raised" :aria-expanded="open">
        @if ($user->avatar_url)
            <img src="{{ $user->avatar_url }}" alt="" class="size-9 rounded-full object-cover" referrerpolicy="no-referrer">
        @else
            <span class="grid size-9 place-items-center rounded-full bg-raised text-[12px] font-semibold">{{ $user->initials() }}</span>
        @endif
        <span class="hidden min-w-0 leading-tight lg:block">
            <span class="flex items-center gap-1.5 text-[13px] font-semibold">
                {{ $user->isBar() ? $user->firstName() : $user->name }}
                @if ($user->isBar())
                    <span class="rounded-full bg-lime px-2 py-0.5 text-[10.5px] font-semibold text-ink">Bar</span>
                @endif
            </span>
            @unless ($user->isBar())
                <span class="block max-w-[200px] truncate text-[11.5px] text-muted">{{ $user->email }}</span>
            @endunless
        </span>
    </button>

    <div x-cloak x-show="open"
         x-transition:enter="transition duration-300 ease-[cubic-bezier(.16,1,.3,1)]" x-transition:enter-start="opacity-0 -translate-y-2 scale-95"
         x-transition:leave="transition duration-150" x-transition:leave-end="opacity-0 scale-95"
         class="absolute right-0 top-[calc(100%+10px)] z-40 w-64 origin-top-right rounded-3xl border border-line bg-surface p-2 shadow-[var(--shadow-float)]">
        <div class="px-3 pb-2 pt-2">
            <p class="truncate text-[14px] font-semibold">{{ $user->name }}</p>
            <p class="truncate text-[12px] text-muted">{{ $user->email }}</p>
        </div>
        @foreach ($links as $link)
            <a href="{{ $link['href'] }}" class="flex items-center gap-3 rounded-2xl px-3 py-2.5 text-[14px] hover:bg-raised {{ ($link['active'] ?? false) ? 'text-brand' : '' }}">
                <x-icon :name="$link['icon']" class="size-[18px] text-muted" /> {{ $link['label'] }}
            </a>
        @endforeach
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="flex w-full items-center gap-3 rounded-2xl px-3 py-2.5 text-left text-[14px] hover:bg-raised">
                <x-icon name="logout" class="size-[18px] text-muted" /> Esci
            </button>
        </form>
    </div>
</div>
