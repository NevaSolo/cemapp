<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Produits de crédit de la CEM et intérêts.
 *
 * Méthode CEM : intérêts fixes, calculés sur le capital de départ
 *   intérêts = capital × taux annuel × durée (mois) / 12
 *   mensualité = (capital + intérêts) / durée
 * Le taux est copié sur chaque crédit au moment de l'octroi : un changement de taux
 * ne modifie pas les crédits déjà accordés.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produits_credit', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 60)->unique();
            $table->string('slug', 60)->unique();
            $table->decimal('taux_annuel', 5, 2);
            $table->boolean('garantie')->default(false);
            $table->string('description')->nullable();
            $table->boolean('actif')->default(true);
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->timestamps();
        });

        $maintenant = now();
        $produits = [
            ['nom' => 'Safidy', 'slug' => 'safidy', 'taux_annuel' => 22.20, 'garantie' => false, 'description' => 'Pour les clients salariés (secteur privé ou fonctionnaires).', 'ordre' => 1],
            ['nom' => 'Avotra Ainga', 'slug' => 'avotra-ainga', 'taux_annuel' => 26.40, 'garantie' => true, 'description' => 'Pour les entrepreneurs, avec garantie.', 'ordre' => 2],
            ['nom' => 'Mihary', 'slug' => 'mihary', 'taux_annuel' => 24.00, 'garantie' => false, 'description' => null, 'ordre' => 3],
            ['nom' => 'Roso', 'slug' => 'roso', 'taux_annuel' => 21.60, 'garantie' => false, 'description' => null, 'ordre' => 4],
            ['nom' => 'Amboara', 'slug' => 'amboara', 'taux_annuel' => 20.40, 'garantie' => false, 'description' => null, 'ordre' => 5],
        ];
        DB::table('produits_credit')->insert(array_map(
            fn ($p) => $p + ['actif' => true, 'created_at' => $maintenant, 'updated_at' => $maintenant],
            $produits
        ));

        foreach (['clients', 'ancien_clients', 'fin_termes'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->decimal('taux_interet', 5, 2)->nullable()->after('montant');
                $t->decimal('interets', 15, 2)->nullable()->after('taux_interet');
            });
            // « Avotra » est devenu « Avotra Ainga »
            DB::table($table)->whereRaw('LOWER(TRIM(credit)) = ?', ['avotra'])->update(['credit' => 'Avotra Ainga']);
        }
    }

    public function down(): void
    {
        foreach (['clients', 'ancien_clients', 'fin_termes'] as $table) {
            DB::table($table)->where('credit', 'Avotra Ainga')->update(['credit' => 'Avotra']);
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['taux_interet', 'interets']));
        }
        Schema::dropIfExists('produits_credit');
    }
};
