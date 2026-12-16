<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Product extends Model
{
    public const KIND_ITEM = 'item';

    public const KIND_MENU = 'menu';

    public const KIND_DRINK = 'drink';

    protected $fillable = [
        'kind', 'name', 'label', 'category', 'description', 'ingredients', 'price_cents', 'badge', 'badge_tone',
        'gift', 'is_hot', 'is_featured', 'is_available', 'includes_product_id', 'image_path', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'is_hot' => 'boolean',
            'is_featured' => 'boolean',
            'is_available' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function includes(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'includes_product_id');
    }

    public function scopeAvailable(Builder $query): void
    {
        $query->where('is_available', true);
    }

    public function scopeKind(Builder $query, string $kind): void
    {
        $query->where('kind', $kind);
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }

    /** Nome completo usato dal bar e nei riepiloghi: "Pizzetta Margherita". */
    public function displayLabel(): string
    {
        return $this->label ?: $this->name;
    }

    public function price(): string
    {
        return Money::format($this->price_cents);
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? asset('storage/'.$this->image_path) : null;
    }

    /** Ingredienti come lista: "Speck, Edamer" -> ['Speck', 'Edamer']. */
    public function ingredientList(): array
    {
        return collect(explode(',', (string) $this->ingredients))
            ->map(fn ($i) => Str::ucfirst(trim($i)))
            ->filter()
            ->values()
            ->all();
    }

    /** Dati per il listino lato studente (Alpine). */
    public function toMenuArray(): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind,
            'name' => $this->name,
            'label' => $this->displayLabel(),
            'category' => $this->category,
            'description' => $this->description,
            'ingredients' => $this->ingredientList(),
            'price' => $this->price_cents,
            'badge' => $this->badge,
            'badgeTone' => $this->badge_tone,
            'image' => $this->imageUrl(),
        ];
    }
}
