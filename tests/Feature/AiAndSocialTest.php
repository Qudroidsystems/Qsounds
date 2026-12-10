<?php

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('the AI groove comes back as a clean pattern', function () {
    config(['services.anthropic.key' => 'test-key']);
    Http::fake(['api.anthropic.com/*' => Http::response(['content' => [['type' => 'text', 'text' => 'Here you go: {"name":"Afro test","bpm":110,"beats_per_bar":4,"steps_per_beat":4,"bars":1,"tracks":{"kick":[[0,100],[6,90],[99,100]],"snare":[[4,120]],"laser":[[1,100]]}}']]])]);
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/ai/groove', ['prompt' => 'Afrobeat groove', 'bars' => 1])
        ->assertOk()
        ->assertJsonPath('data.pattern.name', 'Afro test')
        ->assertJsonPath('data.pattern.tracks.kick', [[0, 100], [6, 90]]) // step 99 is outside the bar
        ->assertJsonMissingPath('data.pattern.tracks.laser');              // unknown kit piece dropped
});

test('AI answers 503 when the server has no key', function () {
    config(['services.anthropic.key' => null]);
    $this->actingAs(User::factory()->create(), 'sanctum')
        ->postJson('/api/v1/ai/coach', ['report' => ['hits' => 10]])
        ->assertStatus(503)
        ->assertJsonPath('code', 'ai_unavailable');
});

test('Google sign-in creates the account, then signs it in again', function () {
    config(['services.google.client_ids' => 'web-client-id']);
    Http::fake(['oauth2.googleapis.com/*' => Http::response([
        'aud' => 'web-client-id', 'iss' => 'https://accounts.google.com', 'sub' => 'g-123',
        'email' => 'ade@example.com', 'email_verified' => 'true', 'name' => 'Ade Drummer',
    ])]);

    $this->postJson('/api/v1/auth/social', ['provider' => 'google', 'id_token' => 'x'])
        ->assertOk()
        ->assertJsonPath('data.user.email', 'ade@example.com')
        ->assertJsonPath('data.user.name', 'Ade Drummer');
    $this->postJson('/api/v1/auth/social', ['provider' => 'google', 'id_token' => 'x'])->assertOk();

    expect(User::count())->toBe(1)->and(SocialAccount::count())->toBe(1);
});

test('a Google token made for another app is refused', function () {
    config(['services.google.client_ids' => 'web-client-id']);
    Http::fake(['oauth2.googleapis.com/*' => Http::response(['aud' => 'someone-else', 'iss' => 'accounts.google.com', 'sub' => '1', 'email' => 'x@example.com', 'email_verified' => 'true'])]);

    $this->postJson('/api/v1/auth/social', ['provider' => 'google', 'id_token' => 'x'])
        ->assertStatus(422)
        ->assertJsonPath('code', 'social_invalid');
});
