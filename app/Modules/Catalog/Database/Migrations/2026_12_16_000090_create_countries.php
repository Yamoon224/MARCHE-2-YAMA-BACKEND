<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('flag_url', 500)->nullable();
            // Bandeau de la section « spécialités par pays » de l'accueil.
            $table->string('eyebrow', 80)->nullable();
            $table->string('title', 160)->nullable();
            $table->string('subtitle', 255)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            // Pays d'origine ou de spécialité du produit (facultatif) ; supprimer le pays ne supprime pas le produit.
            $table->foreignId('country_id')->nullable()->after('category_id')->constrained('countries')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('country_id');
        });
        Schema::dropIfExists('countries');
    }
};
