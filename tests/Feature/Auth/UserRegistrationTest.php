<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

use function Pest\Laravel\assertDatabaseHas;

pest()->use(RefreshDatabase::class);

test('user can register', function () {
    $this->postJson('/api/auth/register', [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])
        ->assertStatus(201)
        ->assertJsonStructure([
            'success',
            'message',
            'data' => ['user' => ['id', 'name', 'email', 'email_verified'], 'token'],
        ])
        ->assertJsonPath('success', true);

    assertDatabaseHas('users', ['email' => 'jane@example.com']);
});

test('register fails with duplicate email', function () {
    User::factory()->create(['email' => 'jane@example.com']);

    $this->postJson('/api/auth/register', [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])
        ->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath('errors.email.0', 'This email address is already registered.');
});

test('registration validation rejects invalid payloads', function (array $overrides, string $field, string $message) {
    $payload = array_merge([
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ], $overrides);

    $this->postJson('/api/auth/register', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field => $message]);
})->with([
    'missing name' => [['name' => ''], 'name', 'Name is required.'],
    'malformed email' => [['email' => 'not-an-email'], 'email', 'Please enter a valid email address.'],
    'short password' => [
        [
            'password' => 'short',
            'password_confirmation' => 'short',
        ],
        'password',
        'Password must be at least 8 characters.',
    ],
    'password mismatch' => [
        [
            'password' => 'password123',
            'password_confirmation' => 'different123',
        ],
        'password',
        'Password confirmation does not match.',
    ],
]);

test('registered user emits the Laravel registered event', function () {
    Event::fake([Registered::class]);

    $this->postJson('/api/auth/register', [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertCreated();

    Event::assertDispatched(Registered::class, function (Registered $event) {
        return $event->user instanceof User
            && $event->user->getAttribute('email') === 'jane@example.com';
    });
});
