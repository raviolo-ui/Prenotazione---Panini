@php
    $all = collect($groups)->flatten(1);
    $forms = $all->mapWithKeys(fn ($p) => [$p->id => [
        'id' => $p->id,
        'kind' => $p->kind,
        'name' => $p->name,
        'label' => $p->label,
        'category' => $p->category,
        'description' => $p->description,
        'ingredients' => $p->ingredients,
        'price' => number_format($p->price_cents / 100, 2, ',', ''),
        'badge' => $p->badge,
        'badge_tone' => $p->badge_tone,
        'gift' => $p->gift,
        'includes_product_id' => $p->includes_product_id,
        'sort_order' => $p->sort_order,
        'is_hot' => $p->is_hot,
        'is_featured' => $p->is_featured,
        'is_available' => $p->is_available,
        'image' => $p->imageUrl(),
    ]]);
    $blank = ['id' => null, 'kind' => 'item', 'name' => '', 'label' => '', 'category' => '', 'description' => '', 'ingredients' => '', 'price' => '',
        'badge' => '', 'badge_tone' => 'light', 'gift' => '', 'includes_product_id' => null, 'sort_order' => 0,
        'is_hot' => true, 'is_featured' => false, 'is_available' => true, 'image' => null];

    // Dopo un errore di validazione riapre il modulo con i dati inseriti.
    $reopen = $errors->any() ? array_merge($blank, $forms[old('_id')] ?? [], collect(old())->except(['_token', '_method', 'image'])->all(), [
        'id' => old('_id') ? (int) old('_id') : null,
        'is_hot' => (bool) old('is_hot'),
        'is_featured' => (bool) old('is_featured'),
    ]) : null;

    $tones = ['lime' => 'bg-lime text-ink', 'light' => 'bg-cream text-ink', 'brand' => 'bg-brand text-ink'];
@endphp

