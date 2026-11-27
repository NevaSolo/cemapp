<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Relance;
use App\Services\CreditService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Relances de démonstration pour les clients de test en retard (ID « CL… ») :
 * appels, injoignables, visites, promesses (à venir et non tenues).
 *
 *   php artisan db:seed --class=RelancesTestSeeder
 *
 * Ne touche qu'aux clients de test qui n'ont encore aucune relance.
 */
class RelancesTestSeeder extends Seeder
{
    private array $commentaires = [
        'appel' => ['Salaire versé en fin de mois, passera à l\'agence.', 'Client conscient du retard, demande un délai.', 'A confirmé le paiement de la semaine prochaine.'],
        'injoignable' => ['Téléphone éteint.', 'Ne répond pas, message laissé.', 'Numéro occupé à 3 reprises.'],
        'sms' => ['Rappel de l\'échéance envoyé.', 'SMS de relance pour le retard.'],
        'visite' => ['Visite au domicile, client absent, voisin prévenu.', 'Rencontré au marché, s\'engage à régulariser.'],
        'note' => ['Caution contactée, va relancer le client.', 'Activité en baisse cette saison (récolte).'],
    ];

    public function run(): void
    {
        mt_srand(3011);
        $aujourdhui = Carbon::today();
        $nb = 0;

        $clients = Client::where('id_client', 'like', 'CL%')
            ->whereDoesntHave('relances')
            ->whereHas('dates', fn ($q) => $q->where('situation', CreditService::SITUATION_A_PAYER)->whereDate('month_date', '<', $aujourdhui))
            ->get();

        foreach ($clients as $client) {
            if (mt_rand(1, 100) > 75) {
                continue; // une partie des retards n'a jamais été relancée
            }
            $quand = $aujourdhui->copy()->subDays(mt_rand(6, 25))->setTime(mt_rand(8, 16), mt_rand(0, 59));
            for ($i = 0, $n = mt_rand(1, 3); $i < $n; $i++) {
                $type = $i === $n - 1 && mt_rand(1, 100) <= 45 ? 'promesse' : ['appel', 'injoignable', 'injoignable', 'sms', 'visite', 'note'][mt_rand(0, 5)];
                $data = [
                    'user_nom' => 'Agent de démonstration',
                    'type' => $type,
                    'commentaire' => $type === 'promesse' ? 'Promet de régler la mensualité en retard.' : $this->commentaires[$type][array_rand($this->commentaires[$type])],
                    'created_at' => $quand, 'updated_at' => $quand,
                ];
                if ($type === 'promesse') {
                    // Moitié à venir, moitié déjà dépassées (à vérifier)
                    $data['promesse_date'] = mt_rand(0, 1) ? $aujourdhui->copy()->addDays(mt_rand(1, 6)) : $aujourdhui->copy()->subDays(mt_rand(0, 4));
                    $data['promesse_montant'] = round((float) $client->mensualite, -2);
                    $data['statut_promesse'] = Relance::EN_ATTENTE;
                }
                $client->relances()->create($data);
                $nb++;
                $quand = $quand->copy()->addDays(mt_rand(2, 5))->min($aujourdhui->copy()->setTime(10, 0));
            }
        }

        $this->command?->info("Relances de démonstration : {$nb} actions ajoutées.");
    }
}
