<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Fortify\Features;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users with two factor enabled are redirected to two factor challenge', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();

    $response = $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('two-factor.login'));
    $response->assertSessionHas('login.id', $user->id);
    $this->assertGuest();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});

test('users are rate limited', function () {
    $user = User::factory()->create();

    RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertTooManyRequests();
});

test('a successful login checks the password hash only once', function (bool $twoFactorEnabled) {
    if (! $twoFactorEnabled) {
        config(['fortify.features' => []]);
    }

    $user = User::factory()->create();
    $hasher = Hash::getFacadeRoot();

    $countingHasher = Mockery::mock($hasher);
    $countingHasher->shouldReceive('check')->andReturnUsing(
        fn (string $value, string $hashedValue, array $options = []): bool => $hasher->check($value, $hashedValue, $options),
    );
    Auth::guard('web')->getProvider()->setHasher($countingHasher);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
    $countingHasher->shouldHaveReceived('check')->once();
})->with([true, false]);

test('an unknown email cannot authenticate', function () {
    $this->post(route('login.store'), [
        'email' => 'missing@example.com',
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('a previous successful login cannot authenticate a later request with a wrong password', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->post(route('logout'))->assertRedirect(route('home'));
    Auth::forgetGuards();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('login preserves the configured password rehash policy', function (bool $rehash) {
    config(['hashing.rehash_on_login' => $rehash]);
    $user = User::factory()->create();
    $originalHash = $user->password;
    Hash::driver()->setRounds(5);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);

    if ($rehash) {
        expect($user->fresh()->password)->not->toBe($originalHash);
        expect(Hash::needsRehash($user->fresh()->password))->toBeFalse();
    } else {
        expect($user->fresh()->password)->toBe($originalHash);
    }
})->with([true, false]);
