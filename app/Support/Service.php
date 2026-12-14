<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Regole di orario del servizio: giorno di servizio, chiusura prenotazioni, ritiro.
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

    public static function cutoff(): CarbonImmutable
    {
        [$h, $m] = array_map('intval', explode(':', config('panini.cutoff', '10:00')) + [1 => 0]);

        return static::today()->setTime($h, $m);
    }

    public static function opensAt(): CarbonImmutable
    {
        [$h, $m] = array_map('intval', explode(':', config('panini.opens', '07:00')) + [1 => 0]);

        return static::today()->setTime($h, $m);
    }

    public static function isServiceDay(): bool
    {
        return static::today()->isWeekday();
    }

    public static function isOpen(): bool
    {
        if (config('panini.ignore_cutoff')) {
            return true;
        }

        return static::isServiceDay() && static::now()->lessThan(static::cutoff());
    }

    public static function cutoffLabel(): string
    {
        return static::cutoff()->format('H:i');
    }

    public static function pickupLabel(): string
    {
        return (string) config('panini.pickup', '11');
    }

    /** "Lunedì 14 dicembre" */
    public static function dateLabel(?CarbonImmutable $date = null): string
    {
        $date ??= static::today();

        return ucfirst($date->locale('it')->translatedFormat('l j F'));
    }

    /** Dati per il conto alla rovescia lato client. */
    public static function clock(): array
    {
        return [
            'now' => static::now()->getTimestampMs(),
            'opens' => static::opensAt()->getTimestampMs(),
            'cutoff' => static::cutoff()->getTimestampMs(),
            'cutoffLabel' => static::cutoffLabel(),
            'serviceDay' => static::isServiceDay(),
            'ignoreCutoff' => (bool) config('panini.ignore_cutoff'),
        ];
    }
}
