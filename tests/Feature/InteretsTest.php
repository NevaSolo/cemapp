<?php

namespace Tests\Feature;

use App\Models\AncienClient;
use App\Models\Client;
use App\Models\JournalAction;
use App\Models\ProduitCredit;
use App\Models\User;
use App\Services\CreditService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InteretsTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 9));
        $this->agent = User::factory()->create();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function donnees(array $plus = []): array
    {
        return array_merge([
            'id_client' => 'I001', 'idp' => 'IDP-I1', 'numero_compte' => 'NI1',
            'nom_prenom_titulaire' => 'Rasoa Mialy', 'adresse_titulaire' => 'Lot 3 Isada',
            'credit' => 'Safidy', 'taux_interet' => 22.20,
            'nom_prenom_caution' => 'Rabe', 'adresse_caution' => 'Lot 4 Anjoma',
            'montant_demande' => 1000000, 'montant_accorde' => 1000000, 'duree' => 18,
            'date_debut_echeance' => '2026-12-02', 'profession' => 'Enseignante', 'anciennete' => '6 ans', 'penalisation' => 1,
        ], $plus);
    }

    public function test_methode_cem_interets_fixes_sur_le_capital(): void
    {
        // 1 000 000 Ar, Safidy 22,20 %/an, 18 mois : 333 000 Ar d'intérêts
        $c = CreditService::calculerInterets(1000000, 22.20, 18);
        $this->assertEquals([333000, 1333000, 74056], [$c['interets'], $c['total'], $c['mensualite']]);

        // 12 mois : intérêts = capital × taux
        $this->assertEquals(222000, CreditService::calculerInterets(1000000, 22.20, 12)['interets']);
        $this->assertEquals(864000, CreditService::calculerInterets(3600000, 24.00, 12)['interets']);
    }

    public function test_les_cinq_produits_et_leurs_taux(): void
    {
        $this->assertEquals(
            ['Safidy' => '22.20', 'Avotra Ainga' => '26.40', 'Mihary' => '24.00', 'Roso' => '21.60', 'Amboara' => '20.40'],
            ProduitCredit::actifs()->pluck('taux_annuel', 'nom')->all()
        );
        $this->assertSame(['Avotra Ainga'], ProduitCredit::where('garantie', true)->pluck('nom')->all());

        $this->actingAs($this->agent)->get(route('registerr'))->assertOk()
            ->assertSee('Mihary')->assertSee('26,40 %')->assertSee('Garantie exigée');
        $this->get(route('client.nouveau', 'roso'))->assertOk()->assertSee('Nouveau crédit Roso')->assertSee('21,60 %');
        $this->get(route('client.choixAvotra'))->assertRedirect(route('client.nouveau', 'avotra-ainga'));
    }

    public function test_creation_calcule_interets_mensualite_et_reste(): void
    {
        $this->actingAs($this->agent)->post(route('client.add'), $this->donnees(['mensualite' => 1]))
            ->assertSessionHasNoErrors();

        $c = Client::firstOrFail();
        $this->assertEquals(1000000, $c->montant);          // capital
        $this->assertEquals(22.20, $c->taux_interet);
        $this->assertEquals(333000, $c->interets);
        $this->assertEquals(74056, $c->mois);                // mensualité calculée (la saisie est ignorée)
        $this->assertEquals(1333000, $c->montant_accorde);   // reste = capital + intérêts
        $this->assertEquals(1000000, AncienClient::first()->montant_accorde); // l'historique garde le capital
        $this->assertStringContainsString('22,20 %', JournalAction::where('action', 'client.ajout')->value('description'));

        // Un paiement retire la mensualité du reste
        $this->post(route('client.update', $c->id));
        $this->assertEquals(1333000 - 74056, $c->fresh()->montant_accorde);

        // Taux obligatoire pour un nouveau crédit
        $this->post(route('client.add'), $this->donnees(['id_client' => 'I002', 'numero_compte' => 'NI2', 'taux_interet' => '']))
            ->assertSessionHasErrors('taux_interet');
    }

    public function test_anticipation_sur_le_reste_avec_interets(): void
    {
        $this->actingAs($this->agent)->post(route('client.add'), $this->donnees(['duree' => 12]));
        $c = Client::firstOrFail();   // reste 1 222 000 Ar
        $this->assertEquals(round(1222000 * 1.0117, 2), app(CreditService::class)->montantAnticipation($c));
    }

    public function test_modification_recalcule_les_interets(): void
    {
        $this->actingAs($this->agent)->post(route('client.add'), $this->donnees(['duree' => 12]));
        $c = Client::firstOrFail();
        $this->post(route('client.update', $c->id)); // 1 mois payé : reste 1 222 000 - 101 834

        $this->put(route('client.modifier', $c->id), $this->donnees(['duree' => 12, 'montant_accorde' => 2000000]))
            ->assertSessionHasNoErrors();

        $c->refresh();
        $this->assertEquals(444000, $c->interets);                       // 2 000 000 × 22,20 %
        $this->assertEquals(203667, $c->mois);                           // 2 444 000 / 12
        $this->assertEquals(2444000 - 101834, $c->montant_accorde);      // nouveau total - mois déjà payé
    }

    public function test_echeancier_imprimable(): void
    {
        $this->actingAs($this->agent)->post(route('client.add'), $this->donnees(['duree' => 12]));
        $c = Client::firstOrFail();
        $this->post(route('client.update', $c->id));

        $lignes = app(CreditService::class)->tableau($c->fresh());
        $this->assertCount(12, $lignes);
        $this->assertSame('payee', $lignes[0]['statut']);
        $this->assertSame('a_payer', $lignes[1]['statut']);
        $this->assertEquals(1000000, collect($lignes)->sum('capital'));
        $this->assertEquals(222000, collect($lignes)->sum('interets'));
        $this->assertEquals(18500, $lignes[0]['interets']);              // 222 000 / 12

        $this->get(route('client.echeancier', $c->id))->assertOk()
            ->assertSee('Échéancier')->assertSee('Capital restant')->assertSee('Imprimer');
    }

    public function test_seul_un_admin_modifie_les_taux(): void
    {
        $roso = ProduitCredit::where('nom', 'Roso')->first();
        $this->actingAs($this->agent)->get(route('produits.index'))->assertForbidden();
        $this->put(route('produits.update', $roso), ['taux_annuel' => 30])->assertForbidden();

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin)->get(route('produits.index'))->assertOk()->assertSee('Amboara');
        $this->put(route('produits.update', $roso), ['taux_annuel' => 21.90, 'actif' => 1])->assertSessionHasNoErrors();

        $this->assertEquals(21.90, $roso->fresh()->taux_annuel);
        $this->assertSame(1, JournalAction::where('action', 'produit.modification')->count());
    }

    public function test_simulateur_et_formulaire_pre_rempli(): void
    {
        $this->actingAs($this->agent)->get(route('registerr'))->assertOk()
            ->assertSee('Simulation pour le client')->assertSee('data-taux="26.40"', false);

        $this->get(route('client.nouveau', ['produit' => 'mihary', 'montant' => 2000000, 'duree' => 24]))->assertOk()
            ->assertSee('value="2000000"', false)->assertSee('value="24"', false)->assertSee('value="24.00"', false);
    }
}
