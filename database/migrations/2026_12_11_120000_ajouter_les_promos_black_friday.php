<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Prix promo par pièce, valable jusqu'à promo_fin (heure d'Abidjan = UTC). Passé cette heure, le prix normal revient tout seul.
     * Black Friday (vendredi 11 décembre 2026, jusqu'à samedi 12 décembre 16h) : t-shirts à 10 000 F, tops à 8 000 F.
     */
    public function up(): void
    {
        Schema::table('produits', function (Blueprint $table) {
            $table->unsignedInteger('prix_promo')->nullable()->after('prix');
            $table->dateTime('promo_fin')->nullable()->after('prix_promo');
        });

        $fin = '2026-12-12 16:00:00'; // samedi 16h, heure d'Abidjan (UTC)
        if (now()->lt($fin)) {
            DB::table('produits')->whereRaw('LOWER(type) LIKE ?', ['%t-shirt%'])->where('prix', '>', 10000)
                ->update(['prix_promo' => 10000, 'promo_fin' => $fin]);
            DB::table('produits')->whereRaw('LOWER(type) LIKE ?', ['%top%'])->where('prix', '>', 8000)
                ->update(['prix_promo' => 8000, 'promo_fin' => $fin]);
        }
    }

    public function down(): void
    {
        Schema::table('produits', fn (Blueprint $table) => $table->dropColumn(['prix_promo', 'promo_fin']));
    }
};
