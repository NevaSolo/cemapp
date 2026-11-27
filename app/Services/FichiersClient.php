<?php

namespace App\Services;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Photo d'identité et pièces jointes d'un client.
 * Stockage privé (disque "local" = storage/app), servi uniquement aux utilisateurs connectés.
 */
class FichiersClient
{
    public const DISQUE = 'local';
    public const MAX_PIECES = 30;
    public const MAX_PHOTO_KO = 5120;     // 5 Mo
    public const MAX_PIECE_KO = 10240;    // 10 Mo
    public const EXTENSIONS_PIECES = 'jpg,jpeg,png,webp,gif,pdf,doc,docx';

    public static function regles(): array
    {
        return [
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . self::MAX_PHOTO_KO],
            'supprimer_photo' => ['nullable', 'boolean'],
            'pieces' => ['nullable', 'array', 'max:' . self::MAX_PIECES],
            'pieces.*' => ['file', 'mimes:' . self::EXTENSIONS_PIECES, 'max:' . self::MAX_PIECE_KO],
            'supprimer_pieces' => ['nullable', 'array'],
            'supprimer_pieces.*' => ['integer'],
        ];
    }

    public static function messages(): array
    {
        return [
            'photo.image' => 'La photo d\'identité doit être une image.',
            'photo.mimes' => 'La photo d\'identité doit être au format JPG, PNG ou WEBP.',
            'photo.max' => 'La photo d\'identité ne doit pas dépasser ' . (self::MAX_PHOTO_KO / 1024) . ' Mo.',
            'photo.uploaded' => 'La photo n\'a pas pu être envoyée (fichier trop volumineux pour le serveur).',
            'pieces.max' => 'Vous ne pouvez pas joindre plus de ' . self::MAX_PIECES . ' fichiers à la fois.',
            'pieces.*.mimes' => 'Le fichier « :input » n\'est pas accepté (images, PDF ou Word uniquement).',
            'pieces.*.max' => 'Chaque pièce jointe doit faire moins de ' . (self::MAX_PIECE_KO / 1024) . ' Mo.',
            'pieces.*.uploaded' => 'Une pièce jointe n\'a pas pu être envoyée (fichier trop volumineux pour le serveur).',
        ];
    }

    /**
     * Applique les ajouts / suppressions demandés dans le formulaire.
     * Renvoie un résumé lisible pour l'historique des actions (vide si rien n'a changé).
     */
    public function synchroniser(Client $client, Request $request): array
    {
        $resume = [];

        if ($request->boolean('supprimer_photo') && ! $request->hasFile('photo') && $client->photo) {
            $this->supprimerPhoto($client);
            $resume['Photo d\'identité'] = 'retirée';
        }

        if ($request->hasFile('photo')) {
            $resume['Photo d\'identité'] = $client->photo ? 'remplacée' : 'ajoutée';
            $this->supprimerPhoto($client);
            $client->forceFill([
                'photo' => $request->file('photo')->store($this->dossier($client), self::DISQUE),
            ])->save();
        }

        $aSupprimer = array_filter(array_map('intval', (array) $request->input('supprimer_pieces', [])));
        if ($aSupprimer) {
            $client->pieces()->whereIn('id', $aSupprimer)->get()->each(function ($piece) use (&$resume) {
                Storage::disk(self::DISQUE)->delete($piece->chemin);
                $piece->delete();
                $resume['Pièces retirées'][] = $piece->nom_original;
            });
        }

        foreach ((array) $request->file('pieces', []) as $fichier) {
            if ($fichier instanceof UploadedFile && $fichier->isValid()) {
                $client->pieces()->create([
                    'chemin' => $fichier->store($this->dossier($client) . '/pieces', self::DISQUE),
                    'nom_original' => mb_substr($fichier->getClientOriginalName(), 0, 255),
                    'mime' => $fichier->getMimeType(),
                    'taille' => $fichier->getSize(),
                ]);
                $resume['Pièces ajoutées'][] = $fichier->getClientOriginalName();
            }
        }

        return array_map(fn ($v) => is_array($v) ? implode(', ', $v) : $v, $resume);
    }

    /** Supprime tous les fichiers du client (à appeler avant de supprimer le client). */
    public function toutSupprimer(Client $client): void
    {
        Storage::disk(self::DISQUE)->deleteDirectory($this->dossier($client));
    }

    private function supprimerPhoto(Client $client): void
    {
        if ($client->photo) {
            Storage::disk(self::DISQUE)->delete($client->photo);
            $client->forceFill(['photo' => null])->save();
        }
    }

    private function dossier(Client $client): string
    {
        return 'clients/' . $client->id;
    }
}
