<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;
use App\Models\Client;
use App\Models\AncienClient;
use App\Models\Observation;
use App\Models\Date;
use App\Models\FinTerme;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class ClientController extends Controller
{
    
public function createForm()
{
    // Récupére tous les clients
    $clients = Client::all();

    // Récupére la date d'aujourd'hui
    $aujourdhui = now()->toDateString();

    // Récupére la date d'hier
    $hier = now()->subDay()->toDateString();

    // Compte le nombre de jours antérieurs
    $nbJoursAnterieurs = now()->diffInDays($hier);

    // Parcour tous les clients pour traiter les impayés
    foreach ($clients as $client) {
        // Vérifier si une date similaire existe déjà pour ce client avec la situation "Impayer" pour aujourd'hui
        $existingImpayment = Date::where('client_id', $client->id)
                                 ->where('situation', 'Impayer')
                                 ->where('month_date', $aujourdhui)
                                 ->exists();

        // Si une impayé similaire existe déjà, passer au client suivant
        if ($existingImpayment) {
            continue;
        }

        // Récupérer les entrées dans la table Date avec la situation "rien" pour ce client_id
        $datesRien = Date::where('client_id', $client->id)
                          ->where('situation', 'rien')
                          ->get();
        


    foreach ($datesRien as $dateRien) {
    // Vérifier si la date de l'entrée est antérieure à la date actuelle
    if ($dateRien->month_date < now()->toDateString()) {
        // Incrémenter le compteur de dates antérieures
        // Calculer le nombre de jours entre la date antérieure et la date actuelle
        $nbJoursAnterieurs = now()->diffInDays($dateRien->month_date);
        
        // Mettre à jour le champ observation de la table ancien client
        $ancienClient = AncienClient::where('id_client',$client->id_client)
                                ->WhereYear('date_debut_echeance','=',now()->format('Y'))
                                ->first();
        if ($ancienClient) {
            $ancienClient->update(['observation' => 'Impayer']);
        }
        //dd('Date antérieure trouvée :', $nbJoursAnterieurs);
        $pourcentagePenalisation = $client->penalisation;
        // Calculer la pénalisation
        $penalisation = $client->mensualite * ($pourcentagePenalisation / 100 * $nbJoursAnterieurs);
        $mensualite = $client->mensualite + $penalisation;
        $montantAccorde = $client->montant_accorde + $penalisation;
    
        // Mettre à jour le client avec le nouveau montant accordé et la nouvelle mensualité
        $client->update(['montant_accorde' => $montantAccorde, 'mensualite' => $mensualite]);
    
        // Ajouter une observation indiquant le paiement non effectué
        $observationData = [
            'client_id' => $client->id,
            'date_observation' => now()->toDateString(),
            'pourcentage_penalisation' => $pourcentagePenalisation * $nbJoursAnterieurs, // Calculer le pourcentage de pénalisation en fonction du nombre de dates antérieures
            'penalisation' => $penalisation,
            'situation' => 'impayer',
            'nb_retard'=> $nbJoursAnterieurs,
        ];
        Observation::create($observationData);
    
        // Créer une nouvelle entrée dans la table Date avec la situation "Impayer" et la date d'aujourd'hui
        Date::create([
            'client_id' => $client->id,
            'month_date' => now()->toDateString(),
            'duree' => null,
            'situation' => 'Impayer',
            ]);
    
        // Ajouter les dates du client à la variable $client
        $client->dates = $datesRien;
    }
    
    }
 }
 


    // Récupérer les données pour la date d'aujourd'hui
    $donneesAujourdhui = Date::where('month_date', $aujourdhui)->get();

    // Récupérer les données pour la date d'hier
    $donneesHier = Date::where('month_date', $hier)->get();

    // Message de succès
    $successMessage = '';

    // Vérifier s'il existe des impayés pour aujourd'hui
    if ($donneesAujourdhui->isNotEmpty()) {
        $successMessage = 'Impayé(s) traité(s) avec succès pour aujourd\'hui.';
    }
    
    // Obtenez la date d'aujourd'hui
    $today = Carbon::today();

    $donneesVide = $clients->isEmpty();

    // Comptez les dates qui correspondent à la date d'aujourd'hui
    $notificationCount = Date::where('month_date', $today)->count();
    // Passer les données récupérées à la vue avec le message de succès
    return view('client.create', compact('clients', 'donneesAujourdhui', 'donneesHier', 'successMessage','nbJoursAnterieurs','notificationCount','donneesVide'));
}
public function vueAncien()
{
    // Récupérer tous les clients
    $ancienClient = AncienClient::all();
    $donneesVide = $ancienClient->isEmpty();

    return view('client.ancien', compact('ancienClient','donneesVide'));
}
public function ancienRegister()
{
    return view('client.ancienRegister');
}

public function modifier(Request $request, $id)
{
    // Valider les données du formulaire
    $validator = Validator::make($request->all(), [
        'id_client' => 'required',
        'numero_compte' => 'required',
        'idp' => 'required',
        'date_debut_echeance' => [
            'required',
            'date',
            // Ajouter une règle de validation personnalisée
            function ($attribute, $value, $fail) {
                $limitDate = Carbon::now()->subDays(62); // Calculer la date limite
                if (Carbon::parse($value)->lt($limitDate)) {
                    $fail("Le champ $attribute ne doit pas être antérieur de plus de 31 jours par rapport à aujourd'hui.");
                }
            },
        ],
        'nom_prenom_titulaire' => 'required',
        'adresse_titulaire' => 'required',
        'credit' => 'required',
        'nom_prenom_caution' => 'required',
        'adresse_caution' => 'required',
        'montant_demande' => 'required|numeric',
        'montant_accorde' => 'required|numeric',
        'mensualite' => 'required|numeric',
        'duree' => 'required|numeric',
    ], [
        'required' => 'Le champ :attribute est obligatoire.',
        'date' => 'Le champ :attribute doit être une date valide.',
        'numeric' => 'Le champ :attribute doit être un nombre, si avec virgule utilisé ".".',
    ]);
    
    if ($validator->fails()) {
        return redirect()->route('client.create')
                        ->withErrors($validator)
                        ->withInput();
    }
    // Vérifier les doublons sur nom_prenom_titulaire
    // Vérifier les doublons sur nom_prenom_titulaire, id_client ou numero_compte
    $duplicateClient = Client::where(function ($query) use ($request, $id) {
        $query->where('nom_prenom_titulaire', $request->nom_prenom_titulaire)
              ->orWhere('id_client', $request->id_client)
              ->orWhere('numero_compte', $request->numero_compte);
    })->where('id', '!=', $id)->first();

    if ($duplicateClient) {
        return redirect()->route('client.create', ['id' => $id])
                         ->withErrors(['duplicate' => 'Un autre client avec le même nom et prénom existe déjà.'])
                         ->withInput();
    }
    // Trouver le client à modifier
    $client = Client::findOrFail($id);

    // Récupérer les données du client avant la modification
    $ancienClientData = $client->toArray();
    $date = $client->toArray();
    $observation = $client->toArray();

    // Ajouter la logique pour calculer la date de fin d'échéance
    $dateDebutEcheance = $request->input('date_debut_echeance');
    $dureeEnMois = $request->input('duree');
    $montantAccorde = $request->input('montant_accorde');
    $mensualite = $request->input('mensualite');
    
    $dateFinEcheance = \Carbon\Carbon::parse($dateDebutEcheance)->addMonths($dureeEnMois)->toDateString();

    // Mettre à jour les données du client avec les données du formulaire
    $client->update([
        'id_client' => $request->id_client,
        'numero_compte' => $request->numero_compte,
        'idp' => $request->idp,
        'date_debut_echeance' => $dateDebutEcheance,
        'nom_prenom_titulaire' => $request->nom_prenom_titulaire,
        'adresse_titulaire' => $request->adresse_titulaire,
        'date_naissance'=> $request->date_naissance,
        'credit' => $request->credit,
        'nom_prenom_caution' => $request->nom_prenom_caution,
        'adresse_caution' => $request->adresse_caution,
        'lien'=>$request->lien,
        'montant_demande' => $request->montant_demande,
        'montant_accorde' => $montantAccorde,
        'mensualite' => $mensualite,
        'duree' => $request->duree,
        'date_fin_echeance' => $dateFinEcheance,
        'etat' => $request->etat,
        'garantie' => $request->garantie,
        'detail'=>$request->detail,
        'profession'=>$request->profession,
        'statut'=>$request->statut,
        'entreprise'=>$request->entreprise,
        'anciennete'=>$request->anciennete,
        'encours'=>$request->encours,
        'penalisation'=>$request->penalisation,
    ]);

    // Mettre à jour l'entrée correspondante dans la table AncienClient
    AncienClient::where('id_client', $client->id)->update($ancienClientData);

    // Mettre à jour l'entrée correspondante dans la table Date
    Date::where('client_id', $client->id)->delete(); // Supprimer les anciennes dates

    // Créer de nouvelles dates en utilisant la même logique que la fonction createDatesForClient
    $dateActuelle = Carbon::parse($dateDebutEcheance);
    for ($i = 1; $i <= $dureeEnMois; $i++) {
        $date = $dateActuelle->copy()->addMonths($i);
        $date->day = min($date->daysInMonth, $dateActuelle->day); // Maintenir le jour dans la même semaine du mois
        Date::create([
            'client_id' => $client->id,
            'month_date' => $date->toDateString(),
            'duree' => $i,
            'situation' => 'rien', // À mettre à jour selon vos besoins
        ]);
    }

    // Mettre à jour l'entrée correspondante dans la table Observation
    Observation::where('client_id', $client->id)->update([
        'date_observation' => now()->toDateString(),
        // Ajouter d'autres champs à mettre à jour selon vos besoins
    ]);

    return redirect()->route('client.create')->with('success', 'Client modifié avec succès.');
}


public function edit($id)
{
        // Trouver le client à modifier
        $client = Client::findOrFail($id);

        // Retourner la vue avec les données du client
        return view('client.edit', compact('client'));
}


public function addClient(Request $request)
{
    $validator = Validator::make($request->all(), [
        'id_client' => 'required',
        'numero_compte' => 'required',
        'idp' => 'required',
        'date_debut_echeance' => [
            'required',
            'date',
            // Ajouter une règle de validation personnalisée
            function ($attribute, $value, $fail) {
                $limitDate = Carbon::now()->subDays(62); // Calculer la date limite
                if (Carbon::parse($value)->lt($limitDate)) {
                    $fail("Le champ $attribute ne doit pas être antérieur de plus de 31 jours par rapport à aujourd'hui.");
                }
            },
        ],
        'nom_prenom_titulaire' => 'required',
        'adresse_titulaire' => 'required',
        'credit' => 'required',
        'nom_prenom_caution' => 'required',
        'adresse_caution' => 'required',
        'montant_demande' => 'required|numeric',
        'montant_accorde' => 'required|numeric',
        'mensualite' => 'required|numeric',
        'duree' => 'required|numeric',
        'profession' => 'required',
        'anciennete' => 'required',
        'penalisation' => 'required|numeric',
    ], [
        'required' => 'Le champ :attribute est obligatoire.',
        'date' => 'Le champ :attribute doit être une date valide.',
        'numeric' => 'Le champ :attribute doit être un nombre, si avec virgule utilisé ".".',
    ]);
    
    if ($validator->fails()) {
        return redirect()->route('client.create')
                        ->withErrors($validator)
                        ->withInput();
    }

    // Vérifier l'existence de id_client, numero_compte ou nom_prenom_titulaire
    $existingClient = Client::where('id_client', $request->input('id_client'))
                            ->orWhere('numero_compte', $request->input('numero_compte'))
                            ->orWhere('nom_prenom_titulaire', $request->input('nom_prenom_titulaire'))
                            ->first();

    if ($existingClient) {
        // Rediriger avec un message d'erreur si le client existe déjà
        return redirect()->route('client.create')->withErrors([
            'msg' => 'Un client avec cet ID, ce numéro de compte ou ce nom existe déjà. Veuillez vérifier que le client a fini sa mensualité pour le supprimer et enfin pour bénéficier d\'un nouveau crédit.'
        ])->withInput();
    }

    // Ajouter la logique pour calculer la date de fin d'échéance
    $dateDebutEcheance = $request->input('date_debut_echeance');
    $dureeEnMois = $request->input('duree');
    $montantAccorde = $request->input('montant_accorde');
    $mensualite = $request->input('mensualite');

    $dateFinEcheance = \Carbon\Carbon::parse($dateDebutEcheance)->addMonths($dureeEnMois)->toDateString();

    // Créer le client en utilisant les données du formulaire
    $clientData = $request->all();
    $clientData['date_fin_echeance'] = $dateFinEcheance;
    $clientData['montant'] = $montantAccorde;
    $clientData['mois'] = $mensualite;

    $client = Client::create($clientData);
    $this->createDatesForClient($client);

    // Enregistrer le client dans AncienClient
    AncienClient::create([
        'id_client' => $client->id_client,
        'numero_compte' => $client->numero_compte,
        'idp' => $client->idp,
        'date_debut_echeance' => $client->date_debut_echeance,
        'nom_prenom_titulaire' => $client->nom_prenom_titulaire,
        'adresse_titulaire' => $client->adresse_titulaire,
        'date_naissance' => $client->date_naissance,
        'credit' => $client->credit,
        'nom_prenom_caution' => $client->nom_prenom_caution,
        'adresse_caution' => $client->adresse_caution,
        'montant_demande' => $client->montant_demande,
        'montant' => $client->montant,
        'date_fin_echeance' => $client->date_fin_echeance,
        'mensualite' => $client->mensualite,
        'duree' => $client->duree,
        'etat' => $client->etat,
        'garantie' => $client->garantie,
        'detail' => $client->detail,
        'profession' => $client->profession,
        'statut' => $client->statut,
        'entreprise' => $client->entreprise,
        'anciennete' => $client->anciennete,
        'encours' => $client->encours,
        'lien' => $client->lien,
    ]);

    return redirect()->route('client.create')->with('success', 'Client ajouté avec succès');
}


public function addClientAncien(Request $request)
{
        // Valider le formulaire
        $validator = Validator::make($request->all(), [
            'id_client' => 'required',
            'numero_compte' => 'required',
            'idp' => 'required',
            'date_debut_echeance' =>'required|date',
            'nom_prenom_titulaire' => 'required',
            'adresse_titulaire' => 'required',
            'credit' => 'required',
            'nom_prenom_caution' => 'required',
            'adresse_caution' => 'required',
            'montant_demande' => 'required|numeric',
            'montant'=>'required|numeric',
            'mensualite' => 'required|numeric',
            'duree' => 'required|numeric',
        ], [
            'required' => 'Le champ :attribute est obligatoire.',
            'date' => 'Le champ :attribute doit être une date valide.',
            'numeric' => 'Le champ :attribute doit être un nombre, si avec virgule utilisé ".".',
        ]);
        
        if ($validator->fails()) {
            return redirect()->route('client.ancien')
                            ->withErrors($validator)
                            ->withInput();
        }

        // Créer un nouvel enregistrement dans la table AncienClient avec les données du formulaire
        AncienClient::create($request->all());

        // Rediriger l'utilisateur ou effectuer d'autres actions en fonction de vos besoins
        return redirect()->route('client.ancien')->with('success', 'Client ajouté avec succès');
}
    
    
public function anticiper($id)
{
    // Sélectionnez le client correspondant à l'ID
    $client = Client::findOrFail($id);

    // Vérifiez s'il n'y a plus de dates dans la table Date pour ce client
    $datesExist = Date::where('client_id', $client->id)->exists();

    if (!$datesExist) {
        return redirect()->route('client.create')->withErrors(['msg' => 'Ce client a déjà fini sa mensualité']);
    }

    //selectionner la ancien client correspondant a l'ID
    $ancienClient = AncienClient::where('id_client', $client->id_client)
                                ->whereYear('date_debut_echeance', now()->format('Y'))
                                ->first();

    // Vérifiez si une observation existe déjà pour ce client avec la situation "Anticiper"
    $observationExist = Observation::where('client_id', $client->id)
                                    ->where('situation', 'Anticiper')
                                    ->exists();

    // Si une observation existe déjà avec la situation "Anticiper", redirigez avec un message d'erreur
    if ($observationExist) {
        return redirect()->route('client.create')->withErrors(['msg' => 'Ce client a déjà été anticipé']);
    }

    // Calculer la pénalisation
    $peno = $client->montant_accorde * 0.0117;
    $penalisation = $client->montant_accorde + $peno;

    // Remplissez les champs de l'observation avec les données du client
    $observationData = [
        'client_id' => $client->id,
        'date_observation' => now()->toDateString(), // Date d'observation actuelle
        'pourcentage_penalisation' => 1.17,
        'penalisation' => $penalisation,
        'situation' => 'Anticiper',
    ];

    // Créez l'observation
    $observation = Observation::create($observationData);

    // Créez une entrée dans la table Date avec les données fournies
    $dateData = [
        'client_id' => $client->id,
        'month_date' => now()->toDateString(), // Date d'observation actuelle
        'duree' => null,
        'situation' => 'Anticiper',
    ];

    // Créez l'entrée dans la table Date
    $dateEntry = Date::create($dateData);

    // Supprimer les dates après la situation "Anticiper" pour ce client
    Date::where('client_id', $client->id)
            ->where('month_date', '>', now()->toDateString())
            ->delete();

    // Mettez à jour le montant accordé du client avec la valeur de la pénalisation
    if ($ancienClient) {
        $ancienClient->update(['observation' => 'Anticiper']);
    }
    $client->update(['montant_accorde' => $penalisation]);

    // Redirigez vers la page où vous pouvez voir l'observation ou effectuer d'autres actions
    return redirect()->route('client.create')->with('success', 'Observation anticipée avec succès');
}




public function filtrage(Request $request)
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
    $searchTerm = strtolower($request->input('search'));

    //mbola mila asina hoe refa tsy mahita anle client na tsisy le client de atao hoe aucun donnees sur se client

    $clients = Client::whereRaw('LOWER(id_client) LIKE ?', ["%{$searchTerm}%"])
                ->orWhereRaw('LOWER(idp) LIKE ?', ["%{$searchTerm}%"])
                ->orWhereRaw('LOWER(numero_compte) LIKE ?', ["%{$searchTerm}%"])
                ->orWhereRaw('LOWER(credit) LIKE ?', ["%{$searchTerm}%"])
                ->orWhereRaw('LOWER(nom_prenom_titulaire) LIKE ?', ["%{$searchTerm}%"])
                ->orWhereRaw('LOWER(date_naissance) LIKE ?', ["%{$searchTerm}%"])
                ->get();
    // Obtenez la date d'aujourd'hui
    $today = Carbon::today();

    // Vérifier si aucune donnée ne correspond au terme de recherche
    $donneesVide = $clients->isEmpty();

    // Comptez les dates qui correspondent à la date d'aujourd'hui
    $notificationCount = Date::where('month_date', $today)->count();
    return view('client.create', compact('clients', 'donneesAujourdhui', 'donneesHier','notificationCount','donneesVide'));
}

    

