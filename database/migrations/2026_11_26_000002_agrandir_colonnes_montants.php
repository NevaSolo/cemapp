<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * float() de Laravel 10 crée des colonnes FLOAT(8,2) sous MySQL : maximum 999 999,99.
 * Les montants en Ariary dépassent souvent le million : passage en DECIMAL(15,2).
 */
return new class extends Migration
{
    private array $colonnes = [
        'clients' => ['montant_demande', 'montant_accorde', 'montant', 'mensualite', 'mois'],
        'ancien_clients' => ['montant_demande', 'montant_accorde', 'montant', 'mensualite'],
        'fin_termes' => ['montant_demande', 'montant_accorde', 'montant', 'mensualite'],
    ];

    public function up(): void
    {
        $this->modifier('DECIMAL(15,2)');
    }

    public function down(): void
    {
        $this->modifier('DOUBLE(8,2)');
    }

    private function modifier(string $type): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return; // SQLite (tests) : pas de limite de taille
        }

        foreach ($this->colonnes as $table => $cols) {
            foreach ($cols as $col) {
                if (Schema::hasColumn($table, $col)) {
                    DB::statement("ALTER TABLE `$table` MODIFY `$col` $type NULL");
                }
            }
        }
    }
};
