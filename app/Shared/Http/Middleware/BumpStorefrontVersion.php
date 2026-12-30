<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Signale à la vitrine qu'une modification du backoffice vient d'aboutir : elle se rafraîchit alors d'elle-même. */
class BumpStorefrontVersion
{
    public const KEY = 'storefront.version';

    /** Écritures qui changent ce que la vitrine affiche (commandes et comptes clients n'en font pas partie). */
    private const PATHS = [
        'api/v1/catalog/*', 'api/v1/products', 'api/v1/promotions', 'api/v1/promotions/*',
        'api/v1/inventory/*', 'api/v1/delivery/zones', 'api/v1/delivery/slots',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethodSafe() && $response->isSuccessful()
            && $request->is(...self::PATHS) && ! $request->is('api/v1/promotions/validate')) {
            Cache::forever(self::KEY, (string) Str::uuid());
        }

        return $response;
    }
}
