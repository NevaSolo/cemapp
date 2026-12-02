<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Une ligne de l'historique des actions (lecture seule pour l'application). */
class JournalAction extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'journal_actions';

    protected $guarded = ['id'];

    protected $casts = [
        'details' => 'array',
        'created_at' => 'datetime',
    ];

    /** Code d'action => [libellé, icône Font Awesome, couleur du badge]. */
    public const TYPES = [
        'connexion' => ['Connexion', 'fa-sign-in-alt', 'gray'],
        'deconnexion' => ['Déconnexion', 'fa-sign-out-alt', 'gray'],
        'connexion_echouee' => ['Connexion refusée', 'fa-exclamation-triangle', 'red'],
        'client.ajout' => ['Nouveau client', 'fa-user-plus', 'green'],
        'client.modification' => ['Client modifié', 'fa-user-edit', 'blue'],
        'client.suppression' => ['Client supprimé', 'fa-user-times', 'red'],
        'credit.paiement' => ['Paiement', 'fa-money-bill-wave', 'green'],
        'credit.anticipation' => ['Anticipation', 'fa-forward', 'blue'],
        'credit.penalites' => ['Pénalités', 'fa-gavel', 'amber'],
        'recouvrement.relance' => ['Relance client', 'fa-phone', 'blue'],
        'produit.modification' => ['Taux / produit modifié', 'fa-percent', 'amber'],
        'ancien.ajout' => ['Historique client ajouté', 'fa-plus', 'green'],
        'ancien.modification' => ['Historique client modifié', 'fa-edit', 'blue'],
        'ancien.suppression' => ['Historique client supprimé', 'fa-trash-alt', 'red'],
        'fin_terme.suppression' => ['Fin de terme supprimée', 'fa-trash-alt', 'red'],
        'utilisateur.creation' => ['Compte créé', 'fa-user-plus', 'green'],
        'utilisateur.role' => ['Rôle modifié', 'fa-user-shield', 'amber'],
        'utilisateur.motdepasse' => ['Mot de passe réinitialisé', 'fa-key', 'amber'],
        'utilisateur.suppression' => ['Compte supprimé', 'fa-user-slash', 'red'],
    ];

    /** Regroupement pour le filtre de la page. */
    public const CATEGORIES = [
        'connexions' => ['Connexions', ['connexion', 'deconnexion', 'connexion_echouee']],
        'clients' => ['Clients', ['client.ajout', 'client.modification', 'client.suppression']],
        'credits' => ['Paiements et crédits', ['credit.paiement', 'credit.anticipation', 'credit.penalites']],
        'recouvrement' => ['Recouvrement', ['recouvrement.relance']],
        'historique' => ['Historique clients et fin de terme', ['ancien.ajout', 'ancien.modification', 'ancien.suppression', 'fin_terme.suppression']],
        'comptes' => ['Comptes utilisateurs', ['utilisateur.creation', 'utilisateur.role', 'utilisateur.motdepasse', 'utilisateur.suppression']],
        'produits' => ['Produits et taux', ['produit.modification']],
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function libelle(): string
    {
        return self::TYPES[$this->action][0] ?? $this->action;
    }

    public function icone(): string
    {
        return self::TYPES[$this->action][1] ?? 'fa-circle';
    }

    public function couleur(): string
    {
        return self::TYPES[$this->action][2] ?? 'gray';
    }

    public function scopeFiltrer(Builder $q, array $f): Builder
    {
        return $q
            ->when($f['utilisateur'] ?? null, fn ($q, $u) => $u === 'systeme' ? $q->whereNull('user_id') : $q->where('user_id', $u))
            ->when($f['categorie'] ?? null, fn ($q, $c) => $q->whereIn('action', self::CATEGORIES[$c][1] ?? [$c]))
            ->when($f['du'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', \Carbon\Carbon::parse($d)->startOfDay()))
            ->when($f['au'] ?? null, fn ($q, $d) => $q->where('created_at', '<=', \Carbon\Carbon::parse($d)->endOfDay()))
            ->when($f['q'] ?? null, fn ($q, $t) => $q->where(fn ($q) => $q
                ->where('description', 'like', "%{$t}%")
                ->orWhere('user_nom', 'like', "%{$t}%")));
    }
}
