<?php

namespace App\Services;

use App\Models\AncienClient;
use App\Models\Client;
use App\Models\Date;
use App\Models\FinTerme;
use App\Models\Observation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Logique métier des crédits : échéancier, pénalités de retard,
 * paiements, remboursement anticipé et clôture (fin de terme).
 */
class CreditService
{
    public const SITUATION_A_PAYER = 'rien';
    public const OBS_PAYE = 'Payement effectuer';
    public const OBS_IMPAYE = 'impayer';
    public const OBS_ANTICIPE = 'Anticiper';

    /** Frais de remboursement anticipé (en %). */
    public const TAUX_ANTICIPATION = 1.17;

    /**
     * Crée l'échéancier mensuel du client : une échéance par mois,
     * à partir du mois qui suit la date de début.
     * $dejaPayees échéances (les premières) sont considérées comme réglées.
     */
    public function creerEcheances(Client $client, int $dejaPayees = 0): void
    {
        $debut = Carbon::parse($client->date_debut_echeance);
        $duree = (int) $client->duree;

        for ($i = $dejaPayees + 1; $i <= $duree; $i++) {
            Date::create([
                'client_id' => $client->id,
                // NoOverflow : un 31 janvier donne un 28/29 février, pas un 3 mars
                'month_date' => $debut->copy()->addMonthsNoOverflow($i)->toDateString(),
                'duree' => $i,
                'situation' => self::SITUATION_A_PAYER,
            ]);
        }
    }

    /**
     * Méthode CEM : intérêts fixes sur le capital de départ.
     *   intérêts = capital × taux annuel × durée / 12, arrondis à l'ariary
     *   mensualité = (capital + intérêts) / durée, arrondie à l'ariary supérieur
     */
    public static function calculerInterets(float $capital, float $tauxAnnuel, int $duree): array
    {
        $duree = max(1, $duree);
        $interets = round($capital * $tauxAnnuel / 100 * $duree / 12);
        $total = $capital + $interets;

        return [
            'interets' => $interets,
            'total' => $total,
            'mensualite' => ceil(round($total / $duree, 6)),
        ];
    }

    /**
     * Tableau des échéances du crédit (capital, intérêts, mensualité, statut), sans les pénalités.
     * Les paiements réglant toujours l'échéance la plus ancienne, les N premières sont payées.
     */
    public function tableau(Client $client): array
    {
        $duree = max(1, (int) $client->duree);
        $capital = (float) $client->montant;
        $interets = (float) $client->interets;
        $avecInterets = $client->taux_interet !== null;
        $base = (float) ($client->mois ?: $client->mensualite);
        $restantes = $client->dates()->where('situation', self::SITUATION_A_PAYER)->count();
        $anticipe = $this->estAnticipe($client);
        // Après une anticipation, il ne reste plus de dates : on compte alors les mensualités réellement payées
        $payees = $anticipe
            ? min($duree, $client->observations()->where('situation', self::OBS_PAYE)->count())
            : $duree - $restantes;
        $debut = Carbon::parse($client->date_debut_echeance);
        $aujourdhui = Carbon::today();

        $lignes = [];
        $cumulCapital = $cumulInterets = 0.0;
        $interetMois = round($interets / $duree);
        for ($i = 1; $i <= $duree; $i++) {
            $date = $debut->copy()->addMonthsNoOverflow($i);
            if ($avecInterets) {
                $partInterets = $i < $duree ? $interetMois : $interets - $cumulInterets;
                $partCapital = $i < $duree ? $base - $interetMois : $capital - $cumulCapital;
                $cumulInterets += $partInterets;
                $cumulCapital += $partCapital;
            } else {
                $partInterets = $partCapital = null;
            }
            $statut = match (true) {
                $i <= $payees => 'payee',
                $anticipe => 'anticipe',
                $date->lt($aujourdhui) => 'retard',
                default => 'a_payer',
            };

            $lignes[] = [
                'numero' => $i,
                'date' => $date,
                'capital' => $partCapital,
                'interets' => $partInterets,
                'mensualite' => $avecInterets ? $partCapital + $partInterets : $base,
                'capital_restant' => $avecInterets ? max(0, $capital - $cumulCapital) : null,
                'statut' => $statut,
            ];
        }

        return $lignes;
    }

