<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinTerme extends Model
{
    use \App\Models\Concerns\Recherchable;

    use HasFactory;
    protected $fillable = [
        'id_client', 'numero_compte', 'idp', 'date_debut_echeance',
        'nom_prenom_titulaire', 'adresse_titulaire','date_naissance','credit',
        'nom_prenom_caution', 'adresse_caution',
        'montant_demande', 'montant_accorde','montant', 'taux_interet', 'interets', 'mensualite', 'date_fin_echeance',
        'duree','etat','garantie','detail','profession','statut','entreprise','anciennete','encours','lien','penalisation'
    ];
}
