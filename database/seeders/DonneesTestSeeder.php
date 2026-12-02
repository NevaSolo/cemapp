<?php

namespace Database\Seeders;

use App\Models\AncienClient;
use App\Models\Client;
use App\Models\Date;
use App\Models\FinTerme;
use App\Models\Observation;
use App\Services\CreditService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Données de test : 500 crédits en cours + 300 anciens crédits terminés.
 *
 *   php artisan db:seed --class=DonneesTestSeeder
 *
 * Chaque crédit en cours a aussi sa fiche dans l'historique (comme dans l'application),
 * certains ont des mois déjà payés, d'autres des échéances en retard (pénalités appliquées).
 */
class DonneesTestSeeder extends Seeder
{
    private const NB_CLIENTS = 500;
    private const NB_ANCIENS = 300;

    private array $noms = ['Rakoto', 'Rabe', 'Rasoa', 'Randria', 'Razafy', 'Rakotomalala', 'Andrianarisoa', 'Rasolofo',
        'Ravelo', 'Rajaonarison', 'Ramanantsoa', 'Razanamparany', 'Andriamanana', 'Rakotondrabe', 'Randrianasolo',
        'Rafidison', 'Ratsimba', 'Rabearivelo', 'Ranaivo', 'Rasamimanana', 'Andriamihaja', 'Razafindrakoto',
        'Rakotoarisoa', 'Ralambo', 'Raharison', 'Rajoelina', 'Ramaroson', 'Rasoanaivo', 'Ravelomanana', 'Rakotonirina'];

    private array $prenoms = ['Jean', 'Marie', 'Hery', 'Fanja', 'Tiana', 'Haja', 'Voahangy', 'Lalao', 'Mamy', 'Nirina',
        'Faly', 'Soa', 'Andry', 'Hanta', 'Toky', 'Fara', 'Rivo', 'Njaka', 'Mialy', 'Tojo', 'Lova', 'Zo', 'Hasina',
        'Onja', 'Fenosoa', 'Tahina', 'Miora', 'Sitraka', 'Nomena', 'Aina'];

    private array $quartiers = ['Antarandolo', 'Tsianolondroa', 'Ambalapaiso', 'Andrainjato', 'Isada', 'Mahamanina',
        'Ampitakely', 'Anjoma', 'Talatamaty', 'Ambatolahy', 'Sahalava', 'Antanifotsy', 'Ankofafa', 'Ivory', 'Andranomena'];

    private array $professions = [
        ['Enseignant', 'fonctionnaire', 'MEN'], ['Infirmier', 'fonctionnaire', 'CHU Tambohobe'],
        ['Comptable', 'prive', 'Star Madagascar'], ['Agent de sécurité', 'prive', 'G4S'],
        ['Secrétaire', 'prive', 'Telma'], ['Policier', 'fonctionnaire', 'Police nationale'],
        ['Commerçant', 'entrepreneur', 'Épicerie'], ['Couturière', 'entrepreneur', 'Atelier de couture'],
        ['Éleveur', 'entrepreneur', 'Élevage porcin'], ['Riziculteur', 'entrepreneur', 'Exploitation agricole'],
        ['Chauffeur taxi-brousse', 'entrepreneur', 'Coopérative KOFIFI'], ['Mécanicien', 'entrepreneur', 'Garage'],
        ['Gargotier', 'entrepreneur', 'Gargote'], ['Technicien', 'prive', 'JIRAMA'], ['Banquier', 'prive', 'BNI'],
    ];

    private array $liens = ['Conjoint(e)', 'Frère', 'Sœur', 'Père', 'Mère', 'Cousin(e)', 'Ami(e)', 'Collègue', 'Oncle', 'Tante'];
    private array $banques = ['Aucun', 'Aucun', 'Aucun', 'CEM', 'SGM', 'BOA', 'Acces Banque', 'SMMEC'];
    private array $garanties = ['Terrain titré', 'Moto', 'Bétail (zébus)', 'Maison', 'Matériel de couture', 'Véhicule', 'Rizière'];
    private array $etats = ['Bonne etat', 'moyenne_etat', 'mauvaise_etat'];

