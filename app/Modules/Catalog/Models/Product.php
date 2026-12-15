<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Database\Factories\ProductFactory;
use App\Modules\Catalog\Enums\SaleUnit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property SaleUnit $sale_unit
 */
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id', 'country_id', 'sku', 'barcode', 'name', 'slug', 'variant_group', 'variant_label', 'description', 'image_url', 'sale_unit',
        'is_weight_variable', 'price_minor', 'compare_at_price_minor', 'vat_rate_bp', 'perishable', 'track_stock', 'is_featured', 'is_active',
    ];

    /** Pays par défaut d'un nouveau produit : la Côte d'Ivoire (modifiable ensuite produit par produit). */
    public const DEFAULT_COUNTRY_SLUG = 'cote-d-ivoire';

    protected static function booted(): void
    {
        static::creating(function (Product $product): void {
            if ($product->country_id === null) {
                $product->country_id = Country::query()->where('slug', self::DEFAULT_COUNTRY_SLUG)->value('id');
            }
        });
    }

    protected static function newFactory(): ProductFactory
    {
        return ProductFactory::new();
    }

    protected function casts(): array
    {
        return [
            'sale_unit' => SaleUnit::class,
            'is_weight_variable' => 'boolean',
            'perishable' => 'boolean',
            'track_stock' => 'boolean',
            'is_featured' => 'boolean',
            'compare_at_price_minor' => 'integer',
            'is_active' => 'boolean',
            'price_minor' => 'integer',
            'vat_rate_bp' => 'integer',
        ];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<Country, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /** @return HasMany<ProductImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Formats vendables du même article (cette fiche comprise), du moins cher au plus cher.
     *
     * @return HasMany<Product, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(self::class, 'variant_group', 'variant_group')
            ->where('is_active', true)
            ->where('price_minor', '>', 0)
            ->orderBy('price_minor')
            ->orderBy('id');
    }

    /** Image de couverture : celle marquée comme telle, sinon la première. */
    public function coverImage(): ?ProductImage
    {
        $images = $this->images;

        return $images->firstWhere('is_cover', true) ?? $images->first();
    }
}
