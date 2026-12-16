<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recipe extends Model
{
    public const DIFFICULTIES = ['facile', 'moyen', 'difficile'];

    protected $fillable = [
        'name', 'slug', 'country_id', 'icon', 'image_url', 'summary', 'difficulty', 'duration_minutes', 'servings', 'video_url', 'tip', 'steps',
        'position', 'is_active', 'is_popular',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_popular' => 'boolean',
            'steps' => 'array',
            'duration_minutes' => 'integer',
            'servings' => 'integer',
        ];
    }

    /** @return BelongsTo<Country, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /** @return HasMany<RecipeItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(RecipeItem::class);
    }
}
