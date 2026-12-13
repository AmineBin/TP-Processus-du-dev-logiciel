<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('classement_general')) {
            Schema::create('classement_general', function (Blueprint $table): void {
                $table->integer('utilisateur_id')->primary();
                $table->integer('score')->default(0);
                $table->foreign('utilisateur_id', 'fk_classement_general_utilisateur')
                    ->references('id')
                    ->on('utilisateur')
                    ->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('classement_tournoi')) {
            Schema::create('classement_tournoi', function (Blueprint $table): void {
                $table->integer('tournoi_id');
                $table->integer('utilisateur_id');
                $table->integer('score')->default(0);
                $table->primary(['tournoi_id', 'utilisateur_id']);
                $table->foreign('tournoi_id', 'fk_classement_tournoi_tournoi')
                    ->references('id')
                    ->on('tournoi')
                    ->cascadeOnDelete();
                $table->foreign('utilisateur_id', 'fk_classement_tournoi_utilisateur')
                    ->references('id')
                    ->on('utilisateur')
                    ->cascadeOnDelete();
            });
        }

        if (Schema::hasTable('inscription') && ! Schema::hasColumn('inscription', 'resultat')) {
            Schema::table('inscription', function (Blueprint $table): void {
                // Résultat enregistré par l'organisateur : victoire ou défaite.
                $table->string('resultat', 20)->nullable()->after('statut_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('inscription') && Schema::hasColumn('inscription', 'resultat')) {
            Schema::table('inscription', function (Blueprint $table): void {
                $table->dropColumn('resultat');
            });
        }

        Schema::dropIfExists('classement_tournoi');
        Schema::dropIfExists('classement_general');
    }
};
