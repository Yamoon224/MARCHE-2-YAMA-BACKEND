<?php

declare(strict_types=1);

namespace App\Modules\EventRequests\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Demande de rappel pour composer le menu d'un événement (formulaire public de la vitrine).
 *
 * @property Carbon $event_date
 * @property Carbon $created_at
 */
class EventRequest extends Model
{
    public const TYPES = ['tabaski', 'ramadan', 'bapteme', 'mariage', 'anniversaire', 'autre'];

    public const STATUSES = ['new', 'called', 'closed'];

    protected $fillable = ['name', 'phone', 'event_type', 'event_date', 'guests', 'budget_eur', 'details', 'status'];

    protected $attributes = ['status' => 'new'];

    protected function casts(): array
    {
        return ['event_date' => 'date', 'guests' => 'integer', 'budget_eur' => 'integer'];
    }
}
