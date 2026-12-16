<x-layout title="Accedi">
    <main class="mx-auto flex min-h-dvh max-w-[1240px] flex-col gap-3.5 p-3.5 sm:p-6 lg:grid lg:grid-cols-[1.12fr_.88fr] lg:gap-4 lg:p-8 lg:py-[max(2rem,calc((100dvh-820px)/2))]">

        {{-- Pannello arancione --}}
        <section class="reveal relative flex min-h-[clamp(300px,44dvh,400px)] flex-col overflow-hidden rounded-[32px] bg-brand p-6 text-ink sm:min-h-[56dvh] sm:p-10 lg:min-h-[760px] lg:p-11" style="--i:0">
            <div class="aurora -right-24 -top-24 size-80 bg-[#ffb36b]/70"></div>
            <div class="aurora -bottom-32 left-10 size-96 bg-[#ff5a00]/40" style="animation-delay:-6s"></div>

            <div class="relative flex items-center gap-3.5">
                <x-logo tone="ink" size="size-12 text-[20px]" />
                <p class="font-wide text-[17px] font-bold leading-tight sm:text-[18px]">Servizi Don Bosco <br class="lg:hidden">San Donà</p>
                <div class="ml-auto lg:hidden"><x-theme-toggle tone="ink" class="size-12!" /></div>
            </div>

            {{-- Bollino che gira --}}
            <div class="absolute right-10 top-28 hidden lg:block">
                <div class="float relative size-36">
                    <svg viewBox="0 0 200 200" class="spin-slow absolute inset-0 size-full" aria-hidden="true">
                        <defs><path id="circle" d="M100,100 m-78,0 a78,78 0 1,1 156,0 a78,78 0 1,1 -156,0"/></defs>
                        <text class="fill-ink font-wide text-[19px] font-bold uppercase" style="letter-spacing:.32em"><textPath href="#circle" textLength="486" lengthAdjust="spacing">Senza coda · Senza coda · Senza coda ·</textPath></text>
                    </svg>
                    <div class="absolute inset-[34%] grid place-items-center rounded-full bg-ink text-brand">
                        <x-icon name="clock" class="size-7" />
                    </div>
                </div>
            </div>

            <h1 class="relative mt-auto pt-6 font-display text-[clamp(3.6rem,17vw,8.2rem)] sm:pt-0 sm:text-[clamp(4.2rem,19.5vw,8.2rem)] uppercase leading-[.86] lg:mt-auto lg:text-[clamp(6rem,9.6vw,8.6rem)]">
                <span class="mask-line" style="--i:1"><span>Prenota.</span></span>
                <span class="mask-line" style="--i:2"><span>Ritira.</span></span>
                <span class="mask-line" style="--i:3"><span>Mangia.</span></span>
            </h1>

            <p class="reveal relative mt-10 hidden max-w-md text-[17px] leading-relaxed lg:block lg:mt-24" style="--i:6">
                Il bar della scuola, senza coda: ordina il tuo panino e ritiralo alla ricreazione delle {{ \App\Support\Service::pickupLabel('ricreazione') }} o alla pausa pranzo delle {{ \App\Support\Service::pickupLabel('pranzo') }}.
            </p>
        </section>

        {{-- Accesso --}}
        <section class="reveal relative flex flex-col justify-center rounded-[32px] border border-line bg-surface p-7 sm:p-10 lg:p-11" style="--i:2">
            <div class="absolute right-5 top-5 hidden lg:block"><x-theme-toggle /></div>

            <div class="lg:max-w-[420px]">
                <h2 class="font-display text-[44px] uppercase leading-none sm:text-[56px]">Accedi</h2>
                <p class="mt-3 text-[15.5px] leading-relaxed text-muted">
                    Entra con l'account Google della scuola<span class="hidden sm:inline"> per prenotare i panini</span>.
                </p>

                @if (session('error'))
                    <div class="reveal mt-6 rounded-2xl border border-danger/30 bg-danger/10 px-4 py-3 text-[14px] text-danger">{{ session('error') }}</div>
                @endif

                <a href="{{ route('auth.google') }}"
                   class="press group relative mt-7 flex h-14 items-center justify-center gap-3 overflow-hidden rounded-full bg-cream text-[16px] font-semibold text-ink hover:shadow-[0_12px_40px_-12px_rgb(255_122_26/.6)] sm:h-[58px]">
                    <span class="absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/70 to-transparent transition-transform duration-700 group-hover:translate-x-full"></span>
                    <x-icon name="cap" class="relative size-5" />
                    <span class="relative">Accedi con Google</span>
                </a>

                <div class="mt-5 flex gap-3.5 rounded-2xl bg-raised p-4 sm:p-5">
                    <span class="hidden size-9 shrink-0 place-items-center rounded-full bg-surface text-leaf dark:text-lime sm:grid">
                        <x-icon name="mail" class="size-4" />
                    </span>
                    <div class="text-[14px] leading-relaxed text-muted">
                        <p class="font-semibold text-fg">Solo account <span class="text-brand">{{ '@'.$domain }}</span></p>
                        <p class="mt-1">Usa l'indirizzo che ti ha dato la scuola, per esempio <span class="font-semibold text-fg">n.cognome{{ '@'.$domain }}</span>. Gli account Gmail personali non sono accettati.</p>
                    </div>
                </div>

                <p class="mt-6 text-[13px] text-muted">Problemi ad accedere? Chiedi in segreteria.</p>

                @if ($devLogin)
                    <div class="mt-8 rounded-2xl border border-dashed border-line-strong p-4">
                        <p class="text-[12px] font-semibold uppercase tracking-[.12em] text-muted">Modalità sviluppo</p>
                        <p class="mt-1 text-[13px] text-muted">
                            Entra senza Google per provare l'app.
                            @unless ($googleReady) Google non è ancora configurato nel file .env. @endunless
                        </p>
                        <div class="mt-3 grid grid-cols-2 gap-2">
                            <form method="POST" action="{{ route('login.dev') }}">
                                @csrf <input type="hidden" name="role" value="student">
                                <button class="press w-full rounded-full bg-raised px-4 py-2.5 text-[13.5px] font-semibold hover:bg-line-strong">Come studente</button>
                            </form>
                            <form method="POST" action="{{ route('login.dev') }}">
                                @csrf <input type="hidden" name="role" value="bar">
                                <button class="press w-full rounded-full bg-raised px-4 py-2.5 text-[13.5px] font-semibold hover:bg-line-strong">Come bar</button>
                            </form>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    </main>
</x-layout>
