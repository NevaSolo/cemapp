<?php

namespace Database\Seeders;

use App\Models\AncienClient;
use App\Models\Client;
use App\Models\FinTerme;
use App\Services\CreditService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Données de test créées avant la gestion des intérêts : leur ajoute un produit CEM,
 * le taux du produit et les intérêts (méthode CEM), puis recalcule mensualité et reste.
 *
 *   php artisan db:seed --class=InteretsTestSeeder
 *
 * Ne touche qu'aux fiches de test (ID « CL… ») qui n'ont pas encore de taux.
 */
class InteretsTestSeeder extends Seeder
{
    private const TAUX = ['Safidy' => 22.20, 'Avotra Ainga' => 26.40, 'Mihary' => 24.00, 'Roso' => 21.60, 'Amboara' => 20.40];

    public function run(): void
    {
        mt_srand(1202);
        $n = 0;

        DB::transaction(function () use (&$n) {
            Client::where('id_client', 'like', 'CL%')->whereNull('taux_interet')->orderBy('id')
                ->chunkById(100, function ($clients) use (&$n) {
                    foreach ($clients as $c) {
                        $credit = $this->produit($c->credit);
                        $taux = self::TAUX[$credit];
                        $calcul = CreditService::calculerInterets((float) $c->montant, $taux, (int) $c->duree);

                        $payees = (int) $c->duree - $c->dates()->where('situation', CreditService::SITUATION_A_PAYER)->count();
                        $anticipe = $c->observations()->where('situation', CreditService::OBS_ANTICIPE)->exists();
                        $penalitesEnCours = max(0, (float) $c->mensualite - (float) ($c->mois ?: $c->mensualite));

                        $c->forceFill([
                            'credit' => $credit,
                            'taux_interet' => $taux,
                            'interets' => $calcul['interets'],
                            'mois' => $calcul['mensualite'],
                            'mensualite' => $calcul['mensualite'] + $penalitesEnCours,
                            'montant_accorde' => $anticipe ? 0
                                : max(0, $calcul['total'] - $payees * $calcul['mensualite']) + $penalitesEnCours,
                        ])->saveQuietly();

                        AncienClient::where('id_client', $c->id_client)->whereDate('date_debut_echeance', $c->date_debut_echeance)
                            ->update(['credit' => $credit, 'taux_interet' => $taux, 'interets' => $calcul['interets'], 'mensualite' => $calcul['mensualite']]);
                        $n++;
                    }
                });

            // Historique et fins de terme sans crédit en cours
            foreach ([AncienClient::class, FinTerme::class] as $modele) {
                $modele::where('id_client', 'like', 'CL%')->whereNull('taux_interet')->orderBy('id')
                    ->chunkById(200, function ($fiches) {
                        foreach ($fiches as $f) {
                            $credit = $this->produit($f->credit);
                            $calcul = CreditService::calculerInterets((float) ($f->montant ?: $f->montant_accorde), self::TAUX[$credit], (int) $f->duree);
                            $f->forceFill(['credit' => $credit, 'taux_interet' => self::TAUX[$credit], 'interets' => $calcul['interets'], 'mensualite' => $calcul['mensualite']])->saveQuietly();
                        }
                    });
            }
        });

        $this->command?->info("Intérêts ajoutés à {$n} crédits de test.");
    }

    /** Avotra → Avotra Ainga ; une partie des Safidy de test devient Mihary, Roso ou Amboara. */
    private function produit(?string $credit): string
    {
        $c = mb_strtolower(trim((string) $credit));
        if (str_starts_with($c, 'avotra')) {
            return 'Avotra Ainga';
        }
        if (isset(self::TAUX[ucfirst($c)]) && $c !== 'safidy') {
            return ucfirst($c);
        }

        return ['Safidy', 'Safidy', 'Safidy', 'Safidy', 'Mihary', 'Roso', 'Amboara'][mt_rand(0, 6)];
    }
}
