<?php

namespace App\Models;

use App\Support\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Avviso del bar mostrato agli studenti in un pop-up sul listino.
 * Nel testo "{nome}" diventa il nome dello studente.
 */
class Announcement extends Model
{
    public const TONES = [
        'info' => 'Info',
        'warning' => 'Attenzione',
        'promo' => 'Novità',
    ];

    protected $fillable = ['title', 'body', 'tone', 'starts_on', 'ends_on', 'is_active'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /** Attivi e dentro il periodo indicato. */
    public function scopeCurrent(Builder $query): void
    {
        $today = Service::today()->toDateString();

        $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_on')->orWhereDate('starts_on', '<=', $today))
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $today));
    }

    public function isCurrent(): bool
    {
        $today = Service::today();

        return $this->is_active
            && (! $this->starts_on || $this->starts_on->lte($today))
            && (! $this->ends_on || $this->ends_on->gte($today));
    }

    public function personalize(?string $text, User $user): ?string
    {
        return $text === null ? null : str_ireplace('{nome}', $user->firstName(), $text);
    }

    /** Dati per il pop-up (Alpine). La chiave cambia quando l'avviso viene modificato, così ricompare. */
    public function toPopupArray(User $user): array
    {
        return [
            'key' => $this->id.'-'.$this->updated_at?->timestamp,
            'tone' => $this->tone,
            'toneLabel' => self::TONES[$this->tone] ?? self::TONES['info'],
            'title' => $this->personalize($this->title, $user),
            'body' => $this->personalize($this->body, $user),
        ];
    }

    /** "Dal 16/12 al 20/12", "Fino al 20/12", "Sempre". */
    public function periodLabel(): string
    {
        $from = $this->starts_on?->format('d/m');
        $to = $this->ends_on?->format('d/m');

        return match (true) {
            $from && $to => "Dal {$from} al {$to}",
            (bool) $from => "Dal {$from}",
            (bool) $to => "Fino al {$to}",
            default => 'Sempre',
        };
    }
}