    private int $seq = 0;

    /** Taux annuels des produits CEM (identiques à la table produits_credit). */
    private const TAUX = ['Safidy' => 22.20, 'Avotra Ainga' => 26.40, 'Mihary' => 24.00, 'Roso' => 21.60, 'Amboara' => 20.40];

    public function run(CreditService $credits): void
    {
        mt_srand(2026);
        $aujourdhui = Carbon::today();

        DB::transaction(function () use ($credits, $aujourdhui) {
            // ---------- 500 crédits en cours ----------
            for ($n = 0; $n < self::NB_CLIENTS; $n++) {
                $duree = $this->pick([6, 9, 12, 12, 18, 24, 24, 36]);
                // Début entre il y a (durée - 1) mois et aujourd'hui : il reste au moins une échéance
                $moisEcoules = mt_rand(0, max(0, min($duree - 1, 20)));
                $debut = $aujourdhui->copy()->subMonthsNoOverflow($moisEcoules)->subDays(mt_rand(0, 27));

                $data = $this->fiche($debut, $duree);
                $data['date_fin_echeance'] = CreditService::dateFinEcheance($debut, $duree);
                $data['montant'] = $data['montant_accorde'];
                $data['montant_accorde'] = $data['montant'] + $data['interets'];
                $data['mois'] = $data['mensualite'];
                $data['penalisation'] = $this->pick([0.5, 1, 1, 1.5, 2]);

                $client = Client::create($data);
                $credits->creerEcheances($client);

                AncienClient::create(array_merge(
                    collect($data)->except(['mois'])->all(),
                    ['montant_accorde' => $data['montant'], 'observation' => 'En cours']
                ));

                // Paiement des échéances passées ; ~18 % des clients ont 1 à 3 mois de retard
                $passees = $client->dates()->whereDate('month_date', '<', $aujourdhui)->orderBy('month_date')->get();
                $impayees = mt_rand(1, 100) <= 18 ? min($passees->count(), mt_rand(1, 3)) : 0;
                $aPayer = $passees->slice(0, $passees->count() - $impayees);

                foreach ($aPayer as $echeance) {
                    Observation::create([
                        'client_id' => $client->id,
                        'date_observation' => Carbon::parse($echeance->month_date)->addDays(mt_rand(0, 3))->min($aujourdhui)->toDateString(),
                        'pourcentage_penalisation' => 0,
                        'penalisation' => 0,
                        'situation' => CreditService::OBS_PAYE,
                        'nb_retard' => 0,
                    ]);
                    $echeance->delete();
                }
                if ($aPayer->isNotEmpty()) {
                    $client->update(['montant_accorde' => max(0, $data['montant_accorde'] - $aPayer->count() * $data['mensualite'])]);
                }
            }

            // Pénalités de retard du jour (une seule fois, comme dans l'application)
            $credits->appliquerPenalites();

            // ---------- 300 anciens crédits terminés ----------
            for ($n = 0; $n < self::NB_ANCIENS; $n++) {
                $duree = $this->pick([6, 9, 12, 12, 18, 24]);
                $debut = $aujourdhui->copy()->subMonthsNoOverflow($duree + mt_rand(1, 48))->subDays(mt_rand(0, 27));

                $data = $this->fiche($debut, $duree);
                $data['date_fin_echeance'] = CreditService::dateFinEcheance($debut, $duree);
                $data['montant'] = $data['montant_accorde'];
                $observation = mt_rand(1, 100) <= 15 ? 'Anticiper' : 'Terminé';

                AncienClient::create(array_merge($data, ['observation' => $observation]));

                // Les plus récents apparaissent aussi dans "Fin de terme"
                if ($n < 60) {
                    FinTerme::create($data);
                }
            }
        });

        $this->command?->info(sprintf(
            'Données de test créées : %d crédits en cours (%d échéances restantes, %d en retard), %d fiches historique, %d fins de terme, %d observations.',
            Client::count(),
            Date::count(),
            Date::where('situation', CreditService::SITUATION_A_PAYER)->whereDate('month_date', '<', $aujourdhui)->distinct('client_id')->count('client_id'),
            AncienClient::count(),
            FinTerme::count(),
            Observation::count()
        ));

        // Photos d'identité et pièces jointes de test
        $this->call(PhotosTestSeeder::class);
        $this->call(RelancesTestSeeder::class);
    }

