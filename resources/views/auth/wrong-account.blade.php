<x-layout title="Account non della scuola">
    <main class="relative mx-auto flex min-h-dvh max-w-[520px] flex-col p-3.5 sm:justify-center sm:p-6">
        <div class="absolute right-4 top-4"><x-theme-toggle class="size-12!" /></div>

        <div class="flex flex-1 items-center justify-center py-16 sm:flex-none sm:pb-10">
            <div class="relative grid size-40 place-items-center sm:size-44">
                <span class="ring absolute inset-0 rounded-full bg-brand/20"></span>
                <span class="ring absolute inset-0 rounded-full bg-brand/15" style="animation-delay:1.2s"></span>
                <span class="reveal relative grid size-full place-items-center rounded-full bg-brand/15 text-brand" style="--i:0">
                    <x-icon name="lock" class="shake size-16" />
                </span>
            </div>
        </div>

        <section class="reveal rounded-[32px] border border-line bg-surface p-7 sm:p-9" style="--i:2">
            <h1 class="font-display text-[40px] uppercase leading-[1.02] sm:text-[46px]">Account non della scuola</h1>
            <p class="mt-3 text-[16px] text-muted">Hai provato ad accedere con:</p>

            <div class="mt-4 flex items-center gap-3 rounded-2xl border border-brand/20 bg-raised p-3.5">
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-surface text-[14px] font-semibold">
                    {{ mb_strtoupper(mb_substr($attempt['name'] ?: $attempt['email'], 0, 1)) }}
                </span>
                <span x-data="{ s: false }" x-init="setTimeout(() => s = true, 650)" class="min-w-0 truncate text-[16px] text-muted">
                    <span class="strike" :class="s && 'is-struck'">{{ $attempt['email'] }}</span>
                </span>
            </div>

            <p class="mt-5 text-[16px] leading-relaxed">
                Per prenotare serve l'account <span class="font-semibold text-brand">{{ '@'.$domain }}</span>, per esempio n.cognome{{ '@'.$domain }}.
            </p>

            <a href="{{ route('auth.google') }}" class="press mt-6 flex h-14 items-center justify-center rounded-full bg-brand font-wide text-[17px] font-bold text-ink hover:bg-brand-hover">
                Cambia account
            </a>
            <a href="{{ route('login') }}" class="mt-3 flex h-11 items-center justify-center text-[14px] text-muted hover:text-fg">Torna all'accesso</a>
            <p class="text-center text-[14px] text-muted">Non ricordi la password? Chiedi in segreteria.</p>
        </section>
    </main>
</x-layout>
