<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ProduitCredit;
use App\Services\Journal;
use Illuminate\Http\Request;

/** Produits de crédit et taux (administrateurs uniquement). */
class ProduitCreditController extends Controller
{
    public function index()
    {
        $produits = ProduitCredit::orderBy('ordre')->orderBy('nom')->get();
        $enCours = Client::query()->selectRaw('LOWER(TRIM(credit)) as produit, COUNT(*) as n')->groupBy('produit')->pluck('n', 'produit');

        return view('produits.index', compact('produits', 'enCours'));
    }

    public function update(Request $request, ProduitCredit $produit)
    {
        $data = $request->validate([
            'taux_annuel' => ['required', 'numeric', 'min:0', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'taux_annuel.required' => 'Le taux est obligatoire.',
            'taux_annuel.numeric' => 'Le taux doit être un nombre (utilisez le point : 22.20).',
            'taux_annuel.max' => 'Le taux ne peut pas dépasser 100 %.',
        ]);

        $avant = $produit->getRawOriginal();
        $produit->update($data + ['garantie' => $request->boolean('garantie'), 'actif' => $request->boolean('actif')]);

        $modifs = Journal::differences($avant, $produit, [
            'taux_annuel' => 'taux annuel', 'description' => 'description', 'garantie' => 'garantie exigée', 'actif' => 'proposé',
        ]);
        if ($modifs) {
            Journal::enregistrer('produit.modification', "Modification du produit {$produit->nom}.", $produit, ['modifications' => $modifs]);
        }

        return back()->with('success', "Produit {$produit->nom} enregistré.");
    }
}
