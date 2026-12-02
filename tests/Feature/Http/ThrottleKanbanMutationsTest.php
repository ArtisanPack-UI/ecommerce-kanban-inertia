<?php

declare( strict_types=1 );

use ArtisanPackUI\EcommerceKanbanInertia\Http\Middleware\HandleKanbanInertiaRequests;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Middleware\ThrottleKanbanMutations;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach( function (): void {
    config()->set( 'artisanpack.ecommerce.rate_limits.admin.mutate.per_user', 2 );
    grantAbilities( [ 'kanbanBoard.viewAny' ] );

    $stack = [ 'web', 'auth', ThrottleKanbanMutations::class, HandleKanbanInertiaRequests::class ];

    Route::middleware( $stack )->post( 'ecommerce-kanban/test-write', static fn () => response()->json( [ 'ok' => true ] ) );
    Route::middleware( $stack )->post( 'ecommerce-kanban/test-read', static fn () => response()->json( [ 'ok' => true ] ) )
        ->defaults( ThrottleKanbanMutations::READ_DEFAULT, true );
} );

afterEach( function (): void {
    RateLimiter::clear( 'ecommerce.admin.mutate' );
} );

it( 'answers 429 with the retry time once the user exceeds ecommerce.admin.mutate', function (): void {
    $user = makeUser();

    $this->actingAs( $user )->postJson( 'ecommerce-kanban/test-write' )->assertOk();
    $this->actingAs( $user )->postJson( 'ecommerce-kanban/test-write' )->assertOk();

    $response = $this->actingAs( $user )->postJson( 'ecommerce-kanban/test-write' )->assertStatus( 429 );

    expect( (int) $response->headers->get( 'Retry-After' ) )->toBeGreaterThan( 0 )->toBeLessThanOrEqual( 60 )
        ->and( $response->json( 'retry_after' ) )->toBe( (int) $response->headers->get( 'Retry-After' ) )
        ->and( $response->json( 'message' ) )->toContain( 'Try again in' );
} );

it( 'sends an Inertia write over the limit back with an error toast', function (): void {
    $user = makeUser();

    $this->actingAs( $user )->postJson( 'ecommerce-kanban/test-write' )->assertOk();
    $this->actingAs( $user )->postJson( 'ecommerce-kanban/test-write' )->assertOk();

    $this->actingAs( $user )
        ->from( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->withHeaders( [ 'X-Inertia' => 'true' ] )
        ->post( 'ecommerce-kanban/test-write' )
        ->assertStatus( 303 )
        ->assertRedirect( route( 'artisanpack.ecommerce.kanban.boards.index' ) );

    $this->flushHeaders()
        ->actingAs( $user )
        ->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'ecommerceKanban.toasts.0.color', 'error' )
            ->where( 'ecommerceKanban.toasts.0.title', fn ( string $title ): bool => str_contains( $title, 'Try again in' ) ) );
} );

it( 'counts each user separately', function (): void {
    $first  = makeUser();
    $second = makeUser();

    $this->actingAs( $first )->postJson( 'ecommerce-kanban/test-write' );
    $this->actingAs( $first )->postJson( 'ecommerce-kanban/test-write' );
    $this->actingAs( $first )->postJson( 'ecommerce-kanban/test-write' )->assertStatus( 429 );

    $this->actingAs( $second )->postJson( 'ecommerce-kanban/test-write' )->assertOk();
} );

it( 'does not count page loads or routes marked as reads', function (): void {
    $user = makeUser();

    foreach ( range( 1, 4 ) as $attempt ) {
        $this->actingAs( $user )->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )->assertOk();
        $this->actingAs( $user )->postJson( 'ecommerce-kanban/test-read' )->assertOk();
    }

    $this->actingAs( $user )->postJson( 'ecommerce-kanban/test-write' )->assertOk();
} );

it( 'passes through when the engine limiter is not registered', function (): void {
    app()->instance( Illuminate\Cache\RateLimiter::class, new Illuminate\Cache\RateLimiter( app( 'cache' )->driver( 'array' ) ) );

    $user = makeUser();

    foreach ( range( 1, 3 ) as $attempt ) {
        $this->actingAs( $user )->postJson( 'ecommerce-kanban/test-write' )->assertOk();
    }
} );
