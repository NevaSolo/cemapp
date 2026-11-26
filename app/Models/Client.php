<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use \App\Models\Concerns\Recherchable;

    protected $fillable = [
        'id_client', 'numero_compte', 'idp', 'date_debut_echeance',
        'nom_prenom_titulaire', 'adresse_titulaire','date_naissance','credit',
        'nom_prenom_caution', 'adresse_caution',
        'montant_demande', 'montant_accorde','montant', 'mensualite','mois', 'date_fin_echeance',
        'duree','etat','garantie','detail','profession','statut','entreprise','anciennete','encours','lien','penalisation','derniere_penalisation'
    ];
    public function dates()
{
    return $this->hasMany(Date::class, 'client_id');
}
public function observations()
    {
        return $this->hasMany(Observation::class);
    }
    public function ancienClient()
    {
        return $this->hasOne(AncienClient::class);
    }


}
