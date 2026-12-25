<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\assertDatabaseCount;

pest()->use(RefreshDatabase::class);

// ─── Login ───────────────────────────────────────────────────────────────────

test('user can login', function () {
    $user = User::factory()->create(['password' => bcrypt('secret123')]);

    $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'secret123',
    ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonStructure(['data' => ['user', 'token']]);
});

test('login fails with wrong password', function () {
    $user = User::factory()->create(['password' => bcrypt('secret123')]);

    $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'wrongpassword',
    ])
        ->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath('errors.password.0', 'Password is incorrect.');
});

test('login fails when email is not registered', function () {
    $this->postJson('/api/auth/login', [
        'email' => 'missing@example.com',
        'password' => 'secret123',
    ])
        ->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath('errors.email.0', 'Email address is not registered.');
});

test('login is throttled after five attempts from the same IP', function () {
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->postJson('/api/auth/login', [
            'email' => 'missing@example.com',
            'password' => 'secret123',
        ])->assertUnprocessable();
    }

    $this->postJson('/api/auth/login', [
        'email' => 'missing@example.com',
        'password' => 'secret123',
    ])
        ->assertTooManyRequests()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Too many requests. Please try again later.')
        ->assertHeader('Retry-After');
});

test('login validation rejects missing or malformed credentials', function (array $payload, string $field, string $message) {
    $this->postJson('/api/auth/login', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field => $message]);
})->with([
    'missing email' => [['password' => 'secret123'], 'email', 'Email address is required.'],
    'malformed email' => [['email' => 'not-an-email', 'password' => 'secret123'], 'email', 'Please enter a valid email address.'],
    'missing password' => [['email' => 'user@example.com'], 'password', 'Password is required.'],
]);

test('login revokes all existing tokens under the single-session policy', function () {
    $user = User::factory()->create(['password' => bcrypt('secret123')]);
    $user->createToken('old-mobile-token');
    $user->createToken('old-browser-token');

    $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'secret123',
    ])->assertOk();

    assertDatabaseCount('personal_access_tokens', 1);
    $this->assertDatabaseHas('personal_access_tokens', [
        'tokenable_id' => $user->id,
        'name' => 'api-token',
    ]);
});

// ─── Logout ──────────────────────────────────────────────────────────────────

test('authenticated user can logout', function () {
    $user = User::factory()->create();
    $token = $user->createToken('api-token')->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/auth/logout')
        ->assertOk()
        ->assertJsonPath('success', true);

    assertDatabaseCount('personal_access_tokens', 0);
});

test('logout revokes only the token used for the request', function () {
    $user = User::factory()->create();
    $firstToken = $user->createToken('first-token')->plainTextToken;
    $secondToken = $user->createToken('second-token')->plainTextToken;

    $this->withToken($secondToken)
        ->postJson('/api/auth/logout')
        ->assertOk();

    assertDatabaseCount('personal_access_tokens', 1);
    $this->assertDatabaseHas('personal_access_tokens', [
        'tokenable_id' => $user->id,
        'name' => 'first-token',
    ]);
});

test('unauthenticated user cannot logout', function () {
    $this->postJson('/api/auth/logout')
        ->assertUnauthorized();
});

// ─── Me ──────────────────────────────────────────────────────────────────────

test('authenticated user can fetch profile', function () {
    $user = User::factory()->create();
    $token = $user->createToken('api-token')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/auth/me')
        ->assertOk()
        ->assertJsonPath('data.user.email', $user->email);
});

test('unauthenticated user cannot access profile', function () {
    $this->getJson('/api/auth/me')->assertStatus(401);
});
