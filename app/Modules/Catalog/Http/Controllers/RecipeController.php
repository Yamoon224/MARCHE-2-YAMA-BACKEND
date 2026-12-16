<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers;

use App\Modules\Catalog\Http\Resources\RecipeResource;
use App\Modules\Catalog\Models\Recipe;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class RecipeController
{
    #[OA\Get(
        path: '/api/v1/recipes',
        summary: 'Recettes actives avec leurs ingrédients',
        tags: ['Catalogue'],
        responses: [new OA\Response(response: 200, description: 'Recettes', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Recipe'))]))],
    )]
    public function index(Request $request): AnonymousResourceCollection
    {
        return RecipeResource::collection(
            Recipe::query()
                ->where('is_active', true)
                ->when($request->string('country')->toString(), fn ($q, $slug) => $q->whereHas('country', fn ($c) => $c->where('slug', $slug)))
                ->when($request->boolean('popular'), fn ($q) => $q->where('is_popular', true))
                ->with(['items.product.images', 'country'])
                ->orderBy('position')
                ->get(),
        );
    }

    #[OA\Get(
        path: '/api/v1/recipes/{slug}',
        summary: 'Fiche d\'une recette active (ingrédients, étapes, conseil, vidéo)',
        tags: ['Catalogue'],
        parameters: [new OA\Parameter(name: 'slug', in: 'path', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: 'Recette', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Recipe')])),
            new OA\Response(response: 404, description: 'Recette introuvable'),
        ],
    )]
    public function show(string $slug): RecipeResource
    {
        return new RecipeResource(
            Recipe::query()->where('is_active', true)->where('slug', $slug)->with(['items.product.images', 'country'])->firstOrFail(),
        );
    }
}
