<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pièce jointe d'un client (document, photo de garantie...). */
class ClientPiece extends Model
{
    protected $fillable = ['chemin', 'nom_original', 'mime', 'taille'];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function estImage(): bool
    {
        return str_starts_with((string) $this->mime, 'image/');
    }

    /** Images et PDF s'affichent dans le navigateur ; le reste est téléchargé. */
    public function affichable(): bool
    {
        return $this->estImage() || $this->mime === 'application/pdf';
    }

    public function icone(): string
    {
        return match (true) {
            $this->estImage() => 'fa-file-image',
            $this->mime === 'application/pdf' => 'fa-file-pdf',
            str_contains((string) $this->mime, 'word') => 'fa-file-word',
            default => 'fa-file',
        };
    }

    public function tailleLisible(): string
    {
        $o = (int) $this->taille;

        return $o >= 1048576
            ? number_format($o / 1048576, 1, ',', ' ') . ' Mo'
            : max(1, (int) round($o / 1024)) . ' Ko';
    }
}
