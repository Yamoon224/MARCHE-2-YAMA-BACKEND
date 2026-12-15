<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Formats d'un même article (ex. « Gros 500g pour 2 personnes », « 3 boules moyennes ») : chaque format est un
            // produit à part entière (SKU, prix, stock), les formats partageant la même clé de groupe.
            $table->string('variant_group', 120)->nullable()->after('slug')->index();
            $table->string('variant_label', 120)->nullable()->after('variant_group');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['variant_group']);
            $table->dropColumn(['variant_group', 'variant_label']);
        });
    }
};
