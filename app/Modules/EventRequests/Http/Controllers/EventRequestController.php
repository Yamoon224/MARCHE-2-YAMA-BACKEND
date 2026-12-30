<?php

declare(strict_types=1);

namespace App\Modules\EventRequests\Http\Controllers;

use App\Modules\EventRequests\Http\Requests\StoreEventRequest;
use App\Modules\EventRequests\Http\Resources\EventRequestResource;
use App\Modules\EventRequests\Models\EventRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

class EventRequestController
{
    #[OA\Post(
        path: '/api/v1/event-requests',
        summary: "Demander à être rappelé pour le menu d'un événement",
        tags: ["Demandes d'événement"],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['name', 'phone', 'event_type', 'event_date', 'guests'],
            properties: [
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'phone', type: 'string'),
                new OA\Property(property: 'event_type', type: 'string', enum: EventRequest::TYPES),
                new OA\Property(property: 'event_date', type: 'string', format: 'date'),
                new OA\Property(property: 'guests', type: 'integer'),
                new OA\Property(property: 'budget_eur', type: 'integer', nullable: true),
                new OA\Property(property: 'details', type: 'string', nullable: true),
                new OA\Property(property: 'website', type: 'string', nullable: true, description: 'Champ piège, à laisser vide'),
            ],
        )),
        responses: [
            new OA\Response(response: 201, description: 'Demande enregistrée'),
            new OA\Response(response: 422, description: 'Saisie invalide'),
            new OA\Response(response: 429, description: 'Trop de demandes'),
        ],
    )]
    public function store(StoreEventRequest $request): JsonResponse
    {
        EventRequest::create($request->validated());

        // Point d'entrée public : on ne renvoie aucune donnée enregistrée.
        return response()->json(['message' => 'Demande enregistrée.'], 201);
    }

    #[OA\Get(
        path: '/api/v1/event-requests',
        summary: "Demandes d'événement (personnel)",
        security: [['sanctum' => []]],
        tags: ["Demandes d'événement"],
        parameters: [new OA\Parameter(name: 'status', in: 'query', schema: new OA\Schema(type: 'string', enum: EventRequest::STATUSES))],
        responses: [new OA\Response(response: 200, description: 'Demandes', content: new OA\JsonContent(required: ['data'], properties: [
            new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/EventRequest')),
        ]))],
    )]
    public function index(Request $request): AnonymousResourceCollection
    {
        $status = $request->string('status')->toString();

        return EventRequestResource::collection(
            EventRequest::query()
                ->when($status !== '', fn ($q) => $q->where('status', $status))
                ->orderByRaw("status = 'new' DESC")->orderByDesc('id')
                ->limit(200)->get(),
        );
    }

    #[OA\Patch(
        path: '/api/v1/event-requests/{eventRequest}',
        summary: "Changer le statut d'une demande",
        security: [['sanctum' => []]],
        tags: ["Demandes d'événement"],
        parameters: [new OA\Parameter(name: 'eventRequest', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['status'], properties: [
            new OA\Property(property: 'status', type: 'string', enum: EventRequest::STATUSES),
        ])),
        responses: [new OA\Response(response: 200, description: 'Demande mise à jour', content: new OA\JsonContent(required: ['data'], properties: [
            new OA\Property(property: 'data', ref: '#/components/schemas/EventRequest'),
        ]))],
    )]
    public function update(Request $request, EventRequest $eventRequest): EventRequestResource
    {
        $eventRequest->update($request->validate(['status' => ['required', Rule::in(EventRequest::STATUSES)]]));

        return new EventRequestResource($eventRequest);
    }
}
