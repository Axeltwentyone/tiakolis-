<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Frais du paiement en ligne (Jeko prend 1,5 % sur chaque paiement réussi) :
     *  - frais_paiement : ajoutés au prix des pièces et payés par le client (le client paie total + frais_paiement)
     *  - frais_jeko     : ce que Jeko a réellement retenu, tel que renvoyé par Jeko (fees.amount)
     */
    public function up(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            $table->unsignedInteger('frais')->default(0)->after('montant');
            $table->unsignedInteger('frais_jeko')->nullable()->after('frais');
        });
        Schema::table('precommandes', function (Blueprint $table) {
            $table->unsignedInteger('frais_paiement')->default(0)->after('total');
            $table->unsignedInteger('frais_jeko')->nullable()->after('frais_paiement');
        });
    }

    public function down(): void
    {
        Schema::table('paiements', fn (Blueprint $table) => $table->dropColumn(['frais', 'frais_jeko']));
        Schema::table('precommandes', fn (Blueprint $table) => $table->dropColumn(['frais_paiement', 'frais_jeko']));
    }
};
