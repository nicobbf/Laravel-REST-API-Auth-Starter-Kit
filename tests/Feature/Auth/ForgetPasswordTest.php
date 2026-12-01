<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

use function Pest\Laravel\assertDatabaseCount;

pest()->use(RefreshDatabase::class);

// ─── Forgot Password ─────────────────────────────────────────────────────────

test('forgot password sends reset link', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->postJson('/api/auth/forgot-password', ['email' => $user->email])
        ->assertOk()
        ->assertJsonPath('success', true);

    Notification::assertSentTo($user, ResetPassword::class);
});

test('forgot password rejects malformed email', function () {
    $this->postJson('/api/auth/forgot-password', ['email' => 'not-an-email'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

test('forgot password rejects unknown email', function () {
    Notification::fake();

    $this->postJson('/api/auth/forgot-password', ['email' => 'missing@example.com'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    Notification::assertNothingSent();
});

// ─── Reset Password ──────────────────────────────────────────────────────────

test('user can reset password', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    $this->postJson('/api/auth/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ])
        ->assertOk()
        ->assertJsonPath('success', true);
});

test('reset password rejects invalid token', function () {
    $user = User::factory()->create();

    $this->postJson('/api/auth/reset-password', [
        'token' => 'invalid-token',
        'email' => $user->email,
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('token');
});

test('reset password rejects short password and mismatch', function (array $passwords, string $field) {
    $user = User::factory()->create();

    $this->postJson('/api/auth/reset-password', [
        'token' => Password::createToken($user),
        'email' => $user->email,
        ...$passwords,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'short password' => [
        [
            'password' => 'short',
            'password_confirmation' => 'short',
        ],
        'password',
    ],
    'password mismatch' => [
        [
            'password' => 'newpassword123',
            'password_confirmation' => 'differentpassword123',
        ],
        'password',
    ],
]);

test('successful password reset changes password and revokes existing tokens', function () {
    $user = User::factory()->create(['password' => bcrypt('oldpassword123')]);
    $user->createToken('old-token');
    $token = Password::createToken($user);

    $this->postJson('/api/auth/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ])
        ->assertOk()
        ->assertJsonPath('success', true);

    $user->refresh();
    expect(Hash::check('newpassword123', $user->password))->toBeTrue();
    assertDatabaseCount('personal_access_tokens', 0);
});
