<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Date;
use App\Models\Client;
use Carbon\Carbon;

class GererController extends Controller
{
    public function afficherDatesRien()
    {
        // Récupérer la date d'aujourd'hui
    $aujourdhui = now()->toDateString();

    // Récupérer les données pour la date d'aujourd'hui
    $donneesAujourdhui = Date::where('month_date', $aujourdhui)->get();

    // Passer les données à la vue
    return view('client.create', ['donneesAujourdhui' => $donneesAujourdhui]);
    }
}
