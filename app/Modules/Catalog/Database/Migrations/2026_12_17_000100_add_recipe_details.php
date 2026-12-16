<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recipes', function (Blueprint $table) {
            // Fiche recette : pays de la spécialité, résumé, durée, difficulté, portions, vidéo, conseil et étapes.
            $table->foreignId('country_id')->nullable()->after('slug')->constrained('countries')->nullOnDelete();
            $table->text('summary')->nullable();
            $table->string('difficulty', 16)->default('facile');
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->unsignedTinyInteger('servings')->default(4);
            $table->string('video_url', 500)->nullable();
            $table->text('tip')->nullable();
            // [{ "title": "...", "text": "...", "minutes": 20 }, ...]
            $table->json('steps')->nullable();
            $table->boolean('is_popular')->default(false);
        });

        Schema::table('recipe_items', function (Blueprint $table) {
            $table->boolean('is_optional')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('recipe_items', function (Blueprint $table) {
            $table->dropColumn('is_optional');
        });

        Schema::table('recipes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('country_id');
            $table->dropColumn(['summary', 'difficulty', 'duration_minutes', 'servings', 'video_url', 'tip', 'steps', 'is_popular']);
        });
    }
};
