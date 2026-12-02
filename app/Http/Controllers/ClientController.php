<?php

namespace App\Http\Controllers;

use App\Models\AncienClient;
use App\Models\Client;
use App\Models\Date;
use App\Models\Observation;
use App\Models\ProduitCredit;
use App\Services\CreditService;
use App\Services\FichiersClient;
use App\Services\Journal;
use App\Services\Recouvrement;
use App\Support\Telephone;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ClientController extends Controller
{
    /** Nombre maximum de jours dans le passé pour la date de début d'un nouveau crédit. */
    private const JOURS_MAX_ANTERIORITE = 62;

    public function __construct(private CreditService $credits, private FichiersClient $fichiers)
    {
    }

    /* =====================================================================
     |  Crédits en cours (tableau de bord)
     * ===================================================================== */

    public function createForm(Request $request)
    {
        // Les pénalités ne sont appliquées qu'une fois par jour et par client (idempotent)
        $nbPenalises = $this->credits->appliquerPenalites();
        if ($nbPenalises > 0) {
            Journal::enregistrer('credit.penalites', "Pénalités de retard appliquées à {$nbPenalises} client(s) (calcul automatique).");
        }

        $aujourdhui = Carbon::today();
        $recherche = $request->input('search');
        $typeCredit = $request->input('credit');

        $clients = Client::withCount(['observations as anticipe' => fn ($q) => $q->where('situation', CreditService::OBS_ANTICIPE)])
            ->with(['pieces', 'relances', 'dates' => fn ($q) => $q->where('situation', CreditService::SITUATION_A_PAYER)->orderBy('month_date')])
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

        // Résumé des relances : affiché à la première ouverture du jour
        $resumeDuJour = null;
        if ($request->session()->get('resume_vu') !== $aujourdhui->toDateString()) {
            $request->session()->put('resume_vu', $aujourdhui->toDateString());
            $resumeDuJour = app(Recouvrement::class)->compteurs();
        }

        return view('client.create', compact(
            'clients', 'echeancesDuJour', 'echeancesEnRetard', 'stats', 'recherche', 'typeCredit', 'typesCredit', 'resumeDuJour'
        ));
    }

    /** Ancienne URL de recherche : redirige vers le tableau de bord filtré. */
    public function filtrage(Request $request)
    {
        return redirect()->route('client.create', $request->only('search', 'credit'));
    }

    /** Choix du produit de crédit (Safidy, Avotra Ainga, Mihary, Roso, Amboara). */
    public function choixProduit()
    {
        return view('client.register', ['produits' => ProduitCredit::actifs()->get()]);
    }

    public function nouveau(Request $request, ProduitCredit $produit)
    {
        abort_unless($produit->actif, 404);

        // Montant et durée repris du simulateur de la page de choix
        $montant = $request->integer('montant') > 0 ? $request->integer('montant') : null;
        $duree = $request->integer('duree') > 0 ? min(600, $request->integer('duree')) : null;

        return view('client.form', [
            'client' => new Client([
                'credit' => $produit->nom, 'taux_interet' => $produit->taux_annuel,
                'montant_demande' => $montant, 'montant_accorde' => $montant, 'duree' => $duree,
            ]),
            'produit' => $produit,
        ]);
    }

    /** Anciennes adresses. */
    public function choiseSafidy()
    {
        return redirect()->route('client.nouveau', 'safidy');
    }

    public function choiseAvotra()
    {
        return redirect()->route('client.nouveau', 'avotra-ainga');
    }

    /** Tableau des échéances d'un client (imprimable). */
    public function echeancier($id)
    {
        $client = Client::findOrFail($id);

        return view('client.echeancier', [
            'client' => $client,
            'lignes' => $this->credits->tableau($client),
            'anticipe' => $this->credits->estAnticipe($client),
        ]);
    }

    public function addClient(Request $request)
    {
        $data = $this->avecTelephones($request->validate($this->regles(nouveau: true), $this->messages(), $this->attributs()));

        $data = $this->avecInterets($data);

        $client = DB::transaction(function () use ($data, $request) {
            $data['date_fin_echeance'] = CreditService::dateFinEcheance($data['date_debut_echeance'], $data['duree']);
            $data['montant'] = $data['montant_accorde'];   // capital accordé
            $data['montant_accorde'] = $data['montant'] + (float) ($data['interets'] ?? 0); // reste à payer = capital + intérêts
            $data['mois'] = $data['mensualite'];           // mensualité de base (sans pénalité)

            $client = Client::create($data);
            $this->credits->creerEcheances($client);
            $fichiers = $this->fichiers->synchroniser($client, $request);

            // Historique ("Ancien client")
            AncienClient::create(array_merge($client->only([
                'id_client', 'numero_compte', 'idp', 'date_debut_echeance', 'nom_prenom_titulaire',
                'adresse_titulaire', 'date_naissance', 'credit', 'nom_prenom_caution', 'adresse_caution', 'lien',
                'montant_demande', 'montant', 'taux_interet', 'interets', 'mensualite', 'date_fin_echeance', 'duree', 'etat',
                'garantie', 'detail', 'profession', 'statut', 'entreprise', 'anciennete', 'encours', 'penalisation',
            ]), ['montant_accorde' => $client->montant, 'observation' => 'En cours']));

            Journal::enregistrer('client.ajout', sprintf(
                'Ajout du client %s (%s) : crédit %s de %s Ar sur %d mois%s, mensualité %s Ar.',
                $client->nom_prenom_titulaire, $client->id_client, $client->credit,
                number_format((float) $client->montant, 0, ',', ' '), $client->duree,
                $client->taux_interet !== null ? ' à ' . number_format((float) $client->taux_interet, 2, ',', ' ') . ' %' : '',
                number_format((float) $client->mois, 0, ',', ' ')
            ), $client, array_filter(['fichiers' => $fichiers]));

            return $client;
        });

        return redirect()->route('client.create')
            ->with('success', "Client {$client->nom_prenom_titulaire} ajouté avec succès ({$client->duree} échéances créées).");
    }

    public function edit($id)
    {
        $client = Client::findOrFail($id);

        return view('client.form', ['client' => $client, 'produit' => ProduitCredit::parNom($client->credit)]);
    }

    public function modifier(Request $request, $id)
    {
        $client = Client::findOrFail($id);
        $data = $this->avecInterets($this->avecTelephones($request->validate($this->regles(nouveau: false, ignorerId: $client->id), $this->messages(), $this->attributs())));

        DB::transaction(function () use ($client, $data, $request) {
            $avant = $client->getRawOriginal();
            $fichiers = $this->fichiers->synchroniser($client, $request);
            $historique = $this->credits->historique($client);

            $ancienDebut = Carbon::parse($client->date_debut_echeance)->toDateString();
            $ancienneDuree = (int) $client->duree;
            $ancienTotal = (float) $client->montant + (float) $client->interets;
            $ancienneBase = (float) ($client->mois ?: $client->mensualite);

            // Les champs du formulaire "Montant accordé" et "Mensualité" sont les valeurs d'origine :
            // on répercute la différence sur le reste à payer et la mensualité courante (pénalités conservées).
            $nouveauMontant = (float) $data['montant_accorde'];
            $nouveauTotal = $nouveauMontant + (float) ($data['interets'] ?? 0);
            $nouvelleBase = (float) $data['mensualite'];
            $data['montant'] = $nouveauMontant;
            $data['montant_accorde'] = max(0, (float) $client->montant_accorde + ($nouveauTotal - $ancienTotal));
            $data['mois'] = $nouvelleBase;
            $data['mensualite'] = (float) $client->mensualite + ($nouvelleBase - $ancienneBase);
            $data['date_fin_echeance'] = CreditService::dateFinEcheance($data['date_debut_echeance'], $data['duree']);

            $client->update($data);

            $modifs = Journal::differences($avant, $client, ['montant' => 'montant accordé', 'mois' => 'mensualité', 'interets' => 'intérêts']
                + array_diff_key($this->attributs(), array_flip(['montant_accorde', 'mensualite', 'date_fin_echeance'])));
            if ($modifs || $fichiers) {
                Journal::enregistrer('client.modification',
                    "Modification du client {$client->nom_prenom_titulaire} ({$client->id_client}).",
                    $client, array_filter(['modifications' => $modifs, 'fichiers' => $fichiers]));
            }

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
                'montant_demande', 'montant', 'taux_interet', 'interets', 'date_fin_echeance', 'duree', 'etat', 'garantie', 'detail',
                'profession', 'statut', 'entreprise', 'anciennete', 'encours', 'penalisation',
            ]), ['montant_accorde' => $client->montant, 'mensualite' => $client->mois]));
        });

        return redirect()->route('client.create')->with('success', 'Client modifié avec succès.');
    }

    public function deleteClient($id)
    {
        $client = Client::findOrFail($id);
        $nom = $client->nom_prenom_titulaire;
        $this->fichiers->toutSupprimer($client);
        $client->delete(); // échéances, observations et pièces jointes supprimées en cascade

        Journal::enregistrer('client.suppression', sprintf(
            'Suppression du client %s (%s), reste à payer %s Ar.',
            $nom, $client->id_client, number_format((float) $client->montant_accorde, 0, ',', ' ')
        ), $client);

        return back()->with('success', "Client {$nom} supprimé.");
    }

    /* =====================================================================
     |  Opérations sur un crédit
     * ===================================================================== */

    public function update($id)
    {
        $client = Client::findOrFail($id);
        $montantPaye = (float) $client->mensualite;
        $echeance = $client->dates()->where('situation', CreditService::SITUATION_A_PAYER)->orderBy('month_date')->value('month_date');
        $erreur = $this->credits->payerMois($client);

        if ($erreur) {
            return back()->withErrors(['msg' => $erreur]);
        }

        $client->refresh();
        Journal::enregistrer('credit.paiement', sprintf(
            'Paiement de %s Ar pour %s (%s), échéance du %s. Reste : %s Ar.',
            number_format($montantPaye, 0, ',', ' '), $client->nom_prenom_titulaire, $client->id_client,
            $echeance ? Carbon::parse($echeance)->format('d/m/Y') : '—',
            number_format((float) $client->montant_accorde, 0, ',', ' ')
        ), $client);
        $message = "Paiement enregistré : {$client->nom_prenom_titulaire} a payé sa mensualité.";
        if (! $client->dates()->exists()) {
            $message .= ' Crédit terminé : le client a été ajouté à « Fin de terme ».';
        }

        return back()->with('success', $message);
    }

    public function anticiper($id)
    {
        $client = Client::findOrFail($id);
        $reste = (float) $client->montant_accorde;
        $total = $this->credits->montantAnticipation($client);
        $erreur = $this->credits->anticiper($client);

        if ($erreur) {
            return back()->withErrors(['msg' => $erreur]);
        }

        $client->refresh();
        $ar = fn ($v) => number_format($v, 0, ',', ' ') . ' Ar';
        Journal::enregistrer('credit.anticipation', sprintf(
            'Remboursement anticipé de %s (%s) : %s encaissés (reste %s + frais %s %% de %s). Crédit soldé.',
            $client->nom_prenom_titulaire, $client->id_client,
            $ar($total), $ar($reste), CreditService::TAUX_ANTICIPATION, $ar($total - $reste)
        ), $client);

        return back()->with('success', sprintf(
            'Remboursement anticipé enregistré : %s a soldé son crédit en payant %s (dont %s de frais).',
            $client->nom_prenom_titulaire, $ar($total), $ar($total - $reste)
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
        $ancien = AncienClient::create($data);
        Journal::enregistrer('ancien.ajout', "Ajout à l'historique clients : {$ancien->nom_prenom_titulaire} ({$ancien->id_client}).", $ancien);

        return redirect()->route('client.ancien')->with('success', 'Ancien client ajouté avec succès.');
    }

    public function editAncien($id)
    {
        return view('client.ancienForm', ['ancien' => AncienClient::findOrFail($id)]);
    }

    public function modifierAncienClient(Request $request, $id)
    {
        $ancien = AncienClient::findOrFail($id);
        $avant = $ancien->getRawOriginal();
        $ancien->update($request->validate($this->reglesAncien(), $this->messages(), $this->attributs()));

        $modifs = Journal::differences($avant, $ancien, $this->attributs() + ['observation' => 'observation']);
        if ($modifs) {
            Journal::enregistrer('ancien.modification', "Modification de l'historique client {$ancien->nom_prenom_titulaire} ({$ancien->id_client}).",
                $ancien, ['modifications' => $modifs]);
        }

        return redirect()->route('client.ancien')->with('success', 'Ancien client modifié avec succès.');
    }

    public function deleteClientAncien($id)
    {
        $ancien = AncienClient::findOrFail($id);
        $ancien->delete();
        Journal::enregistrer('ancien.suppression', "Suppression de l'historique client {$ancien->nom_prenom_titulaire} ({$ancien->id_client}).", $ancien);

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
            'telephone' => 'nullable|string|max:50',
            'date_naissance' => 'nullable|date|before:today',
            'credit' => 'required|string|max:255',
            'nom_prenom_caution' => 'required|string|max:255',
            'adresse_caution' => 'required|string|max:255',
            'telephone_caution' => 'nullable|string|max:50',
            'lien' => 'nullable|string|max:255',
            'montant_demande' => 'required|numeric|min:0',
            'montant_accorde' => 'required|numeric|min:0',
            'taux_interet' => [$nouveau ? 'required' : 'nullable', 'numeric', 'min:0', 'max:100'],
            'mensualite' => 'nullable|required_without:taux_interet|numeric|min:0',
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
        ] + FichiersClient::regles();
    }

    /** Avec un taux : intérêts et mensualité calculés (méthode CEM) ; sans taux (anciens crédits) : mensualité saisie. */
    private function avecInterets(array $data): array
    {
        if (isset($data['taux_interet']) && $data['taux_interet'] !== '') {
            $calcul = CreditService::calculerInterets((float) $data['montant_accorde'], (float) $data['taux_interet'], (int) $data['duree']);
            $data['interets'] = $calcul['interets'];
            $data['mensualite'] = $calcul['mensualite'];
        } else {
            $data['taux_interet'] = null;
            $data['interets'] = null;
        }

        return $data;
    }

    /** Met les numéros au format « 033 12 345 67 » ; à défaut, reprend celui tapé dans l'adresse. */
    private function avecTelephones(array $data): array
    {
        $data['telephone'] = Telephone::normaliser($data['telephone'] ?? null) ?? Telephone::extraire($data['adresse_titulaire'] ?? null);
        $data['telephone_caution'] = Telephone::normaliser($data['telephone_caution'] ?? null) ?? Telephone::extraire($data['adresse_caution'] ?? null);

        return $data;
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
            ...FichiersClient::messages(),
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
            'telephone' => 'téléphone',
            'telephone_caution' => 'téléphone de la caution',
            'date_naissance' => 'date de naissance',
            'credit' => 'crédit',
            'nom_prenom_caution' => 'nom et prénom de la caution',
            'adresse_caution' => 'adresse de la caution',
            'lien' => 'lien avec le débiteur',
            'montant_demande' => 'montant demandé',
            'montant_accorde' => 'montant accordé',
            'montant' => 'montant accordé',
            'mensualite' => 'mensualité',
            'taux_interet' => 'taux d\'intérêt',
            'duree' => 'durée',
            'profession' => 'profession',
            'anciennete' => 'ancienneté',
            'penalisation' => 'pénalisation',
        ];
    }
}
