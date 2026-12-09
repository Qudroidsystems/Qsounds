<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a new user can register and gets a token', function () {
    $this->postJson('/api/v1/auth/register', [
        'name' => 'Ade Drummer',
        'email' => 'ade@example.com',
        'password' => 'groove1234',
        'password_confirmation' => 'groove1234',
        'platform' => 'android',
    ])->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.user.email', 'ade@example.com')
        ->assertJsonStructure(['data' => ['token', 'token_type', 'user']]);
});

test('sign in with the wrong password is refused in the envelope', function () {
    User::factory()->create(['email' => 'ade@example.com', 'password' => 'groove1234']);

    $this->postJson('/api/v1/auth/login', ['email' => 'ade@example.com', 'password' => 'wrong-pass1'])
        ->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath('code', 'invalid_credentials');
});

test('me needs a token, and works with one', function () {
    $this->getJson('/api/v1/auth/me')->assertUnauthorized()->assertJsonPath('code', 'unauthenticated');

    $user = User::factory()->create();
    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.id', $user->id);
});

test('a disabled account is locked out', function () {
    $user = User::factory()->create(['is_disabled' => true]);
    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/jobs')->assertForbidden()->assertJsonPath('code', 'account_disabled');
});
