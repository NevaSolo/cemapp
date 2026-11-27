<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientPiece;
use App\Services\FichiersClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Sert la photo et les pièces jointes, stockées hors du dossier public. */
class FichierClientController extends Controller
{
    public function photo(Client $client)
    {
        $disque = Storage::disk(FichiersClient::DISQUE);
        abort_unless($client->photo && $disque->exists($client->photo), 404);

        return response()->file($disque->path($client->photo), [
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function piece(Request $request, ClientPiece $piece)
    {
        $disque = Storage::disk(FichiersClient::DISQUE);
        abort_unless($disque->exists($piece->chemin), 404);

        $chemin = $disque->path($piece->chemin);
        $entetes = ['Content-Type' => $piece->mime ?: 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff'];

        if ($piece->affichable() && ! $request->boolean('telecharger')) {
            return response()->file($chemin, $entetes + [
                'Content-Disposition' => 'inline; filename="' . addcslashes($piece->nom_original, '"\\') . '"',
            ]);
        }

        return response()->download($chemin, $piece->nom_original, $entetes);
    }
}
