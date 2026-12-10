<?php

use App\Models\User;
use Database\Seeders\GrooveSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows every public page', function (string $path) {
    $this->seed(GrooveSeeder::class);
    $this->get($path)->assertOk()->assertSee('QsoundsXpro')->assertSee('Qudroid Systems');
})->with(['/', '/pricing', '/downloads', '/changelog', '/grooves', '/grooves?genre=Afrobeat', '/help', '/contact', '/privacy', '/login', '/register', '/forgot-password', '/reset-password']);

it('registers, signs out and signs back in', function () {
    $this->post('/register', [
        'name' => 'Ade Drums', 'email' => 'Ade@Example.com',
        'password' => 'secret123', 'password_confirmation' => 'secret123', 'terms' => '1',
    ])->assertRedirect('/account');
    $this->assertAuthenticated();
    expect(User::where('email', 'ade@example.com')->exists())->toBeTrue();

    $this->get('/account')->assertOk()->assertSee('Hello, Ade');
    $this->post('/logout')->assertRedirect('/');
    $this->assertGuest();

    $this->post('/login', ['email' => 'ade@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
    $this->post('/login', ['email' => 'ade@example.com', 'password' => 'secret123'])->assertRedirect('/account');
});

it('refuses disabled accounts and sends temporary passwords to the password form', function () {
    User::factory()->create(['email' => 'off@example.com', 'password' => 'secret123', 'is_disabled' => true]);
    $this->post('/login', ['email' => 'off@example.com', 'password' => 'secret123'])->assertSessionHasErrors('email');
    $this->assertGuest();

    User::factory()->create(['email' => 'temp@example.com', 'password' => 'secret123', 'must_change_password' => true]);
    $this->post('/login', ['email' => 'temp@example.com', 'password' => 'secret123'])->assertRedirect(route('account') . '#password');
});

it('keeps the account page for signed-in users', function () {
    $this->get('/account')->assertRedirect('/login');
});

it('updates details and password, and signs out a device', function () {
    $user = User::factory()->create(['password' => 'secret123']);
    $token = $user->createToken('Pixel 8');

    $this->actingAs($user)->put('/account', ['name' => 'New Name', 'email' => 'new@example.com'])->assertSessionHas('notice');
    expect($user->fresh()->name)->toBe('New Name');

    $this->put('/account/password', ['current_password' => 'nope', 'password' => 'better123', 'password_confirmation' => 'better123'])
        ->assertSessionHasErrors('current_password');
    $this->put('/account/password', ['current_password' => 'secret123', 'password' => 'better123', 'password_confirmation' => 'better123'])
        ->assertSessionHas('notice');

    $this->get('/account')->assertSee('Pixel 8');
    $this->delete('/account/devices/' . $token->accessToken->id)->assertSessionHas('notice');
    expect($user->tokens()->count())->toBe(0);
});

it('resets a password with the same code the apps use', function () {
    Mail::fake();
    Cache::flush();
    $user = User::factory()->create(['email' => 'reset@example.com', 'password' => 'secret123']);
    $user->createToken('iPhone');

    // Catch the code from the e-mail body.
    $code = null;
    Mail::shouldReceive('raw')->once()->andReturnUsing(function ($body) use (&$code) { preg_match('/(\d{6})/', $body, $m); $code = $m[1]; });

    $this->post('/forgot-password', ['email' => 'reset@example.com'])->assertRedirect();
    expect($code)->not->toBeNull();

    $this->post('/reset-password', ['email' => 'reset@example.com', 'code' => '000000', 'password' => 'fresh1234', 'password_confirmation' => 'fresh1234'])
        ->assertSessionHasErrors('code');
    $this->post('/reset-password', ['email' => 'reset@example.com', 'code' => $code, 'password' => 'fresh1234', 'password_confirmation' => 'fresh1234'])
        ->assertRedirect('/account');

    expect($user->fresh()->tokens()->count())->toBe(0);
    $this->assertAuthenticatedAs($user->fresh());
});

it('takes contact messages and ignores bots', function () {
    config(['site.support_email' => 'help@example.com']);
    Mail::shouldReceive('raw')->once();
    $this->post('/contact', ['name' => 'Tobi', 'email' => 't@example.com', 'topic' => 'idea', 'subject' => 'Fuji', 'message' => 'Please add more fuji grooves.'])
        ->assertSessionHas('notice');
    $this->post('/contact', ['website' => 'spam', 'name' => 'x', 'email' => 'x@x.com', 'topic' => 'idea', 'subject' => 'x', 'message' => 'xxxxxxxxxxxxx'])
        ->assertSessionHas('notice');
});
