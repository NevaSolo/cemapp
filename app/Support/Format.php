<?php

namespace App\Support;

use Carbon\Carbon;

class Format
{
    public static function ariary($montant): string
    {
        if ($montant === null || $montant === '') {
            return '—';
        }

        return number_format((float) $montant, 2, ',', ' ') . ' Ar';
    }

    public static function date($date): string
    {
        if (empty($date)) {
            return '—';
        }

        try {
            return Carbon::parse($date)->format('d/m/Y');
        } catch (\Throwable) {
            return (string) $date;
        }
    }
}
