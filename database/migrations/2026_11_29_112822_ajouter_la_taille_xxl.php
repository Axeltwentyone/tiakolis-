<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Nouvelle taille XXL sur toutes les pièces, avec un stock de 0 : les quantités se règlent dans le back office (Collection). */
    public function up(): void
    {
        foreach (DB::table('produits')->pluck('id') as $id) {
            $existe = DB::table('stocks')->where('produit_id', $id)->where('taille', 'XXL')->exists();
            if (! $existe) {
                DB::table('stocks')->insert([
                    'produit_id' => $id, 'taille' => 'XXL', 'quantite' => 0,
                    'ordre' => (int) DB::table('stocks')->where('produit_id', $id)->max('ordre') + 1,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // on ne supprime pas : des précommandes peuvent déjà porter la taille XXL
    }
};
