<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Correction : un crédit remboursé par anticipation est soldé.
 * Auparavant le « montant dû » (reste + frais) restait affiché comme reste à payer,
 * alors que le crédit était clôturé et qu'aucun paiement ne pouvait plus être saisi.
 * Les frais restent visibles dans l'observation « Anticiper ».
 */
return new class extends Migration
{
    public function up(): void
    {
        $anticipes = DB::table('observations')->where('situation', 'Anticiper')->distinct()->pluck('client_id');

        DB::table('clients')
            ->whereIn('id', $anticipes)
            ->whereNotExists(fn ($q) => $q->from('dates')->whereColumn('dates.client_id', 'clients.id')->where('situation', 'rien'))
            ->where('montant_accorde', '>', 0)
            ->update(['montant_accorde' => 0, 'mensualite' => DB::raw('COALESCE(NULLIF(mois, 0), mensualite)')]);
    }

    public function down(): void
    {
        // Correction de données : pas de retour arrière.
    }
};
