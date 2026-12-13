<?php

use App\Models\User;
use App\Services\Auth\WindowsAuthenticationService;
use Laravel\Fortify\Features;

beforeEach(function () {
    config(['windows-login.enabled' => false]);
});

test('login screen can be rendered', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Buildings')
        ->assertSee('Office furniture')
        ->assertSee('name="man_no"', false)
        ->assertSee('autocomplete="current-password"', false)
        ->assertSee('data-test="login-button"', false);
});

test('login screen shows the Active Directory guidance in Windows mode', function () {
    config(['windows-login.enabled' => true]);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Windows password')
        ->assertSee('Use your Active Directory password.')
        ->assertDontSee('Forgot your password?');
});

test('users can authenticate using the login screen', function () {
    $this->mock(WindowsAuthenticationService::class)->shouldNotReceive('verifyPassword');

    $user = User::factory()->create([
        'man_no' => 'M001',
    ]);

    $response = $this->post(route('login.store'), [
        'man_no' => $user->man_no,
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});

test('Windows login verifies the password with Active Directory and keeps the existing account', function () {
    config(['windows-login.enabled' => true]);
    $user = User::factory()->create(['man_no' => 'M004']);
    $localPassword = $user->getAuthPassword();

    $this->mock(WindowsAuthenticationService::class)
        ->shouldReceive('verifyPassword')->once()
        ->withArgs(fn (User $account, string $password) => $account->is($user) && $password === 'windows-password')
        ->andReturnTrue();

    $this->post(route('login.store'), ['man_no' => 'm004', 'password' => 'windows-password'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->getAuthPassword())->toBe($localPassword);
});

test('Windows login does not fall back to a valid local password', function () {
    config(['windows-login.enabled' => true]);
    $user = User::factory()->create(['man_no' => 'M005']);

    $this->mock(WindowsAuthenticationService::class)
        ->shouldReceive('verifyPassword')->once()->andReturnFalse();

    $this->post(route('login.store'), ['man_no' => $user->man_no, 'password' => 'password'])
        ->assertSessionHasErrorsIn('man_no');

    $this->assertGuest();
});

test('Windows login requires an existing ZREMS user', function () {
    config(['windows-login.enabled' => true]);
    $this->mock(WindowsAuthenticationService::class)->shouldNotReceive('verifyPassword');

    $this->post(route('login.store'), ['man_no' => 'UNKNOWN', 'password' => 'windows-password'])
        ->assertSessionHasErrorsIn('man_no');

    $this->assertGuest();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create([
        'man_no' => 'M002',
    ]);

    $response = $this->post(route('login.store'), [
        'man_no' => $user->man_no,
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrorsIn('man_no');

    $this->assertGuest();
});

test('users with two factor enabled are redirected to two factor challenge', function () {
    $this->skipUnlessFortifyFeature(Features::twoFactorAuthentication());

    $user = User::factory()->withTwoFactor()->create([
        'man_no' => 'M003',
    ]);

    $response = $this->post(route('login.store'), [
        'man_no' => $user->man_no,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('two-factor.login'));
    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect('/');

    $this->assertGuest();
});