    public static function dateFinEcheance($dateDebut, $duree): string
    {
        return Carbon::parse($dateDebut)->addMonthsNoOverflow((int) $duree)->toDateString();
    }

    /**
     * Applique les pénalités de retard à tous les clients (ou à un seul).
     *
     * Pénalité journalière = mensualité de base × taux du client (%) par jour de retard
     * et par échéance en retard. Idempotent : un jour déjà pénalisé ne l'est jamais
     * une seconde fois (colonne derniere_penalisation), même si la page est rechargée.
     *
     * @return int nombre de clients pénalisés lors de cet appel
     */
    public function appliquerPenalites(?Client $seul = null): int
    {
        $aujourdhui = Carbon::today();
        // Seuls les clients ayant une échéance dépassée et pas encore traités aujourd'hui
        $clients = $seul ? collect([$seul]) : Client::query()
            ->whereHas('dates', fn ($q) => $q->where('situation', self::SITUATION_A_PAYER)->whereDate('month_date', '<', $aujourdhui))
            ->where(fn ($q) => $q->whereNull('derniere_penalisation')->orWhereDate('derniere_penalisation', '<', $aujourdhui))
            ->get();
        $nb = 0;

        foreach ($clients as $client) {
            $enRetard = $client->dates()
                ->where('situation', self::SITUATION_A_PAYER)
                ->whereDate('month_date', '<', $aujourdhui)
                ->orderBy('month_date')
                ->get();

            if ($enRetard->isEmpty()) {
                continue;
            }

            $dernier = $client->derniere_penalisation ? Carbon::parse($client->derniere_penalisation) : null;
            if ($dernier && $dernier->gte($aujourdhui)) {
                continue; // déjà traité aujourd'hui
            }

            $taux = (float) $client->penalisation;
            $base = (float) ($client->mois ?: $client->mensualite);

            $joursFactures = 0;
            foreach ($enRetard as $echeance) {
                $depart = Carbon::parse($echeance->month_date);
                if ($dernier && $dernier->gt($depart)) {
                    $depart = $dernier;
                }
                $joursFactures += $depart->diffInDays($aujourdhui);
            }

            $penalite = round($base * $taux / 100 * $joursFactures, 2);
            $nbRetard = Carbon::parse($enRetard->first()->month_date)->diffInDays($aujourdhui);

            DB::transaction(function () use ($client, $penalite, $taux, $nbRetard, $aujourdhui) {
                $client->update([
                    'montant_accorde' => (float) $client->montant_accorde + $penalite,
                    'mensualite' => (float) $client->mensualite + $penalite,
                    'derniere_penalisation' => $aujourdhui->toDateString(),
                ]);

                Observation::create([
                    'client_id' => $client->id,
                    'date_observation' => $aujourdhui->toDateString(),
                    'pourcentage_penalisation' => $taux * $nbRetard,
                    'penalisation' => $penalite,
                    'situation' => self::OBS_IMPAYE,
                    'nb_retard' => $nbRetard,
                ]);

                $this->historique($client)?->update(['observation' => 'Impayer']);
            });

            $nb++;
        }

        return $nb;
    }

    /**
     * Enregistre le paiement de la plus ancienne échéance non réglée.
     * Retourne un message d'erreur, ou null si tout s'est bien passé.
     */
    public function payerMois(Client $client): ?string
    {
        if ($this->estAnticipe($client)) {
            return 'Ce client a déjà remboursé par anticipation.';
        }

        $echeance = $client->dates()
            ->where('situation', self::SITUATION_A_PAYER)
            ->orderBy('month_date')
            ->first();

        if (! $echeance) {
            return 'Aucune échéance restante : ce client a fini de payer.';
        }

        DB::transaction(function () use ($client, $echeance) {
            $mensualitePayee = (float) $client->mensualite;
            $echeance->delete();

            $resteEnRetard = $client->dates()
                ->where('situation', self::SITUATION_A_PAYER)
                ->whereDate('month_date', '<', Carbon::today())
                ->exists();

            $client->update([
                'montant_accorde' => max(0, (float) $client->montant_accorde - $mensualitePayee),
                // Plus aucun retard : la mensualité revient à sa valeur de base
                'mensualite' => $resteEnRetard ? $client->mensualite : ($client->mois ?: $client->mensualite),
            ]);

            Observation::create([
                'client_id' => $client->id,
                'date_observation' => now()->toDateString(),
                'pourcentage_penalisation' => 0,
                'penalisation' => 0,
                'situation' => self::OBS_PAYE,
                'nb_retard' => 0,
            ]);
        });

        app(Recouvrement::class)->marquerPromessesTenues($client);
        $this->cloturerSiTermine($client->fresh());

        return null;
    }

