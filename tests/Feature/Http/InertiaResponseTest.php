<?php

declare( strict_types=1 );

use ArtisanPackUI\EcommerceKanbanInertia\Support\Toasts;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;
use Inertia\Ssr\ExcludesSsrPaths;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach( function (): void {
    grantAbilities( [ 'kanbanBoard.viewAny' ] );
} );

it( 'shares the board props with every page', function (): void {
    $this->actingAs( makeUser() )
        ->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->component( 'EcommerceKanban/Boards/Index' )
            ->where( 'ecommerceKanban.locale', 'en' )
            ->where( 'ecommerceKanban.direction', 'ltr' )
            ->where( 'ecommerceKanban.routes.namePrefix', 'artisanpack.ecommerce.kanban.' )
            ->where( 'ecommerceKanban.routes.base', route( 'artisanpack.ecommerce.kanban.boards.index' ) )
            ->where( 'ecommerceKanban.toasts', [] ) );
} );

it( 'shares right-to-left direction for an RTL locale', function (): void {
    app()->setLocale( 'ar' );

    $this->actingAs( makeUser() )
        ->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'ecommerceKanban.locale', 'ar' )
            ->where( 'ecommerceKanban.direction', 'rtl' ) );
} );

it( 'hands queued toasts to the next page, once', function (): void {
    $user = makeUser();

    Route::middleware( 'web' )->get( 'queue-toast', static function () {
        Toasts::success( 'Board saved', 'The columns are in their new order.' );

        return redirect()->route( 'artisanpack.ecommerce.kanban.boards.index' );
    } );

    $this->actingAs( $user )->get( 'queue-toast' )->assertRedirect();

    $this->actingAs( $user )
        ->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->assertInertia( fn ( Assert $page ) => $page->where( 'ecommerceKanban.toasts', [
            [ 'title' => 'Board saved', 'description' => 'The columns are in their new order.', 'color' => 'success' ],
        ] ) );

    $this->actingAs( $user )
        ->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->assertInertia( fn ( Assert $page ) => $page->where( 'ecommerceKanban.toasts', [] ) );
} );

it( 'lets the sharedProps filter add props', function (): void {
    addFilter( 'ap.ecommerceKanbanInertia.sharedProps', static fn ( array $props ): array => $props + [ 'loyalty' => [ 'enabled' => true ] ] );

    $this->actingAs( makeUser() )
        ->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->assertInertia( fn ( Assert $page ) => $page->where( 'ecommerceKanban.loyalty.enabled', true ) );

    removeAllFilters( 'ap.ecommerceKanbanInertia.sharedProps' );
} );

it( 'keeps the shared props when the sharedProps filter returns something other than an array', function (): void {
    addFilter( 'ap.ecommerceKanbanInertia.sharedProps', static fn (): mixed => 'oops' );

    $this->actingAs( makeUser() )
        ->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->assertInertia( fn ( Assert $page ) => $page->has( 'ecommerceKanban.locale' )->has( 'ecommerceKanban.routes' ) );

    removeAllFilters( 'ap.ecommerceKanbanInertia.sharedProps' );
} );

it( 'never sends a board page to the SSR server, even when the host renders on the server', function (): void {
    config( [
        'inertia.ssr.enabled'              => true,
        'inertia.ssr.ensure_bundle_exists' => false,
        'inertia.ssr.url'                  => 'http://ssr.test',
    ] );
    Http::preventStrayRequests();
    Http::fake();

    $this->actingAs( makeUser() )
        ->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->assertOk();

    Http::assertNothingSent();
} );

it( 'puts the host\'s SSR setting back after a board request', function (): void {
    config( [ 'inertia.ssr.enabled' => true ] );

    $this->actingAs( makeUser() )
        ->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->assertOk();

    expect( config( 'inertia.ssr.enabled' ) )->toBeTrue();
} );

it( 'keeps board pages off the SSR server when the host decides SSR with Inertia::disableSsr()', function (): void {
    config( [
        'inertia.ssr.ensure_bundle_exists' => false,
        'inertia.ssr.url'                  => 'http://ssr.test',
    ] );
    Inertia::disableSsr( static fn (): bool => false );
    Http::preventStrayRequests();
    Http::fake();

    $this->actingAs( makeUser() )
        ->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->assertOk();

    Http::assertNothingSent();
} )->skip( ! interface_exists( ExcludesSsrPaths::class ), 'Inertia 3 only' );

it( 'renders the first visit into the board root view with the locale, direction and translations', function (): void {
    app()->setLocale( 'es' );

    $html = $this->actingAs( makeUser() )
        ->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->assertOk()
        ->getContent();

    expect( $html )->toContain( '<html lang="es" dir="ltr" class="ec-kb-standalone">' )
        ->toContain( '<body class="ec-kb-page">' )
        ->toContain( '<title inertia data-inertia>' )
        ->toContain( '<script type="application/json" id="ecommerce-kanban-translations">' )
        ->toContain( 'EcommerceKanban\/Boards\/Index' );

    preg_match( '#<script type="application/json" id="ecommerce-kanban-translations">(.*?)</script>#s', $html, $match );

    expect( json_decode( $match[1], true ) )->toHaveKey( 'Kanban boards' )
        ->and( json_decode( $match[1], true )['Kanban boards'] )->toBe( json_decode( (string) file_get_contents( dirname( __DIR__, 3 ) . '/lang/es.json' ), true )['Kanban boards'] );
} );

it( 'uses the configured root view', function (): void {
    View::addLocation( dirname( __DIR__, 2 ) . '/Fixtures/views' );
    config()->set( 'artisanpack.ecommerce-kanban-inertia.inertia.root_view', 'host-root' );

    $this->actingAs( makeUser() )
        ->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->assertOk()
        ->assertSee( 'data-host-root', false );
} );

it( 'refuses the board picker without kanbanBoard.viewAny', function (): void {
    denyAbilities( [ 'kanbanBoard.viewAny' ] );

    $this->actingAs( makeUser() )
        ->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->assertForbidden();
} );

it( 'sends guests to sign in', function (): void {
    Route::get( 'login', static fn () => 'login' )->name( 'login' );

    $this->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )->assertRedirect( 'login' );
} );

it( 'answers Inertia visits with page JSON, not the root view', function (): void {
    $response = $this->actingAs( makeUser() )
        ->withHeaders( [ 'X-Inertia' => 'true', 'X-Inertia-Version' => '' ] )
        ->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->assertOk()
        ->assertHeader( 'X-Inertia', 'true' );

    expect( $response->json( 'component' ) )->toBe( 'EcommerceKanban/Boards/Index' )
        ->and( $response->getContent() )->not->toContain( 'ecommerce-kanban-translations' );
} );
