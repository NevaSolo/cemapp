<?php

namespace App\Console\Commands;

use App\Services\CreditService;
use Illuminate\Console\Command;

class AppliquerPenalites extends Command
{
    protected $signature = 'credits:penalites';

    protected $description = 'Applique les pénalités de retard du jour (sans doublon si déjà fait)';

    public function handle(CreditService $credits): int
    {
        $nb = $credits->appliquerPenalites();
        $this->info("Pénalités appliquées à {$nb} client(s).");

        return self::SUCCESS;
    }
}
