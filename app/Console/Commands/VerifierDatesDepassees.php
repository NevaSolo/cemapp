<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Date; // Assurez-vous d'importer le modèle de votre table de dates
use Carbon\Carbon; // Pour manipuler les dates

class CheckDateNotifications extends Command
{
    protected $signature = 'check:date-notifications';

    protected $description = 'Check dates and send notifications';

    public function handle()
    {
        $dates = Date::all();

        foreach ($dates as $date) {
            $client = Client::find($date->client_id);
            $monthDate = Carbon::parse($date->month_date);

            // Vérifier si la date spécifiée est aujourd'hui
            if ($monthDate->isToday()) {
                $message = "La date du mois pour le client numéro {$client->id} est arrivée.";
                $client->notify(new \App\Notifications\DateNotification($message));
            }
        }
    }
}
