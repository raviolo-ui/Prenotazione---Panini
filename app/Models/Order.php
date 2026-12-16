<?php

namespace App\Models;

use App\Support\Money;
use App\Support\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = ['user_id', 'service_date', 'slot', 'number', 'total_cents', 'note', 'delivered_at'];

    protected function casts(): array
    {
        return [
            'service_date' => 'date',
            'delivered_at' => 'datetime',
            'total_cents' => 'integer',
            'number' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeForDate(Builder $query, $date): void
    {
        $query->whereDate('service_date', $date);
    }

    /** Ordina per fascia: prima la ricreazione, poi la pausa pranzo. */
    public function scopeBySlot(Builder $query): void
    {
        $keys = Service::slotKeys();
        $cases = collect($keys)->map(fn ($k, $i) => 'WHEN ? THEN '.$i)->implode(' ');
        $query->orderByRaw("CASE slot {$cases} ELSE 99 END", $keys);
    }

    public function slotLabel(): string
    {
        return Service::slotLabel($this->slot);
    }

    public function pickupLabel(): string
    {
        return Service::pickupLabel($this->slot);
    }

    /** "alla pausa pranzo delle 13:20" */
    public function pickupPhrase(): string
    {
        return Service::pickupPhrase($this->slot);
    }

    public function isDelivered(): bool
    {
        return $this->delivered_at !== null;
    }

    /** Si può ancora modificare o annullare: è di oggi, non è stato consegnato e le prenotazioni sono aperte. */
    public function isEditable(): bool
    {
        return ! $this->isDelivered()
            && $this->service_date->isSameDay(Service::today())
            && Service::isOpen($this->slot);
    }

    public function total(): string
    {
        return Money::format($this->total_cents);
    }

    /** "Menù Piadina e Bibita (Coca-Cola), 2 × Pizzetta Margherita" */
    public function summary(): string
    {
        return $this->items->map(fn (OrderItem $i) => $i->describe())->implode(', ');
    }

    public function itemsCount(): int
    {
        return (int) $this->items->sum('quantity');
    }

    public function toBarArray(): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'slot' => $this->slot,
            'name' => $this->user->name,
            'email' => $this->user->email,
            'summary' => $this->summary(),
            'note' => $this->note,
            'total' => $this->total_cents,
            'delivered' => $this->isDelivered(),
            'deliveredAt' => $this->delivered_at?->format('H:i'),
        ];
    }
}
