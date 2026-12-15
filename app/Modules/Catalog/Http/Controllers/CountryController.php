<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers;

use App\Modules\Catalog\Http\Resources\CountryResource;
use App\Modules\Catalog\Models\Country;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class CountryController
{
    #[OA\Get(
        path: '/api/v1/countries',
        summary: 'Pays actifs ayant au moins un produit en vente (spécialités par pays)',
        tags: ['Catalogue'],
        responses: [new OA\Response(response: 200, description: 'Pays', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Country'))]))],
    )]
    public function index(): AnonymousResourceCollection
    {
        $countries = Country::query()
            ->where('is_active', true)
            ->withCount(['products as products_count' => fn ($q) => $q->where('is_active', true)->where('price_minor', '>', 0)])
            ->orderBy('position')
            ->orderBy('name')
            ->get()
            ->filter(fn (Country $c) => $c->products_count > 0)
            ->values();

        return CountryResource::collection($countries);
    }
}
