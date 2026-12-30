<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers;

use App\Shared\Http\Middleware\BumpStorefrontVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use OpenApi\Attributes as OA;

class StorefrontVersionController
{
    #[OA\Get(
        path: '/api/v1/storefront-version',
        summary: "Version du contenu de la vitrine : elle change à chaque modification du backoffice",
        tags: ['Catalogue'],
        responses: [new OA\Response(response: 200, description: 'Version', content: new OA\JsonContent(required: ['version'], properties: [
            new OA\Property(property: 'version', type: 'string'),
        ]))],
    )]
    public function __invoke(): JsonResponse
    {
        return response()->json(['version' => (string) Cache::get(BumpStorefrontVersion::KEY, '0')]);
    }
}
