<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\Recipe;
use App\Modules\Catalog\Models\RecipeItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(schema: 'RecipeItem', required: ['product_id', 'name', 'sale_unit', 'unit_price_minor', 'quantity'], properties: [
    new OA\Property(property: 'product_id', type: 'integer'),
    new OA\Property(property: 'name', type: 'string'),
    new OA\Property(property: 'sale_unit', type: 'string', enum: ['piece', 'kg', 'g', 'l']),
    new OA\Property(property: 'unit_price_minor', type: 'integer'),
    new OA\Property(property: 'quantity', type: 'integer', description: 'Unité de base : pièces, grammes ou millilitres'),
    new OA\Property(property: 'product_slug', type: 'string'),
    new OA\Property(property: 'image_url', type: 'string', nullable: true),
    new OA\Property(property: 'is_optional', type: 'boolean', description: 'Ingrédient facultatif (décoché par défaut sur la fiche)'),
])]
#[OA\Schema(schema: 'RecipeStep', required: ['title', 'text'], properties: [
    new OA\Property(property: 'title', type: 'string'),
    new OA\Property(property: 'text', type: 'string'),
    new OA\Property(property: 'minutes', type: 'integer', nullable: true),
])]
#[OA\Schema(schema: 'Recipe', required: ['id', 'name', 'slug', 'total_minor', 'items'], properties: [
    new OA\Property(property: 'id', type: 'integer'),
    new OA\Property(property: 'name', type: 'string'),
    new OA\Property(property: 'slug', type: 'string'),
    new OA\Property(property: 'icon', type: 'string', nullable: true),
    new OA\Property(property: 'image_url', type: 'string', nullable: true),
    new OA\Property(property: 'position', type: 'integer'),
    new OA\Property(property: 'is_active', type: 'boolean'),
    new OA\Property(property: 'is_popular', type: 'boolean', description: 'Recette mise en avant (populaire)'),
    new OA\Property(property: 'country_id', type: 'integer', nullable: true),
    new OA\Property(property: 'country', nullable: true, properties: [new OA\Property(property: 'slug', type: 'string'), new OA\Property(property: 'name', type: 'string'), new OA\Property(property: 'flag_url', type: 'string', nullable: true)], type: 'object'),
    new OA\Property(property: 'summary', type: 'string', nullable: true),
    new OA\Property(property: 'difficulty', type: 'string', enum: ['facile', 'moyen', 'difficile']),
    new OA\Property(property: 'duration_minutes', type: 'integer', nullable: true, description: 'Préparation et cuisson'),
    new OA\Property(property: 'servings', type: 'integer', description: 'Nombre de personnes pour lequel les quantités sont données'),
    new OA\Property(property: 'video_url', type: 'string', nullable: true),
    new OA\Property(property: 'tip', type: 'string', nullable: true, description: 'Conseil'),
    new OA\Property(property: 'steps', type: 'array', items: new OA\Items(ref: '#/components/schemas/RecipeStep')),
    new OA\Property(property: 'total_minor', type: 'integer', description: 'Prix indicatif de tous les ingrédients'),
    new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/RecipeItem')),
])]
/** @property Recipe $resource */
class RecipeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        // Le public ne voit que les produits actifs ; l'administration voit (et conserve) tous les ingrédients.
        $admin = $request->is('api/v1/catalog/*');
        // Un produit supprimé (soft delete) laisse un ingrédient orphelin : on l'ignore partout.
        $items = $this->resource->items->filter(fn (RecipeItem $i) => $i->product !== null && ($admin || $i->product->is_active))->values();

        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'slug' => $this->resource->slug,
            'icon' => $this->resource->icon,
            'image_url' => $this->resource->image_url,
            'position' => $this->resource->position,
            'is_active' => $this->resource->is_active,
            'is_popular' => $this->resource->is_popular,
            'country_id' => $this->resource->country_id,
            'country' => $this->resource->relationLoaded('country') && $this->resource->country
                ? ['slug' => $this->resource->country->slug, 'name' => $this->resource->country->name, 'flag_url' => $this->resource->country->flag_url]
                : null,
            'summary' => $this->resource->summary,
            'difficulty' => $this->resource->difficulty,
            'duration_minutes' => $this->resource->duration_minutes,
            'servings' => $this->resource->servings,
            'video_url' => $this->resource->video_url,
            'tip' => $this->resource->tip,
            'steps' => array_values($this->resource->steps ?? []),
            'total_minor' => (int) $items->sum(fn (RecipeItem $i) => $this->lineTotal($i)),
            'items' => $items->map(fn (RecipeItem $i) => [
                'product_id' => $i->product_id,
                'name' => $i->product->name,
                'sale_unit' => $i->product->sale_unit->value,
                'unit_price_minor' => $i->product->price_minor,
                'quantity' => $i->quantity,
                'product_slug' => $i->product->slug,
                'image_url' => $i->product->coverImage()?->url() ?? $i->product->image_url,
                'is_optional' => $i->is_optional,
            ])->all(),
        ];
    }

    /** Même règle d'arrondi que le panier : prix par kg/litre, quantité en g/ml. */
    private function lineTotal(RecipeItem $item): int
    {
        $price = $item->product->price_minor;

        return $item->product->sale_unit->value === 'piece'
            ? $price * $item->quantity
            : (int) round($price * $item->quantity / 1000);
    }
}
