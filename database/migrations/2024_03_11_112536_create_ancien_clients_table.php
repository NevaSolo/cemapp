<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ancien_clients', function (Blueprint $table) {
            $table->id();
            $table->string('id_client');
            $table->string('numero_compte');
            $table->string('idp')->nullable();
            $table->date('date_debut_echeance');
            $table->string('nom_prenom_titulaire');
            $table->string('adresse_titulaire');
            $table->date('date_naissance')->nullable();
            $table->string('credit');
            $table->string('nom_prenom_caution');
            $table->string('adresse_caution');
            $table->string('lien')->nullable();
            $table->float('montant_demande')->nullable();
            $table->float('montant_accorde')->nullable();
            $table->float('montant')->nullable();
            $table->float('mensualite')->nullable();
            $table->date('date_fin_echeance');
            $table->integer('duree');
            $table->string('etat')->nullable();
            $table->string('garantie')->nullable();
            $table->string('detail')->nullable();
            $table->string('profession')->nullable();
            $table->string('statut')->nullable();
            $table->string('entreprise')->nullable();
            $table->string('anciennete')->nullable();
            $table->string('encours')->nullable();
            $table->string('observation')->nullable();
            $table->float('penalisation')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ancien_clients');
    }
};
