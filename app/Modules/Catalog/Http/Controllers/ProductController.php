<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers;

use App\Modules\Catalog\Http\Requests\StoreProductRequest;
use App\Modules\Catalog\Http\Resources\ProductResource;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Services\ProductImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class ProductController
{
    #[OA\Get(
        path: '/api/v1/products',
        summary: 'Liste publique des produits actifs',
        tags: ['Catalogue'],
        parameters: [
            new OA\Parameter(name: 'category_id', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'category', in: 'query', description: 'Slug du rayon', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'featured', in: 'query', description: 'Produits mis en avant uniquement', schema: new OA\Schema(type: 'boolean')),
            new OA\Parameter(name: 'promo', in: 'query', description: 'Produits en promotion uniquement', schema: new OA\Schema(type: 'boolean')),
            new OA\Parameter(name: 'page', in: 'query', description: 'Numéro de page (à partir de 1)', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', description: '1 à 50 (20 par défaut)', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'country', in: 'query', description: 'Slug du pays (spécialités par pays)', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'q', in: 'query', description: 'Recherche par nom', schema: new OA\Schema(type: 'string')),
        ],
        responses: [new OA\Response(response: 200, description: 'Produits paginés', content: new OA\JsonContent(ref: '#/components/schemas/ProductPage'))],
    )]
    public function index(Request $request): AnonymousResourceCollection
    {
        $products = Product::query()
            ->with('images')
            ->where('is_active', true)
            // Un produit sans prix n'est pas vendable : il reste invisible tant qu'aucun prix n'est saisi.
            ->where('price_minor', '>', 0)
            ->when($request->integer('category_id'), fn ($q, $id) => $q->whereIn('category_id', Category::query()->where('id', $id)->orWhere('parent_id', $id)->pluck('id')))
            ->when($request->string('q')->toString(), fn ($q, $term) => $q->where('name', 'like', '%'.$term.'%'))
            ->when($request->string('category')->toString(), fn ($q, $slug) => $q->whereHas('category', fn ($c) => $c->where('slug', $slug)->orWhereHas('parent', fn ($p) => $p->where('slug', $slug))))
            ->when($request->string('country')->toString(), fn ($q, $slug) => $q->whereHas('country', fn ($c) => $c->where('slug', $slug)->where('is_active', true)))
            ->when($request->boolean('featured'), fn ($q) => $q->where('is_featured', true))
            ->when($request->boolean('promo'), fn ($q) => $q->whereNotNull('compare_at_price_minor')->whereColumn('compare_at_price_minor', '>', 'price_minor'))
            ->orderBy('name')
            ->paginate(min(max($request->integer('per_page', 20), 1), 50));

        return ProductResource::collection($products);
    }

    #[OA\Get(
        path: '/api/v1/products/{slug}',
        summary: 'Fiche produit',
        tags: ['Catalogue'],
        parameters: [new OA\Parameter(name: 'slug', in: 'path', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [new OA\Response(response: 200, description: 'Produit', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Product')])), new OA\Response(response: 404, description: 'Introuvable')],
    )]
    public function show(string $slug): ProductResource
    {
        return new ProductResource(Product::with(['images', 'variants'])->where('slug', $slug)->where('is_active', true)->where('price_minor', '>', 0)->firstOrFail());
    }

    #[OA\Get(
        path: '/api/v1/products/{slug}/related',
        summary: 'Produits associés (même rayon), pour « Souvent achetés ensemble »',
        tags: ['Catalogue'],
        parameters: [new OA\Parameter(name: 'slug', in: 'path', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [new OA\Response(response: 200, description: 'Quelques produits associés', content: new OA\JsonContent(ref: '#/components/schemas/ProductPage')), new OA\Response(response: 404, description: 'Introuvable')],
    )]
    public function related(string $slug): AnonymousResourceCollection
    {
        $product = Product::where('slug', $slug)->where('is_active', true)->where('price_minor', '>', 0)->firstOrFail();

        $related = Product::query()
            ->with('images')
            ->where('is_active', true)
            ->where('price_minor', '>', 0)
            ->whereKeyNot($product->id)
            // Les autres formats du même article ne sont pas des produits associés : ils se choisissent sur la fiche.
            ->when($product->variant_group, fn ($q, $group) => $q->where(fn ($w) => $w->whereNull('variant_group')->orWhere('variant_group', '!=', $group)))
            ->where('category_id', $product->category_id)
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->limit(4)
            ->get();

        return ProductResource::collection($related);
    }

    #[OA\Post(
        path: '/api/v1/products',
        summary: 'Créer un produit',
        security: [['sanctum' => []]],
        tags: ['Catalogue'],
        responses: [
            new OA\Response(response: 201, description: 'Produit créé', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Product')])),
            new OA\Response(response: 403, description: 'Interdit'),
            new OA\Response(response: 422, description: 'Validation'),
        ],
    )]
    public function store(StoreProductRequest $request, ProductImageService $products): JsonResponse
    {
        return (new ProductResource($products->create($request->validated())->load('images')))->response()->setStatusCode(201);
    }
}
