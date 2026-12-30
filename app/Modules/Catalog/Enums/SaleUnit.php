<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Enums;

/**
 * Unité de vente. Les quantités sont stockées en entiers dans l'unité de base :
 * pièces, grammes (kg) ou millilitres (litre).
 */
enum SaleUnit: string
{
    case Piece = 'piece';
    case Kilogram = 'kg';
    /** Vendu au gramme : quantités en grammes, prix enregistré au kilo, affiché au gramme. */
    case Gram = 'g';
    case Liter = 'l';
}
