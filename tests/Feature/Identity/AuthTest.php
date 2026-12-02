<?php

use App\Modules\Identity\Enums\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

it('registers a customer and returns a token', function () {
    $this->postJson('/api/v1/auth/register', [
        'name' => 'Awa Koné', 'email' => 'awa@example.com', 'password' => 'secret1234',
    ])->assertCreated()->assertJsonPath('user.role', 'customer')->assertJsonStructure(['token']);

    expect(User::where('email', 'awa@example.com')->exists())->toBeTrue();
});

it('requires an email or a phone to register', function () {
    $this->postJson('/api/v1/auth/register', ['name' => 'X', 'password' => 'secret1234'])
        ->assertUnprocessable()->assertJsonValidationErrors(['email', 'phone']);
});

it('logs in with phone or email', function () {
    $user = User::factory()->create(['phone' => '+2250700000001', 'password' => 'secret1234']);

    $this->postJson('/api/v1/auth/login', ['login' => '+2250700000001', 'password' => 'secret1234'])->assertOk();
    $this->postJson('/api/v1/auth/login', ['login' => $user->email, 'password' => 'secret1234'])->assertOk();
});

it('rejects wrong credentials', function () {
    User::factory()->create(['email' => 'a@b.test', 'password' => 'secret1234']);

    $this->postJson('/api/v1/auth/login', ['login' => 'a@b.test', 'password' => 'nope'])->assertUnprocessable();
});

it('returns the current user when authenticated only', function () {
    $this->getJson('/api/v1/auth/me')->assertUnauthorized();

    $this->actingAs(User::factory()->role(Role::Picker)->create(), 'sanctum')
        ->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.role', 'picker');
});

describe('forgotten password', function () {
    it('sends a reset link to a staff account, pointing at the back office', function () {
        Notification::fake();
        $user = User::factory()->role(Role::Picker)->create(['email' => 'picker@yama.test']);

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'picker@yama.test'])->assertOk();

        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use ($user) {
            $url = $notification->url($user);

            return str_starts_with($url, rtrim(config('app.backoffice_url'), '/').'/reset-password?token=')
                && str_contains($url, 'email=picker%40yama.test');
        });
    });

    it('sends a customer a link pointing at the storefront', function () {
        Notification::fake();
        $customer = User::factory()->create(['email' => 'client@yama.test']);

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'client@yama.test'])->assertOk();

        Notification::assertSentTo($customer, ResetPasswordNotification::class, fn ($n) => str_starts_with($n->url($customer), rtrim(config('app.store_url'), '/').'/reset-password?token='));
    });

    it('answers the same for an unknown address', function () {
        Notification::fake();
        User::factory()->create(['email' => 'client@yama.test']);

        $unknown = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'nobody@yama.test']);
        $known = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'client@yama.test']);

        expect($known->json())->toBe($unknown->json());
    });

    it('requires a valid e-mail address', function () {
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'nope'])->assertUnprocessable()->assertJsonValidationErrors('email');
    });

    it('changes the password with a valid token, once, and signs out other sessions', function () {
        $user = User::factory()->role(Role::Support)->create(['email' => 's@yama.test', 'password' => 'oldpass123']);
        $user->createToken('api');
        $token = Password::broker()->createToken($user);
        $payload = ['token' => $token, 'email' => 's@yama.test', 'password' => 'newpass456', 'password_confirmation' => 'newpass456'];

        $this->postJson('/api/v1/auth/reset-password', $payload)->assertOk();

        expect(Hash::check('newpass456', $user->fresh()->password))->toBeTrue()
            ->and($user->tokens()->count())->toBe(0);
        $this->postJson('/api/v1/auth/login', ['login' => 's@yama.test', 'password' => 'newpass456'])->assertOk();
        $this->postJson('/api/v1/auth/reset-password', $payload)->assertUnprocessable();
    });

    it('rejects a wrong token and a weak password', function () {
        $user = User::factory()->role(Role::Support)->create(['email' => 's@yama.test']);
        $token = Password::broker()->createToken($user);

        $this->postJson('/api/v1/auth/reset-password', ['token' => 'wrong', 'email' => 's@yama.test', 'password' => 'newpass456', 'password_confirmation' => 'newpass456'])
            ->assertUnprocessable();
        $this->postJson('/api/v1/auth/reset-password', ['token' => $token, 'email' => 's@yama.test', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
    });
});

describe('profile', function () {
    it('updates my own name and phone', function () {
        $user = User::factory()->role(Role::Picker)->create(['name' => 'Ancien Nom']);
        $this->actingAs($user, 'sanctum');

        $this->putJson('/api/v1/auth/me', ['name' => 'Nouveau Nom', 'phone' => '+33612345678'])
            ->assertOk()->assertJsonPath('data.name', 'Nouveau Nom')->assertJsonPath('data.phone', '+33612345678');
        $this->putJson('/api/v1/auth/me', ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors('name');

        expect($user->fresh()->role)->toBe(Role::Picker);
    });

    it('refuses a phone number already used by someone else', function () {
        User::factory()->create(['phone' => '+33600000001']);
        $this->actingAs(User::factory()->role(Role::Picker)->create(), 'sanctum');

        $this->putJson('/api/v1/auth/me', ['name' => 'X', 'phone' => '+33600000001'])->assertUnprocessable()->assertJsonValidationErrors('phone');
    });

    it('requires authentication to edit the profile', function () {
        $this->putJson('/api/v1/auth/me', ['name' => 'X'])->assertUnauthorized();
        $this->postJson('/api/v1/auth/change-password', [])->assertUnauthorized();
    });

    it('changes my password after checking the current one, keeping only this session', function () {
        $user = User::factory()->role(Role::Support)->create(['email' => 'p@yama.test', 'password' => 'oldpass123']);
        $user->createToken('other');
        $plain = $user->createToken('current')->plainTextToken;

        $headers = ['Authorization' => 'Bearer '.$plain];
        $payload = ['current_password' => 'oldpass123', 'password' => 'newpass456', 'password_confirmation' => 'newpass456'];

        $this->postJson('/api/v1/auth/change-password', [...$payload, 'current_password' => 'wrong'], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->postJson('/api/v1/auth/change-password', [...$payload, 'password' => 'short', 'password_confirmation' => 'short'], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->postJson('/api/v1/auth/change-password', $payload, $headers)->assertOk();

        expect(Hash::check('newpass456', $user->fresh()->password))->toBeTrue()
            ->and($user->tokens()->count())->toBe(1);
    });
});
