<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\JournalAction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class JournalTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 11, 27, 9));
        $this->agent = User::factory()->create(['name' => 'Agent Rabe']);
        $this->admin = User::factory()->create(['name' => 'Chef Rakoto']);
        $this->admin->forceFill(['is_admin' => true])->save();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function donnees(array $surcharge = []): array
    {
        return array_merge([
            'id_client' => 'C900', 'idp' => 'IDP9', 'numero_compte' => '999',
            'nom_prenom_titulaire' => 'Randria Hery', 'adresse_titulaire' => 'Fianarantsoa',
            'credit' => 'Safidy', 'nom_prenom_caution' => 'Rabe', 'adresse_caution' => 'Fianarantsoa',
            'montant_demande' => 600000, 'montant_accorde' => 600000, 'mensualite' => 50000, 'duree' => 12,
            'date_debut_echeance' => '2026-11-27', 'profession' => 'Commerçant', 'anciennete' => '2 ans', 'penalisation' => 1, 'taux_interet' => 0,
        ], $surcharge);
    }

    public function test_les_actions_sont_enregistrees_avec_leur_auteur(): void
    {
        Storage::fake('local');
        $this->actingAs($this->agent)->post(route('client.add'), $this->donnees([
            'pieces' => [UploadedFile::fake()->image('cin.jpg')],
        ]))->assertSessionHasNoErrors();
        $client = Client::firstOrFail();

        $this->put(route('client.modifier', $client->id), $this->donnees(['adresse_titulaire' => 'Antananarivo']));
        $this->post(route('client.update', $client->id));
        $this->delete(route('delete.client', $client->id));

        $this->assertSame(
            ['client.ajout', 'client.modification', 'credit.paiement', 'client.suppression'],
            JournalAction::orderBy('id')->pluck('action')->all()
        );

        $ajout = JournalAction::where('action', 'client.ajout')->first();
        $this->assertSame($this->agent->id, $ajout->user_id);
        $this->assertSame('Agent Rabe', $ajout->user_nom);
        $this->assertStringContainsString('Randria Hery', $ajout->description);
        $this->assertSame('cin.jpg', $ajout->details['fichiers']['Pièces ajoutées']);

        $modif = JournalAction::where('action', 'client.modification')->first();
        $this->assertSame(['Fianarantsoa', 'Antananarivo'], $modif->details['modifications']['adresse du titulaire']);
        $this->assertCount(1, $modif->details['modifications']); // seuls les champs réellement modifiés

        $this->assertStringContainsString('50 000 Ar', JournalAction::where('action', 'credit.paiement')->value('description'));
    }

    public function test_modification_sans_changement_non_journalisee(): void
    {
        $this->actingAs($this->agent)->post(route('client.add'), $this->donnees());
        $client = Client::firstOrFail();

        $this->put(route('client.modifier', $client->id), $this->donnees())->assertSessionHasNoErrors();
        $this->assertSame(0, JournalAction::where('action', 'client.modification')->count());
    }

    public function test_connexions_et_gestion_des_comptes(): void
    {
        $this->post(route('login'), ['email' => $this->agent->email, 'password' => 'mauvais']);
        $this->post(route('login'), ['email' => $this->agent->email, 'password' => 'password']);
        $this->post(route('logout'));

        $this->assertSame(['connexion_echouee', 'connexion', 'deconnexion'], JournalAction::orderBy('id')->pluck('action')->all());
        $this->assertNull(JournalAction::where('action', 'connexion_echouee')->value('user_id')); // tentative anonyme

        $this->actingAs($this->admin)->post(route('utilisateurs.admin', $this->agent));
        $this->delete(route('utilisateurs.destroy', $this->agent));

        $this->assertSame(1, JournalAction::where('action', 'utilisateur.role')->count());
        $this->assertSame(1, JournalAction::where('action', 'utilisateur.suppression')->count());
        // Le nom reste lisible même si le compte est supprimé
        $this->assertSame('Agent Rabe', JournalAction::where('action', 'connexion')->value('user_nom'));
        $this->assertNull(JournalAction::where('action', 'connexion')->value('user_id'));
    }

    public function test_page_reservee_aux_administrateurs(): void
    {
        $this->actingAs($this->agent)->post(route('client.add'), $this->donnees());

        $this->get(route('journal.index'))->assertForbidden();

        $this->actingAs($this->admin)->get(route('journal.index'))
            ->assertOk()
            ->assertSee('Randria Hery')
            ->assertSee('Agent Rabe');

        $this->get(route('journal.index', ['categorie' => 'connexions']))->assertOk()->assertDontSee('Randria Hery');
        $this->get(route('journal.index', ['utilisateur' => $this->admin->id]))->assertOk()->assertDontSee('Randria Hery');
        $this->get(route('journal.index', ['q' => 'Randria', 'du' => '2026-11-27', 'au' => '2026-11-27']))->assertOk()->assertSee('Randria Hery');
    }

    public function test_lien_du_menu_visible_seulement_pour_admin(): void
    {
        $this->actingAs($this->agent)->get(route('client.create'))->assertDontSee(route('journal.index'));
        $this->actingAs($this->admin)->get(route('client.create'))->assertSee(route('journal.index'));
    }

    public function test_accueil_affiche_la_connexion_en_francais(): void
    {
        $this->get('/')->assertOk()->assertSee('Connexion')->assertSee('Mot de passe oublié ?');
        $this->from('/')->post(route('login'), ['email' => $this->agent->email, 'password' => 'mauvais'])
            ->assertSessionHasErrors(['email' => 'Adresse e-mail ou mot de passe incorrect.']);
        $this->actingAs($this->agent)->get('/')->assertRedirect(route('client.create'));
    }

    public function test_admin_attribue_un_mot_de_passe_provisoire(): void
    {
        $this->actingAs($this->agent)->post(route('utilisateurs.motdepasse', $this->admin))->assertForbidden();

        $this->actingAs($this->admin)->post(route('utilisateurs.motdepasse', $this->agent))
            ->assertSessionHas('mot_de_passe');
        $provisoire = session('mot_de_passe')['valeur'];
        $this->assertSame(12, strlen($provisoire));
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check($provisoire, $this->agent->fresh()->password));
        $this->assertSame(1, JournalAction::where('action', 'utilisateur.motdepasse')->count());
        $this->assertStringNotContainsString($provisoire, JournalAction::where('action', 'utilisateur.motdepasse')->value('description'));
    }

    public function test_agent_change_son_mot_de_passe_depuis_mon_profil(): void
    {
        $this->actingAs($this->agent)->get(route('profil'))->assertOk()->assertSee('Changer mon mot de passe');

        $this->from(route('profil'))->put(route('user-password.update'), [
            'current_password' => 'faux', 'password' => 'NouveauMdp2026', 'password_confirmation' => 'NouveauMdp2026',
        ])->assertSessionHasErrorsIn('updatePassword', ['current_password' => 'Le mot de passe actuel est incorrect.']);

        $this->from(route('profil'))->put(route('user-password.update'), [
            'current_password' => 'password', 'password' => 'NouveauMdp2026', 'password_confirmation' => 'NouveauMdp2026',
        ])->assertRedirect(route('profil'))->assertSessionHas('status', 'password-updated');
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('NouveauMdp2026', $this->agent->fresh()->password));
    }
}
