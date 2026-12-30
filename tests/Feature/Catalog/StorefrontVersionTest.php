<?php

use App\Modules\Identity\Enums\Role;
use App\Modules\Identity\Models\User;

function storefrontVersion(): string
{
    return test()->getJson('/api/v1/storefront-version')->assertOk()->json('version');
}

it('changes the storefront version only after a successful backoffice write', function () {
    $initial = storefrontVersion();

    $this->postJson('/api/v1/catalog/categories', ['name' => 'Refus'])->assertUnauthorized();
    expect(storefrontVersion())->toBe($initial);

    $this->actingAs(User::factory()->create(['role' => Role::Admin]));
    $id = $this->postJson('/api/v1/catalog/categories', ['name' => 'Épices', 'slug' => 'epices'])->assertSuccessful()->json('data.id');
    $created = storefrontVersion();
    expect($created)->not->toBe($initial);

    $this->getJson('/api/v1/catalog/categories')->assertOk();
    expect(storefrontVersion())->toBe($created);

    $this->deleteJson("/api/v1/catalog/categories/{$id}")->assertSuccessful();
    expect(storefrontVersion())->not->toBe($created);
});
