<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\Country;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(schema: 'Country', required: ['id', 'slug', 'name'], properties: [
    new OA\Property(property: 'id', type: 'integer'),
    new OA\Property(property: 'slug', type: 'string'),
    new OA\Property(property: 'name', type: 'string'),
    new OA\Property(property: 'flag_url', type: 'string', nullable: true),
    new OA\Property(property: 'eyebrow', type: 'string', nullable: true, description: 'Accroche courte (ex. Akwaba !)'),
    new OA\Property(property: 'title', type: 'string', nullable: true),
    new OA\Property(property: 'subtitle', type: 'string', nullable: true),
    new OA\Property(property: 'position', type: 'integer'),
    new OA\Property(property: 'is_active', type: 'boolean'),
    new OA\Property(property: 'products_count', type: 'integer', description: 'Produits en vente de ce pays'),
])]
#[OA\Schema(schema: 'CountryInput', required: ['slug', 'name'], properties: [
    new OA\Property(property: 'slug', type: 'string'),
    new OA\Property(property: 'name', type: 'string'),
    new OA\Property(property: 'flag_url', type: 'string', nullable: true),
    new OA\Property(property: 'eyebrow', type: 'string', nullable: true),
    new OA\Property(property: 'title', type: 'string', nullable: true),
    new OA\Property(property: 'subtitle', type: 'string', nullable: true),
    new OA\Property(property: 'position', type: 'integer'),
    new OA\Property(property: 'is_active', type: 'boolean'),
])]
/** @property Country $resource */
class CountryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'slug' => $this->resource->slug,
            'name' => $this->resource->name,
            'flag_url' => $this->resource->flag_url,
            'eyebrow' => $this->resource->eyebrow,
            'title' => $this->resource->title,
            'subtitle' => $this->resource->subtitle,
            'position' => $this->resource->position,
            'is_active' => $this->resource->is_active,
            'products_count' => $this->when(isset($this->resource->products_count), fn () => (int) $this->resource->products_count),
        ];
    }
}
