<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Modules\Catalog\Http\Resources\CountryResource;
use App\Modules\Catalog\Models\Country;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

class CountryAdminController
{
    #[OA\Get(path: '/api/v1/catalog/countries', summary: 'Tous les pays (actifs ou non)', security: [['sanctum' => []]], tags: ['Catalogue (gestion)'],
        responses: [new OA\Response(response: 200, description: 'Pays', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Country'))]))])]
    public function index(): AnonymousResourceCollection
    {
        return CountryResource::collection(Country::query()->withCount('products')->orderBy('position')->orderBy('name')->get());
    }

    #[OA\Post(path: '/api/v1/catalog/countries', summary: 'Créer un pays', security: [['sanctum' => []]], tags: ['Catalogue (gestion)'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CountryInput')),
        responses: [new OA\Response(response: 201, description: 'Pays créé', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Country')])), new OA\Response(response: 422, description: 'Validation')])]
    public function store(Request $request): JsonResponse
    {
        return (new CountryResource(Country::create($request->validate($this->rules()))))->response()->setStatusCode(201);
    }

    #[OA\Put(path: '/api/v1/catalog/countries/{country}', summary: 'Modifier un pays', security: [['sanctum' => []]], tags: ['Catalogue (gestion)'],
        parameters: [new OA\Parameter(name: 'country', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CountryInput')),
        responses: [new OA\Response(response: 200, description: 'Pays modifié', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Country')])), new OA\Response(response: 422, description: 'Validation')])]
    public function update(Request $request, Country $country): CountryResource
    {
        $country->update($request->validate($this->rules($country)));

        return new CountryResource($country);
    }

    #[OA\Delete(path: '/api/v1/catalog/countries/{country}', summary: 'Supprimer un pays (les produits restent, sans pays)', security: [['sanctum' => []]], tags: ['Catalogue (gestion)'],
        parameters: [new OA\Parameter(name: 'country', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 204, description: 'Supprimé')])]
    public function destroy(Country $country): JsonResponse
    {
        $country->delete();

        return response()->json(null, 204);
    }

    /** @return array<string, mixed> */
    private function rules(?Country $country = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('countries', 'slug')->ignore($country?->id)],
            'flag_url' => ['nullable', 'string', 'max:500', 'regex:#^(/|https?://)#'],
            'eyebrow' => ['nullable', 'string', 'max:80'],
            'title' => ['nullable', 'string', 'max:160'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'position' => ['integer', 'min:0'],
            'is_active' => ['boolean'],
        ];
    }
}