public function update($id)
{
    // Sélectionner le client correspondant à l'ID
    $client = Client::findOrFail($id);

    // Rechercher la date correspondante au client avec la situation "rien"
    $date = Date::where('client_id', $id)
            ->where('situation', 'rien')
            ->whereYear('month_date','=', now()->format('Y'))
            ->orderBy('month_date', 'asc')
            ->first();
    // Rechercher la date correspondante au client avec la situation "rien"
    $impayer = Date::where('client_id', $id)
            ->where('situation', 'impayer')
            ->whereMonth('month_date', '<=', now()->month)
            ->first();
            
    
    // Rechercher la date correspondante au client pour le mois actuel
    $currentDate = Date::where('client_id', $id)
                    ->whereYear('month_date','=', now()->format('Y'))
                    ->orderBy('month_date', 'asc')
                    ->first();
    // Vérifiez si une observation existe déjà pour ce client avec la situation "Anticiper"
    $observationExist = Observation::where('client_id', $client->id)
                                    ->where('situation', 'Anticiper')
                                    ->exists();
    // Si une observation existe déjà avec la situation "Anticiper", redirigez avec un message d'erreur
    if ($observationExist) {
        return redirect()->route('client.create')->withErrors(['msg' => 'Ce client a déjà été anticipé']);
    }

    // Vérifier si une date correspondante au mois actuel existe
    elseif ($currentDate) {
        // Déduire le montant de la mensualité du montant accordé
        $penalisation = $client->mensualite;
        $montantAccorde = $client->montant_accorde - $penalisation;

        // Mettre à jour le client avec le nouveau montant accordé
        $client->update(['montant_accorde' => $montantAccorde]);

        // Ajouter une observation indiquant qu'un mois a été payé
        $observationData = [
            'client_id' => $client->id,
            'date_observation' => now()->toDateString(),
            'pourcentage_penalisation' => 0,
            'penalisation' => 0,
            'situation' => 'Payement effectuer',
        ];

        $observation = Observation::create($observationData);
        
            $currentDate->delete();
        
        // Vérifier si une date correspondante a été trouvée et la supprimer si elle existe
            if ($date) {
                $date->delete();
            }
            if($impayer){
                $impayer->delete();
            }
            $this->verifierSituationClient();
            

        // Rediriger avec un message de succès
        return redirect()->route('client.create')->with('success', 'Mise à jour effectuée avec succès. '.$client->nom_prenom_titulaire.' a payé sa mensualité.');
    } else {
        // Rediriger avec un message d'erreur si aucune date correspondante n'est trouvée pour le mois actuel
        return redirect()->route('client.create')->withErrors(['msg' => 'Aucune date correspondante trouvée pour effectuer le paiement d\'un mois.']);
    }
}

    

