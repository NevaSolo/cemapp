<?php

namespace App\Support;

/** Numéros de téléphone malgaches (mobiles 032, 033, 034, 037, 038, 039 et fixes 020). */
class Telephone
{
    private const MOTIF = '/(?:\+?261[\s.-]?|0)(2\d|3[2-9])[\s.-]?(\d{2})[\s.-]?(\d{3})[\s.-]?(\d{2})\b/';

    /** Premier numéro trouvé dans un texte libre, au format « 033 12 345 67 », ou null. */
    public static function extraire(?string $texte): ?string
    {
        if (! $texte || ! preg_match(self::MOTIF, $texte, $m)) {
            return null;
        }

        return "0{$m[1]} {$m[2]} {$m[3]} {$m[4]}";
    }

    /** Met en forme un numéro saisi ; le laisse tel quel s'il n'est pas reconnu. */
    public static function normaliser(?string $saisie): ?string
    {
        $saisie = trim((string) $saisie);

        return $saisie === '' ? null : (self::extraire($saisie) ?? $saisie);
    }

    /** Lien tel: utilisable sur téléphone (format international). */
    public static function lien(?string $numero): ?string
    {
        $chiffres = preg_replace('/\D/', '', (string) $numero);
        if ($chiffres === '') {
            return null;
        }
        if (str_starts_with($chiffres, '0')) {
            $chiffres = '261' . substr($chiffres, 1);
        }

        return 'tel:+' . $chiffres;
    }
}
