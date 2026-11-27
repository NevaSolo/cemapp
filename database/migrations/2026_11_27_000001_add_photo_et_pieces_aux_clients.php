<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Photo d'identité du client (facultative) et pièces jointes multiples
 * (photos des documents, de la garantie...). Les fichiers sont stockés
 * hors du dossier public : storage/app/clients/{id}/...
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('photo')->nullable()->after('nom_prenom_titulaire');
        });

        Schema::create('client_pieces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('chemin');
            $table->string('nom_original');
            $table->string('mime', 100)->nullable();
            $table->unsignedBigInteger('taille')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_pieces');

        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('photo');
        });
    }
};
