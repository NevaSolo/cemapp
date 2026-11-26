<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\StatistiqueController;
use App\Http\Controllers\GererController;
use App\Http\Controllers\NotificationController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});
//Route::get('/', [ClientController::class, 'createForm'])->name('client.show');

/*Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');
});*/
Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    // Nouvelle route pour la gestion des clients
    Route::get('/dashboard', [ClientController::class, 'createForm'])->name('client.create');
    
});

Route::get('/client/filtrage', [ClientController::class, 'filtrage'])->name('client.filtrage');
Route::get('/ancien/filtrage', [ClientController::class, 'filtrageAncien'])->name('client.filtrageAncien');

Route::get('/register', function () {
    return view('auth.register');
})->name('register');
Route::get('/client/register', function () {
    return view('client.register');
})->name('registerr');

Route::post('/client/register', [ClientController::class, 'addClient'])->name('client.add');
Route::post('/ancien/register', [ClientController::class, 'addClientAncien'])->name('client.addAncien');
Route::get('client/safidy', [ClientController::class, 'safidyPage'])->name('client.safidy');
Route::get('client/anticiper', [ClientController::class, 'anticiperPage'])->name('client.atc');

Route::get('client/choixSafidy', [ClientController::class, 'choiseSafidy'])->name('client.choixSafidy');
Route::get('client/choixAvotra', [ClientController::class, 'choiseAvotra'])->name('client.choixAvotra');


Route::get('client/impayer', [ClientController::class, 'impayerPage'])->name('client.imp');
Route::get('client/avotra', [ClientController::class, 'avotraPage'])->name('client.avotra');
Route::get('/client/anticiper/{id}', [ClientController::class,'anticiper'])->name('client.anticiper');
Route::get('/client/update/{id}', [ClientController::class,'update'])->name('client.update'); 
Route::get('/client/impayer/{id}', [ClientController::class,'impayer'])->name('client.impayer');

Route::get('/logout', [ClientController::class, 'logout'])->name('logout');


Route::get('/client/statistiques', [StatistiqueController::class, 'countCreditsByYear'])->name('client.statistique');
Route::get('/client/statistiques', [StatistiqueController::class, 'showChart'])->name('client.statistique');
Route::get('/client/statistiques', [StatistiqueController::class, 'showCreditsByMonth'])->name('client.statistique');
Route::get('/client/statistiques', [StatistiqueController::class, 'showCreditsByYearTwo'])->name('client.statistique');
//Route::get('/client/statistiques', [StatistiqueController::class, 'classerParSemaine'])->name('client.statistique');
Route::post('/client/statistiques', [StatistiqueController::class, 'filtrage'])->name('client.search');
//Route::post('/client/statistiques', [StatistiqueController::class, 'searchCreditsByMonthYear'])->name('client.search');
Route::delete('/clients/{id}', [ClientController::class, 'deleteClient'])->name('delete.client');
Route::delete('/statistique/{id}', [StatistiqueController::class, 'deleteFinTerme'])->name('delete.fin');
Route::post('/reset-client-id', [ClientController::class, 'resetClientId'])->name('reset.client.id');

Route::get('/notifications', function () {
    $notifications = Client::find(34)->notifications; // Vous pouvez remplacer 1 par l'ID du client pour lequel vous souhaitez afficher les notifications
    return view('notifications', compact('notifications'));
});

Route::post('/payer-un-mois/{clientId}', 'ClientController@payerUnMois')->name('payer_un_mois');
Route::get('/client/{id}/dates', 'ClientController@getDates')->name('client.dates');
Route::get('/calendrier', [ClientController::class, 'afficherCalendrier'])->name('calendrier');

//Route::get('/dashboard', [GererController::class, 'afficherDatesRien'])->name('client.create');
//Route::get('/dashboard', [GererController::class, 'afficherDatesRien'])->name('client.create');
Route::get('/clients/{id}/edit', [ClientController::class, 'edit'])->name('client.edit');
Route::put('/clients/{id}', [ClientController::class, 'modifier'])->name('client.modifier');

Route::get('/observation', [ClientController::class, 'show'])->name('client.observation');
Route::post('/observations/filter', [ClientController::class, 'filter'])->name('client.filter');

Route::get('/verifier-situation-client', [StatistiqueController::class, 'verifierSituationClient'])->name('clients.fin');
Route::get('/verifier-situation-client/filtrage', [StatistiqueController::class, 'filtrage2'])->name('clients.filtrage');

Route::get('/ancien', [ClientController::class, 'vueAncien'])->name('client.ancien');
Route::get('/ancien/register', [ClientController::class, 'ancienRegister'])->name('client.ancienRegister');

// Route pour la modification de l'ancien client
Route::put('/ancien/{id}', [ClientController::class, 'modifierAncienClient'])->name('client.ancienEdit');
Route::delete('/ancien/{id}', [ClientController::class, 'deleteClientAncien'])->name('delete.ancien');

Route::post('/ancien/{id}', [ClientController::class, 'modifierOuSupprimerAncienClient'])->name('client.ancienChoix');
//Route::get('/client/statistiques', [StatistiqueController::class, 'creditStats'])->name('ancien.stats');
//Route::get('/client/statistiques', [StatistiqueController::class, 'showChart1'])->name('show.chart');