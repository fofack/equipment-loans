<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Exécute la migration.
     */
    public function up(): void
    {
        // Un membre invité n'a pas encore de mot de passe
        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
        });

        // Les adresses courriel sont désormais enregistrées en minuscules
        DB::table('users')->update(['email' => DB::raw('lower(email)')]);
    }

    /**
     * Annule la migration.
     */
    public function down(): void
    {
        // Chaîne vide : aucune connexion possible avec ce mot de passe
        DB::table('users')->whereNull('password')->update(['password' => '']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable(false)->change();
        });
    }
};