private function createDatesForClient(Client $client)
{
    // Obtenez la durée du client
    $duree = $client->duree;

    // Obtenez la date de fin d'échéance
    $endDate = \Carbon\Carbon::parse($client->date_fin_echeance);

    // Créez les dates en fonction de la durée
    for ($i = 0; $i < $duree; $i++) {
        $monthDate = $endDate->copy()->subMonths($i);

        // Créez une date associée au client
        $client->dates()->create([
            'month_date' => $monthDate,
            'duree' => $duree,
        ]);
    }
}



public function impayer($id)
{
    // Sélectionner le client correspondant à l'ID
    $client = Client::findOrFail($id);

    // Calculer la pénalisation
    $pourcentagePenalisation = 1.5;
    $penalisation = $client->montant_accorde * ($pourcentagePenalisation / 100);
    $mensualite = $client->mensualite + $penalisation;
    $montantAccorde = $client->montant_accorde + $penalisation;

     // Mettre à jour le client avec le nouveau montant accordé
     $client->update(['montant_accorde' => $montantAccorde]);
     // Mettre à jour le client avec le nouveau montant accordé
     $client->update(['mensualite' => $mensualite]);

    // Ajouter une observation indiquant le paiement non effectué
    $observationData = [
        'client_id' => $client->id,
        'date_observation' => now()->toDateString(),
        'pourcentage_penalisation' => $pourcentagePenalisation,
        'penalisation' => $penalisation,
        'situation' => 'impayer',
    ];
    // Créez une entrée dans la table Date avec les données fournies
    $dateData = [
        'client_id' => $client->id,
        'month_date' => now()->toDateString(), // Date d'observation actuelle
        'duree' => null,
        'situation' => 'Impayer',
    ];

    $observation = Observation::create($observationData);
    
    // Créez l'entrée dans la table Date
    $dateEntry = Date::create($dateData);

    // Vous pouvez également ajouter des validations et des messages ici
    return redirect()->route('client.create')->with('success', 'Paiement non effectué pour '.$client->nom_prenom_titulaire.' Pénalisation ajoutée.');
}

