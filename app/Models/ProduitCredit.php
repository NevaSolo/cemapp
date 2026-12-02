<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Produit de crédit de la CEM (Safidy, Avotra Ainga, Mihary, Roso, Amboara) et son taux annuel. */
class ProduitCredit extends Model
{
    protected $table = 'produits_credit';

    protected $fillable = ['nom', 'slug', 'taux_annuel', 'garantie', 'description', 'actif', 'ordre'];

    protected $casts = [
        'taux_annuel' => 'decimal:2',
        'garantie' => 'boolean',
        'actif' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeActifs($q)
    {
        return $q->where('actif', true)->orderBy('ordre')->orderBy('nom');
    }

    /** Produit correspondant au nom enregistré sur un crédit (insensible à la casse). */
    public static function parNom(?string $nom): ?self
    {
        $nom = mb_strtolower(trim((string) $nom));

        return $nom === '' ? null : static::query()->get()->first(fn ($p) => mb_strtolower($p->nom) === $nom);
    }

    /** Taux annuel au format « 22,20 % ». */
    public function tauxTexte(): string
    {
        return number_format((float) $this->taux_annuel, 2, ',', ' ') . ' %';
    }
}
