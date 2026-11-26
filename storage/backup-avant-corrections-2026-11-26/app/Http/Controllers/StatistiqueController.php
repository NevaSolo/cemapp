<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Client;
use App\Models\AncienClient;
use App\Models\Date;
use App\Models\FinTerme;
use App\Models\Observation;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class StatistiqueController extends Controller
{
    
    public function showChart()
{
    // Récupérez le nombre de crédits Safidy depuis votre modèle ou votre base de données.
    $creditSafidy = Client::sum('safidy');

    // Récupérez le nombre de crédits Avotra depuis votre modèle ou votre base de données.
    $creditAvotra = Credit::sum('avotra');

    

    return view('client.statistique', compact('creditSafidy', 'creditAvotra'));
}


public function showCreditsByYearTwo()
{
    
    // Récupérez le nombre de crédits par année avec le nom du crédit depuis votre base de données.
    $resultatClasserParSemaine = $this->classerParSemaine();

    $creditsByYear = DB::table('ancien_clients')
        ->select(
            DB::raw('YEAR(date_debut_echeance) as year'),
            'credit as credit', 
            DB::raw('MONTH(date_debut_echeance) as mois'),
            DB::raw('COUNT(*) as count'),
            DB::raw('SUM(montant) as total_montant_accorde'),
            'date_debut_echeance' 
        )
        ->groupBy('year', 'mois', 'credit', 'date_debut_echeance') // Incluez la colonne dans la clause GROUP BY
        ->get();
    $creditsByYearMontant = DB::table('ancien_clients')
        ->select(
            DB::raw('YEAR(date_debut_echeance) as year'), 
            DB::raw('MONTH(date_debut_echeance) as mois'),
            DB::raw('COUNT(*) as count'),
            DB::raw('SUM(montant) as total_montant_accorde'),
            'date_debut_echeance' // Ajoutez la colonne dans la clause SELECT
        )
        ->groupBy('year', 'mois', 'date_debut_echeance') // Incluez la colonne dans la clause GROUP BY
        ->get();
    // Calculez le nombre total de crédits
    $totalCredits1 = $creditsByYearMontant->sum('count');
    $totalMontant1 = $creditsByYearMontant->sum('total_montant_accorde');


    // Calculez le nombre total de crédits
    $totalCredits = $creditsByYear->sum('count');
    $totalMontant = $creditsByYear->sum('total_montant_accorde');

    $totalCreditsSafidyMontant = $totalMontant - $creditsByYear->where('credit', 'Safidy')->sum('total_montant_accorde');
    $totalCreditsAvotraMontant = $totalMontant - $creditsByYear->where('credit', 'Avotra')->sum('total_montant_accorde');

    // Calculez le total des crédits Safidy et Avotra
    $totalCreditsSafidy = $totalCredits - $creditsByYear->where('credit', 'Safidy')->sum('count');
    $totalCreditsAvotra = $totalCredits - $creditsByYear->where('credit', 'Avotra')->sum('count');

    // Calculez le total des crédits pour chaque crédit unique
    $totalCreditsPerCredit = $creditsByYear->groupBy('credit')->map(function ($credits) {
        return $credits->sum('count');
    });

    $totalCreditsPerCredits = $creditsByYearMontant->groupBy('year')->map(function ($credits) {
        return $credits->sum('count');
    });
    $totalMontantPerCredits = $creditsByYearMontant->groupBy('year')->map(function ($credits) {
        return $credits->sum('total_montant_accorde');
    });

    // Calculez le montant total pour chaque crédit unique
    $totalMontantPerCredit = $creditsByYear->groupBy('credit')->map(function ($credits) {
        return $credits->sum('total_montant_accorde');
    });
    
    $uniqueCreditsYear= $creditsByYearMontant->unique('year');

    // Filtrer les données pour n'inclure qu'un seul enregistrement par crédit
    $uniqueCredits = $creditsByYear->unique('credit');

    $months = [
        1 => 'Janvier',
    ];

        // Déterminer le premier jour du mois et le dernier jour du mois actuel
        $firstDayOfMonth = Carbon::now()->startOfMonth();
        $lastDayOfMonth = Carbon::now()->endOfMonth();

        // Tableau pour stocker les clients par jour de la semaine
        $clientsParJour = [];

        // Parcourir chaque jour du mois
        $currentDay = clone $firstDayOfMonth;
        while ($currentDay->lessThanOrEqualTo($lastDayOfMonth)) {
            // Si le jour est un jour de la semaine (lundi, mardi, mercredi, jeudi, vendredi)
            if ($currentDay->isWeekday()) {
                // Récupérer le début et la fin de la journée
                $startOfDay = $currentDay->copy()->startOfDay();
                $endOfDay = $currentDay->copy()->endOfDay();

                // Rechercher les clients correspondant à la journée actuelle
                $clientsJour = Client::whereBetween('date_debut_echeance', [$startOfDay, $endOfDay])->get();

                // Si des clients sont trouvés pour cette journée, les ajouter au tableau $clientsParJour
                if ($clientsJour->isNotEmpty()) {
                    $clientsParJour[$currentDay->format('Y-m-d')] = $clientsJour;
                }
            }

    // Passer au jour suivant
    $currentDay->addDay();
    }
        // Récupérer les crédits par mois avec le nombre total de crédits, le montant total accordé et le compte par type (Safidy et Avotra)
    $creditCounts = AncienClient::select(
        DB::raw('YEAR(date_debut_echeance) as year'),
        DB::raw('MONTH(date_debut_echeance) as month'),
        DB::raw('COUNT(*) as total_count'),
        DB::raw('SUM(montant) as total_amount'),
        DB::raw('SUM(CASE WHEN credit = "Avotra" THEN 1 ELSE 0 END) as avotra_count'),
        DB::raw('SUM(CASE WHEN credit = "Safidy" THEN 1 ELSE 0 END) as safidy_count')
    )
    ->groupBy('year', 'month')
    ->orderBy('year')
    ->orderBy('month')
    ->get();

        

    //return response()->json($creditCounts);

    return view('client.statistique', compact('totalCredits1','totalCreditsPerCredits','totalMontantPerCredits','totalMontant1','creditsByYearMontant','creditCounts','uniqueCreditsYear','uniqueCredits','creditsByYear', 'totalCredits', 'totalMontant', 'totalCreditsSafidyMontant', 'totalCreditsAvotraMontant', 'totalCreditsSafidy', 'totalCreditsAvotra','totalCreditsPerCredit', 'totalMontantPerCredit', 'months','clientsParJour','creditCounts'));
    
}


public function searchCreditsByMonthYear(Request $request)
{
    
    $month = $request->input('month');
    $year = $request->input('year');

    // Récupérez le nombre de crédits par année avec le nom du crédit depuis votre base de données pour le mois et l'année spécifiés.
    $creditsByYear = DB::table('clients')
        ->select(
            DB::raw('YEAR(date_debut_echeance) as year'),
            'credit as credit',
            DB::raw('MONTH(date_debut_echeance) as mois'),
            DB::raw('COUNT(*) as count'),
            DB::raw('SUM(montant_accorde) as total_montant_accorde')
        )
        ->whereYear('date_debut_echeance', $year)
        ->whereMonth('date_debut_echeance', $month)
        ->groupBy('year', 'mois', 'credit')
        ->get();

        if ($creditsByYear->isEmpty()) {
            $errorMessage = "Aucune donnée correspondant à cette date n'a été trouvée.";
            return view('client.create', compact('errorMessage', 'creditsByYear'));
        }
        

    // Calculez le nombre total de crédits
    $totalCredits = $creditsByYear->sum('count');
    
    // Calculez le montant total
    $totalMontant = $creditsByYear->sum('total_montant_accorde');

    // Calculez le total des crédits Safidy et Avotra
    $totalCreditsSafidyMontant = $totalMontant - $creditsByYear->where('credit', 'Safidy')->sum('total_montant_accorde');
    $totalCreditsAvotraMontant = $totalMontant - $creditsByYear->where('credit', 'Avotra')->sum('total_montant_accorde');

    $totalCreditsSafidy = $totalCredits - $creditsByYear->where('credit', 'Safidy')->sum('count');
    $totalCreditsAvotra = $totalCredits - $creditsByYear->where('credit', 'Avotra')->sum('count');

    // Tableau des noms de mois
    $months = [
        1 => 'Janvier',
        2 => 'Février',
        3 => 'Mars',
        4 => 'Avril',
        5 => 'Mai',
        6 => 'Juin',
        7 => 'Juillet',
        8 => 'Aout',
        9 => 'Septembre',
        10 => 'Octobre',
        11 => 'Novembre',
        12 => 'Décembre',
    ];

    // Transformez le numéro de mois en nom de mois
    $creditsByYear->transform(function ($item) use ($months) {
        $item->mois = $months[$item->mois];
        return $item;
    });

    // Filtrer les données pour n'inclure qu'un seul enregistrement par crédit
    $uniqueCredits = $creditsByYear->unique('credit');

    return view('client.statistique', compact('uniqueCredits','totalCredits', 'totalMontant', 'totalCreditsSafidyMontant', 'totalCreditsAvotraMontant', 'creditsByYear', 'totalCreditsSafidy', 'totalCreditsAvotra'));
}


public function filtrage(Request $request)
{
    // Valider la requête
    $request->validate([
        'annee_mois' => 'nullable|regex:/\d{4}-\d{2}/',
        'annee_mois_jours' => 'nullable|regex:/\d{4}-\d{2}-\d{2}/',
        'date_debut' => 'nullable|date_format:Y-m-d',
        'date_fin' => 'nullable|date_format:Y-m-d',
    ]);

    // Récupérer les valeurs de la requête
    $anneeMois = $request->input('annee_mois');
    $anneeMoisJours = $request->input('annee_mois_jours');
    $dateDebut = $request->input('date_debut');
    $dateFin = $request->input('date_fin');

    // Initialiser les variables
    $clients = null;
    $clientCount = 0;
    $errorMessage = null;

    // Si on recherche par année et mois uniquement
    if ($anneeMois) {
        list($annee, $mois) = explode('-', $anneeMois);
        $clients = AncienClient::whereYear('date_debut_echeance', $annee)
                        ->whereMonth('date_debut_echeance', $mois)
                        ->get();
        $clientCount = $clients->count();

    }
    // Si on recherche par année, mois et jour
    elseif ($anneeMoisJours) {
        list($annee, $mois, $jour) = explode('-', $anneeMoisJours);
        $clients = AncienClient::whereYear('date_debut_echeance', $annee)
                        ->whereMonth('date_debut_echeance', $mois)
                        ->whereDay('date_debut_echeance', $jour)
                        ->get();
        $clientCount = $clients->count();
    }
    // Si on recherche par une plage de dates
    elseif ($dateDebut && $dateFin) {
        $clients = AncienClient::whereBetween('date_debut_echeance', [$dateDebut, $dateFin])->get();
        $clientCount = $clients->count();
    }
    else {
        $errorMessage = "Veuillez spécifier une année et un mois, une année, un mois et un jour, ou une plage de dates pour effectuer la recherche.";
    }
    // Vérifier si aucune donnée ne correspond au terme de recherche
    

    return view('client.filtrage', compact('clientCount', 'clients', 'errorMessage'));
}

public function classerParSemaine()
{
   // Récupérer la date de début et de fin de la semaine actuelle
   $startOfWeek = Carbon::now()->startOfWeek()->format('Y-m-d');
   $endOfWeek = Carbon::now()->endOfWeek()->format('Y-m-d');

   // Rechercher les clients correspondant à la semaine actuelle
   $clientsSemaine = Client::whereBetween('date_debut_echeance', [$startOfWeek, $endOfWeek])->get();

   // Classer les clients par semaine
   $clientsParSemaine = [];
   foreach ($clientsSemaine as $client) {
       $semaine = Carbon::parse($client->date_debut_echeance)->weekOfYear;
       $clientsParSemaine[$semaine][] = $client;
   }


    return view('client.statistique', compact('clientsParSemaine'));
}
public function verifierSituationClient()
{
    // Récupérer les informations de la table fin_termes
    $finTermes = FinTerme::all();

    // Compter le nombre de données dans la table finTerme
    $nombreFinTermes = $finTermes->count();
    $donneesVide = $finTermes->isEmpty();

    // Afficher les informations des clients
    return view('client.fin', compact('finTermes', 'nombreFinTermes','donneesVide'));
}

public function deleteFinTerme(Request $request, $id)
{
        // Trouver le client correspondant à l'ID
        $finTermes = FinTerme::find($id);
    
        // Vérifier si le client existe
        if ($finTermes) {
            // Supprimer le client
            $finTermes->delete();
    
            // Redirection avec un message de succès
            return redirect()->back()->with('success', 'Client supprimé avec succès');
        } else {
            // Redirection avec un message d'erreur si le client n'est pas trouvé
            return redirect()->back()->with('error', 'Client non trouvé');
        }
}

public function filtrage2(Request $request)
{
        // Récupérer la date d'aujourd'hui
    $aujourdhui = now()->toDateString();

    // Récupérer la date d'hier
    $hier = now()->subDay()->toDateString();
    // Récupérer les données pour la date d'aujourd'hui
    $donneesAujourdhui = Date::where('month_date', $aujourdhui)->get();

    // Récupérer les données pour la date d'hier
    $donneesHier = Date::where('month_date', $hier)->get();
    // Valider la requête
    $request->validate([
        'search' => '',
    ]);

    // Récupérer le terme de recherche
    $searchTerm = $request->input('search');

    // Rechercher les clients correspondant à l'ID client ou à l'IDP
    $finTermes = FinTerme::whereRaw('LOWER(id_client) LIKE ?', ["%{$searchTerm}%"])
                ->orWhereRaw('LOWER(idp) LIKE ?', ["%{$searchTerm}%"])
                ->orWhereRaw('LOWER(numero_compte) LIKE ?', ["%{$searchTerm}%"])
                ->orWhereRaw('LOWER(credit) LIKE ?', ["%{$searchTerm}%"])
                ->orWhereRaw('LOWER(nom_prenom_titulaire) LIKE ?', ["%{$searchTerm}%"])
                ->orWhereRaw('LOWER(date_naissance) LIKE ?', ["%{$searchTerm}%"])
                ->get();
                    
    // Compter le nombre de données dans la table finTerme
    $nombreFinTermes = $finTermes->count();

    // Vérifier si aucune donnée ne correspond au terme de recherche
    $donneesVide = $finTermes->isEmpty();
    // Passer les données récupérées à la vue
    return view('client.fin', compact('finTermes', 'donneesAujourdhui', 'donneesHier','nombreFinTermes','donneesVide'));
}
public function creditStats()
{
    // Récupérer les crédits par mois
    $creditCounts = AncienClient::select(
        DB::raw('YEAR(date_debut_echeance) as year'),
        DB::raw('MONTH(date_debut_echeance) as month'),
        DB::raw('COUNT(*) as count'),
        DB::raw('SUM(CASE WHEN credit = "Avotra" THEN 1 ELSE 0 END) as avotra_count'),
        DB::raw('SUM(CASE WHEN credit = "Safidy" THEN 1 ELSE 0 END) as safidy_count')
    )
    ->groupBy('year', 'month')
    ->orderBy('year')
    ->orderBy('month')
    ->get();

    return response()->json($creditCounts);
}


}