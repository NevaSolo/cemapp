<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Action de recouvrement notée par un agent (appel, visite, promesse de paiement...). */
class Relance extends Model
{
    public const EN_ATTENTE = 'en_attente';
    public const TENUE = 'tenue';

    /** Type => [libellé, icône Font Awesome, couleur]. */
    public const TYPES = [
        'appel' => ['Appel – client joint', 'fa-phone', 'green'],
        'injoignable' => ['Appel – injoignable', 'fa-phone-slash', 'gray'],
        'sms' => ['SMS envoyé', 'fa-sms', 'blue'],
        'visite' => ['Visite', 'fa-home', 'blue'],
        'promesse' => ['Promesse de paiement', 'fa-handshake', 'amber'],
        'note' => ['Note', 'fa-sticky-note', 'gray'],
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'promesse_date' => 'date',
        'promesse_montant' => 'decimal:2',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function libelle(): string
    {
        return self::TYPES[$this->type][0] ?? $this->type;
    }

    public function icone(): string
    {
        return self::TYPES[$this->type][1] ?? 'fa-circle';
    }

    public function couleur(): string
    {
        return self::TYPES[$this->type][2] ?? 'gray';
    }

    /** Promesse dont la date est passée sans paiement. */
    public function promesseNonTenue(): bool
    {
        return $this->type === 'promesse' && $this->statut_promesse === self::EN_ATTENTE
            && $this->promesse_date && $this->promesse_date->lt(today());
    }
}
