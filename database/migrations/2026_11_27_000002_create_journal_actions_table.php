<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Historique des actions (journal d'audit), consultable par les administrateurs uniquement.
 * Le nom de l'auteur est copié : la ligne reste lisible même si le compte est supprimé.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_nom')->nullable();
            $table->string('action', 50);
            $table->string('description', 500);
            $table->string('sujet_type', 50)->nullable();
            $table->unsignedBigInteger('sujet_id')->nullable();
            $table->json('details')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('created_at');
            $table->index('action');
            $table->index(['sujet_type', 'sujet_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_actions');
    }
};