    /** Somme à encaisser pour un remboursement anticipé : reste à payer + frais. */
    public function montantAnticipation(Client $client): float
    {
        return round((float) $client->montant_accorde * (1 + self::TAUX_ANTICIPATION / 100), 2);
    }

    /**
     * Remboursement anticipé : le client paie maintenant le reste + les frais.
     * Le crédit est soldé (reste = 0), les échéances restantes sont supprimées
     * et le crédit est clôturé. Les frais sont conservés dans l'observation.
     */
    public function anticiper(Client $client): ?string
    {
        if ($this->estAnticipe($client)) {
            return 'Ce client a déjà été anticipé.';
        }
        if (! $client->dates()->where('situation', self::SITUATION_A_PAYER)->exists()) {
            return 'Ce client a déjà fini sa mensualité.';
        }

        DB::transaction(function () use ($client) {
            $frais = round($this->montantAnticipation($client) - (float) $client->montant_accorde, 2);

            Observation::create([
                'client_id' => $client->id,
                'date_observation' => now()->toDateString(),
                'pourcentage_penalisation' => self::TAUX_ANTICIPATION,
                'penalisation' => $frais,
                'situation' => self::OBS_ANTICIPE,
                'nb_retard' => 0,
            ]);

            $client->dates()->delete();
            $client->update([
                'montant_accorde' => 0,                                   // crédit soldé
                'mensualite' => $client->mois ?: $client->mensualite,     // plus de pénalité en cours
            ]);
            $this->historique($client)?->update(['observation' => 'Anticiper']);
        });

        app(Recouvrement::class)->marquerPromessesTenues($client);
        $this->cloturerSiTermine($client->fresh());

        return null;
    }

    public function estAnticipe(Client $client): bool
    {
        return $client->observations()->where('situation', self::OBS_ANTICIPE)->exists();
    }

    /**
     * Si le client n'a plus d'échéance, il est copié (une seule fois) dans "Fin de terme".
     */
    public function cloturerSiTermine(Client $client): bool
    {
        if ($client->dates()->where('situation', self::SITUATION_A_PAYER)->exists()) {
            return false;
        }

        $dejaClos = FinTerme::where('id_client', $client->id_client)
            ->whereDate('date_debut_echeance', $client->date_debut_echeance)
            ->exists();

        if (! $dejaClos) {
            FinTerme::create(array_merge(
                $client->only([
                    'id_client', 'numero_compte', 'idp', 'date_debut_echeance', 'nom_prenom_titulaire',
                    'adresse_titulaire', 'date_naissance', 'credit', 'nom_prenom_caution', 'adresse_caution',
                    'montant_demande', 'montant', 'taux_interet', 'interets', 'date_fin_echeance', 'duree', 'etat', 'garantie', 'detail',
                    'profession', 'statut', 'entreprise', 'anciennete', 'encours', 'lien', 'penalisation',
                ]),
                [
                    'montant_accorde' => $client->montant,
                    'mensualite' => $client->mois ?: $client->mensualite,
                ]
            ));
        }

        $this->historique($client)?->update(['observation' => $this->estAnticipe($client) ? 'Anticiper' : 'Terminé']);

        return true;
    }

    /** Fiche "ancien client" (historique) correspondant à ce crédit. */
    public function historique(Client $client): ?AncienClient
    {
        return AncienClient::where('id_client', $client->id_client)
            ->whereDate('date_debut_echeance', $client->date_debut_echeance)
            ->first();
    }
}
