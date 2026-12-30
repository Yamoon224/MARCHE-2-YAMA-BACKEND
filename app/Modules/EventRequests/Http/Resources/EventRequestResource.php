<?php

declare(strict_types=1);

namespace App\Modules\EventRequests\Http\Resources;

use App\Modules\EventRequests\Models\EventRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(schema: 'EventRequest', required: ['id', 'name', 'phone', 'event_type', 'event_date', 'guests', 'status', 'created_at'], properties: [
    new OA\Property(property: 'id', type: 'integer'),
    new OA\Property(property: 'name', type: 'string'),
    new OA\Property(property: 'phone', type: 'string'),
    new OA\Property(property: 'event_type', type: 'string', enum: EventRequest::TYPES),
    new OA\Property(property: 'event_date', type: 'string', format: 'date'),
    new OA\Property(property: 'guests', type: 'integer'),
    new OA\Property(property: 'budget_eur', type: 'integer', nullable: true),
    new OA\Property(property: 'details', type: 'string', nullable: true),
    new OA\Property(property: 'status', type: 'string', enum: EventRequest::STATUSES),
    new OA\Property(property: 'created_at', type: 'string'),
])]
/** @property EventRequest $resource */
class EventRequestResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $r = $this->resource;

        return [
            'id' => $r->id,
            'name' => $r->name,
            'phone' => $r->phone,
            'event_type' => $r->event_type,
            'event_date' => $r->event_date->toDateString(),
            'guests' => $r->guests,
            'budget_eur' => $r->budget_eur,
            'details' => $r->details,
            'status' => $r->status,
            'created_at' => $r->created_at->toIso8601String(),
        ];
    }
}
