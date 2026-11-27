<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Services\FichiersClient;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Photos d'identité et pièces jointes de test, générées localement (GD) :
 * silhouettes dessinées et documents marqués « SPÉCIMEN – DONNÉES DE TEST ».
 * Aucune vraie personne, aucun vrai document.
 *
 *   php artisan db:seed --class=PhotosTestSeeder
 *
 * Ne touche qu'aux clients de test (ID « CL… ») qui n'ont encore ni photo ni pièce :
 * les fichiers ajoutés depuis l'application ne sont jamais modifiés.
 */
class PhotosTestSeeder extends Seeder
{
    private const TAUX_PHOTO = 85;  // % de clients avec une photo d'identité

    private ?string $police = null;
    private ?string $policeGras = null;

    /** Portraits pré-générés (octets JPEG), réutilisés pour aller vite. */
    private array $portraits = [];

    public function run(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->command?->warn('Extension GD absente : photos de test non générées.');

            return;
        }

        mt_srand(2711);
        foreach (['C:/Windows/Fonts/', '/usr/share/fonts/truetype/dejavu/'] as $dossier) {
            foreach ([['arial.ttf', 'arialbd.ttf'], ['DejaVuSans.ttf', 'DejaVuSans-Bold.ttf']] as [$n, $g]) {
                if (! $this->police && is_file($dossier . $n) && is_file($dossier . $g)) {
                    [$this->police, $this->policeGras] = [$dossier . $n, $dossier . $g];
                }
            }
        }

        for ($i = 0; $i < 24; $i++) {
            $this->portraits[] = $this->jpeg($this->portrait($i), 82);
        }

        $disque = Storage::disk(FichiersClient::DISQUE);
        $nbPhotos = $nbPieces = 0;

        Client::where('id_client', 'like', 'CL%')
            ->whereNull('photo')
            ->whereDoesntHave('pieces')
            ->orderBy('id')
            ->chunkById(100, function ($clients) use ($disque, &$nbPhotos, &$nbPieces) {
                foreach ($clients as $client) {
                    $dossier = 'clients/' . $client->id;
                    $portrait = $this->portraits[$client->id % count($this->portraits)];

                    if (mt_rand(1, 100) <= self::TAUX_PHOTO) {
                        $chemin = $dossier . '/' . Str::random(40) . '.jpg';
                        $disque->put($chemin, $portrait);
                        $client->forceFill(['photo' => $chemin])->saveQuietly();
                        $nbPhotos++;
                    }

                    foreach ($this->piecesPour($client, $portrait) as [$nom, $octets, $mime]) {
                        $ext = pathinfo($nom, PATHINFO_EXTENSION);
                        $chemin = $dossier . '/pieces/' . Str::random(40) . '.' . $ext;
                        $disque->put($chemin, $octets);
                        $client->pieces()->create([
                            'chemin' => $chemin, 'nom_original' => $nom, 'mime' => $mime, 'taille' => strlen($octets),
                        ]);
                        $nbPieces++;
                    }
                }
            });

