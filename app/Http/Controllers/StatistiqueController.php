<?php

namespace App\Http\Controllers;

use App\Models\AncienClient;
use App\Models\FinTerme;
use Carbon\Carbon;
use Illuminate\Http\Request;

class StatistiqueController extends Controller
{
    private const MOIS = [
        1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril', 5 => 'Mai', 6 => 'Juin',
        7 => 'Juillet', 8 => 'Août', 9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre',
    ];

    /**
     * Tableau de bord statistique, calculé sur l'historique complet des crédits (table ancien_clients).
     * Le regroupement est fait en PHP pour rester indépendant du moteur SQL.
     */
    public function index(Request $request)
    {
        $annee = $request->integer('annee') ?: null;

        $noms = \App\Models\ProduitCredit::pluck('nom')->mapWithKeys(fn ($n) => [mb_strtolower($n) => $n])->all();
        $credits = AncienClient::query()
            ->get(['id', 'credit', 'montant', 'date_debut_echeance'])
            ->map(function ($c) {
                $d = Carbon::parse($c->date_debut_echeance);
                $c->annee = $d->year;
                $c->mois_num = $d->month;
                $c->type = $noms[mb_strtolower(trim((string) $c->credit))] ?? ucfirst(mb_strtolower(trim((string) $c->credit)));
                return $c;
            });

        $annees = $credits->pluck('annee')->unique()->sortDesc()->values();
        $selection = $annee ? $credits->where('annee', $annee) : $credits;

        $totalCredits = $selection->count();
        $totalMontant = (float) $selection->sum('montant');

        $parType = $selection->groupBy('type')
            ->map(fn ($g, $type) => ['type' => $type, 'nombre' => $g->count(), 'montant' => (float) $g->sum('montant')])
            ->sortByDesc('nombre')
            ->values();

        $parAnnee = $credits->groupBy('annee')
            ->map(fn ($g, $a) => ['annee' => $a, 'nombre' => $g->count(), 'montant' => (float) $g->sum('montant')])
            ->sortByDesc('annee')
            ->values();

        // Série mensuelle pour le graphique (année choisie, sinon les 12 derniers mois)
        if ($annee) {
            $periodes = collect(range(1, 12))->map(fn ($m) => Carbon::create($annee, $m, 1));
        } else {
            $periodes = collect(range(11, 0))->map(fn ($i) => Carbon::today()->startOfMonth()->subMonths($i));
        }
        $types = $credits->pluck('type')->unique()->sort()->values();
        $graphique = [
            'labels' => $periodes->map(fn ($p) => mb_substr(self::MOIS[$p->month], 0, 4) . ' ' . $p->format('y'))->values(),
            'series' => $types->map(fn ($t) => [
                'label' => $t,
                'data' => $periodes->map(fn ($p) => $credits
                    ->where('type', $t)->where('annee', $p->year)->where('mois_num', $p->month)->count())->values(),
            ])->values(),
            'montants' => $periodes->map(fn ($p) => (float) $credits
                ->where('annee', $p->year)->where('mois_num', $p->month)->sum('montant'))->values(),
        ];

        return view('client.statistique', compact(
            'totalCredits', 'totalMontant', 'parType', 'parAnnee', 'annees', 'annee', 'graphique'
        ));
    }

    /** Recherche des crédits accordés sur une période (mois, jour ou plage de dates). */
    public function filtrage(Request $request)
    {
        $request->validate([
            'annee_mois' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'annee_mois_jours' => 'nullable|date_format:Y-m-d',
            'date_debut' => 'nullable|date_format:Y-m-d',
            'date_fin' => 'nullable|date_format:Y-m-d|after_or_equal:date_debut',
        ], [
            'annee_mois.regex' => 'Le mois doit être au format AAAA-MM.',
            'date_fin.after_or_equal' => 'La date de fin doit être postérieure à la date de début.',
        ]);

        $query = AncienClient::query()->orderBy('date_debut_echeance');
        $libelle = null;

        if ($request->filled('annee_mois')) {
            $debut = Carbon::createFromFormat('Y-m-d', $request->input('annee_mois') . '-01')->startOfMonth();
            $query->whereBetween('date_debut_echeance', [$debut->toDateString(), $debut->copy()->endOfMonth()->toDateString()]);
            $libelle = self::MOIS[$debut->month] . ' ' . $debut->year;
        } elseif ($request->filled('annee_mois_jours')) {
            $query->whereDate('date_debut_echeance', $request->input('annee_mois_jours'));
            $libelle = Carbon::parse($request->input('annee_mois_jours'))->format('d/m/Y');
        } elseif ($request->filled('date_debut') && $request->filled('date_fin')) {
            $query->whereBetween('date_debut_echeance', [$request->input('date_debut'), $request->input('date_fin')]);
            $libelle = 'du ' . Carbon::parse($request->input('date_debut'))->format('d/m/Y')
                . ' au ' . Carbon::parse($request->input('date_fin'))->format('d/m/Y');
        } else {
            return redirect()->route('client.statistique')
                ->withErrors(['msg' => 'Choisissez un mois, un jour ou une plage de dates pour la recherche.']);
        }

        $clients = $query->get();
        $clientCount = $clients->count();
        $totalMontant = (float) $clients->sum('montant');

        return view('client.filtrage', compact('clients', 'clientCount', 'totalMontant', 'libelle'));
    }

    /* =====================================================================
     |  Fin de terme
     * ===================================================================== */

    public function verifierSituationClient(Request $request)
    {
        $recherche = $request->input('search');
        $finTermes = FinTerme::recherche($recherche)
            ->orderByDesc('date_fin_echeance')
            ->paginate(20)
            ->withQueryString();

        return view('client.fin', compact('finTermes', 'recherche'));
    }

    public function filtrage2(Request $request)
    {
        return redirect()->route('clients.fin', $request->only('search'));
    }

    public function deleteFinTerme($id)
    {
        $fiche = FinTerme::findOrFail($id);
        $fiche->delete();
        \App\Services\Journal::enregistrer('fin_terme.suppression',
            "Suppression de la fiche fin de terme de {$fiche->nom_prenom_titulaire} ({$fiche->id_client}).", $fiche);

        return back()->with('success', 'Fiche « fin de terme » supprimée.');
    }
}
