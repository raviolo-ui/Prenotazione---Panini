<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Regole di orario del servizio: giorno di servizio, fasce di ritiro
 * (ricreazione, pausa pranzo) e chiusura delle prenotazioni di ognuna.
 */
class Service
{
    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(config('app.timezone'));
    }

    public static function today(): CarbonImmutable
    {
        return static::now()->startOfDay();
    }

    /* ------------------------------------------------------------------ */
    /* Fasce di ritiro                                                     */
    /* ------------------------------------------------------------------ */

    /** @return array<string, array{label: string, pickup: string, cutoff: string}> */
    public static function slots(): array
    {
        return config('panini.slots');
    }

    /** @return list<string> */
    public static function slotKeys(): array
    {
        return array_keys(static::slots());
    }

    /** La prima fascia della giornata (la ricreazione). */
    public static function defaultSlot(): string
    {
        return static::slotKeys()[0];
    }

    public static function slotLabel(?string $slot = null): string
    {
        return static::slot($slot)['label'];
    }

    /** "alla ricreazione delle 11", "alla pausa pranzo delle 13:20" */
    public static function pickupPhrase(?string $slot = null): string
    {
        return 'alla '.mb_strtolower(static::slotLabel($slot)).' delle '.static::pickupLabel($slot);
    }

    /** "per la ricreazione", "per la pausa pranzo" */
    public static function forPhrase(?string $slot = null): string
    {
        return 'per la '.mb_strtolower(static::slotLabel($slot));
    }

    private static function slot(?string $slot): array
    {
        return static::slots()[$slot ?? static::defaultSlot()] ?? throw new \InvalidArgumentException("Fascia sconosciuta: {$slot}");
    }

    /* ------------------------------------------------------------------ */
    /* Orari                                                               */
    /* ------------------------------------------------------------------ */

    private static function at(string $time): CarbonImmutable
    {
        [$h, $m] = array_map('intval', explode(':', $time) + [1 => 0]);

        return static::today()->setTime($h, $m);
    }

    /** Ora di chiusura delle prenotazioni della fascia. */
    public static function cutoff(?string $slot = null): CarbonImmutable
    {
        return static::at(static::slot($slot)['cutoff']);
    }

    public static function pickupAt(?string $slot = null): CarbonImmutable
    {
        return static::at(static::slot($slot)['pickup']);
    }

    public static function opensAt(): CarbonImmutable
    {
        return static::at(config('panini.opens', '07:00'));
    }

    public static function isServiceDay(): bool
    {
        return static::today()->isWeekday();
    }

    /** Prenotazioni aperte per la fascia; senza fascia: per almeno una. */
    public static function isOpen(?string $slot = null): bool
    {
        if ($slot === null) {
            return collect(static::slotKeys())->contains(fn ($key) => static::isOpen($key));
        }

        if (config('panini.ignore_cutoff')) {
            return true;
        }

        return static::isServiceDay() && static::now()->lessThan(static::cutoff($slot));
    }

    public static function cutoffLabel(?string $slot = null): string
    {
        return static::cutoff($slot)->format('H:i');
    }

    /** "11" se l'ora è piena, altrimenti "13:20". */
    public static function pickupLabel(?string $slot = null): string
    {
        $at = static::pickupAt($slot);

        return $at->minute === 0 ? (string) $at->hour : $at->format('H:i');
    }

    /** La fascia su cui lavora il bar adesso: la prima il cui ritiro non è finito da più di 30 minuti. */
    public static function currentBarSlot(): string
    {
        foreach (static::slotKeys() as $key) {
            if (static::now()->lessThan(static::pickupAt($key)->addMinutes(30))) {
                return $key;
            }
        }

        return static::slotKeys()[array_key_last(static::slotKeys())];
    }

    /** "Mercoledì 16 dicembre" */
    public static function dateLabel(?CarbonImmutable $date = null): string
    {
        $date ??= static::today();

        return ucfirst($date->locale('it')->translatedFormat('l j F'));
    }

    /** Le fasce con orari e stato, per le pagine. */
    public static function slotsInfo(): array
    {
        return collect(static::slotKeys())->map(fn ($key) => [
            'key' => $key,
            'label' => static::slotLabel($key),
            'pickupLabel' => static::pickupLabel($key),
            'cutoffLabel' => static::cutoffLabel($key),
            'cutoff' => static::cutoff($key)->getTimestampMs(),
            'open' => static::isOpen($key),
        ])->all();
    }

    /** Dati per il conto alla rovescia lato client. */
    public static function clock(): array
    {
        return [
            'now' => static::now()->getTimestampMs(),
            'opens' => static::opensAt()->getTimestampMs(),
            'slots' => static::slotsInfo(),
            'serviceDay' => static::isServiceDay(),
            'ignoreCutoff' => (bool) config('panini.ignore_cutoff'),
        ];
    }
}
