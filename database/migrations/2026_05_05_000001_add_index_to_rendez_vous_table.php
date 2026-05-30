<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajoute un index composite sur (medecin_id, date, heure) pour :
     *  - accélérer les requêtes de vérification de conflit
     *  - permettre à InnoDB d'utiliser un gap lock lors du SELECT ... FOR UPDATE
     *    (protection contre les race conditions lors des insertions simultanées)
     */
    public function up(): void
    {
        Schema::table('rendez_vous', function (Blueprint $table) {
            $table->index(['medecin_id', 'date', 'heure'], 'rdv_medecin_date_heure_idx');
        });
    }

    public function down(): void
    {
        Schema::table('rendez_vous', function (Blueprint $table) {
            $table->dropIndex('rdv_medecin_date_heure_idx');
        });
    }
};
