<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\JournalAction;
use App\Models\Relance;
use App\Models\User;
use App\Services\Recouvrement;
use App\Support\Telephone;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecouvrementTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 11, 27, 9));
        $this->agent = User::factory()->create(['name' => 'Agent Rabe']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Crée un client dont la 1re échéance tombe à « début + 1 mois ». */
    private function client(string $id, string $debut, array $plus = []): Client
    {
        $this->actingAs($this->agent)->post(route('client.add'), array_merge([
            'id_client' => $id, 'idp' => 'IDP-' . $id, 'numero_compte' => 'N' . $id,
            'nom_prenom_titulaire' => 'Client ' . $id, 'adresse_titulaire' => 'Lot 1 Isada · 034 11 222 33',
            'credit' => 'Safidy', 'nom_prenom_caution' => 'Caution ' . $id, 'adresse_caution' => 'Lot 2 Anjoma',
            'montant_demande' => 600000, 'montant_accorde' => 600000, 'mensualite' => 50000, 'duree' => 12,
            'date_debut_echeance' => $debut, 'profession' => 'Commerçant', 'anciennete' => '2 ans', 'penalisation' => 1, 'taux_interet' => 0,
        ], $plus))->assertSessionHasNoErrors();

        return Client::where('id_client', $id)->firstOrFail();
    }

    public function test_telephones_extraits_et_normalises(): void
    {
        $this->assertSame('034 11 222 33', Telephone::extraire('Lot 1 Isada · 034 11 222 33'));
        $this->assertSame('032 12 345 67', Telephone::extraire('tel: +261 32 12 345 67'));
        $this->assertSame('033 98 765 43', Telephone::extraire('0339876543'));
        $this->assertNull(Telephone::extraire('Lot 2 Anjoma, Fianarantsoa'));
        $this->assertSame('tel:+261341122233', Telephone::lien('034 11 222 33'));

        // Numéro repris de l'adresse si le champ est vide ; champ saisi mis en forme
        $c = $this->client('T1', '2026-11-20', ['telephone_caution' => '0381234567']);
        $this->assertSame('034 11 222 33', $c->telephone);
        $this->assertSame('038 12 345 67', $c->telephone_caution);
    }

    public function test_listes_a_relancer_et_compteurs(): void
    {
        $this->client('RET', '2026-10-01');   // échéance 01/11 dépassée
        $this->client('AUJ', '2026-10-27');   // échéance 27/11 = aujourd'hui
        $this->client('PRO', '2026-10-30');   // échéance 30/11 = dans 3 jours
        $this->client('LOIN', '2026-11-20');  // échéance 20/12 : hors liste

        $c = app(Recouvrement::class)->compteurs();
        $this->assertSame([1, 1, 1, 0, 2], [$c['retard'], $c['aujourdhui'], $c['bientot'], $c['promesses'], $c['urgent']]);

        $this->get(route('relances.index', ['onglet' => 'retard']))->assertOk()->assertSee('Client RET')->assertDontSee('Client AUJ')
            ->assertSee('034 11 222 33')->assertSee('tel:+261341122233');
        $this->get(route('relances.index', ['onglet' => 'aujourdhui']))->assertOk()->assertSee('Client AUJ')->assertDontSee('Client RET');
        $this->get(route('relances.index', ['onglet' => 'bientot']))->assertOk()->assertSee('Client PRO')->assertDontSee('Client LOIN');

        // Cloche et menu sur toutes les pages
        $this->get(route('client.ancien'))->assertOk()->assertSee('cloche-badge', false)->assertSee('À relancer');
    }

    public function test_noter_une_relance_et_promesse(): void
    {
        $client = $this->client('RET', '2026-10-01');

        $this->post(route('relances.store', $client), ['type' => 'injoignable', 'commentaire' => 'Téléphone éteint'])
            ->assertSessionHasNoErrors();
        $this->post(route('relances.store', $client), ['type' => 'promesse'])
            ->assertSessionHasErrors('promesse_date');
        $this->post(route('relances.store', $client), ['type' => 'promesse', 'promesse_date' => '2026-11-29', 'promesse_montant' => 50000])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $client->relances()->count());
        $this->assertSame('Agent Rabe', $client->relances()->first()->user_nom);
        $this->assertSame(2, JournalAction::where('action', 'recouvrement.relance')->count());
        $this->assertTrue($client->fresh()->contacteAujourdhui());

        // La promesse n'est due que le 29 : pas encore à vérifier
        $this->assertSame(0, app(Recouvrement::class)->compteurs()['promesses']);

        // Le 30, sans paiement : promesse à vérifier
        Carbon::setTestNow(Carbon::create(2026, 11, 30, 9));
        app()->forgetScopedInstances();
        $this->assertSame(1, app(Recouvrement::class)->compteurs()['promesses']);
        $this->get(route('relances.index', ['onglet' => 'promesses']))->assertOk()->assertSee('Client RET');

        // Paiement : la promesse est tenue et sort de la liste
        $this->post(route('client.update', $client->id))->assertSessionHasNoErrors();
        app()->forgetScopedInstances();
        $this->assertSame(Relance::TENUE, $client->relances()->where('type', 'promesse')->value('statut_promesse'));
        $this->assertSame(0, app(Recouvrement::class)->compteurs()['promesses']);
    }

    public function test_resume_du_jour_une_fois_par_jour(): void
    {
        $this->client('RET', '2026-10-01');

        $this->get(route('client.create'))->assertOk()->assertSee('voici les relances du jour');
        $this->get(route('client.create'))->assertOk()->assertDontSee('voici les relances du jour');
    }

    public function test_historique_dans_le_dossier_et_acces_protege(): void
    {
        $client = $this->client('RET', '2026-10-01');
        $this->post(route('relances.store', $client), ['type' => 'visite', 'commentaire' => 'Rencontré au marché']);

        $this->get(route('client.create'))->assertOk()->assertSee('Suivi du recouvrement (1)')->assertSee('Rencontré au marché');

        $this->app['auth']->forgetGuards();
        $this->get(route('relances.index'))->assertRedirect(route('login'));
        $this->post(route('relances.store', $client), ['type' => 'appel'])->assertRedirect(route('login'));
    }
}
