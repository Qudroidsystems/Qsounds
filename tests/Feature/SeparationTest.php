<?php

use App\Jobs\SeparateStems;
use App\Models\Separation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('uploading a song queues a separation', function () {
    Queue::fake();
    Storage::fake('local');
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->post('/api/v1/separations', ['file' => UploadedFile::fake()->create('Midnight Drive.mp3', 500, 'audio/mpeg'), 'stems' => '4'], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.status', 'processing')
        ->assertJsonPath('data.title', 'Midnight Drive');

    Queue::assertPushed(SeparateStems::class);
    expect(Separation::first()->source_path)->toContain('source.mp3');
});

test('a separation is private to its owner', function () {
    Queue::fake();
    Storage::fake('local');
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $sep = Separation::create(['user_id' => $owner->id, 'title' => 'Song', 'source_path' => 'x', 'status' => Separation::DONE, 'stems' => []]);

    $this->actingAs($other, 'sanctum')->getJson("/api/v1/separations/{$sep->id}")->assertNotFound();
    $this->actingAs($owner, 'sanctum')->getJson("/api/v1/separations/{$sep->id}")->assertOk()->assertJsonPath('data.status', 'done');
});

test('only audio files are accepted', function () {
    $user = User::factory()->create();
    $this->actingAs($user, 'sanctum')
        ->post('/api/v1/separations', ['file' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonPath('code', 'validation_failed');
});

test('a finished separation includes its chords (Chord ID)', function () {
    $user = User::factory()->create();
    $sep = Separation::create([
        'user_id' => $user->id, 'title' => 'Song', 'source_path' => 'x', 'status' => Separation::DONE, 'stems' => [],
        'chords' => [[0.0, 2.0, 'C'], [2.0, 4.0, 'Am']],
    ]);

    $this->actingAs($user, 'sanctum')->getJson("/api/v1/separations/{$sep->id}")
        ->assertOk()
        ->assertJsonPath('data.chords.1.2', 'Am')
        ->assertJsonCount(2, 'data.chords');
});
