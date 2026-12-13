<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Informations pratiques envoyées au joueur quand son inscription est validée. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tournoi', function (Blueprint $table) {
            $table->string('lieu', 255)->nullable()->after('regles');
            $table->text('lots')->nullable()->after('lieu');
            $table->text('materiel')->nullable()->after('lots');
        });
    }

    public function down(): void
    {
        Schema::table('tournoi', function (Blueprint $table) {
            $table->dropColumn(['lieu', 'lots', 'materiel']);
        });
    }
};
