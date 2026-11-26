<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Date; // Assurez-vous d'avoir importé le modèle Date
use Carbon\Carbon;

class NotificationController extends Controller
{
    public function getNotifications()
    {
        // Obtenez la date d'aujourd'hui
        $today = Carbon::today();

        // Comptez les dates qui correspondent à la date d'aujourd'hui
        $notificationCount = Date::where('month_date', $today)->count();

        // Retournez le compte
        return response()->json([
            'notification_count' => $notificationCount
        ]);
    }
}
