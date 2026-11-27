<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Date;
use App\Models\Relance;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Listes de clients à relancer et compteurs de notifications (dans le logiciel uniquement).
 */
class Recouvrement
{
    /** Une échéance est « proche » si elle tombe dans ce nombre de jours (demain inclus). */
    public const JOURS_PROCHE = 7;

    public const ONGLETS = [
        'retard' => ['En retard', 'fa-exclamation-triangle', 'red'],
        'aujourdhui' => ["Aujourd'hui", 'fa-calendar-day', 'amber'],
        'bientot' => ['Dans les ' . self::JOURS_PROCHE . ' jours', 'fa-calendar-alt', 'blue'],
        'promesses' => ['Promesses à vérifier', 'fa-handshake', 'amber'],
    ];

    private ?array $compteurs = null;

    /** Nombre de clients dans chaque liste (calculé une fois par requête). */
    public function compteurs(): array
    {
        if ($this->compteurs !== null) {
            return $this->compteurs;
        }

        $aujourdhui = Carbon::today();
        $aPayer = fn () => Date::where('situation', CreditService::SITUATION_A_PAYER);

        $c = [
            'retard' => $aPayer()->whereDate('month_date', '<', $aujourdhui)->distinct()->count('client_id'),
            'aujourdhui' => $aPayer()->whereDate('month_date', $aujourdhui)->distinct()->count('client_id'),
            // « Bientôt » : seulement les clients à jour (les retards et échéances du jour ont déjà leur liste)
            'bientot' => $aPayer()->whereDate('month_date', '>', $aujourdhui)
                ->whereDate('month_date', '<=', $aujourdhui->copy()->addDays(self::JOURS_PROCHE))
                ->whereNotIn('client_id', $aPayer()->whereDate('month_date', '<=', $aujourdhui)->select('client_id'))
                ->distinct()->count('client_id'),
            'promesses' => $this->promessesDues(Relance::query())->distinct()->count('client_id'),
        ];
        $c['urgent'] = $c['retard'] + $c['aujourdhui'] + $c['promesses'];

        return $this->compteurs = $c;
    }

    /** Clients d'une liste, avec téléphone, prochaine échéance et dernière relance. */
    public function liste(string $onglet, ?string $recherche = null): LengthAwarePaginator
    {
        $aujourdhui = Carbon::today()->toDateString();
        $limite = Carbon::today()->addDays(self::JOURS_PROCHE)->toDateString();
        $aPayer = fn ($q) => $q->where('situation', CreditService::SITUATION_A_PAYER);

        $q = Client::query()
            ->with(['derniereRelance', 'promesseEnCours'])
            ->withCount(['dates as nb_retard' => fn ($d) => $aPayer($d)->whereDate('month_date', '<', $aujourdhui)])
            ->withMin(['dates as prochaine_echeance' => $aPayer], 'month_date')
            ->recherche($recherche);

        match ($onglet) {
            'retard' => $q->whereHas('dates', fn ($d) => $aPayer($d)->whereDate('month_date', '<', $aujourdhui))
                ->orderBy('prochaine_echeance'),
            'aujourdhui' => $q->whereHas('dates', fn ($d) => $aPayer($d)->whereDate('month_date', $aujourdhui))
                ->orderBy('nom_prenom_titulaire'),
            'bientot' => $q->whereHas('dates', fn ($d) => $aPayer($d)->whereDate('month_date', '>', $aujourdhui)->whereDate('month_date', '<=', $limite))
                ->whereDoesntHave('dates', fn ($d) => $aPayer($d)->whereDate('month_date', '<=', $aujourdhui))
                ->withMin(['dates as echeance_proche' => fn ($d) => $aPayer($d)->whereDate('month_date', '>', $aujourdhui)], 'month_date')
                ->orderBy('echeance_proche'),
            'promesses' => $q->whereHas('relances', fn ($r) => $this->promessesDues($r))
                ->withMin(['relances as promesse_due' => fn ($r) => $this->promessesDues($r)], 'promesse_date')
                ->orderBy('promesse_due'),
        };

        return $q->paginate(25)->withQueryString();
    }

    /** Une fois le client payé (mensualité ou anticipation), ses promesses en attente sont tenues. */
    public function marquerPromessesTenues(Client $client): void
    {
        Relance::where('client_id', $client->id)->where('type', 'promesse')->where('statut_promesse', Relance::EN_ATTENTE)
            ->update(['statut_promesse' => Relance::TENUE]);
    }

    private function promessesDues($q)
    {
        return $q->where('type', 'promesse')->where('statut_promesse', Relance::EN_ATTENTE)
            ->whereDate('promesse_date', '<=', Carbon::today());
    }
}
