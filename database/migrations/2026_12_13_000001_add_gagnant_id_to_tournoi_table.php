<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tournoi') && ! Schema::hasColumn('tournoi', 'gagnant_id')) {
            Schema::table('tournoi', function (Blueprint $table): void {
                $table->integer('gagnant_id')->nullable()->after('statut_id');
                $table->foreign('gagnant_id', 'fk_tournoi_gagnant')
                    ->references('id')
                    ->on('utilisateur')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tournoi') && Schema::hasColumn('tournoi', 'gagnant_id')) {
            Schema::table('tournoi', function (Blueprint $table): void {
                $table->dropForeign('fk_tournoi_gagnant');
                $table->dropColumn('gagnant_id');
            });
        }
    }
};
