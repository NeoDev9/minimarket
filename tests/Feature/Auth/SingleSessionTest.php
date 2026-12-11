<?php

use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Laravel\Passkeys\Actions\VerifyPasskey;
use Laravel\Passkeys\Passkey;
use ParagonIE\ConstantTime\Base64UrlSafe;

function useAuthenticationSession(?string $sessionId = null, ?string $rememberCookie = null): void
{
    Auth::forgetGuards();
    session()->flush();
    $sessionId ??= Str::random(40);
    session()->setId($sessionId);

    foreach (Cookie::getQueuedCookies() as $cookie) {
        Cookie::unqueue($cookie->getName(), $cookie->getPath());
    }

    test()->withCookies([
        config('session.cookie') => $sessionId,
        Auth::guard('web')->getRecallerName() => $rememberCookie ?? '',
    ]);
}

test('a new login rejects the previous session and keeps the latest session usable', function () {
    $user = User::factory()->create();
    $credentials = ['email' => $user->email, 'password' => 'password'];

    $this->post(route('login.store'), $credentials)->assertRedirect();
    $firstSession = session()->getId();

    useAuthenticationSession();
    $this->post(route('login.store'), $credentials)->assertRedirect();
    $secondSession = session()->getId();

    useAuthenticationSession($firstSession);
    $this->get(route('profile.edit'))->assertRedirect(route('login'));
    $this->assertGuest();

    useAuthenticationSession($secondSession);
    $this->get(route('profile.edit'))->assertOk();
    $this->assertAuthenticatedAs($user);
});

test('a revoked session cannot modify the profile through a json request', function () {
    $user = User::factory()->create();
    $credentials = ['email' => $user->email, 'password' => 'password'];

    $this->post(route('login.store'), $credentials)->assertRedirect();
    $firstSession = session()->getId();

    useAuthenticationSession();
    $this->post(route('login.store'), $credentials)->assertRedirect();

    useAuthenticationSession($firstSession);
    $this->withCredentials()->patchJson(route('profile.update'), [
        'name' => 'Changed from revoked session',
        'email' => $user->email,
    ])->assertUnauthorized();

    expect($user->fresh()->name)->toBe($user->name);
});

test('a failed login does not revoke the active session', function () {
    $user = User::factory()->create();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $firstSession = session()->getId();

    useAuthenticationSession();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'incorrect'])
        ->assertSessionHasErrors('email');

    useAuthenticationSession($firstSession);
    $this->get(route('profile.edit'))->assertOk();
});

test('an old remember cookie cannot restore a session after another login', function () {
    $user = User::factory()->create();
    $credentials = ['email' => $user->email, 'password' => 'password'];
    $response = $this->post(route('login.store'), [...$credentials, 'remember' => true]);
    $response->assertRedirect(route('dashboard', absolute: false));
    $rememberCookie = $response->getCookie(Auth::guard('web')->getRecallerName())->getValue();

    useAuthenticationSession();
    $this->post(route('login.store'), $credentials)->assertRedirect();

    useAuthenticationSession(rememberCookie: $rememberCookie);
    $this->get(route('profile.edit'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('the latest remember cookie restores access after the session expires', function () {
    $user = User::factory()->create();
    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
        'remember' => true,
    ]);
    $response->assertRedirect(route('dashboard', absolute: false));
    $rememberCookie = $response->getCookie(Auth::guard('web')->getRecallerName())->getValue();

    useAuthenticationSession(rememberCookie: $rememberCookie);
    $this->get(route('profile.edit'))->assertOk();
    $this->assertAuthenticatedAs($user);
});

test('two factor login revokes the earlier session only after completing the challenge', function () {
    $user = User::factory()->withTwoFactor()->create();
    $credentials = ['email' => $user->email, 'password' => 'password'];
    $this->post(route('login.store'), $credentials)->assertRedirect(route('two-factor.login'));
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])
        ->assertRedirect(route('dashboard', absolute: false));
    $firstSession = session()->getId();

    useAuthenticationSession();
    $this->post(route('login.store'), $credentials)->assertRedirect(route('two-factor.login'));
    $challengeSession = session()->getId();

    useAuthenticationSession($firstSession);
    $this->get(route('profile.edit'))->assertOk();

    useAuthenticationSession($challengeSession);
    $this->post(route('two-factor.login.store'), [
        'recovery_code' => $user->fresh()->recoveryCodes()[0],
    ])->assertRedirect(route('dashboard', absolute: false));
    $secondSession = session()->getId();

    useAuthenticationSession($firstSession);
    $this->get(route('profile.edit'))->assertRedirect(route('login'));

    useAuthenticationSession($secondSession);
    $this->get(route('profile.edit'))->assertOk();
});

