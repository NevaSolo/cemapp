<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use \App\Models\Concerns\Recherchable;

    protected $fillable = [
        'id_client', 'numero_compte', 'idp', 'date_debut_echeance',
        'nom_prenom_titulaire', 'adresse_titulaire', 'telephone', 'date_naissance', 'credit',
        'nom_prenom_caution', 'adresse_caution', 'telephone_caution',
        'montant_demande', 'montant_accorde', 'montant', 'taux_interet', 'interets', 'mensualite', 'mois', 'date_fin_echeance',
        'duree', 'etat', 'garantie', 'detail', 'profession', 'statut', 'entreprise', 'anciennete', 'encours', 'lien', 'penalisation', 'derniere_penalisation',
    ];

    public function dates()
    {
        return $this->hasMany(Date::class, 'client_id');
    }

    /** Pièces jointes (documents, photos de la garantie...). */
    public function pieces()
    {
        return $this->hasMany(ClientPiece::class)->orderBy('id');
    }

    /** Actions de recouvrement (appels, visites, promesses...), les plus récentes d'abord. */
    public function relances()
    {
        return $this->hasMany(Relance::class)->latest()->latest('id');
    }

    public function derniereRelance()
    {
        return $this->hasOne(Relance::class)->latestOfMany();
    }

    /** Promesse de paiement en attente la plus récente. */
    public function promesseEnCours()
    {
        return $this->hasOne(Relance::class)->ofMany(['id' => 'max'], function ($q) {
            $q->where('type', 'promesse')->where('statut_promesse', Relance::EN_ATTENTE);
        });
    }

    public function contacteAujourdhui(): bool
    {
        return (bool) $this->derniereRelance?->created_at?->isToday();
    }

    public function observations()
    {
        return $this->hasMany(Observation::class);
    }

    public function ancienClient()
    {
        return $this->hasOne(AncienClient::class);
    }

    /** Initiales affichées quand il n'y a pas de photo. */
    public function initiales(): string
    {
        $mots = preg_split('/\s+/', trim((string) $this->nom_prenom_titulaire)) ?: [];

        return mb_strtoupper(implode('', array_map(fn ($m) => mb_substr($m, 0, 1), array_slice($mots, 0, 2))));
    }
}
