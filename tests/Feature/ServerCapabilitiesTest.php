<?php

use App\Jobs\SeparateStems;
use App\Models\Separation;
use App\Models\User;
use App\Services\Audio\ServerAudio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('health and capabilities say whether songs can be split here', function () {
    config(['qsounds.server_separation' => 'off']);

    $this->getJson('/api/v1/health')->assertOk()->assertJsonPath('data.separation', false);
    $this->getJson('/api/v1/capabilities')->assertOk()
        ->assertJsonPath('data.audio.separation', false)
        ->assertJsonPath('data.audio.mode', 'off');
});

test('auto mode needs Demucs, ffmpeg and a running queue worker', function () {
    config(['qsounds.server_separation' => 'auto']);
    Process::fake(['*' => Process::result(exitCode: 0)]);
    $audio = app(ServerAudio::class);

    expect($audio->status())->toMatchArray(['separation' => false, 'demucs' => true, 'ffmpeg' => true, 'worker' => false])
        ->and($audio->status()['reason'])->toContain('queue worker');

    ServerAudio::workerSeen();
    expect($audio->canSeparate())->toBeTrue();
});

test('auto mode reports a missing Demucs', function () {
    config(['qsounds.server_separation' => 'auto']);
    Process::fake(['*' => Process::result(exitCode: 127)]);
    ServerAudio::workerSeen();

    expect(app(ServerAudio::class)->status())->toMatchArray(['separation' => false, 'demucs' => false])
        ->and(app(ServerAudio::class)->status()['reason'])->toContain('Demucs');
});

test('a server that cannot separate refuses the song with a clear code', function () {
    config(['qsounds.server_separation' => 'off']);
    Queue::fake();
    Storage::fake('local');

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->post('/api/v1/separations', ['file' => UploadedFile::fake()->create('Song.mp3', 100, 'audio/mpeg')], ['Accept' => 'application/json'])
        ->assertStatus(503)
        ->assertJsonPath('code', 'separation_unavailable');

    Queue::assertNothingPushed();
    expect(Separation::count())->toBe(0);
});

test('stems split on a device are kept in the cloud: create, upload, finish', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $api = $this->actingAs($user, 'sanctum');

    $id = $api->postJson('/api/v1/separations/device', ['title' => 'Midnight Drive', 'stems' => '2', 'bpm' => 96, 'key' => 'A minor', 'chords' => [[0, 2, 'Am']]])
        ->assertCreated()
        ->assertJsonPath('data.status', 'uploading')
        ->assertJsonPath('data.origin', 'device')
        ->json('data.id');

    // Multipart with peaks.
    $api->put("/api/v1/separations/{$id}/stems/vocals", ['file' => UploadedFile::fake()->create('v.mp3', 50, 'audio/mpeg'), 'peaks' => [0.1, 0.5]], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('data.progress', 50);

    // Raw body with peaks in a header.
    $api->call('PUT', "/api/v1/separations/{$id}/stems/Instrumental", [], [], [], [
        'CONTENT_TYPE' => 'audio/mpeg', 'HTTP_X_FILENAME' => 'inst.mp3', 'HTTP_X_PEAKS' => '[0.2,0.9]', 'HTTP_ACCEPT' => 'application/json',
    ], str_repeat("\xFF\xFB\x90\x00", 512))->assertOk();

    $api->postJson("/api/v1/separations/{$id}/finish")->assertOk()
        ->assertJsonPath('data.status', 'done')
        ->assertJsonPath('data.key', 'A minor')
        ->assertJsonCount(2, 'data.stems')
        ->assertJsonPath('data.stems.1.peaks', [0.2, 0.9]);

    $sep = Separation::find($id);
    Storage::disk('local')->assertExists($sep->folder() . '/vocals.mp3');
    $api->get("/api/v1/separations/{$id}/stems/Vocals")->assertOk();
});

test('device stems are checked: owner, stem name, and server songs', function () {
    Storage::fake('local');
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $sep = Separation::create(['user_id' => $owner->id, 'title' => 'S', 'source_path' => '', 'origin' => 'device', 'status' => Separation::UPLOADING, 'stems' => []]);
    $server = Separation::create(['user_id' => $owner->id, 'title' => 'S', 'source_path' => 'x', 'status' => Separation::DONE, 'stems' => []]);
    $file = fn () => ['file' => UploadedFile::fake()->create('v.mp3', 10, 'audio/mpeg')];
    $json = ['Accept' => 'application/json'];

    $this->actingAs($other, 'sanctum')->put("/api/v1/separations/{$sep->id}/stems/Vocals", $file(), $json)->assertNotFound();
    $this->actingAs($owner, 'sanctum')->put("/api/v1/separations/{$sep->id}/stems/Kazoo", $file(), $json)->assertStatus(422)->assertJsonPath('code', 'unknown_stem');
    $this->actingAs($owner, 'sanctum')->put("/api/v1/separations/{$server->id}/stems/Vocals", $file(), $json)->assertStatus(409);
    $this->actingAs($owner, 'sanctum')->postJson("/api/v1/separations/{$sep->id}/finish")->assertStatus(422)->assertJsonPath('code', 'no_stems');
});

test('the cloud has a song limit per player', function () {
    config(['qsounds.max_cloud_songs' => 1]);
    $user = User::factory()->create();
    Separation::create(['user_id' => $user->id, 'title' => 'S', 'source_path' => '', 'origin' => 'device', 'status' => Separation::DONE, 'stems' => []]);

    $this->actingAs($user, 'sanctum')->postJson('/api/v1/separations/device', ['title' => 'Two'])
        ->assertStatus(429)->assertJsonPath('code', 'cloud_full');
});
