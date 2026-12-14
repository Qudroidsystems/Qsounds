<?php

use App\Jobs\SeparateStems;
use App\Models\Groove;
use App\Models\Separation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function makeAdmin(): User
{
    Role::findOrCreate(User::ROLE_ADMIN, 'web');
    $u = User::factory()->create();
    $u->assignRole(User::ROLE_ADMIN);
    return $u;
}

it('keeps the dashboard for admins only', function () {
    $this->get('/admin')->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
});

it('shows every admin page', function () {
    $admin = makeAdmin();
    $player = User::factory()->create();
    $groove = Groove::create(['slug' => 'test-groove', 'name' => 'Test groove', 'genre' => 'Afrobeat', 'difficulty' => 'beginner', 'bpm' => 100, 'bpm_min' => 80, 'bpm_max' => 120, 'pattern' => ['tracks' => []]]);
    Separation::create(['user_id' => $player->id, 'title' => 'Sunday Song', 'source_path' => 'x', 'status' => Separation::FAILED]);

    foreach (['/admin', '/admin/users', '/admin/users?q=' . $player->email, "/admin/users/{$player->id}", '/admin/grooves', '/admin/grooves/new', "/admin/grooves/{$groove->slug}/edit", '/admin/separations', '/admin/separations?status=failed'] as $url) {
        $this->actingAs($admin)->get($url)->assertOk();
    }
    $this->actingAs($admin)->get('/admin/separations')->assertSee('Sunday Song');
    $this->actingAs($admin)->get('/')->assertSee('Admin');
});

it('disables, enables and promotes players, but not yourself', function () {
    $admin = makeAdmin();
    $player = User::factory()->create();
    $player->createToken('phone');

    $this->actingAs($admin)->post("/admin/users/{$player->id}/disable")->assertRedirect();
    expect($player->fresh()->is_disabled)->toBeTrue()->and($player->tokens()->count())->toBe(0);
    $this->actingAs($admin)->post("/admin/users/{$player->id}/enable");
    expect($player->fresh()->is_disabled)->toBeFalse();

    $this->actingAs($admin)->post("/admin/users/{$player->id}/admin");
    expect($player->fresh()->isAdmin())->toBeTrue();

    $this->actingAs($admin)->post("/admin/users/{$admin->id}/disable")->assertSessionHasErrors('user');
    expect($admin->fresh()->is_disabled)->toBeFalse();
});

it('gives a temporary password the player must change', function () {
    $admin = makeAdmin();
    $player = User::factory()->create();
    $this->actingAs($admin)->post("/admin/users/{$player->id}/temporary-password")->assertSessionHas('notice');
    expect($player->fresh()->must_change_password)->toBeTrue();
});

it('adds, edits and deletes grooves', function () {
    $admin = makeAdmin();
    $form = ['name' => 'Highlife One', 'genre' => 'Highlife', 'difficulty' => 'beginner', 'bpm' => 110, 'bpm_min' => 90, 'bpm_max' => 130, 'sort' => 1, 'is_published' => '1', 'pattern_json' => '{"steps":16,"tracks":{"kick":{"0":100}}}'];

    $this->actingAs($admin)->post('/admin/grooves', $form)->assertRedirect();
    $g = Groove::where('slug', 'highlife-one')->firstOrFail();
    expect($g->pattern['tracks']['kick']['0'])->toBe(100);

    $this->actingAs($admin)->put("/admin/grooves/{$g->slug}", ['pattern_json' => 'not json'] + $form)->assertSessionHasErrors('pattern');
    $this->actingAs($admin)->put("/admin/grooves/{$g->slug}", array_merge($form, ['bpm' => 120, 'is_published' => null]));
    expect($g->fresh()->bpm)->toBe(120)->and($g->fresh()->is_published)->toBeFalse();

    $this->actingAs($admin)->delete("/admin/grooves/{$g->slug}")->assertRedirect('/admin/grooves');
    expect(Groove::count())->toBe(0);
});

it('retries a failed separation and deletes one', function () {
    Queue::fake();
    Storage::fake('local');
    $admin = makeAdmin();
    $player = User::factory()->create();
    Storage::disk('local')->put('separations/1/source.mp3', 'x');
    $sep = Separation::create(['user_id' => $player->id, 'title' => 'Song', 'source_path' => 'separations/1/source.mp3', 'status' => Separation::FAILED, 'error' => 'boom']);

    $this->actingAs($admin)->post("/admin/separations/{$sep->id}/retry")->assertSessionHas('notice');
    expect($sep->fresh()->status)->toBe(Separation::QUEUED);
    Queue::assertPushed(SeparateStems::class);

    $this->actingAs($admin)->delete("/admin/separations/{$sep->id}");
    expect(Separation::count())->toBe(0);
});

it('makes an admin from the command line', function () {
    $u = User::factory()->create(['email' => 'boss@example.com']);
    $this->artisan('qsounds:admin', ['email' => 'Boss@Example.com'])->assertExitCode(0);
    expect($u->fresh()->isAdmin())->toBeTrue();
    $this->artisan('qsounds:admin', ['email' => 'nobody@example.com'])->assertExitCode(1);
});
