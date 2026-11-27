<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Relance;
use App\Services\Journal;
use App\Services\Recouvrement;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Liste « À relancer » et saisie des actions de recouvrement. */
class RelanceController extends Controller
{
    public function index(Request $request, Recouvrement $recouvrement)
    {
        $onglet = array_key_exists($request->input('onglet'), Recouvrement::ONGLETS) ? $request->input('onglet') : null;
        $compteurs = $recouvrement->compteurs();

        // Par défaut : le premier onglet qui contient des clients
        $onglet ??= collect(['retard', 'aujourdhui', 'promesses', 'bientot'])->first(fn ($o) => $compteurs[$o] > 0) ?? 'retard';

        $recherche = $request->input('search');
        $clients = $recouvrement->liste($onglet, $recherche);

        return view('relances.index', compact('onglet', 'compteurs', 'clients', 'recherche'));
    }

    public function store(Request $request, Client $client)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Relance::TYPES))],
            'commentaire' => ['nullable', 'string', 'max:1000'],
            'promesse_date' => ['nullable', 'required_if:type,promesse', 'date', 'after_or_equal:today'],
            'promesse_montant' => ['nullable', 'numeric', 'min:0'],
        ], [
            'type.required' => 'Choisissez le type de relance.',
            'promesse_date.required_if' => 'Indiquez la date à laquelle le client a promis de payer.',
            'promesse_date.after_or_equal' => 'La date promise ne peut pas être dans le passé.',
            'promesse_montant.numeric' => 'Le montant promis doit être un nombre (utilisez le point pour les décimales).',
        ]);

        $estPromesse = $data['type'] === 'promesse';
        $relance = $client->relances()->create([
            'user_id' => $request->user()->id,
            'user_nom' => $request->user()->name,
            'type' => $data['type'],
            'commentaire' => $data['commentaire'] ?? null,
            'promesse_date' => $estPromesse ? $data['promesse_date'] : null,
            'promesse_montant' => $estPromesse ? ($data['promesse_montant'] ?? null) : null,
            'statut_promesse' => $estPromesse ? Relance::EN_ATTENTE : null,
        ]);

        $detail = $estPromesse
            ? ' : promet de payer' . ($relance->promesse_montant ? ' ' . number_format((float) $relance->promesse_montant, 0, ',', ' ') . ' Ar' : '')
                . ' le ' . $relance->promesse_date->format('d/m/Y')
            : '';
        Journal::enregistrer('recouvrement.relance',
            "{$relance->libelle()} — {$client->nom_prenom_titulaire} ({$client->id_client}){$detail}.",
            $client, array_filter(['fichiers' => array_filter(['Commentaire' => $relance->commentaire])]));

        return back()->with('success', "Relance enregistrée pour {$client->nom_prenom_titulaire} : {$relance->libelle()}.");
    }
}
