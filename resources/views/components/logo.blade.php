@props(['tone' => 'brand', 'size' => 'size-10 text-[17px]'])
<span {{ $attributes->class([
    'inline-grid shrink-0 place-items-center rounded-full font-wide font-extrabold leading-none select-none',
    $size,
    'bg-brand text-ink' => $tone === 'brand',
    'bg-ink text-brand' => $tone === 'ink',
]) }} aria-hidden="true">S</span>
