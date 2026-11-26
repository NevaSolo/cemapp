<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Recherche texte insensible à la casse sur les colonnes d'identification d'un client.
 */
trait Recherchable
{
    protected static array $colonnesRecherche = [
        'id_client', 'idp', 'numero_compte', 'credit', 'nom_prenom_titulaire', 'date_naissance',
    ];

    public function scopeRecherche(Builder $query, ?string $terme, array $colonnesEnPlus = []): Builder
    {
        $terme = trim((string) $terme);
        if ($terme === '') {
            return $query;
        }

        $like = '%' . mb_strtolower($terme) . '%';
        $colonnes = array_merge(static::$colonnesRecherche, $colonnesEnPlus);

        // Regroupé dans un where(...) pour ne pas "casser" les autres filtres avec les OR
        return $query->where(function (Builder $q) use ($colonnes, $like) {
            foreach ($colonnes as $colonne) {
                $q->orWhereRaw('LOWER(' . $colonne . ') LIKE ?', [$like]);
            }
        });
    }
}