<x-layout title="Listino">
<div x-data="{
        forms: @js($forms),
        blank: @js($blank),
        f: @js($reopen ?? $blank),
        open: @js((bool) $reopen),
        preview: null,
        edit(id) { this.f = { ...this.forms[id] }; this.preview = null; this.open = true },
        create() { this.f = { ...this.blank }; this.preview = null; this.open = true },
        pick(e) { const file = e.target.files[0]; this.preview = file ? URL.createObjectURL(file) : null },
     }"
     x-effect="document.documentElement.classList.toggle('overflow-hidden', open)"
     @keydown.escape.window="open = false"
     class="mx-auto max-w-[1240px] px-3.5 pb-24 pt-3.5 sm:px-6 sm:pt-5 lg:px-8">

    <x-bar-header active="products" />

    <div class="mt-6 flex flex-wrap items-end justify-between gap-4 sm:mt-8">
        <div>
            <h1 class="reveal font-display text-[42px] uppercase leading-none sm:text-[56px]" style="--i:1">Listino</h1>
            <p class="reveal mt-2 text-[15px] text-muted" style="--i:2">Prezzi, disponibilità e offerta del giorno. Le modifiche sono subito visibili agli studenti.</p>
        </div>
        <button type="button" @click="create()" class="reveal press flex items-center gap-2 rounded-full bg-brand px-6 py-3.5 font-wide text-[15px] font-bold text-ink hover:bg-brand-hover" style="--i:3">
            <x-icon name="plus" class="size-[18px]" /> Nuovo prodotto
        </button>
    </div>

    @foreach ($groups as $title => $products)
        @continue($products->isEmpty())
        <section class="mt-10">
            <h2 class="reveal font-display text-[28px] uppercase leading-none" style="--i:3">{{ $title }} <span class="text-subtle">/ {{ $products->count() }}</span></h2>

            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($products as $p)
                    <article class="reveal group flex gap-3 rounded-[24px] border border-line bg-surface p-2.5 transition-all duration-300 hover:-translate-y-0.5 hover:shadow-[var(--shadow-float)] {{ $p->is_available ? '' : 'opacity-60' }}"
                             style="--i: {{ min($loop->index + 4, 14) }}">
                        <div class="photo-ph relative size-24 shrink-0 overflow-hidden rounded-[18px]">
                            @if ($p->imageUrl())
                                <img src="{{ $p->imageUrl() }}" alt="" class="size-full object-cover">
                            @else
                                <span class="grid size-full place-items-center font-display text-[44px] uppercase text-fg/10">{{ mb_substr($p->name, 0, 1) }}</span>
                            @endif
                            @if ($p->is_featured)
                                <span class="absolute inset-x-1.5 bottom-1.5 rounded-full bg-ink py-0.5 text-center text-[10px] font-semibold text-lime">Offerta</span>
                            @endif
                        </div>
                        <div class="flex min-w-0 flex-1 flex-col py-1 pr-1">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate text-[11.5px] text-muted">
                                        {{ $p->category ?: '—' }}
                                        @if ($p->kind === 'item')
                                            · <span class="{{ $p->is_hot ? 'text-brand' : '' }}">{{ $p->is_hot ? 'da scaldare' : 'freddo' }}</span>
                                        @endif
                                    </p>
                                    <h3 class="truncate font-wide text-[15px] font-bold">{{ $p->name }}</h3>
                                </div>
                                <button type="button" @click="edit({{ $p->id }})" class="press grid size-8 shrink-0 place-items-center rounded-full text-muted hover:bg-raised hover:text-fg" aria-label="Modifica {{ $p->name }}">
                                    <x-icon name="edit" class="size-4" />
                                </button>
                            </div>
                            @if ($p->badge)
                                <span class="mt-1 w-fit rounded-full px-2 py-0.5 text-[10.5px] font-semibold {{ $tones[$p->badge_tone] ?? $tones['light'] }}">{{ $p->badge }}</span>
                            @endif
                            <div class="mt-auto flex items-center justify-between pt-2">
                                <span class="font-wide text-[15px] font-bold whitespace-nowrap">{{ $p->price() }}</span>
                                <form method="POST" action="{{ route('bar.products.toggle', $p) }}">
                                    @csrf
                                    <button class="flex items-center gap-2 text-[12px] text-muted" aria-label="{{ $p->is_available ? 'Segna come esaurito' : 'Rendi disponibile' }}">
                                        {{ $p->is_available ? 'Disponibile' : 'Esaurito' }}
                                        <span class="relative h-6 w-10 rounded-full transition-colors duration-300 {{ $p->is_available ? 'bg-lime' : 'bg-line-strong' }}">
                                            <span class="absolute top-0.5 size-5 rounded-full bg-white shadow transition-all duration-300 {{ $p->is_available ? 'left-[18px]' : 'left-0.5' }}"></span>
                                        </span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endforeach

    {{-- ============================ MODULO PRODOTTO ============================ --}}
    <div x-cloak x-show="open" class="fixed inset-0 z-50" role="dialog" aria-modal="true">
        <div x-show="open" x-transition.opacity.duration.300ms @click="open = false" class="absolute inset-0 bg-black/55 backdrop-blur-sm"></div>
        <form x-show="open" method="POST" enctype="multipart/form-data"
              :action="f.id ? @js(route('bar.products.update', ['product' => '__ID__'])).replace('__ID__', f.id) : @js(route('bar.products.store'))"
              x-transition:enter="transition duration-500 ease-[cubic-bezier(.16,1,.3,1)]" x-transition:enter-start="translate-y-full sm:translate-y-0 sm:translate-x-[110%]"
              x-transition:leave="transition duration-300 ease-[cubic-bezier(.7,0,.84,0)]" x-transition:leave-end="translate-y-full sm:translate-y-0 sm:translate-x-[110%]"
              class="absolute inset-x-0 bottom-0 flex max-h-[92dvh] flex-col rounded-t-[32px] border border-line bg-surface sm:inset-y-3 sm:left-auto sm:right-3 sm:max-h-none sm:w-[480px] sm:rounded-[32px]">
            @csrf
            <input type="hidden" name="_method" :value="f.id ? 'PUT' : 'POST'">
            <input type="hidden" name="_id" :value="f.id">

            <div class="flex items-center justify-between px-6 pb-3 pt-6">
                <h2 class="font-display text-[32px] uppercase leading-none" x-text="f.id ? 'Modifica' : 'Nuovo prodotto'"></h2>
                <button type="button" @click="open = false" class="press grid size-10 place-items-center rounded-full border border-line-strong hover:bg-raised" aria-label="Chiudi">
                    <x-icon name="x" class="size-[18px]" />
                </button>
            </div>

            @php($input = 'mt-1.5 w-full rounded-2xl border border-line bg-raised/60 px-4 py-3 text-[14.5px] placeholder:text-subtle focus:border-brand focus:outline-none')
            @php($lbl = 'text-[12px] font-semibold uppercase tracking-[.08em] text-muted')

            <div class="flex-1 space-y-4 overflow-y-auto px-6 pb-6">
                @if ($errors->any())
                    <div class="rounded-2xl bg-danger/10 px-4 py-3 text-[13.5px] text-danger">
                        @foreach ($errors->all() as $error) <p>{{ $error }}</p> @endforeach
                    </div>
                @endif

                <div class="grid grid-cols-3 gap-1 rounded-full bg-raised p-1">
                    @foreach (['item' => 'Prodotto', 'menu' => 'Menù', 'drink' => 'Bibita'] as $kind => $label)
                        <label class="cursor-pointer">
                            <input type="radio" name="kind" value="{{ $kind }}" x-model="f.kind" class="peer sr-only">
                            <span class="block rounded-full py-2 text-center text-[13.5px] font-medium text-muted transition-all peer-checked:bg-cream peer-checked:text-ink">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>

                <div class="flex items-center gap-4">
                    <label class="photo-ph relative grid size-24 shrink-0 cursor-pointer place-items-center overflow-hidden rounded-[20px] border border-dashed border-line-strong hover:border-brand">
                        <template x-if="preview || f.image"><img :src="preview || f.image" alt="" class="absolute inset-0 size-full object-cover"></template>
                        <x-icon name="image" class="size-6 text-muted" x-show="!(preview || f.image)" />
                        <input type="file" name="image" accept="image/*" class="sr-only" @change="pick($event)">
                    </label>
                    <div class="text-[13px] text-muted">
                        <p class="font-semibold text-fg">Foto</p>
                        <p>Quadrata, almeno 600 px. Tocca per caricarla.</p>
                        <label x-show="f.image" class="mt-2 flex items-center gap-2"><input type="checkbox" name="remove_image" value="1" class="accent-brand"> Rimuovi foto</label>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <label class="col-span-2 block"><span class="{{ $lbl }}">Nome</span>
                        <input name="name" x-model="f.name" required maxlength="60" placeholder="Margherita" class="{{ $input }}"></label>
                    <label class="block"><span class="{{ $lbl }}">Prezzo €</span>
                        <input name="price" x-model="f.price" required inputmode="decimal" placeholder="3,50" class="{{ $input }}"></label>
                    <label class="block" x-show="f.kind !== 'drink'"><span class="{{ $lbl }}">Categoria</span>
                        <input name="category" x-model="f.category" list="categories" maxlength="40" placeholder="Pizzette" class="{{ $input }}"></label>
                    <label class="col-span-2 block" x-show="f.kind !== 'drink'"><span class="{{ $lbl }}">Descrizione</span>
                        <input name="description" x-model="f.description" maxlength="140" placeholder="Calda, profumata, ricca di sapore" class="{{ $input }}"></label>
                    <label class="col-span-2 block" x-show="f.kind !== 'drink'"><span class="{{ $lbl }}">Ingredienti <span class="font-normal normal-case tracking-normal">· separati da virgola</span></span>
                        <input name="ingredients" x-model="f.ingredients" maxlength="300" placeholder="Speck, Edamer, funghi trifolati" class="{{ $input }}"></label>
                    <label class="col-span-2 block" x-show="f.kind === 'item'"><span class="{{ $lbl }}">Nome per il bar</span>
                        <input name="label" x-model="f.label" maxlength="80" placeholder="Pizzetta Margherita" class="{{ $input }}"></label>
                    <label class="col-span-2 block" x-show="f.kind === 'menu'"><span class="{{ $lbl }}">Il menù contiene</span>
                        <select name="includes_product_id" x-model="f.includes_product_id" class="{{ $input }}">
                            <option value="">—</option>
                            @foreach ($items as $item) <option value="{{ $item->id }}">{{ $item->displayLabel() }}</option> @endforeach
                        </select></label>
                    <label class="block" x-show="f.kind !== 'drink'"><span class="{{ $lbl }}">Etichetta</span>
                        <input name="badge" x-model="f.badge" maxlength="30" placeholder="Nuovo" class="{{ $input }}"></label>
                    <label class="block" x-show="f.kind !== 'drink'"><span class="{{ $lbl }}">Colore etichetta</span>
                        <select name="badge_tone" x-model="f.badge_tone" class="{{ $input }}">
                            <option value="light">Chiaro</option><option value="lime">Lime</option><option value="brand">Arancione</option>
                        </select></label>
                    <label class="block" x-show="f.kind === 'item'"><span class="{{ $lbl }}">Omaggio</span>
                        <input name="gift" x-model="f.gift" maxlength="30" placeholder="fusotti" class="{{ $input }}"></label>
                    <label class="block"><span class="{{ $lbl }}">Ordine</span>
                        <input name="sort_order" x-model="f.sort_order" type="number" min="0" max="999" class="{{ $input }}"></label>
                </div>

                <div class="space-y-2 rounded-2xl bg-raised/60 p-4 text-[14px]">
                    <label class="flex items-center justify-between gap-3" x-show="f.kind !== 'drink'">
                        <span>Va scaldato <span class="text-muted">(compare in "Da scaldare")</span></span>
                        <input type="checkbox" name="is_hot" value="1" x-model="f.is_hot" class="size-5 accent-brand">
                    </label>
                    <label class="flex items-center justify-between gap-3" x-show="f.kind === 'menu'">
                        <span>Offerta del giorno</span>
                        <input type="checkbox" name="is_featured" value="1" x-model="f.is_featured" class="size-5 accent-brand">
                    </label>
                    <label class="flex items-center justify-between gap-3">
                        <span>Disponibile</span>
                        <input type="hidden" name="is_available" value="0">
                        <input type="checkbox" name="is_available" value="1" x-model="f.is_available" class="size-5 accent-brand">
                    </label>
                </div>

                <datalist id="categories">
                    @foreach ($categories as $cat) <option value="{{ $cat }}"></option> @endforeach
                </datalist>
            </div>

            <div class="border-t border-line p-4 pb-[max(1rem,env(safe-area-inset-bottom))] sm:p-6">
                <button class="press h-14 w-full rounded-full bg-brand font-wide text-[16px] font-bold text-ink hover:bg-brand-hover" x-text="f.id ? 'Salva modifiche' : 'Aggiungi al listino'"></button>
            </div>
        </form>
    </div>
</div>
</x-layout>