public function showObservations($id)
{
        $client = Client::findOrFail($id);
        return view('client.observations', ['client' => $client]);
}


public function checkPaymentStatus($clientId)
{
    // Sélectionner le client correspondant à l'ID
    $client = Client::findOrFail($clientId);

    // Récupérer la dernière date stockée dans la table dates pour ce client
    $lastDate = Date::where('client_id', $clientId)->latest('month_date')->first();

    // Vérifier si la date est renseignée
    if (!$lastDate) {
        return redirect()->route('client.create')->with('warning', 'Aucune date enregistrée pour ce client.');
    }

    // Vérifier si la mensualité a été payée pour la dernière date
    $paymentStatus = DB::table('observations')
        ->where('client_id', $clientId)
        ->where('date_observation', $lastDate->month_date)
        ->exists();

    if ($paymentStatus) {
        return redirect()->route('client.create')->with('success', 'La mensualité a été payée.');
    } else {
        $message = 'Le bouton "1 mois payé" n\'a pas été cliqué ou la mensualité n\'a pas encore été payée pour ';
        $message .= $client->nom_prenom_titulaire . '.';

        return redirect()->route('client.create')->with('warning', $message);
    }
}



public function safidyPage()
{
        $clients = Client::where('credit', 'safidy')->get();

        // Récupérer la date d'aujourd'hui
        $aujourdhui = now()->toDateString();

        // Récupérer la date d'hier
        $hier = now()->subDay()->toDateString();

        // Compter le nombre de jours antérieurs
        $nbJoursAnterieurs = now()->diffInDays($hier);
           // Parcourir tous les clients pour traiter les impayés        
           foreach ($clients as $client) {
            // Vérifier si une date similaire existe déjà pour ce client avec la situation "Impayer" pour aujourd'hui
            $existingImpayment = Date::where('client_id', $client->id)
                                    ->where('situation', 'Impayer')
                                    ->where('month_date', $aujourdhui)
                                    ->exists();

            // Si une impayé similaire existe déjà, passer au client suivant
            if ($existingImpayment) {
                continue;
            }

            // Récupérer les entrées dans la table Date avec la situation "rien" pour ce client_id
            $datesRien = Date::where('client_id', $client->id)
                            ->where('situation', 'rien')
                            ->get();
            


            foreach ($datesRien as $dateRien) {
            // Vérifier si la date de l'entrée est antérieure à la date actuelle
            if ($dateRien->month_date < now()->toDateString()) {
                // Incrémenter le compteur de dates antérieures
                // Calculer le nombre de jours entre la date antérieure et la date actuelle
                $nbJoursAnterieurs = now()->diffInDays($dateRien->month_date);
                
                // Ajouter un dd pour afficher la date antérieure
                //dd('Date antérieure trouvée :', $nbJoursAnterieurs);
                $pourcentagePenalisation = 1.5;
                // Mettre à jour le client avec le nouveau montant accordé et la nouvelle mensualité
                $penalisation = $client->montant_accorde * ($pourcentagePenalisation / 100 * $nbJoursAnterieurs);
                $mensualite = $client->mensualite + $penalisation;
                $montantAccorde = $client->montant_accorde + $penalisation;

                $client->update(['montant_accorde' => $montantAccorde, 'mensualite' => $mensualite]);

                // Ajouter une observation indiquant le paiement non effectué
                $observationData = [
                    'client_id' => $client->id,
                    'date_observation' => now()->toDateString(),
                    'pourcentage_penalisation' => $pourcentagePenalisation * $nbJoursAnterieurs, // Calculer le pourcentage de pénalisation en fonction du nombre de dates antérieures
                    'penalisation' => $penalisation,
                    'situation' => 'impayer',
                    'nb_retard'=> $nbJoursAnterieurs,
                ];
                Observation::create($observationData);

                // Créer une nouvelle entrée dans la table Date avec la situation "Impayer" et la date d'aujourd'hui
                Date::create([
                    'client_id' => $client->id,
                    'month_date' => now()->toDateString(),
                    'duree' => null,
                    'situation' => 'Impayer',
                    ]);
                    // Ajouter les dates du client à la variable $client
                $client->dates = $datesRien;
                }
            }
        }
    // Récupérer les données pour la date d'aujourd'hui
    $donneesAujourdhui = Date::where('month_date', $aujourdhui)->get();

    // Récupérer les données pour la date d'hier
    $donneesHier = Date::where('month_date', $hier)->get();

    // Message de succès
    $successMessage = '';

    // Vérifier s'il existe des impayés pour aujourd'hui
    if ($donneesAujourdhui->isNotEmpty()) {
        $successMessage = 'Impayé(s) traité(s) avec succès pour aujourd\'hui.';
    }         
        return view('client.safidy',['clients' => $clients]); // Assurez-vous d'avoir une vue correspondante
}



