<?php

namespace App\Http\Controllers;

use App\Models\AncienClient;
use App\Models\Client;
use App\Models\Date;
use App\Models\Observation;
use App\Services\CreditService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ClientController extends Controller
{
    /** Nombre maximum de jours dans le passé pour la date de début d'un nouveau crédit. */
    private const JOURS_MAX_ANTERIORITE = 62;

    public function __construct(private CreditService $credits)
    {
    }

    /* =====================================================================
     |  Crédits en cours (tableau de bord)
     * ===================================================================== */

    public function createForm(Request $request)
    {
        // Les pénalités ne sont appliquées qu'une fois par jour et par client (idempotent)
        $this->credits->appliquerPenalites();

        $aujourdhui = Carbon::today();
        $recherche = $request->input('search');
        $typeCredit = $request->input('credit');

        $clients = Client::with(['dates' => fn ($q) => $q->where('situation', CreditService::SITUATION_A_PAYER)->orderBy('month_date')])
            ->recherche($recherche)
            ->when($typeCredit, fn ($q) => $q->where('credit', $typeCredit))
            ->orderBy('nom_prenom_titulaire')
            ->paginate(25)
            ->withQueryString();

        $echeancesDuJour = Date::with('client')
            ->where('situation', CreditService::SITUATION_A_PAYER)
            ->whereDate('month_date', $aujourdhui)
            ->get();

        $echeancesEnRetard = Date::with('client')
            ->where('situation', CreditService::SITUATION_A_PAYER)
            ->whereDate('month_date', '<', $aujourdhui)
            ->orderBy('month_date')
            ->get();

        $stats = [
            'clients' => Client::count(),
            'aujourdhui' => $echeancesDuJour->count(),
            'retard' => $echeancesEnRetard->pluck('client_id')->unique()->count(),
            'reste' => Client::sum('montant_accorde'),
        ];

        $typesCredit = Client::query()->distinct()->orderBy('credit')->pluck('credit');

        return view('client.create', compact(
            'clients', 'echeancesDuJour', 'echeancesEnRetard', 'stats', 'recherche', 'typeCredit', 'typesCredit'
        ));
    }

    /** Ancienne URL de recherche : redirige vers le tableau de bord filtré. */
    public function filtrage(Request $request)
    {
        return redirect()->route('client.create', $request->only('search', 'credit'));
    }

    public function choiseSafidy()
    {
        return view('client.form', ['client' => new Client(['credit' => 'Safidy']), 'type' => 'Safidy']);
    }

    public function choiseAvotra()
    {
        return view('client.form', ['client' => new Client(['credit' => 'Avotra']), 'type' => 'Avotra']);
    }

    public function addClient(Request $request)
    {
        $data = $request->validate($this->regles(nouveau: true), $this->messages(), $this->attributs());

        $client = DB::transaction(function () use ($data) {
            $data['date_fin_echeance'] = CreditService::dateFinEcheance($data['date_debut_echeance'], $data['duree']);
            $data['montant'] = $data['montant_accorde'];   // montant accordé d'origine
            $data['mois'] = $data['mensualite'];           // mensualité de base (sans pénalité)

            $client = Client::create($data);
            $this->credits->creerEcheances($client);

            // Historique ("Ancien client")
            AncienClient::create(array_merge($client->only([
                'id_client', 'numero_compte', 'idp', 'date_debut_echeance', 'nom_prenom_titulaire',
                'adresse_titulaire', 'date_naissance', 'credit', 'nom_prenom_caution', 'adresse_caution', 'lien',
                'montant_demande', 'montant_accorde', 'montant', 'mensualite', 'date_fin_echeance', 'duree', 'etat',
                'garantie', 'detail', 'profession', 'statut', 'entreprise', 'anciennete', 'encours', 'penalisation',
            ]), ['observation' => 'En cours']));

            return $client;
        });

        return redirect()->route('client.create')
            ->with('success', "Client {$client->nom_prenom_titulaire} ajouté avec succès ({$client->duree} échéances créées).");
    }

    public function edit($id)
    {
        $client = Client::findOrFail($id);

        return view('client.form', ['client' => $client, 'type' => $client->credit]);
    }

    public function modifier(Request $request, $id)
    {
        $client = Client::findOrFail($id);
        $data = $request->validate($this->regles(nouveau: false, ignorerId: $client->id), $this->messages(), $this->attributs());

        DB::transaction(function () use ($client, $data) {
            $historique = $this->credits->historique($client);

            $ancienDebut = Carbon::parse($client->date_debut_echeance)->toDateString();
            $ancienneDuree = (int) $client->duree;
            $ancienMontant = (float) $client->montant;
            $ancienneBase = (float) ($client->mois ?: $client->mensualite);

            // Les champs du formulaire "Montant accordé" et "Mensualité" sont les valeurs d'origine :
            // on répercute la différence sur le reste à payer et la mensualité courante (pénalités conservées).
            $nouveauMontant = (float) $data['montant_accorde'];
            $nouvelleBase = (float) $data['mensualite'];
            $data['montant'] = $nouveauMontant;
            $data['montant_accorde'] = max(0, (float) $client->montant_accorde + ($nouveauMontant - $ancienMontant));
            $data['mois'] = $nouvelleBase;
            $data['mensualite'] = (float) $client->mensualite + ($nouvelleBase - $ancienneBase);
            $data['date_fin_echeance'] = CreditService::dateFinEcheance($data['date_debut_echeance'], $data['duree']);

            $client->update($data);

            // Échéancier : régénéré seulement si la date de début ou la durée change,
            // en conservant le nombre d'échéances déjà payées.
            if ($ancienDebut !== $data['date_debut_echeance'] || $ancienneDuree !== (int) $data['duree']) {
                $restantes = $client->dates()->where('situation', CreditService::SITUATION_A_PAYER)->count();
                $payees = max(0, $ancienneDuree - $restantes);
                $client->dates()->delete();
                $this->credits->creerEcheances($client, $payees);
            }

            $historique?->update(array_merge($client->only([
                'id_client', 'numero_compte', 'idp', 'date_debut_echeance', 'nom_prenom_titulaire',
                'adresse_titulaire', 'date_naissance', 'credit', 'nom_prenom_caution', 'adresse_caution', 'lien',
                'montant_demande', 'montant', 'date_fin_echeance', 'duree', 'etat', 'garantie', 'detail',
                'profession', 'statut', 'entreprise', 'anciennete', 'encours', 'penalisation',
            ]), ['montant_accorde' => $client->montant, 'mensualite' => $client->mois]));
        });

        return redirect()->route('client.create')->with('success', 'Client modifié avec succès.');
    }

    public function deleteClient($id)
    {
        $client = Client::findOrFail($id);
        $nom = $client->nom_prenom_titulaire;
        $client->delete(); // échéances et observations supprimées en cascade

        return back()->with('success', "Client {$nom} supprimé.");
    }

    /* =====================================================================
     |  Opérations sur un crédit
     * ===================================================================== */

    public function update($id)
    {
        $client = Client::findOrFail($id);
        $erreur = $this->credits->payerMois($client);

        if ($erreur) {
            return back()->withErrors(['msg' => $erreur]);
        }

        $client->refresh();
        $message = "Paiement enregistré : {$client->nom_prenom_titulaire} a payé sa mensualité.";
        if (! $client->dates()->exists()) {
            $message .= ' Crédit terminé : le client a été ajouté à « Fin de terme ».';
        }

        return back()->with('success', $message);
    }

    public function anticiper($id)
    {
        $client = Client::findOrFail($id);
        $erreur = $this->credits->anticiper($client);

        if ($erreur) {
            return back()->withErrors(['msg' => $erreur]);
        }

        $client->refresh();

        return back()->with('success', sprintf(
            'Remboursement anticipé enregistré pour %s. Montant dû (frais %s %% inclus) : %s Ar.',
            $client->nom_prenom_titulaire,
            CreditService::TAUX_ANTICIPATION,
            number_format((float) $client->montant_accorde, 2, ',', ' ')
        ));
    }

    public function getDates($id)
    {
        return response()->json(Date::where('client_id', $id)->orderBy('month_date')->get());
    }

    /* =====================================================================
     |  Observations
     * ===================================================================== */

    public function show(Request $request)
    {
        $recherche = $request->input('search');
        $situation = $request->input('situation');
        $date = $request->input('date');

        $observations = Observation::with('client')
            ->when($recherche, fn ($q) => $q->whereHas('client', fn ($c) => $c->recherche($recherche)))
            ->when($situation, fn ($q) => $q->where('situation', $situation))
            ->when($date, fn ($q) => $q->whereDate('date_observation', $date))
            ->orderByDesc('date_observation')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        $observationsCount = $this->countObservations();

        return view('client.observation', compact('observations', 'observationsCount', 'recherche', 'situation', 'date'));
    }

    public function countObservations(): array
    {
        $parSituation = Observation::select('situation', DB::raw('COUNT(*) as total'))
            ->groupBy('situation')
            ->pluck('total', 'situation')
            ->mapWithKeys(fn ($v, $k) => [mb_strtolower($k) => $v]);

        return [
            'impayes' => $parSituation[mb_strtolower(CreditService::OBS_IMPAYE)] ?? 0,
            'anticipations' => $parSituation[mb_strtolower(CreditService::OBS_ANTICIPE)] ?? 0,
            'payer' => $parSituation[mb_strtolower(CreditService::OBS_PAYE)] ?? 0,
        ];
    }

    /* =====================================================================
     |  Anciens clients (historique de tous les crédits)
     * ===================================================================== */

    public function vueAncien(Request $request)
    {
        $recherche = $request->input('search');
        $ancienClient = AncienClient::recherche($recherche, ['observation'])
            ->orderByDesc('date_debut_echeance')
            ->paginate(25)
            ->withQueryString();

        return view('client.ancien', compact('ancienClient', 'recherche'));
    }

    public function filtrageAncien(Request $request)
    {
        return redirect()->route('client.ancien', $request->only('search'));
    }

    public function ancienRegister()
    {
        return view('client.ancienForm', ['ancien' => new AncienClient()]);
    }

    public function addClientAncien(Request $request)
    {
        $data = $request->validate($this->reglesAncien(), $this->messages(), $this->attributs());
        AncienClient::create($data);

        return redirect()->route('client.ancien')->with('success', 'Ancien client ajouté avec succès.');
    }

    public function editAncien($id)
    {
        return view('client.ancienForm', ['ancien' => AncienClient::findOrFail($id)]);
    }

    public function modifierAncienClient(Request $request, $id)
    {
        $ancien = AncienClient::findOrFail($id);
        $ancien->update($request->validate($this->reglesAncien(), $this->messages(), $this->attributs()));

        return redirect()->route('client.ancien')->with('success', 'Ancien client modifié avec succès.');
    }

    public function deleteClientAncien($id)
    {
        AncienClient::findOrFail($id)->delete();

        return back()->with('success', 'Ancien client supprimé.');
    }

    /* =====================================================================
     |  Validation
     * ===================================================================== */

    private function regles(bool $nouveau, ?int $ignorerId = null): array
    {
        $dateDebut = ['required', 'date'];
        if ($nouveau) {
            $dateDebut[] = 'after_or_equal:' . now()->subDays(self::JOURS_MAX_ANTERIORITE)->toDateString();
        }

        return [
            'id_client' => ['required', 'string', 'max:255', Rule::unique('clients', 'id_client')->ignore($ignorerId)],
            'numero_compte' => ['required', 'string', 'max:255', Rule::unique('clients', 'numero_compte')->ignore($ignorerId)],
            'idp' => 'required|string|max:255',
            'date_debut_echeance' => $dateDebut,
            'nom_prenom_titulaire' => 'required|string|max:255',
            'adresse_titulaire' => 'required|string|max:255',
            'date_naissance' => 'nullable|date|before:today',
            'credit' => 'required|string|max:255',
            'nom_prenom_caution' => 'required|string|max:255',
            'adresse_caution' => 'required|string|max:255',
            'lien' => 'nullable|string|max:255',
            'montant_demande' => 'required|numeric|min:0',
            'montant_accorde' => 'required|numeric|min:0',
            'mensualite' => 'required|numeric|min:0',
            'duree' => 'required|integer|min:1|max:600',
            'profession' => 'required|string|max:255',
            'entreprise' => 'nullable|string|max:255',
            'statut' => 'nullable|string|max:255',
            'anciennete' => 'required|string|max:255',
            'encours' => 'nullable|string|max:255',
            'penalisation' => 'required|numeric|min:0|max:100',
            'garantie' => 'nullable|string|max:255',
            'etat' => 'nullable|string|max:255',
            'detail' => 'nullable|string|max:255',
        ];
    }

    private function reglesAncien(): array
    {
        return [
            'id_client' => 'required|string|max:255',
            'numero_compte' => 'required|string|max:255',
            'idp' => 'nullable|string|max:255',
            'date_debut_echeance' => 'required|date',
            'date_fin_echeance' => 'required|date|after_or_equal:date_debut_echeance',
            'nom_prenom_titulaire' => 'required|string|max:255',
            'adresse_titulaire' => 'required|string|max:255',
            'date_naissance' => 'nullable|date|before:today',
            'credit' => 'required|string|max:255',
            'nom_prenom_caution' => 'required|string|max:255',
            'adresse_caution' => 'required|string|max:255',
            'lien' => 'nullable|string|max:255',
            'montant_demande' => 'nullable|numeric|min:0',
            'montant' => 'required|numeric|min:0',
            'mensualite' => 'required|numeric|min:0',
            'duree' => 'required|integer|min:1|max:600',
            'profession' => 'nullable|string|max:255',
            'entreprise' => 'nullable|string|max:255',
            'statut' => 'nullable|string|max:255',
            'anciennete' => 'nullable|string|max:255',
            'encours' => 'nullable|string|max:255',
            'garantie' => 'nullable|string|max:255',
            'etat' => 'nullable|string|max:255',
            'detail' => 'nullable|string|max:255',
            'observation' => 'nullable|string|max:255',
        ];
    }

    private function messages(): array
    {
        return [
            'required' => 'Le champ « :attribute » est obligatoire.',
            'date' => 'Le champ « :attribute » doit être une date valide.',
            'numeric' => 'Le champ « :attribute » doit être un nombre (utilisez le point pour les décimales).',
            'integer' => 'Le champ « :attribute » doit être un nombre entier.',
            'min' => 'Le champ « :attribute » doit être au moins :min.',
            'max' => 'Le champ « :attribute » ne doit pas dépasser :max.',
            'unique' => 'Ce « :attribute » a déjà un crédit en cours. Le client doit terminer ses mensualités '
                . '(et être retiré de la liste) avant un nouveau crédit.',
            'before' => 'Le champ « :attribute » doit être une date passée.',
            'after_or_equal' => 'Le champ « :attribute » ne doit pas être antérieur au :date.',
            'date_debut_echeance.after_or_equal' => 'La date de début ne doit pas être antérieure de plus de '
                . self::JOURS_MAX_ANTERIORITE . ' jours à aujourd\'hui.',
        ];
    }

    private function attributs(): array
    {
        return [
            'id_client' => 'ID client',
            'numero_compte' => 'numéro de compte',
            'idp' => 'IDP',
            'date_debut_echeance' => 'date de début d\'échéance',
            'date_fin_echeance' => 'date de fin d\'échéance',
            'nom_prenom_titulaire' => 'nom et prénom du titulaire',
            'adresse_titulaire' => 'adresse du titulaire',
            'date_naissance' => 'date de naissance',
            'credit' => 'crédit',
            'nom_prenom_caution' => 'nom et prénom de la caution',
            'adresse_caution' => 'adresse de la caution',
            'lien' => 'lien avec le débiteur',
            'montant_demande' => 'montant demandé',
            'montant_accorde' => 'montant accordé',
            'montant' => 'montant accordé',
            'mensualite' => 'mensualité',
            'duree' => 'durée',
            'profession' => 'profession',
            'anciennete' => 'ancienneté',
            'penalisation' => 'pénalisation',
        ];
    }
}
