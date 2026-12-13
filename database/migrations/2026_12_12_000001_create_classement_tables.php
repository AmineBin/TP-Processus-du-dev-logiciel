<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Classements : rang et points obtenus dans chaque tournoi, et total général par joueur.
 * Le total général est recalculé à partir de classement_tournoi, jamais incrémenté.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classement_general', function (Blueprint $table): void {
            $table->integer('utilisateur_id')->primary();
            $table->integer('score')->default(0);
            $table->foreign('utilisateur_id', 'fk_classement_general_utilisateur')
                ->references('id')->on('utilisateur')->cascadeOnDelete();
        });

        Schema::create('classement_tournoi', function (Blueprint $table): void {
            $table->integer('tournoi_id');
            $table->integer('utilisateur_id');
            $table->unsignedInteger('rang');
            $table->integer('score')->default(0);
            $table->primary(['tournoi_id', 'utilisateur_id']);
            $table->unique(['tournoi_id', 'rang'], 'uq_classement_tournoi_rang');
            $table->foreign('tournoi_id', 'fk_classement_tournoi_tournoi')
                ->references('id')->on('tournoi')->cascadeOnDelete();
            $table->foreign('utilisateur_id', 'fk_classement_tournoi_utilisateur')
                ->references('id')->on('utilisateur')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classement_tournoi');
        Schema::dropIfExists('classement_general');
    }
};
