<?php

namespace App\Http\Controllers;

use App\Models\JournalAction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Historique des actions : consultation seule, réservée aux administrateurs. */
class JournalController extends Controller
{
    public function index(Request $request)
    {
        $filtres = $request->validate([
            'utilisateur' => ['nullable', 'string', 'max:20'],
            'categorie' => ['nullable', 'string', 'max:50'],
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $actions = JournalAction::filtrer($filtres)
            ->latest('created_at')->latest('id')
            ->paginate(50)
            ->withQueryString();

        $aujourdhui = JournalAction::where('created_at', '>=', Carbon::today());
        $stats = [
            'aujourdhui' => (clone $aujourdhui)->count(),
            'paiements' => (clone $aujourdhui)->where('action', 'credit.paiement')->count(),
            'refus' => JournalAction::where('action', 'connexion_echouee')->where('created_at', '>=', now()->subDays(7))->count(),
            'actifs' => (clone $aujourdhui)->whereNotNull('user_id')->distinct()->count('user_id'),
        ];

        $utilisateurs = User::orderBy('name')->get(['id', 'name']);

        return view('journal.index', compact('actions', 'filtres', 'stats', 'utilisateurs'));
    }
}
