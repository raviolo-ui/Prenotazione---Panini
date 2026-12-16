@props(['tone' => 'default'])
<button type="button" onclick="toggleTheme(event)" aria-label="Cambia tema chiaro/scuro"
    {{ $attributes->class([
        'press group grid size-10 shrink-0 place-items-center rounded-full border',
        'border-line-strong text-fg hover:bg-raised' => $tone === 'default',
        'border-ink/20 bg-ink text-cream hover:bg-ink/85' => $tone === 'ink',
    ]) }}>
    <x-icon name="sun" class="size-[18px] transition-transform duration-500 group-hover:rotate-90 hidden dark:block" />
    <x-icon name="moon" class="size-[18px] transition-transform duration-500 group-hover:-rotate-12 dark:hidden" />
</button>