public function avotraPage()
{
        $clients = Client::where('credit', 'avotra')->get();
        // Récupérer la date d'aujourd'hui
        $aujourdhui = now()->toDateString();

        // Récupérer la date d'hier
        $hier = now()->subDay()->toDateString();

        // Compter le nombre de jours antérieurs
        $nbJoursAnterieurs = now()->diffInDays($hier);
           // Parcourir tous les clients pour traiter les impayés        
           foreach ($clients as $client) {
            // Vérifier si une date similaire existe déjà pour ce client avec la situation "Impayer" pour aujourd'hui
            $existingImpayment = Date::where('client_id', $client->id)
                                    ->where('situation', 'Impayer')
                                    ->where('month_date', $aujourdhui)
                                    ->exists();

            // Si une impayé similaire existe déjà, passer au client suivant
            if ($existingImpayment) {
                continue;
            }

            // Récupérer les entrées dans la table Date avec la situation "rien" pour ce client_id
            $datesRien = Date::where('client_id', $client->id)
                            ->where('situation', 'rien')
                            ->get();
            


            foreach ($datesRien as $dateRien) {
            // Vérifier si la date de l'entrée est antérieure à la date actuelle
            if ($dateRien->month_date < now()->toDateString()) {
                // Incrémenter le compteur de dates antérieures
                // Calculer le nombre de jours entre la date antérieure et la date actuelle
                $nbJoursAnterieurs = now()->diffInDays($dateRien->month_date);
                
                // Ajouter un dd pour afficher la date antérieure
                //dd('Date antérieure trouvée :', $nbJoursAnterieurs);
                $pourcentagePenalisation = 1.5;
                // Mettre à jour le client avec le nouveau montant accordé et la nouvelle mensualité
                $penalisation = $client->montant_accorde * ($pourcentagePenalisation / 100 * $nbJoursAnterieurs);
                $mensualite = $client->mensualite + $penalisation;
                $montantAccorde = $client->montant_accorde + $penalisation;

                $client->update(['montant_accorde' => $montantAccorde, 'mensualite' => $mensualite]);

                // Ajouter une observation indiquant le paiement non effectué
                $observationData = [
                    'client_id' => $client->id,
                    'date_observation' => now()->toDateString(),
                    'pourcentage_penalisation' => $pourcentagePenalisation * $nbJoursAnterieurs, // Calculer le pourcentage de pénalisation en fonction du nombre de dates antérieures
                    'penalisation' => $penalisation,
                    'situation' => 'impayer',
                    'nb_retard'=> $nbJoursAnterieurs,
                ];
                Observation::create($observationData);

                // Créer une nouvelle entrée dans la table Date avec la situation "Impayer" et la date d'aujourd'hui
                Date::create([
                    'client_id' => $client->id,
                    'month_date' => now()->toDateString(),
                    'duree' => null,
                    'situation' => 'Impayer',
                    ]);
                    // Ajouter les dates du client à la variable $client
                $client->dates = $datesRien;
                }
            }
        }
    // Récupérer les données pour la date d'aujourd'hui
    $donneesAujourdhui = Date::where('month_date', $aujourdhui)->get();

    // Récupérer les données pour la date d'hier
    $donneesHier = Date::where('month_date', $hier)->get();

    // Message de succès
    $successMessage = '';

    // Vérifier s'il existe des impayés pour aujourd'hui
    if ($donneesAujourdhui->isNotEmpty()) {
        $successMessage = 'Impayé(s) traité(s) avec succès pour aujourd\'hui.';
    }
        return view('client.avotra',['clients' => $clients]); // Assurez-vous d'avoir une vue correspondante
}



