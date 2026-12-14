@props(['title' => null])
<!DOCTYPE html>
<html lang="it" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0b0b0c">
    <meta name="color-scheme" content="dark light">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Panini">
    <title>{{ $title ? "{$title} · " : '' }}Panini Don Bosco</title>

    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">

    <script>
        (() => {
            const saved = localStorage.getItem('theme');
            const dark = saved ? saved === 'dark' : true;
            document.documentElement.classList.toggle('dark', dark);
            if (!dark) document.querySelector('meta[name="theme-color"]').setAttribute('content', '#f2f0eb');
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=Archivo:wdth,wght@100..125,500..800&family=Inter:wght@400..700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body {{ $attributes->class('min-h-dvh bg-canvas font-sans text-fg antialiased selection:bg-brand selection:text-ink transition-colors') }}>
    {{ $slot }}

    {{-- Notifiche --}}
    <div x-data class="pointer-events-none fixed inset-x-0 top-3 z-[90] flex flex-col items-center gap-2 px-3 sm:top-auto sm:bottom-28 print:hidden" aria-live="polite">
        <template x-for="t in $store.toasts.items" :key="t.id">
            <div class="toast-in pointer-events-auto flex max-w-[92vw] items-center gap-3 rounded-full border border-line-strong bg-surface/90 py-2 pl-3 pr-2 text-[14px] shadow-[var(--shadow-float)] backdrop-blur-xl">
                <span class="grid size-6 shrink-0 place-items-center rounded-full"
                      :class="{ 'bg-lime text-ink': t.type === 'success', 'bg-danger text-white': t.type === 'error', 'bg-brand text-ink': t.type === 'info' }">
                    <svg x-show="t.type !== 'error'" class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    <span x-show="t.type === 'error'" class="text-[13px] font-bold">!</span>
                </span>
                <span class="pr-1 font-medium" x-text="t.message"></span>
                <button x-show="t.action" @click="$store.toasts.run(t)" class="press rounded-full bg-fg px-3 py-1.5 text-[13px] font-semibold text-canvas" x-text="t.action"></button>
                <button x-show="!t.action" @click="$store.toasts.remove(t.id)" class="grid size-7 place-items-center rounded-full text-muted hover:text-fg" aria-label="Chiudi">
                    <x-icon name="x" class="size-4" />
                </button>
            </div>
        </template>
    </div>

    @if (session('status') || (session('error') && ! request()->routeIs('login')))
        <div x-data x-init="$nextTick(() => toast(@js(session('status') ?? session('error')), { type: @js(session('error') ? 'error' : 'success') }))"></div>
    @endif
</body>
</html>
