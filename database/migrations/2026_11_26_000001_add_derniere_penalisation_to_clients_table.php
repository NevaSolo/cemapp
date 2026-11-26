<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pour les bases déjà créées avec l'ancienne migration "clients" :
 * ajoute la date de la dernière pénalité appliquée (évite d'appliquer
 * deux fois la même pénalité de retard).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('clients', 'derniere_penalisation')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->date('derniere_penalisation')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('clients', 'derniere_penalisation')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->dropColumn('derniere_penalisation');
            });
        }
    }
};
