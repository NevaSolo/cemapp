<?php

use App\Support\Telephone;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Recouvrement :
 *  - vrais champs téléphone (client et caution), remplis automatiquement à partir
 *    des numéros déjà tapés dans « Adresse et contact » ;
 *  - table des relances (appels, visites, promesses de paiement...) notées par les agents.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('telephone', 50)->nullable()->after('adresse_titulaire');
            $table->string('telephone_caution', 50)->nullable()->after('adresse_caution');
        });

        DB::table('clients')->select('id', 'adresse_titulaire', 'adresse_caution')->orderBy('id')
            ->chunk(500, function ($clients) {
                foreach ($clients as $c) {
                    $maj = array_filter([
                        'telephone' => Telephone::extraire($c->adresse_titulaire),
                        'telephone_caution' => Telephone::extraire($c->adresse_caution),
                    ]);
                    if ($maj) {
                        DB::table('clients')->where('id', $c->id)->update($maj);
                    }
                }
            });

        Schema::create('relances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_nom')->nullable();
            $table->string('type', 20);                       // appel, injoignable, sms, visite, promesse, note
            $table->text('commentaire')->nullable();
            $table->date('promesse_date')->nullable();
            $table->decimal('promesse_montant', 15, 2)->nullable();
            $table->string('statut_promesse', 20)->nullable(); // en_attente, tenue
            $table->timestamps();

            $table->index(['client_id', 'created_at']);
            $table->index(['type', 'statut_promesse', 'promesse_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relances');
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn(['telephone', 'telephone_caution']);
        });
    }
};
