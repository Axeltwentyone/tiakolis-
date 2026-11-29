<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Capsules (Warning, Tracklist) : les pièces existantes font partie de la capsule Warning. */
    public function up(): void
    {
        Schema::table('produits', function (Blueprint $table) {
            $table->string('capsule', 20)->default('warning')->after('slug')->index();
        });
    }

    public function down(): void
    {
        Schema::table('produits', fn (Blueprint $table) => $table->dropColumn('capsule'));
    }
};