public function anticiperPage()
{
        $observation = Observation::where('situation', 'anticiper')->get();
        return view('client.anticiper',['observation' => $observation]); // Assurez-vous d'avoir une vue correspondante
}




public function impayerPage()
{
    // Récupérer toutes les observations de situation "impayer"
    $observations = Observation::where('situation', 'impayer')->get();

    $latestPenalisations = Observation::select('client_id', 
    DB::raw('max(date_observation) as latest_date_observation'), 
    DB::raw('max(pourcentage_penalisation) as pourcentage_penalisation'), 
    DB::raw('max(penalisation) as penalisation'),
    DB::raw('max(situation) as situation'),
    DB::raw('max(nb_retard) as retard'))
    ->where('situation', 'impayer')
    ->groupBy('client_id')
    ->get();
    return view('client.impayer', [
        'observations' => $observations,
        'latestPenalisations' => $latestPenalisations
        //'clientsWithImpayes' => $clientsWithImpayes
    ]);
}


public function logout()
{
        Auth::logout();
        // Redirigez vers la page de connexion ou une autre page après la déconnexion
        return redirect('/');
}


public function choiseSafidy()
{
        return view('client.choixSafidy');
}


public function choiseAvotra()
{     
        return view('client.choixAvotra');
}

public function deleteClient(Request $request, $id)
{
        // Trouver le client correspondant à l'ID
        $client = Client::find($id);
    
        // Vérifier si le client existe
        if ($client) {
            // Supprimer le client
            $client->delete();
    
            // Redirection avec un message de succès
            return redirect()->back()->with('success', 'Client supprimé avec succès');
        } else {
            // Redirection avec un message d'erreur si le client n'est pas trouvé
            return redirect()->back()->with('error', 'Client non trouvé');
        }
}

public function getDates($id)
{
    $dates = Date::where('client_id', $id)->get();
    return response()->json($dates);
}

