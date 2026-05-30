<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rendez_vous', function (Blueprint $table) {
            // Score d'urgence de 1 (routine) à 5 (urgence vitale), calculé par l'IA
            $table->integer('urgence_score')->nullable()->after('statut');
            // Libellé de la catégorie retournée par l'IA
            $table->string('categorie_ia')->nullable()->after('urgence_score');
        });
    }

    public function down(): void
    {
        Schema::table('rendez_vous', function (Blueprint $table) {
            $table->dropColumn(['urgence_score', 'categorie_ia']);
        });
    }
};
