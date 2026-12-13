<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Ajoute la date de confirmation de l’adresse e-mail (NULL = pas encore confirmée). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('utilisateur', function (Blueprint $table) {
            $table->dateTime('email_verified_at')->nullable()->after('email');
        });

        // Les comptes qui existent déjà sont considérés comme confirmés.
        DB::table('utilisateur')->update(['email_verified_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('utilisateur', function (Blueprint $table) {
            $table->dropColumn('email_verified_at');
        });
    }
};