public function afficherCalendrier()
{
    // Récupérer le mois et l'année actuels
    $moisCourant = date('n');
    $anneeCourante = date('Y');

    // Tableau pour stocker les données des calendriers
    $calendriers = [];

    // Boucler à travers les années jusqu'en 2050
    for ($annee = $anneeCourante; $annee <= 2030; $annee++) {
        // Tableau pour stocker les données des mois
        $mois_calendrier = [];

        // Boucler à travers les 12 mois
        for ($mois = 1; $mois <= 12; $mois++) {
            // Nombre de jours dans le mois en cours
            $nombre_jours = cal_days_in_month(CAL_GREGORIAN, $mois, $annee);

            // Jour de la semaine du premier jour du mois
            $premier_jour_semaine = date('N', mktime(0, 0, 0, $mois, 1, $annee));

            // Tableau des noms de jours de la semaine
            $jours_semaine = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];

            // Tableau des noms de mois
            $mois_noms = [
                1 => 'Janvier',
                2 => 'Février',
                3 => 'Mars',
                4 => 'Avril',
                5 => 'Mai',
                6 => 'Juin',
                7 => 'Juillet',
                8 => 'Août',
                9 => 'Septembre',
                10 => 'Octobre',
                11 => 'Novembre',
                12 => 'Décembre',
            ];

            // Tableau pour stocker les données des jours du mois
            $jours_mois = [];

            // Boucler à travers les jours du mois
            for ($jour = 1; $jour <= $nombre_jours; $jour++) {
                // Récupérer l'ID client correspondant à la date
                $date = "$annee-$mois-$jour";
                $id_client = Date::whereDate('month_date', $date)->value('client_id');

                // Si une entrée est trouvée dans la table Date, récupérer l'ID client correspondant
                if ($id_client) {
                    $client_id = Client::find($id_client)->id; // Assurez-vous que la colonne id correspond à l'ID client de la table client
                    
                    // Récupérer l'observation du client pour cette date
                    $observation = Observation::where('client_id', $client_id)->where('date_observation', $date)->first();
                    $situation = $observation ? $observation->situation : null;
                } else {
                    $client_id = null; // Aucun client associé à cette date
                    $situation = null; // Aucune observation pour cette date
                }

                // Ajouter les données du jour au tableau
                $jours_mois[] = [
                    'jour' => $jour,
                    'id_client' => $client_id,
                    'situation' => $situation,
                ];
            }

            // Ajouter les données du mois au tableau
            $mois_calendrier[] = [
                'mois' => $mois,
                'nombre_jours' => $nombre_jours,
                'premier_jour_semaine' => $premier_jour_semaine,
                'jours_semaine' => $jours_semaine,
                'mois_noms' => $mois_noms,
                'jours_mois' => $jours_mois,
            ];
        }

        // Ajouter les données du calendrier au tableau
        $calendriers[] = [
            'annee' => $annee,
            'mois_calendrier' => $mois_calendrier,
        ];
    }

    // Retourner la vue du calendrier avec les données
    return view('client.calendrier', compact('calendriers'));
}

public function show()
{
    // Récupérer toutes les observations avec les clients correspondants
    $observationsCount = $this->countObservations();
    $observations = Observation::with('client')->get();
    $donneesVide= null;

    // Passer les données à la vue
    return view('client.observation', compact('observations','observationsCount','donneesVide'));
}

public function filter(Request $request)
{
            $observationsCount = $this->countObservations();
            // Récupérer les valeurs des champs de recherche depuis la requête
            // Récupérer le terme de recherche
            
            $searchTerm = $request->input('search');
            $idClient = $request->input('client_id');
            $date = $request->input('date');
            $situation = $request->input('situation');

            // Construire la requête en fonction des valeurs des champs de recherche
            $query = Observation::query();

            // Filtrer par ID client, numéro de compte et date de naissance
            if ($searchTerm) {
                $query->whereHas('client', function($query) use ($searchTerm) {
                    $query->where('id_client', $searchTerm)
                        ->orWhere('numero_compte', $searchTerm)
                        ->orWhere('date_naissance', $searchTerm)
                        ->orWhere('nom_prenom_titulaire', $searchTerm);
                });
            }


            if ($date) {
                $query->whereDate('date_observation', $date);
            }

            if ($situation) {
                $query->where('situation', $situation);
            }

            // Exécuter la requête et récupérer les observations filtrées
            $observations = $query->get();

            $donneesVide = $observations->isEmpty();

            // Passer les données à la vue
            return view('client.observation', compact('observations','observationsCount','donneesVide'));
}

public function countObservations()
{
    // Compter le nombre total d'impayés
    $impayes = Observation::where('situation', 'impayer')->count();

    // Compter le nombre total d'impayés
    $payer = Observation::where('situation', 'Payement effectuer')->count();

    // Compter le nombre total d'anticipations
    $anticipations = Observation::where('situation', 'anticiper')->count();

    

    // Retourner les résultats
    return [
        'impayes' => $impayes,
        'anticipations' => $anticipations,
        'payer'=>$payer,
        ];
}

public function verifierSituationClient()
{
    // Récupérer les clients qui n'ont pas de situation impayée
    $clientsSansObservation = Client::whereDoesntHave('observations', function ($query) {
        $query->where('situation', 'impayer');
    })->get();

    // Récupérer les clients qui n'ont plus de date dans la table "date"
    $clientsSansDate = Client::doesntHave('dates')->get();

    // Fusionner les deux collections pour obtenir les clients qui satisfont à toutes les conditions
    $clients = $clientsSansObservation->intersect($clientsSansDate);

    // Créer les entrées dans la table fin_termes à partir des clients correspondants
    foreach ($clients as $client) {
        FinTerme::create([
            'id_client' => $client->id_client,
            'numero_compte' => $client->numero_compte,
            'idp' => $client->idp,
            'date_debut_echeance' => $client->date_debut_echeance,
            'nom_prenom_titulaire' => $client->nom_prenom_titulaire,
            'adresse_titulaire' => $client->adresse_titulaire,
            'date_naissance'=> $client->date_naissance,
            'credit'=> $client->credit,
            'nom_prenom_caution' => $client->nom_prenom_caution,
            'adresse_caution' => $client->adresse_caution,
            'montant_demande' => $client->montant_demande,
            'montant' => $client->montant,
            'date_fin_echeance'=> $client->date_fin_echeance,
            'mensualite' => $client->mois,
            'duree' => $client->duree,
            'etat'=>$client->etat,
            'garantie'=>$client->garantie,
            'detail'=>$client->detail,
            'profession'=>$client->profession,
            'statut'=>$client->statut,
            'entreprise'=>$client->entreprise,
            'anciennete'=>$client->anciennete,
            'encours'=>$client->encours,
            'lien'=>$client->lien,
        ]);
    }
    // Récupérer les informations de la table fin_termes
    $finTermes = FinTerme::all();
    $donneesVide = $finTermes->isEmpty();
}