    /** Fiche client aléatoire (identité, caution, conditions du crédit). */
    private function fiche(Carbon $debut, int $duree): array
    {
        $this->seq++;
        [$profession, $statut, $entreprise] = $this->pick($this->professions);
        $entrepreneur = $statut === 'entrepreneur';
        // Produits CEM : Avotra Ainga pour les entrepreneurs (avec garantie), sinon surtout Safidy
        $credit = $entrepreneur ? 'Avotra Ainga' : $this->pick(['Safidy', 'Safidy', 'Safidy', 'Safidy', 'Mihary', 'Roso', 'Amboara']);
        $taux = self::TAUX[$credit];

        $demande = mt_rand(5, 120) * 50000;                         // 250 000 à 6 000 000 Ar
        $accorde = (int) round($demande * mt_rand(70, 100) / 100 / 50000) * 50000 ?: 250000;
        $calcul = CreditService::calculerInterets($accorde, $taux, $duree); // intérêts fixes (méthode CEM)
        $mensualite = $calcul['mensualite'];

        $nom = $this->pick($this->noms) . ' ' . $this->pick($this->prenoms);

        return [
            'id_client' => sprintf('CL%05d', $this->seq),
            'numero_compte' => sprintf('0%03d%07d', mt_rand(100, 999), 1000000 + $this->seq * 37),
            'idp' => sprintf('IDP-%06d', 200000 + $this->seq),
            'date_debut_echeance' => $debut->toDateString(),
            'nom_prenom_titulaire' => $nom,
            'adresse_titulaire' => 'Lot ' . mt_rand(1, 250) . ' ' . $this->pick($this->quartiers) . ', Fianarantsoa · ' . ($tel = $this->telephone()),
            'telephone' => $tel,
            'date_naissance' => Carbon::create(mt_rand(1960, 2003), mt_rand(1, 12), mt_rand(1, 28))->toDateString(),
            'credit' => $credit,
            'nom_prenom_caution' => $this->pick($this->noms) . ' ' . $this->pick($this->prenoms),
            'adresse_caution' => 'Lot ' . mt_rand(1, 250) . ' ' . $this->pick($this->quartiers) . ', Fianarantsoa',
            'telephone_caution' => mt_rand(1, 100) <= 80 ? $this->telephone() : null,
            'lien' => $this->pick($this->liens),
            'montant_demande' => $demande,
            'montant_accorde' => $accorde,
            'taux_interet' => $taux,
            'interets' => $calcul['interets'],
            'mensualite' => $mensualite,
            'duree' => $duree,
            'profession' => $profession,
            'statut' => $statut,
            'entreprise' => $entreprise,
            'anciennete' => mt_rand(1, 25) . ' ans',
            'encours' => $this->pick($this->banques),
            'garantie' => $entrepreneur ? $this->pick($this->garanties) : null,
            'etat' => $entrepreneur ? $this->pick($this->etats) : null,
            'detail' => $entrepreneur ? 'Estimation ' . number_format($accorde * mt_rand(12, 25) / 10, 0, ',', ' ') . ' Ar' : null,
        ];
    }

    private function telephone(): string
    {
        return '03' . $this->pick([2, 3, 4, 8]) . ' ' . mt_rand(10, 99) . ' ' . mt_rand(100, 999) . ' ' . mt_rand(10, 99);
    }

    private function pick(array $liste)
    {
        return $liste[mt_rand(0, count($liste) - 1)];
    }
}
