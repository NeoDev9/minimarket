<?php

use App\Http\Middleware\RecordStorePulseMetrics;
use App\Livewire\Pulse\StoreMetrics;
use App\Models\Tienda;
use App\Models\User;
use App\Services\Monitoring\StorePulseMetrics;
use Carbon\CarbonInterval;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Carbon;
use Laravel\Pulse\Facades\Pulse;
use Laravel\Pulse\Livewire\SlowRequests as SlowRequestsCard;
use Laravel\Pulse\Pulse as PulseManager;
use Laravel\Pulse\Recorders\SlowRequests;
use Livewire\Livewire;

beforeEach(function () {
    config(['pulse.cache' => 'array']);
    Pulse::flush()->startRecording();
});

it('allows superadmins to view Pulse', function () {
    $superAdmin = User::factory()->create([
        'tienda_id' => null,
        'role' => User::ROLE_SUPERADMIN,
    ]);

    $this->actingAs($superAdmin)
        ->get('/pulse')
        ->assertOk();
});

it('forbids guests from viewing Pulse in the local environment', function () {
    app()->detectEnvironment(fn (): string => 'local');

    $this->get('/pulse')->assertForbidden();
});

it('keeps the public liveness endpoint available', function () {
    $this->get('/up')->assertOk();
});

it('reuses Pulse query results from the database cache', function () {
    config(['pulse.cache' => 'database']);
    Livewire::withoutLazyLoading();

    Livewire::test(SlowRequestsCard::class)->assertOk();
    Livewire::test(SlowRequestsCard::class)->assertOk();
});

it('hides user names and email addresses from Pulse usage cards', function () {
    $user = User::factory()->create([
        'name' => 'Sensitive User Name',
        'email' => 'sensitive-user@example.test',
    ]);

    $pulseUser = Pulse::resolveUsers(collect([$user->getKey()]))->find($user->getKey());

    expect($pulseUser->name)->toBe('Usuario');
    expect($pulseUser->extra ?? null)->toBeNull();
});

it('records slow requests by route template without dynamic path values', function () {
    config(['pulse.recorders.'.SlowRequests::class.'.threshold' => 0]);
    $request = Request::create('/pulse-test/private-document-number');
    $route = new Route('GET', '/pulse-test/{document}', fn () => response()->noContent());
    $route->bind($request);
    $request->setRouteResolver(fn (): Route => $route);
    $recorder = new SlowRequests(app(PulseManager::class));

    $recorder->record(Carbon::now()->subSecond(), $request, response()->noContent());
    Pulse::ingest();

    $requests = Pulse::aggregate('slow_request', 'count', CarbonInterval::hour());
    $recordedRequest = json_decode($requests->first()->key, true, flags: JSON_THROW_ON_ERROR);

    expect($requests)->toHaveCount(1);
    expect($recordedRequest[1])->toBe('/pulse-test/{document}');
    expect($recordedRequest)->not->toContain('private-document-number');
});

it('forbids store staff from viewing Pulse', function (string $role) {
    $store = Tienda::factory()->create();
    $user = User::factory()->create([
        'tienda_id' => $store->id,
        'role' => $role,
    ]);

    $this->actingAs($user)->get('/pulse')->assertForbidden();
})->with([
    'store administrator' => User::ROLE_ADMIN,
    'cashier' => User::ROLE_CASHIER,
]);

it('records successful requests and durations separately for each store', function () {
    $firstStore = Tienda::factory()->create();
    $secondStore = Tienda::factory()->create();
    $firstUser = User::factory()->create([
        'tienda_id' => $firstStore->id,
        'role' => User::ROLE_ADMIN,
    ]);
    $secondUser = User::factory()->create([
        'tienda_id' => $secondStore->id,
        'role' => User::ROLE_CASHIER,
    ]);

    $recordRequest = function (User $user): void {
        $request = Request::create('/pulse-store-metrics-test');
        $request->setUserResolver(fn (): User => $user);
        $middleware = app(RecordStorePulseMetrics::class);
        $response = $middleware->handle($request, fn () => response()->noContent());

        $middleware->terminate($request, $response);
    };

    $recordRequest($firstUser);
    $recordRequest($secondUser);
    $ingested = Pulse::ingest();

    expect($ingested)->toBe(4);

    $requests = Pulse::aggregate(StorePulseMetrics::REQUESTS, 'count', CarbonInterval::hour())->keyBy('key');
    $durations = Pulse::aggregate(StorePulseMetrics::DURATION, ['avg', 'max'], CarbonInterval::hour())->keyBy('key');
    $errors = Pulse::aggregate(StorePulseMetrics::SERVER_ERRORS, 'count', CarbonInterval::hour());

    expect((int) $requests->get((string) $firstStore->id)->count)->toBe(1)
        ->and((int) $requests->get((string) $secondStore->id)->count)->toBe(1)
        ->and((float) $durations->get((string) $firstStore->id)->avg)->toBeGreaterThanOrEqual(1)
        ->and((float) $durations->get((string) $secondStore->id)->max)->toBeGreaterThanOrEqual(1)
        ->and($errors)->toBeEmpty();
});

it('records server errors only for responses with status 500 or greater', function () {
    $store = Tienda::factory()->create();
    $user = User::factory()->create([
        'tienda_id' => $store->id,
        'role' => User::ROLE_ADMIN,
    ]);

    $request = Request::create('/pulse-store-metrics-test');
    $request->setUserResolver(fn (): User => $user);
    $middleware = app(RecordStorePulseMetrics::class);
    $response = $middleware->handle($request, fn () => response('', 503));

    $middleware->terminate($request, $response);
    Pulse::ingest();

    $requests = Pulse::aggregate(StorePulseMetrics::REQUESTS, 'count', CarbonInterval::hour())->keyBy('key');
    $errors = Pulse::aggregate(StorePulseMetrics::SERVER_ERRORS, 'count', CarbonInterval::hour())->keyBy('key');

    expect((int) $requests->get((string) $store->id)->count)->toBe(1)
        ->and((int) $errors->get((string) $store->id)->count)->toBe(1);
});

it('does not record store metrics for superadmins without a store', function () {
    $superAdmin = User::factory()->create([
        'tienda_id' => null,
        'role' => User::ROLE_SUPERADMIN,
    ]);

    $request = Request::create('/pulse-store-metrics-test');
    $request->setUserResolver(fn (): User => $superAdmin);
    $middleware = app(RecordStorePulseMetrics::class);
    $response = $middleware->handle($request, fn () => response()->noContent());

    $middleware->terminate($request, $response);
    Pulse::ingest();

    expect(Pulse::aggregate(StorePulseMetrics::REQUESTS, 'count', CarbonInterval::hour()))->toBeEmpty();
});

it('renders aggregate metrics and stores without activity without exposing store emails', function () {
    $activeStore = Tienda::factory()->create([
        'nombre' => 'Tienda Activa',
        'email' => 'private-store@example.test',
    ]);
    Tienda::factory()->create(['nombre' => 'Tienda Sin Actividad']);

    $metrics = app(StorePulseMetrics::class);
    $metrics->record($activeStore->id, 200, 120);
    $metrics->record($activeStore->id, 503, 300);
    Pulse::ingest();
    Livewire::withoutLazyLoading();

    Livewire::test(StoreMetrics::class)
        ->assertSee('Tienda Activa')
        ->assertSee('Tienda Sin Actividad')
        ->assertSee('50.00%')
        ->assertSee('210.0 ms')
        ->assertSee('300.0 ms')
        ->assertSee('Sin datos')
        ->assertDontSee('private-store@example.test');
});