public function modifierAncienClient(Request $request, $id)
{
    // Valider les données du formulaire
    $request->validate([
        'id_client' => 'required',
        'numero_compte' => 'required',
        'idp' => 'required',
        'date_debut_echeance' => 'required|date',
        'nom_prenom_titulaire' => 'required',
        'adresse_titulaire' => 'required',
        'credit' => 'required',
        'nom_prenom_caution' => 'required',
        'adresse_caution' => 'required',
        'montant_demande' => 'required|numeric',
        'montant' => 'required|numeric',
        'mensualite' => 'required|numeric',
        'duree' => 'required|numeric',
    ]);

    // Récupérer l'ancien client à modifier en fonction de l'ID
    $ancienClient = AncienClient::findOrFail($id);

    // Mettre à jour les données du client avec les données du formulaire
    $ancienClient->update([
        'id_client' => $request->id_client,
        'numero_compte' => $request->numero_compte,
        'idp' => $request->idp,
        'date_debut_echeance' => $request->date_debut_echeance,
        'nom_prenom_titulaire' => $request->nom_prenom_titulaire,
        'adresse_titulaire' => $request->adresse_titulaire,
        'credit' => $request->credit,
        'nom_prenom_caution' => $request->nom_prenom_caution,
        'adresse_caution' => $request->adresse_caution,
        'lien'=>$request->lien,
        'montant_demande' => $request->montant_demande,
        'montant' => $request->montant,
        'mensualite' => $request->mensualite,
        'duree' => $request->duree,
        'date_fin_echeance' => $request->date_fin_echeance,
        'etat' => $request->etat,
        'garantie' => $request->garantie,
        'detail'=>$request->detail,
        'profession'=>$request->profession,
        'statut'=>$request->statut,
        'entreprise'=>$request->entreprise,
        'anciennete'=>$request->anciennete,
        'encours'=>$request->encours,
        'observation'=>$request->observation,
    ]);

    // Enregistrer les modifications dans la base de données
    $ancienClient->save();

    // Rediriger l'utilisateur vers une autre page ou effectuer d'autres actions après la modification réussie
    return redirect()->route('client.ancien');
}
public function deleteClientAncien(Request $request, $id)
{
        // Trouver le client correspondant à l'ID
        $ancienClient = Client::find($id);
    
        // Vérifier si le client existe
        if ($ancienClient) {
            // Supprimer le client
            $ancienClient->delete();
    
            // Redirection avec un message de succès
            return redirect()->back()->with('success', 'Client supprimé avec succès');
        } else {
            // Redirection avec un message d'erreur si le client n'est pas trouvé
            return redirect()->back()->with('error', 'Client non trouvé');
        }
}
public function modifierOuSupprimerAncienClient(Request $request, $id)
{
    // Vérifier si le formulaire est soumis avec l'action "Modifier"
    if ($request->has('action') && $request->input('action') === 'modifier') {
        // Valider les données du formulaire pour la modification
        $request->validate([
            'id_client' => 'required',
            'numero_compte' => 'required',
            'date_debut_echeance' => 'required|date',
            'nom_prenom_titulaire' => 'required',
            'adresse_titulaire' => 'required',
            'credit' => 'required',
            'nom_prenom_caution' => 'required',
            'adresse_caution' => 'required',
            'montant' => 'required|numeric',
            'mensualite' => 'required|numeric',
            'duree' => 'required|numeric',
        ]);

        // Récupérer l'ancien client à modifier en fonction de l'ID
        $ancienClient = AncienClient::findOrFail($id);

        // Mettre à jour les données du client avec les données du formulaire
        $ancienClient->update($request->all());

        // Enregistrer les modifications dans la base de données
        $ancienClient->save();

        // Rediriger l'utilisateur vers une autre page ou effectuer d'autres actions après la modification réussie
        return redirect()->back()->with('success', 'Client modifier avec succès');
    } 
    // Sinon, vérifier si le formulaire est soumis avec l'action "Supprimer"
    elseif ($request->has('action') && $request->input('action') === 'supprimer') {
        // Trouver le client correspondant à l'ID
        $ancienClient = AncienClient::find($id);

        // Vérifier si le client existe
        if ($ancienClient) {
            // Supprimer le client
            $ancienClient->delete();

            // Redirection avec un message de succès
            return redirect()->back()->with('success', 'Client supprimé avec succès');
        } else {
            // Redirection avec un message d'erreur si le client n'est pas trouvé
            return redirect()->back()->with('error', 'Client non trouvé');
        }
    } else {
        // Si aucune action valide n'est détectée, rediriger avec un message d'erreur
        return redirect()->back()->with('error', 'Action non valide');
    }
}
public function filtrageAncien(Request $request)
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
        'search' => 'required',
    ]);

    // Récupérer le terme de recherche
    $searchTerm = strtolower($request->input('search'));

    // Rechercher les clients correspondant à l'ID client, IDP, etc.
    $ancienClient = AncienClient::whereRaw('LOWER(id_client) LIKE ?', ["%{$searchTerm}%"])
                    ->orWhereRaw('LOWER(idp) LIKE ?', ["%{$searchTerm}%"])
                    ->orWhereRaw('LOWER(numero_compte) LIKE ?', ["%{$searchTerm}%"])
                    ->orWhereRaw('LOWER(credit) LIKE ?', ["%{$searchTerm}%"])
                    ->orWhereRaw('LOWER(nom_prenom_titulaire) LIKE ?', ["%{$searchTerm}%"])
                    ->orWhereRaw('LOWER(date_naissance) LIKE ?', ["%{$searchTerm}%"])
                    ->orWhereRaw('LOWER(observation) LIKE ?', ["%{$searchTerm}%"])
                    ->get();

    $donneesVide = $ancienClient->isEmpty();

    // Passer les données récupérées à la vue
    return view('client.ancien', compact('ancienClient', 'donneesAujourdhui', 'donneesHier','donneesVide'));
}
}

