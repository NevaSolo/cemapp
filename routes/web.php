<?php

use App\Http\Controllers\ClientController;
use App\Http\Controllers\FichierClientController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\ProduitCreditController;
use App\Http\Controllers\RelanceController;
use App\Http\Controllers\StatistiqueController;
use App\Http\Controllers\UtilisateurController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes web
|--------------------------------------------------------------------------
| Toutes les pages de gestion des crédits nécessitent d'être connecté.
| Les routes de connexion / inscription sont fournies par Fortify / Jetstream.
*/

// Accueil : directement le formulaire de connexion (ou le tableau de bord si déjà connecté)
Route::get('/', function () {
    return auth()->check() ? redirect()->route('client.create') : view('auth.login');
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {

    // Mon profil : informations et changement de mot de passe (formulaire Fortify user-password.update)
    Route::view('/profil', 'profil')->name('profil');

    // Crédits en cours (tableau de bord)
    Route::get('/dashboard', [ClientController::class, 'createForm'])->name('client.create');
    Route::get('/client/filtrage', [ClientController::class, 'filtrage'])->name('client.filtrage');

    // Nouveau client
    Route::get('/client/register', [ClientController::class, 'choixProduit'])->name('registerr');
    Route::get('/client/nouveau/{produit}', [ClientController::class, 'nouveau'])->name('client.nouveau');
    Route::get('/clients/{id}/echeancier', [ClientController::class, 'echeancier'])->name('client.echeancier');
    Route::get('/client/choixSafidy', [ClientController::class, 'choiseSafidy'])->name('client.choixSafidy');
    Route::get('/client/choixAvotra', [ClientController::class, 'choiseAvotra'])->name('client.choixAvotra');
    Route::post('/client/register', [ClientController::class, 'addClient'])->name('client.add');

    // Modification / suppression
    Route::get('/clients/{id}/edit', [ClientController::class, 'edit'])->name('client.edit');
    Route::put('/clients/{id}', [ClientController::class, 'modifier'])->name('client.modifier');
    Route::delete('/clients/{id}', [ClientController::class, 'deleteClient'])->name('delete.client');

    // Photo d'identité et pièces jointes (stockage privé)
    Route::get('/clients/{client}/photo', [FichierClientController::class, 'photo'])->name('client.photo');
    Route::get('/pieces/{piece}', [FichierClientController::class, 'piece'])->name('client.piece');

    // Opérations (POST : elles modifient les données)
    Route::post('/client/{id}/payer', [ClientController::class, 'update'])->name('client.update');
    Route::post('/client/{id}/anticiper', [ClientController::class, 'anticiper'])->name('client.anticiper');
    Route::get('/client/{id}/dates', [ClientController::class, 'getDates'])->name('client.dates');

    // Recouvrement : clients à relancer et actions notées par les agents
    Route::get('/relances', [RelanceController::class, 'index'])->name('relances.index');
    Route::post('/clients/{client}/relances', [RelanceController::class, 'store'])->name('relances.store');

    // Observations
    Route::get('/observation', [ClientController::class, 'show'])->name('client.observation');

    // Fin de terme
    Route::get('/verifier-situation-client', [StatistiqueController::class, 'verifierSituationClient'])->name('clients.fin');
    Route::get('/verifier-situation-client/filtrage', [StatistiqueController::class, 'filtrage2'])->name('clients.filtrage');
    Route::delete('/statistique/{id}', [StatistiqueController::class, 'deleteFinTerme'])->name('delete.fin');

    // Statistiques
    Route::get('/client/statistiques', [StatistiqueController::class, 'index'])->name('client.statistique');
    Route::get('/client/statistiques/recherche', [StatistiqueController::class, 'filtrage'])->name('client.search');

    // Anciens clients (historique)
    Route::get('/ancien', [ClientController::class, 'vueAncien'])->name('client.ancien');
    Route::get('/ancien/filtrage', [ClientController::class, 'filtrageAncien'])->name('client.filtrageAncien');
    Route::get('/ancien/register', [ClientController::class, 'ancienRegister'])->name('client.ancienRegister');
    Route::post('/ancien/register', [ClientController::class, 'addClientAncien'])->name('client.addAncien');
    Route::get('/ancien/{id}/edit', [ClientController::class, 'editAncien'])->name('client.ancienModifier');
    Route::put('/ancien/{id}', [ClientController::class, 'modifierAncienClient'])->name('client.ancienEdit');
    Route::delete('/ancien/{id}', [ClientController::class, 'deleteClientAncien'])->name('delete.ancien');

    // Comptes utilisateurs (administrateurs uniquement)
    Route::middleware('admin')->prefix('utilisateurs')->name('utilisateurs.')->group(function () {
        Route::get('/', [UtilisateurController::class, 'index'])->name('index');
        Route::get('/nouveau', [UtilisateurController::class, 'create'])->name('create');
        Route::post('/', [UtilisateurController::class, 'store'])->name('store');
        Route::post('/{user}/admin', [UtilisateurController::class, 'basculerAdmin'])->name('admin');
        Route::post('/{user}/mot-de-passe', [UtilisateurController::class, 'reinitialiserMotDePasse'])->name('motdepasse');
        Route::delete('/{user}', [UtilisateurController::class, 'destroy'])->name('destroy');
    });

    // Produits de crédit et taux (administrateurs uniquement)
    Route::middleware('admin')->group(function () {
        Route::get('/produits', [ProduitCreditController::class, 'index'])->name('produits.index');
        Route::put('/produits/{produit}', [ProduitCreditController::class, 'update'])->name('produits.update');
    });

    // Historique des actions (administrateurs uniquement, lecture seule)
    Route::get('/journal', [JournalController::class, 'index'])->middleware('admin')->name('journal.index');
});
