<?php

use App\Modules\EventRequests\Models\EventRequest;
use App\Modules\Identity\Enums\Role;
use App\Modules\Identity\Models\User;

function eventPayload(array $overrides = []): array
{
    return [...[
        'name' => 'Awa Diop', 'phone' => '06 12 34 56 78', 'event_type' => 'bapteme',
        'event_date' => now()->addWeek()->toDateString(), 'guests' => 40,
    ], ...$overrides];
}

it('lets a visitor ask to be called back, without echoing the data', function () {
    $this->postJson('/api/v1/event-requests', eventPayload(['budget_eur' => 300]))
        ->assertCreated()->assertJsonMissingPath('data');

    expect(EventRequest::sole())->status->toBe('new')->budget_eur->toBe(300);
});

it('rejects invalid or automated submissions', function (array $overrides, string $field) {
    $this->postJson('/api/v1/event-requests', eventPayload($overrides))->assertStatus(422)->assertJsonValidationErrors($field);
    expect(EventRequest::count())->toBe(0);
})->with([
    'téléphone' => [['phone' => 'abc'], 'phone'],
    'date passée' => [['event_date' => '2020-01-01'], 'event_date'],
    'type inconnu' => [['event_type' => 'x'], 'event_type'],
    'champ piège' => [['website' => 'http://spam'], 'website'],
]);

it('keeps the list and the status for authorised staff', function () {
    $this->postJson('/api/v1/event-requests', eventPayload())->assertCreated();
    $id = EventRequest::sole()->id;

    $this->getJson('/api/v1/event-requests')->assertUnauthorized();
    $this->actingAs(User::factory()->create(['role' => Role::Customer]))->getJson('/api/v1/event-requests')->assertForbidden();

    $this->actingAs(User::factory()->create(['role' => Role::Support]));
    $this->getJson('/api/v1/event-requests')->assertOk()->assertJsonPath('data.0.name', 'Awa Diop');
    $this->patchJson("/api/v1/event-requests/{$id}", ['status' => 'called'])->assertOk()->assertJsonPath('data.status', 'called');
});