test('only one preexisting session can claim an account after enabling session enforcement', function () {
    $user = User::factory()->create();
    $loginKey = Auth::guard('web')->getName();

    $this->withSession([$loginKey => $user->id])->get(route('profile.edit'))->assertOk();
    $firstSession = session()->getId();

    useAuthenticationSession();
    $this->withSession([$loginKey => $user->id])->get(route('profile.edit'))
        ->assertRedirect(route('login'));

    useAuthenticationSession($firstSession);
    $this->get(route('profile.edit'))->assertOk();
});

test('logging in as a different user does not revoke another account session', function () {
    $firstUser = User::factory()->create();
    $secondUser = User::factory()->create();
    $this->post(route('login.store'), ['email' => $firstUser->email, 'password' => 'password']);
    $firstSession = session()->getId();

    useAuthenticationSession();
    $this->post(route('login.store'), ['email' => $secondUser->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));

    useAuthenticationSession($firstSession);
    $this->get(route('profile.edit'))->assertOk();
    $this->assertAuthenticatedAs($firstUser);
});

test('a revoked device cannot invalidate the current device remember cookie by logging out', function () {
    $user = User::factory()->create();
    $credentials = ['email' => $user->email, 'password' => 'password'];
    $this->post(route('login.store'), $credentials);
    $firstSession = session()->getId();

    useAuthenticationSession();
    $response = $this->post(route('login.store'), [...$credentials, 'remember' => true]);
    $response->assertRedirect(route('dashboard', absolute: false));
    $rememberCookie = $response->getCookie(Auth::guard('web')->getRecallerName())->getValue();

    useAuthenticationSession($firstSession);
    $this->post(route('logout'))->assertRedirect(route('login'));

    useAuthenticationSession(rememberCookie: $rememberCookie);
    $this->get(route('profile.edit'))->assertOk();
    $this->assertAuthenticatedAs($user);
});

test('a successful passkey login replaces the previous password session', function () {
    $user = User::factory()->create();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $firstSession = session()->getId();

    $passkey = (new Passkey)->setRelation('user', $user->fresh());
    $this->mock(VerifyPasskey::class)->shouldReceive('__invoke')->once()->andReturn($passkey);

    useAuthenticationSession();
    $this->get(route('passkey.login-options'))->assertOk();
    $response = $this->post(route('passkey.login'), [
        'credential' => [
            'id' => Base64UrlSafe::encodeUnpadded('test-credential'),
            'rawId' => Base64UrlSafe::encodeUnpadded('test-credential'),
            'type' => 'public-key',
            'response' => [
                'clientDataJSON' => Base64UrlSafe::encodeUnpadded(json_encode([
                    'type' => 'webauthn.get',
                    'challenge' => Base64UrlSafe::encodeUnpadded('test-challenge'),
                    'origin' => 'http://localhost',
                ], JSON_THROW_ON_ERROR)),
                'authenticatorData' => Base64UrlSafe::encodeUnpadded(str_repeat("\0", 37)),
                'signature' => Base64UrlSafe::encodeUnpadded('test-signature'),
                'userHandle' => null,
            ],
        ],
    ]);
    $response->assertRedirect(route('dashboard', absolute: false));
    $secondSession = session()->getId();

    useAuthenticationSession($firstSession);
    $this->get(route('profile.edit'))->assertRedirect(route('login'));

    useAuthenticationSession($secondSession);
    $this->get(route('profile.edit'))->assertOk();
    $this->assertAuthenticatedAs($user);
});

test('the active session identifier is excluded from user serialization and audit snapshots', function () {
    $user = User::factory()->create(['active_session_id' => Str::random(40)]);

    expect($user->toArray())->not->toHaveKey('active_session_id');

    $user->delete();

    $audit = Auditoria::query()->where('auditable_type', User::class)
        ->where('auditable_id', $user->id)->where('accion', 'eliminado')->firstOrFail();

    expect($audit->antes)->not->toHaveKey('active_session_id');
});
