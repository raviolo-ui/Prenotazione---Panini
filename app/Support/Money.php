<?php

namespace App\Support;

class Money
{
    /** 350 -> "3,50 €" */
    public static function format(int $cents, bool $decimals = true): string
    {
        return number_format($cents / 100, $decimals ? 2 : 0, ',', '.').' €';
    }
}
