<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Black Friday prolongé jusqu'à samedi minuit (dimanche 13 décembre 00h, heure d'Abidjan = UTC). */
    public function up(): void
    {
        $fin = '2026-12-13 00:00:00';
        if (now()->gte($fin)) {
            return;
        }
        // pièces réglées à samedi 16h (y compris à la main dans le back office) → minuit
        DB::table('produits')->where('promo_fin', '2026-12-12 16:00:00')->update(['promo_fin' => $fin]);
        // promo pas encore posée (mise à jour faite après 16h) : t-shirts à 10 000 F, tops à 8 000 F
        DB::table('produits')->whereNull('prix_promo')->whereRaw('LOWER(type) LIKE ?', ['%t-shirt%'])->where('prix', '>', 10000)
            ->update(['prix_promo' => 10000, 'promo_fin' => $fin]);
        DB::table('produits')->whereNull('prix_promo')->whereRaw('LOWER(type) LIKE ?', ['%top%'])->where('prix', '>', 8000)
            ->update(['prix_promo' => 8000, 'promo_fin' => $fin]);
    }

    public function down(): void
    {
    }
};
