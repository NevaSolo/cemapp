<?php

namespace Tests\Feature;

use App\Models\AncienClient;
use App\Models\Client;
use App\Models\FinTerme;
use App\Models\Observation;
use App\Models\User;
use App\Services\CreditService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CreditTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 11, 26, 10));
        $this->user = User::factory()->create();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function donnees(array $surcharge = []): array
    {
        return array_merge([
            'id_client' => 'C001',
            'idp' => 'IDP1',
            'numero_compte' => '123456',
            'nom_prenom_titulaire' => 'Rakoto Jean',
            'adresse_titulaire' => 'Fianarantsoa',
            'date_naissance' => '1990-01-01',
            'credit' => 'Safidy',
            'nom_prenom_caution' => 'Rabe Paul',
            'adresse_caution' => 'Fianarantsoa',
            'lien' => 'Frère',
            'montant_demande' => 1200000,
            'montant_accorde' => 1200000,
            'mensualite' => 100000,
            'duree' => 12,
            'date_debut_echeance' => '2026-11-26',
            'profession' => 'Enseignant',
            'anciennete' => '5 ans',
            'penalisation' => 1, 'taux_interet' => 0,
        ], $surcharge);
    }

    private function creerClient(array $surcharge = []): Client
    {
        $this->actingAs($this->user)->post(route('client.add'), $this->donnees($surcharge))
            ->assertRedirect(route('client.create'))
            ->assertSessionHasNoErrors();

        return Client::where('id_client', $surcharge['id_client'] ?? 'C001')->firstOrFail();
    }

    public function test_les_pages_exigent_une_connexion(): void
    {
        foreach (['client.create', 'client.observation', 'clients.fin', 'client.statistique', 'client.ancien', 'registerr'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
    }

    public function test_ajout_client_cree_echeancier_et_historique(): void
    {
        $client = $this->creerClient();

        $this->assertSame(12, $client->dates()->count());
        $this->assertSame('2026-12-26', $client->dates()->orderBy('month_date')->first()->month_date);
        $this->assertSame('2027-11-26', $client->date_fin_echeance);
        $this->assertEquals(100000, $client->mois);
        $this->assertSame(1, AncienClient::count());
        $this->assertEquals(1200000, AncienClient::first()->montant_accorde);
    }

    public function test_fin_de_mois_sans_debordement(): void
    {
        $client = $this->creerClient(['date_debut_echeance' => '2026-10-31', 'duree' => 4]);

        $this->assertSame(
            ['2026-11-30', '2026-12-31', '2027-01-31', '2027-02-28'],
            $client->dates()->orderBy('month_date')->pluck('month_date')->all()
        );
    }

    public function test_doublon_refuse(): void
    {
        $this->creerClient();
        $this->post(route('client.add'), $this->donnees(['nom_prenom_titulaire' => 'Autre']))
            ->assertSessionHasErrors('id_client');
        $this->assertSame(1, Client::count());
    }

    public function test_paiement_dun_mois(): void
    {
        $client = $this->creerClient();

        $this->post(route('client.update', $client->id))->assertSessionHasNoErrors();

        $client->refresh();
        $this->assertSame(11, $client->dates()->count());
        $this->assertEquals(1100000, $client->montant_accorde);
        $this->assertSame(1, Observation::where('situation', CreditService::OBS_PAYE)->count());
    }

    public function test_dernier_paiement_cloture_le_credit_une_seule_fois(): void
    {
        $client = $this->creerClient(['duree' => 2, 'montant_accorde' => 200000]);

        $this->post(route('client.update', $client->id));
        $this->post(route('client.update', $client->id));
        $this->post(route('client.update', $client->id))->assertSessionHasErrors('msg');

        $this->assertSame(1, FinTerme::count());
        $this->assertSame('Terminé', AncienClient::first()->observation);
    }

    public function test_penalite_appliquee_une_seule_fois_par_jour(): void
    {
        $client = $this->creerClient(['date_debut_echeance' => '2026-10-20', 'duree' => 3, 'montant_accorde' => 300000]);
        // Échéance du 20/11 non payée -> 6 jours de retard au 26/11

        $this->get(route('client.create'))->assertOk();
        $this->get(route('client.create'))->assertOk(); // rechargement : pas de double pénalité

        $client->refresh();
        $penalite = 100000 * 1 / 100 * 6;
        $this->assertEquals(300000 + $penalite, $client->montant_accorde);
        $this->assertEquals(100000 + $penalite, $client->mensualite);
        $this->assertSame(1, Observation::where('situation', CreditService::OBS_IMPAYE)->count());

        // Le lendemain : seulement 1 jour supplémentaire
        Carbon::setTestNow(Carbon::create(2026, 11, 27, 10));
        app(CreditService::class)->appliquerPenalites();
        $client->refresh();
        $this->assertEquals(300000 + $penalite + 1000, $client->montant_accorde);

        // Paiement : la mensualité revient à sa valeur de base
        $this->post(route('client.update', $client->id));
        $client->refresh();
        $this->assertEquals(100000, $client->mensualite);
    }

    public function test_anticipation(): void
    {
        $client = $this->creerClient();

        $this->post(route('client.anticiper', $client->id))->assertSessionHasNoErrors();
        $this->post(route('client.anticiper', $client->id))->assertSessionHasErrors('msg');

        $client->refresh();
        $this->assertSame(0, $client->dates()->count());
        $this->assertEquals(0, (float) $client->montant_accorde); // crédit soldé
        $this->assertEquals(round(1200000 * 0.0117, 2), (float) $client->observations()->where('situation', 'Anticiper')->value('penalisation'));
        $this->post(route('client.update', $client->id))->assertSessionHasErrors('msg'); // plus rien à payer
        $this->assertSame(1, FinTerme::count());
    }

    public function test_modification_conserve_les_mois_payes(): void
    {
        $client = $this->creerClient();
        $this->post(route('client.update', $client->id));
        $this->post(route('client.update', $client->id));

        $this->put(route('client.modifier', $client->id), $this->donnees(['duree' => 10, 'date_debut_echeance' => '2026-11-26']))
            ->assertSessionHasNoErrors();

        $client->refresh();
        $this->assertSame(10, (int) $client->duree);
        $this->assertSame(8, $client->dates()->count()); // 10 - 2 déjà payés
        $this->assertEquals(1000000, $client->montant_accorde); // inchangé
    }

    public function test_modification_dun_credit_ancien_autorisee(): void
    {
        $client = $this->creerClient();
        Carbon::setTestNow(Carbon::create(2027, 6, 1, 10)); // > 62 jours plus tard

        $this->put(route('client.modifier', $client->id), $this->donnees(['adresse_titulaire' => 'Antananarivo']))
            ->assertSessionHasNoErrors();
        $this->assertSame('Antananarivo', $client->fresh()->adresse_titulaire);
    }

    public function test_suppression_ancien_client(): void
    {
        $this->creerClient();
        $ancien = AncienClient::first();

        $this->delete(route('delete.ancien', $ancien->id))->assertSessionHasNoErrors();
        $this->assertSame(0, AncienClient::count());
        $this->assertSame(1, Client::count()); // le crédit en cours n'est pas touché
    }

    public function test_toutes_les_pages_saffichent(): void
    {
        $client = $this->creerClient();
        $this->creerClient(['id_client' => 'C002', 'numero_compte' => '999', 'credit' => 'Avotra', 'date_debut_echeance' => '2026-10-01', 'nom_prenom_titulaire' => 'Rasoa Marie']);
        $this->post(route('client.update', $client->id));
        $ancien = AncienClient::first();

        $this->get(route('client.create'))->assertOk()->assertSee('Rakoto Jean');
        $this->get(route('client.create', ['search' => 'rakoto']))->assertOk()->assertSee('Rakoto Jean')->assertSee('(1)');
        $this->get(route('client.create', ['credit' => 'Avotra']))->assertOk()->assertDontSee('Rakoto Jean');
        $this->get(route('registerr'))->assertOk();
        $this->get(route('client.nouveau', 'safidy'))->assertOk()->assertDontSee('Détail de la garantie');
        $this->get(route('client.nouveau', 'avotra-ainga'))->assertOk()->assertSee('Détail de la garantie');
        $this->get(route('client.edit', $client->id))->assertOk()->assertSee('value="C001"', false);
        $this->get(route('client.observation'))->assertOk();
        $this->get(route('client.observation', ['situation' => 'impayer', 'search' => 'C002']))->assertOk();
        $this->get(route('clients.fin'))->assertOk();
        $this->get(route('client.statistique'))->assertOk();
        $this->get(route('client.statistique', ['annee' => 2026]))->assertOk();
        $this->get(route('client.search', ['annee_mois' => '2026-11']))->assertOk()->assertSee('Rakoto Jean');
        $this->get(route('client.search', ['date_debut' => '2026-01-01', 'date_fin' => '2026-12-31']))->assertOk();
        $this->get(route('client.ancien'))->assertOk();
        $this->get(route('client.ancienRegister'))->assertOk();
        $this->get(route('client.ancienModifier', $ancien->id))->assertOk();
    }

    public function test_pages_de_connexion(): void
    {
        $this->get('/')->assertOk();
        $this->get(route('login'))->assertOk();
    }

    public function test_inscription_publique_desactivee(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['name' => 'X', 'email' => 'x@x.mg', 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertNotFound();
        $this->assertSame(1, User::count());
    }

    public function test_seul_un_admin_gere_les_comptes(): void
    {
        $agent = User::factory()->create();
        $this->actingAs($agent)->get(route('utilisateurs.index'))->assertForbidden();
        $this->actingAs($agent)->post(route('utilisateurs.store'), [])->assertForbidden();
        $this->actingAs($agent)->get(route('client.create'))->assertOk()->assertDontSee('Utilisateurs</a>', false);

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin)->get(route('utilisateurs.index'))->assertOk()->assertSee($agent->email);
        $this->actingAs($admin)->get(route('utilisateurs.create'))->assertOk();

        $this->actingAs($admin)->post(route('utilisateurs.store'), [
            'name' => 'Nouvel Agent', 'email' => 'agent@cem.mg', 'password' => 'MotDePasse123', 'password_confirmation' => 'MotDePasse123',
        ])->assertRedirect(route('utilisateurs.index'));
        $nouveau = User::where('email', 'agent@cem.mg')->firstOrFail();
        $this->assertFalse($nouveau->is_admin);

        $this->actingAs($admin)->post(route('utilisateurs.admin', $nouveau));
        $this->assertTrue($nouveau->fresh()->is_admin);

        // Un admin ne peut ni se rétrograder ni se supprimer lui-même
        $this->actingAs($admin)->post(route('utilisateurs.admin', $admin));
        $this->assertTrue($admin->fresh()->is_admin);
        $this->actingAs($admin)->delete(route('utilisateurs.destroy', $admin));
        $this->assertNotNull($admin->fresh());

        $this->actingAs($admin)->delete(route('utilisateurs.destroy', $agent));
        $this->assertNull($agent->fresh());
    }

    public function test_photo_et_pieces_jointes_a_lajout(): void
    {
        Storage::fake('local');

        $client = $this->creerClient([
            'photo' => UploadedFile::fake()->image('identite.jpg', 400, 500),
            'pieces' => [
                UploadedFile::fake()->image('cin-recto.jpg'),
                UploadedFile::fake()->create('acte.pdf', 300, 'application/pdf'),
            ],
        ]);

        $this->assertNotNull($client->photo);
        Storage::disk('local')->assertExists($client->photo);
        $this->assertSame(2, $client->pieces()->count());
        $this->assertSame(['cin-recto.jpg', 'acte.pdf'], $client->pieces->pluck('nom_original')->all());

        $this->get(route('client.photo', $client))->assertOk();
        $this->get(route('client.piece', $client->pieces->first()))->assertOk();
        $this->get(route('client.create'))->assertOk()->assertSee('acte.pdf');
        $this->get(route('client.edit', $client->id))->assertOk()->assertSee('cin-recto.jpg');
    }

    public function test_fichiers_facultatifs_et_modifiables(): void
    {
        Storage::fake('local');
        $client = $this->creerClient(['pieces' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]]);
        $this->assertNull($client->photo); // facultative
        [$a, $b] = $client->pieces->all();

        // Ajoute une photo et une pièce, retire "a.jpg"
        $this->put(route('client.modifier', $client->id), $this->donnees([
            'photo' => UploadedFile::fake()->image('p.png'),
            'pieces' => [UploadedFile::fake()->image('c.jpg')],
            'supprimer_pieces' => [$a->id],
        ]))->assertSessionHasNoErrors();

        $client->refresh();
        $this->assertNotNull($client->photo);
        $this->assertSame(['b.jpg', 'c.jpg'], $client->pieces->pluck('nom_original')->all());
        Storage::disk('local')->assertMissing($a->chemin);

        // Retire la photo
        $ancienne = $client->photo;
        $this->put(route('client.modifier', $client->id), $this->donnees(['supprimer_photo' => 1]))->assertSessionHasNoErrors();
        $this->assertNull($client->fresh()->photo);
        Storage::disk('local')->assertMissing($ancienne);

        // Suppression du client : fichiers effacés
        $this->delete(route('delete.client', $client->id));
        Storage::disk('local')->assertDirectoryEmpty('clients');
        $this->assertSame(0, \App\Models\ClientPiece::count());
    }

    public function test_fichiers_refuses(): void
    {
        Storage::fake('local');

        $this->actingAs($this->user)->post(route('client.add'), $this->donnees([
            'photo' => UploadedFile::fake()->create('photo.pdf', 10, 'application/pdf'),
            'pieces' => [UploadedFile::fake()->create('virus.exe', 10), UploadedFile::fake()->create('gros.pdf', 20000, 'application/pdf')],
        ]))->assertSessionHasErrors(['photo', 'pieces.0', 'pieces.1']);

        $this->assertSame(0, Client::count());
    }

    public function test_fichiers_reserves_aux_utilisateurs_connectes(): void
    {
        Storage::fake('local');
        $client = $this->creerClient(['photo' => UploadedFile::fake()->image('x.jpg'), 'pieces' => [UploadedFile::fake()->image('y.jpg')]]);
        $piece = $client->pieces->first();

        $this->app['auth']->forgetGuards(); // simule un visiteur non connecté
        $this->get(route('client.photo', $client))->assertRedirect(route('login'));
        $this->get(route('client.piece', $piece))->assertRedirect(route('login'));
    }
}
