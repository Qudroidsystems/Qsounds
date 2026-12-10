<?php

use App\Models\Groove;
use App\Models\Pattern;
use App\Models\User;
use Database\Seeders\GrooveSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function patternChange(string $id, string $name, string $at, bool $deleted = false): array
{
    return [
        'id' => $id, 'name' => $name, 'deleted' => $deleted, 'updated_at' => $at,
        'data' => ['name' => $name, 'bpm' => 100, 'beats_per_bar' => 4, 'beat_unit' => 4, 'steps_per_beat' => 4, 'bars' => 1,
            'tracks' => ['kick' => [[0, 100], [8, 100]], 'snare' => [[4, 110]]]],
    ];
}

test('patterns sync up, and come back down on another device', function () {
    $user = User::factory()->create();
    $id = (string) Str::uuid();

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/sync/patterns', ['since' => null, 'changes' => [patternChange($id, 'Groove A', '2026-12-10T10:00:00.000Z')]])
        ->assertOk()
        ->assertJsonPath('data.accepted.0', $id)
        ->assertJsonPath('data.changes.0.id', $id);

    // A second device that has never synced gets it.
    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/sync/patterns', ['since' => null, 'changes' => []])
        ->assertOk()
        ->assertJsonPath('data.changes.0.name', 'Groove A')
        ->assertJsonPath('data.changes.0.data.tracks.kick.1', [8, 100]);
});

test('the newer edit wins', function () {
    $user = User::factory()->create();
    $id = (string) Str::uuid();
    $send = fn ($name, $at) => $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/sync/patterns', ['changes' => [patternChange($id, $name, $at)]]);

    $send('Newer', '2026-12-10T12:00:00.000Z')->assertOk();
    $send('Older', '2026-12-10T11:00:00.000Z')->assertOk();

    expect(Pattern::find($id)->name)->toBe('Newer');
});

test('someone else\'s pattern is never overwritten', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $id = (string) Str::uuid();

    $this->actingAs($owner, 'sanctum')->postJson('/api/v1/sync/patterns', ['changes' => [patternChange($id, 'Mine', '2026-12-10T10:00:00Z')]]);
    $this->actingAs($other, 'sanctum')
        ->postJson('/api/v1/sync/patterns', ['changes' => [patternChange($id, 'Stolen', '2026-12-10T11:00:00Z')]])
        ->assertJsonPath('data.rejected.0', $id);

    expect(Pattern::find($id)->name)->toBe('Mine');
});

test('the groove library lists the seeded grooves', function () {
    $this->seed(GrooveSeeder::class);
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/v1/grooves?genre=Gospel')
        ->assertOk()
        ->assertJsonPath('data.0.genre', 'Gospel');

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/v1/grooves/afrobeat-1')
        ->assertOk()
        ->assertJsonPath('data.pattern.tracks.kick.0', [0, 96]);
});

test('only admins manage grooves', function () {
    $user = User::factory()->create();
    $groove = ['name' => 'Test groove', 'genre' => 'Rock', 'bpm' => 100, 'bpm_min' => 80, 'bpm_max' => 120,
        'pattern' => ['tracks' => ['kick' => [[0, 100]]]]];

    $this->actingAs($user, 'sanctum')->postJson('/api/v1/admin/grooves', $groove)->assertForbidden();

    Role::findOrCreate(User::ROLE_ADMIN, 'web');
    $user->assignRole(User::ROLE_ADMIN);

    $this->actingAs($user->fresh(), 'sanctum')->postJson('/api/v1/admin/grooves', $groove)
        ->assertCreated()
        ->assertJsonPath('data.slug', 'test-groove');
    expect(Groove::count())->toBe(1);
});
