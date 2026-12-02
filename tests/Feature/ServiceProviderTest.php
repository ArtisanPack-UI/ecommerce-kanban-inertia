<?php

declare( strict_types=1 );

use ArtisanPackUI\Ecommerce\Registries\AdminMenuRegistry;
use ArtisanPackUI\Ecommerce\Registries\SatelliteRegistry;
use ArtisanPackUI\EcommerceKanbanInertia\EcommerceKanbanInertiaServiceProvider;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Middleware\HandleKanbanInertiaRequests;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Middleware\ThrottleKanbanMutations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

it( 'boots alongside the engine', function (): void {
    expect( $this->app->getProvider( EcommerceKanbanInertiaServiceProvider::class ) )
        ->toBeInstanceOf( EcommerceKanbanInertiaServiceProvider::class );
} );

it( 'merges the config under the artisanpack key, with the Livewire board\'s keys', function (): void {
    expect( config( 'artisanpack.ecommerce-kanban-inertia.board' ) )->toBe( [
        'routes_enabled'    => true,
        'route_prefix'      => 'ecommerce-kanban',
        'route_name_prefix' => 'artisanpack.ecommerce.kanban.',
        'middleware'        => [ 'web', 'auth' ],
    ] )
        ->and( config( 'artisanpack.ecommerce-kanban-inertia.layout' ) )->toBeNull()
        ->and( config( 'artisanpack.ecommerce-kanban-inertia.inertia' ) )->toBe( [ 'stack' => 'react', 'root_view' => 'ecommerce-kanban-inertia::app', 'entry' => 'resources/js/ecommerce-kanban.tsx' ] )
        ->and( config( 'artisanpack.ecommerce-kanban-inertia.cards.per_column' ) )->toBe( 25 )
        ->and( config( 'artisanpack.ecommerce-kanban-inertia.realtime' ) )->toBe( [ 'enabled' => true, 'poll_interval' => 30 ] );
} );

it( 'registers itself with the satellite registry', function (): void {
    $registry = $this->app->make( SatelliteRegistry::class );

    expect( $registry->has( 'artisanpack-ui/ecommerce-kanban-inertia' ) )->toBeTrue()
        ->and( $registry->isActive( 'artisanpack-ui/ecommerce-kanban-inertia' ) )->toBeTrue();

    $descriptor = $registry->get( 'artisanpack-ui/ecommerce-kanban-inertia' );

    expect( $descriptor->version )->toBe( EcommerceKanbanInertiaServiceProvider::VERSION )
        ->and( $descriptor->configKeys )->toBe( [ 'artisanpack.ecommerce-kanban-inertia' ] )
        ->and( $descriptor->tables )->toBe( [] )
        ->and( $descriptor->migrationPaths )->toBe( [] );
} );

it( 'reports version 1.0.0', function (): void {
    expect( EcommerceKanbanInertiaServiceProvider::VERSION )->toBe( '1.0.0' );
} );

it( 'registers the view namespace', function (): void {
    expect( $this->app['view']->getFinder()->getHints() )->toHaveKey( 'ecommerce-kanban-inertia' )
        ->and( view()->exists( 'ecommerce-kanban-inertia::app' ) )->toBeTrue();
} );

it( 'registers the publish tags', function ( string $tag ): void {
    expect( ServiceProvider::pathsToPublish( EcommerceKanbanInertiaServiceProvider::class, $tag ) )->not->toBeEmpty();
} )->with( [ 'ecommerce-kanban-inertia-config', 'ecommerce-kanban-inertia-views', 'ecommerce-kanban-inertia-lang' ] );

it( 'publishes translations to the folder the Livewire board uses', function (): void {
    expect( array_values( ServiceProvider::pathsToPublish( EcommerceKanbanInertiaServiceProvider::class, 'ecommerce-kanban-inertia-lang' ) ) )
        ->toBe( [ $this->app->langPath( 'vendor/ecommerce-kanban' ) ] );
} );

it( 'registers the install command', function (): void {
    expect( Artisan::all() )->toHaveKey( 'ecommerce-kanban-inertia:install' );
} );

it( 'registers its own middleware aliases, apart from the Livewire board\'s', function (): void {
    $aliases = app( 'router' )->getMiddleware();

    expect( $aliases[ ThrottleKanbanMutations::ALIAS ] ?? null )->toBe( ThrottleKanbanMutations::class )
        ->and( $aliases[ HandleKanbanInertiaRequests::ALIAS ] ?? null )->toBe( HandleKanbanInertiaRequests::class )
        ->and( ThrottleKanbanMutations::ALIAS )->toBe( 'ecommerce-kanban-inertia.throttle' )
        ->and( HandleKanbanInertiaRequests::ALIAS )->toBe( 'ecommerce-kanban-inertia.inertia' );
} );

it( 'registers the board picker route with the board middleware stack', function (): void {
    $route = Route::getRoutes()->getByName( 'artisanpack.ecommerce.kanban.boards.index' );

    expect( $route )->not->toBeNull()
        ->and( $route->uri() )->toBe( 'ecommerce-kanban' )
        ->and( $route->gatherMiddleware() )->toBe( [ 'web', 'auth', ThrottleKanbanMutations::class, HandleKanbanInertiaRequests::class ] );
} );

it( 'adds Kanban to the engine\'s admin menu', function (): void {
    $menu = $this->app->make( AdminMenuRegistry::class );

    expect( $menu->has( 'kanban' ) )->toBeTrue();

    $entry = $menu->get( 'kanban' );

    expect( $entry['route'] ?? null )->toBe( 'artisanpack.ecommerce.kanban.boards.index' )
        ->and( $entry['permission'] ?? null )->toBe( 'kanbanBoard.viewAny' )
        ->and( $entry['satellite'] ?? null )->toBe( 'artisanpack-ui/ecommerce-kanban-inertia' );
} );

it( 'registers its catalogues before any provider boots, so an early __() cannot cache a locale without them', function (): void {
    $translator = new Illuminate\Translation\Translator(
        new Illuminate\Translation\FileLoader( new Illuminate\Filesystem\Filesystem(), $this->app->langPath() ),
        'es',
    );
    $this->app->instance( 'translator', $translator );

    ( new EcommerceKanbanInertiaServiceProvider( $this->app ) )->register();

    expect( $translator->get( 'Kanban boards' ) )->toBe( json_decode( (string) file_get_contents( dirname( __DIR__, 2 ) . '/lang/es.json' ), true )['Kanban boards'] )
        ->not->toBe( 'Kanban boards' );
} );

it( 'ships the same translation keys in every locale', function (): void {
    $english = array_keys( json_decode( (string) file_get_contents( dirname( __DIR__, 2 ) . '/lang/en.json' ), true ) );
    sort( $english );

    foreach ( glob( dirname( __DIR__, 2 ) . '/lang/*.json' ) as $file ) {
        $keys = array_keys( json_decode( (string) file_get_contents( $file ), true ) );
        sort( $keys );

        expect( $keys )->toBe( $english, basename( $file ) . ' has different keys from en.json' );
    }
} );