        $this->command?->info("Photos de test : {$nbPhotos} photos d'identité et {$nbPieces} pièces jointes ajoutées.");
    }

    /** Liste [nom de fichier, octets, type MIME] des pièces d'un client. */
    private function piecesPour(Client $c, string $portrait): array
    {
        $pieces = [];
        $slug = Str::slug(Str::before($c->nom_prenom_titulaire, ' ') ?: 'client');

        if (mt_rand(1, 100) <= 80) {
            $pieces[] = ["cin-recto-{$slug}.jpg", $this->jpeg($this->carteIdentite($c, $portrait), 80), 'image/jpeg'];
        }
        if (mt_rand(1, 100) <= 55) {
            $pieces[] = ["certificat-residence-{$slug}.jpg", $this->jpeg($this->pageDocument('CERTIFICAT DE RÉSIDENCE', [
                'Le Chef Fokontany certifie que :',
                '',
                'M./Mme ' . $c->nom_prenom_titulaire,
                'né(e) le ' . ($c->date_naissance ? date('d/m/Y', strtotime($c->date_naissance)) : '—'),
                'demeure à : ' . Str::before($c->adresse_titulaire, ' · '),
                '',
                'depuis plus de deux ans.',
                '',
                'En foi de quoi, le présent certificat lui est délivré',
                'pour servir et valoir ce que de droit.',
            ]), 75), 'image/jpeg'];
        }
        if (mt_rand(1, 100) <= 45) {
            $pieces[] = ["attestation-emploi-{$slug}.jpg", $this->jpeg($this->pageDocument('ATTESTATION D\'EMPLOI', [
                'Nous soussignés, ' . ($c->entreprise ?: 'l\'employeur') . ',',
                'attestons que :',
                '',
                'M./Mme ' . $c->nom_prenom_titulaire,
                'exerce la profession de ' . mb_strtolower((string) $c->profession),
                'au sein de notre établissement depuis ' . ($c->anciennete ?: '—') . '.',
                '',
                'Statut : ' . ($c->statut ?: '—'),
                '',
                'Cette attestation est délivrée à l\'intéressé(e)',
                'pour une demande de crédit.',
            ]), 75), 'image/jpeg'];
        }
        if ($c->garantie && mt_rand(1, 100) <= 85) {
            $n = mt_rand(1, 2);
            for ($i = 1; $i <= $n; $i++) {
                $pieces[] = ["garantie-" . Str::slug($c->garantie) . "-{$i}.jpg", $this->jpeg($this->photoGarantie($c, $i), 78), 'image/jpeg'];
            }
        }
        if (mt_rand(1, 100) <= 35) {
            $pieces[] = ["contrat-pret-{$c->id_client}.pdf", $this->pdfContrat($c), 'application/pdf'];
        }

        return $pieces;
    }

    /* =====================================================================
     |  Dessins
     * ===================================================================== */

    /** Silhouette stylisée (pas un vrai visage). */
    private function portrait(int $v): \GdImage
    {
        [$w, $h] = [360, 450];
        $im = imagecreatetruecolor($w, $h);
        imageantialias($im, true);

        $fonds = [[214, 226, 240], [226, 232, 225], [238, 230, 222], [228, 224, 238], [222, 236, 236], [236, 236, 236]];
        $peaux = [[92, 62, 45], [121, 82, 58], [141, 98, 68], [166, 120, 86], [104, 70, 50], [186, 140, 104]];
        $habits = [[40, 62, 110], [120, 30, 40], [45, 90, 60], [70, 70, 75], [150, 110, 40], [30, 30, 35], [90, 60, 120], [200, 200, 205]];
        $cheveux = [[20, 18, 18], [35, 28, 24], [50, 40, 32]];

        [$r, $g, $b] = $fonds[$v % count($fonds)];
        for ($y = 0; $y < $h; $y++) {
            $k = $y / $h * 22;
            imageline($im, 0, $y, $w, $y, imagecolorallocate($im, (int) max(0, $r - $k), (int) max(0, $g - $k), (int) max(0, $b - $k)));
        }

        $peau = imagecolorallocate($im, ...$peaux[$v % count($peaux)]);
        $habit = imagecolorallocate($im, ...$habits[($v * 3) % count($habits)]);
        $cheveu = imagecolorallocate($im, ...$cheveux[$v % count($cheveux)]);
        $longs = $v % 3 === 1;

        if ($longs) {
            imagefilledellipse($im, 180, 210, 230, 300, $cheveu);
        }
        imagefilledellipse($im, 180, 470, 360, 230, $habit);          // épaules
        imagefilledrectangle($im, 155, 260, 205, 360, $peau);          // cou
        imagefilledellipse($im, 180, 360, 70, 40, $peau);
        imagefilledellipse($im, 180, 190, 160, 200, $peau);            // tête
        imagefilledellipse($im, 180, 120, 172, 100, $cheveu);           // cheveux
        imagefilledrectangle($im, 94, 120, 266, 135, $cheveu);
        imagefilledellipse($im, 180, 152, 150, 40, $peau);
        if ($v % 4 === 0) {                                             // col de chemise
            $blanc = imagecolorallocate($im, 245, 245, 245);
            imagefilledpolygon($im, [150, 345, 180, 385, 125, 375], $blanc);
            imagefilledpolygon($im, [210, 345, 180, 385, 235, 375], $blanc);
        }

        return $im;
    }

    private function carteIdentite(Client $c, string $portraitJpeg): \GdImage
    {
        [$w, $h] = [860, 540];
        $im = imagecreatetruecolor($w, $h);
        imageantialias($im, true);
        imagefill($im, 0, 0, imagecolorallocate($im, 233, 241, 232));
        for ($i = 0; $i < 40; $i++) {   // motif de fond
            imageellipse($im, 600, 300, 60 + $i * 22, 40 + $i * 14, imagecolorallocate($im, 214, 228, 212));
        }

        $vert = imagecolorallocate($im, 20, 110, 60);
        $noir = imagecolorallocate($im, 30, 30, 30);
        $gris = imagecolorallocate($im, 95, 100, 95);
        imagefilledrectangle($im, 0, 0, $w, 70, $vert);
        $this->texte($im, 22, 30, 46, imagecolorallocate($im, 255, 255, 255), 'CARTE D\'IDENTITÉ · SPÉCIMEN', true);

        $photo = imagecreatefromstring($portraitJpeg);
        imagecopyresampled($im, $photo, 36, 100, 0, 0, 216, 270, imagesx($photo), imagesy($photo));
        imagerectangle($im, 36, 100, 252, 370, $gris);
        imagedestroy($photo);

        $champs = [
            ['Nom et prénoms', $c->nom_prenom_titulaire],
            ['Né(e) le', $c->date_naissance ? date('d/m/Y', strtotime($c->date_naissance)) : '—'],
            ['Adresse', Str::limit(Str::before($c->adresse_titulaire, ' · '), 34)],
            ['Profession', $c->profession ?: '—'],
            ['N°', '000 000 ' . str_pad((string) ($c->id % 1000), 3, '0', STR_PAD_LEFT) . ' 000'],
        ];
        $y = 120;
        foreach ($champs as [$l, $val]) {
            $this->texte($im, 13, 290, $y, $gris, mb_strtoupper($l));
            $this->texte($im, 20, 290, $y + 30, $noir, (string) $val, true);
            $y += 70;
        }
        $this->texte($im, 13, 36, 410, $gris, 'Délivrée à Fianarantsoa');
        $this->filigrane($im);

        return $im;
    }

    private function pageDocument(string $titre, array $lignes): \GdImage
    {
        [$w, $h] = [720, 1000];
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, imagecolorallocate($im, 252, 252, 249));
        $noir = imagecolorallocate($im, 35, 35, 35);
        $gris = imagecolorallocate($im, 120, 120, 120);
        $bleu = imagecolorallocate($im, 40, 70, 160);

        $this->texte($im, 13, 60, 70, $gris, 'Document de test — sans valeur');
        $this->texte($im, 13, 440, 70, $gris, 'Fianarantsoa, le ' . date('d/m/Y', mktime(0, 0, 0, mt_rand(1, 12), mt_rand(1, 28), 2026)));
        $this->texte($im, 26, 60, 180, $noir, $titre, true);
        imagesetthickness($im, 2);
        imageline($im, 60, 200, 660, 200, $noir);
        imagesetthickness($im, 1);

        $y = 270;
        foreach ($lignes as $ligne) {
            $this->texte($im, 17, 60, $y, $noir, $ligne, str_starts_with($ligne, 'M./Mme'));
            $y += 40;
        }

        // Signature et cachet
        $this->texte($im, 15, 430, $y + 60, $noir, 'Signature et cachet');
        imagesetthickness($im, 3);
        imagearc($im, 520, $y + 140, 160, 60, 200, 340, $bleu);
        imagesetthickness($im, 2);
        imageellipse($im, 560, $y + 150, 150, 150, $bleu);
        imageellipse($im, 560, $y + 150, 120, 120, $bleu);
        $this->texte($im, 11, 517, $y + 156, $bleu, 'SPÉCIMEN', true);
        imagesetthickness($im, 1);
        $this->filigrane($im);

        return $im;
    }

    /** « Photo » de la garantie : scène simplifiée selon le type de bien. */
    private function photoGarantie(Client $c, int $variante): \GdImage
    {
        [$w, $h] = [800, 600];
        $im = imagecreatetruecolor($w, $h);
        $type = mb_strtolower((string) $c->garantie);
        $exterieur = ! str_contains($type, 'couture');

        // Ciel / mur puis sol
        for ($y = 0; $y < $h; $y++) {
            $col = $y < 380
                ? ($exterieur ? [150 + (int) ($y / 6), 190 + (int) ($y / 8), 230] : [225, 215, 195])
                : ($exterieur ? [110, 140 - (int) (($y - 380) / 6), 70] : [150, 120, 90]);
            imageline($im, 0, $y, $w, $y, imagecolorallocate($im, ...$col));
        }

        $sombre = imagecolorallocate($im, 45, 45, 50);
        $rouge = imagecolorallocate($im, 170, 40, 35);
        $brun = imagecolorallocate($im, 120, 80, 50);
        $clair = imagecolorallocate($im, 235, 235, 230);
        $vert = imagecolorallocate($im, 60, 120, 50);
        $dx = $variante === 2 ? 120 : 0;

        if (str_contains($type, 'moto')) {
            $jante = imagecolorallocate($im, 160, 160, 165);
            foreach ([250, 530] as $rx) {
                imagefilledellipse($im, $rx + $dx, 440, 150, 150, $sombre);
                imagefilledellipse($im, $rx + $dx, 440, 105, 105, $jante);
                imagefilledellipse($im, $rx + $dx, 440, 30, 30, $sombre);
            }
            imagesetthickness($im, 10);
            imagefilledpolygon($im, [250 + $dx, 440, 360 + $dx, 330, 470 + $dx, 330, 530 + $dx, 440, 420 + $dx, 420], $rouge);
            imageline($im, 470 + $dx, 330, 500 + $dx, 260, $sombre);
            imageline($im, 480 + $dx, 260, 540 + $dx, 260, $sombre);
            imagefilledellipse($im, 380 + $dx, 320, 150, 40, $sombre);
            imagesetthickness($im, 1);
        } elseif (str_contains($type, 'véhicule')) {
            imagefilledrectangle($im, 170 + $dx, 330, 630 + $dx, 440, $rouge);
            imagefilledpolygon($im, [260 + $dx, 330, 320 + $dx, 250, 500 + $dx, 250, 560 + $dx, 330], $rouge);
            imagefilledpolygon($im, [285 + $dx, 325, 330 + $dx, 265, 405 + $dx, 265, 405 + $dx, 325], $clair);
            imagefilledpolygon($im, [420 + $dx, 325, 420 + $dx, 265, 490 + $dx, 265, 535 + $dx, 325], $clair);
            imagefilledellipse($im, 280 + $dx, 445, 100, 100, $sombre);
            imagefilledellipse($im, 520 + $dx, 445, 100, 100, $sombre);
        } elseif (str_contains($type, 'maison')) {
            imagefilledrectangle($im, 220, 250, 580, 450, imagecolorallocate($im, 200, 120, 80));
            imagefilledpolygon($im, [190, 255, 400, 120, 610, 255], $brun);
            imagefilledrectangle($im, 370, 340, 430, 450, $brun);
            imagefilledrectangle($im, 260, 300, 320, 350, $clair);
            imagefilledrectangle($im, 480, 300, 540, 350, $clair);
        } elseif (str_contains($type, 'zébu') || str_contains($type, 'bétail')) {
            for ($i = 0; $i < 2 + $variante; $i++) {
                $x = 160 + $i * 210 + ($variante === 2 ? 40 : 0);
                imagefilledellipse($im, $x, 420, 170, 90, $brun);
                imagefilledellipse($im, $x - 10, 375, 60, 40, $brun);             // bosse
                imagefilledellipse($im, $x - 95, 395, 55, 45, $brun);             // tête
                imagesetthickness($im, 5);
                imagearc($im, $x - 95, 370, 60, 40, 180, 360, $clair);            // cornes
                imageline($im, $x - 50, 455, $x - 50, 510, $brun);
                imageline($im, $x + 50, 455, $x + 50, 510, $brun);
                imagesetthickness($im, 1);
            }
        } elseif (str_contains($type, 'rizière') || str_contains($type, 'terrain')) {
            for ($i = 0; $i < 6; $i++) {
                imagefilledrectangle($im, 40 + $i * 125, 390 + ($i % 2) * 20, 150 + $i * 125, 560, imagecolorallocate($im, 70 + $i * 8, 150 - $i * 4, 60));
            }
            imagesetthickness($im, 4);
            imageline($im, 40, 380, 780, 380, $brun);
            imagesetthickness($im, 1);
            imagefilledpolygon($im, [0, 380, 200, 260, 420, 380], $vert);
            imagefilledpolygon($im, [300, 380, 560, 230, 800, 380], imagecolorallocate($im, 80, 130, 70));
        } else {   // matériel de couture et autres
            imagefilledrectangle($im, 200, 470, 600, 500, $brun);
            imagefilledrectangle($im, 260, 330, 300, 470, $sombre);
            imagefilledrectangle($im, 260, 300, 540, 350, $sombre);
            imagefilledrectangle($im, 500, 350, 530, 440, $sombre);
            imagefilledellipse($im, 560, 330, 50, 50, $clair);
        }

        // Bandeau légende
        $bande = imagecolorallocatealpha($im, 0, 0, 0, 50);
        imagefilledrectangle($im, 0, 540, $w, $h, $bande);
        $this->texte($im, 17, 20, 578, imagecolorallocate($im, 255, 255, 255),
            'Garantie : ' . $c->garantie . ' · ' . $c->nom_prenom_titulaire . ' · vue ' . $variante, true);
        $this->filigrane($im);

        return $im;
    }

    /** Filigrane diagonal « SPÉCIMEN – DONNÉES DE TEST ». */
    private function filigrane(\GdImage $im): void
    {
        $couleur = imagecolorallocatealpha($im, 229, 0, 6, 100);
        $texte = 'SPÉCIMEN – DONNÉES DE TEST';
        if ($this->policeGras) {
            [$w, $h] = [imagesx($im), imagesy($im)];
            $angle = rad2deg(atan2($h, $w));
            $boite = imagettfbbox(40, 0, $this->policeGras, $texte);
            $taille = 40 * (sqrt($w * $w + $h * $h) * .72) / ($boite[2] - $boite[0]);
            $boite = imagettfbbox($taille, 0, $this->policeGras, $texte);
            $largeur = $boite[2] - $boite[0];
            $hauteur = $boite[1] - $boite[7];
            $rad = deg2rad($angle);
            // point de départ pour que le centre du texte tombe au centre de l'image
            $x = $w / 2 - cos($rad) * $largeur / 2 - sin($rad) * $hauteur / 2;
            $y = $h / 2 + sin($rad) * $largeur / 2 - cos($rad) * $hauteur / 2 + $hauteur;
            imagettftext($im, $taille, $angle, (int) $x, (int) $y, $couleur, $this->policeGras, $texte);
        } else {
            imagestring($im, 5, 10, imagesy($im) - 20, 'SPECIMEN - DONNEES DE TEST', $couleur);
        }
    }

    private function texte(\GdImage $im, int $taille, int $x, int $y, int $couleur, string $texte, bool $gras = false): void
    {
        $police = $gras ? $this->policeGras : $this->police;
        if ($police) {
            imagettftext($im, $taille, 0, $x, $y, $couleur, $police, $texte);
        } else {
            imagestring($im, $taille >= 18 ? 5 : 3, $x, $y - 14, Str::ascii($texte), $couleur);
        }
    }

    private function jpeg(\GdImage $im, int $qualite): string
    {
        ob_start();
        imagejpeg($im, null, $qualite);
        imagedestroy($im);

        return (string) ob_get_clean();
    }

    /* =====================================================================
     |  PDF minimal (texte seul), sans dépendance
     * ===================================================================== */

    private function pdfContrat(Client $c): string
    {
        $ar = fn ($v) => number_format((float) $v, 0, ',', ' ') . ' Ar';
        $lignes = [
            [18, 'CONTRAT DE PRÊT — SPÉCIMEN (données de test)'],
            [11, 'Document généré automatiquement, sans valeur juridique.'],
            [11, ''],
            [12, 'Emprunteur : ' . $c->nom_prenom_titulaire . ' (' . $c->id_client . ')'],
            [12, 'Compte n° ' . $c->numero_compte . ' · IDP ' . $c->idp],
            [12, 'Adresse : ' . Str::before($c->adresse_titulaire, ' · ')],
            [12, ''],
            [12, 'Type de crédit : ' . $c->credit],
            [12, 'Montant accordé : ' . $ar($c->montant)],
            [12, 'Durée : ' . $c->duree . ' mois · Mensualité : ' . $ar($c->mois ?: $c->mensualite)],
            [12, 'Première échéance : ' . date('d/m/Y', strtotime($c->date_debut_echeance))],
            [12, 'Pénalité de retard : ' . $c->penalisation . ' % par jour'],
            [12, ''],
            [12, 'Caution : ' . $c->nom_prenom_caution . ' (' . ($c->lien ?: '—') . ')'],
            [12, 'Garantie : ' . ($c->garantie ?: 'aucune')],
            [12, ''],
            [12, ''],
            [12, 'Signature de l\'emprunteur                         Signature de la caution'],
        ];

        $flux = "BT\n/F1 12 Tf\n60 780 Td\n";
        $premier = true;
        foreach ($lignes as [$taille, $texte]) {
            $txt = iconv('UTF-8', 'Windows-1252//TRANSLIT', $texte);
            $txt = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], (string) $txt);
            $flux .= ($premier ? '' : '0 -' . ($taille + 12) . " Td\n") . "/F1 {$taille} Tf\n({$txt}) Tj\n";
            $premier = false;
        }
        $flux .= "ET\n";

        $objets = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
            '<< /Length ' . strlen($flux) . " >>\nstream\n{$flux}endstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        ];

        $pdf = "%PDF-1.4\n";
        $positions = [];
        foreach ($objets as $i => $obj) {
            $positions[] = strlen($pdf);
            $pdf .= ($i + 1) . " 0 obj\n{$obj}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref' . "\n0 " . (count($objets) + 1) . "\n0000000000 65535 f \n";
        foreach ($positions as $p) {
            $pdf .= sprintf("%010d 00000 n \n", $p);
        }

        return $pdf . 'trailer' . "\n<< /Size " . (count($objets) + 1) . " /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }
}
