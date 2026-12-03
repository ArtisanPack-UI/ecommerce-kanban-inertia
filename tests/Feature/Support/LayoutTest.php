<?php

declare( strict_types=1 );

use ArtisanPackUI\Ecommerce\Registries\SatelliteRegistry;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Hooks;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Layout;
use Illuminate\Support\Facades\Vite;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Registers ecommerce-admin-inertia with the satellite registry.
 *
 * @return void
 */
function registerInertiaAdmin(): void
{
    app( SatelliteRegistry::class )->register( [
        'package_name'    => Layout::ADMIN_PACKAGE,
        'version'         => '1.0.0',
        'label'           => 'Admin (Inertia)',
        'migration_paths' => [],
        'config_keys'     => [],
        'meta_namespaces' => [],
        'tables'          => [],
        'columns'         => [],
        'product_types'   => [],
    ] );
}

afterEach( function (): void {
    removeAllFilters( Hooks::PICKER_URL );
    removeAllFilters( Hooks::VITE_ENTRIES );
} );

it( 'falls back to the standalone layout', function (): void {
    expect( Layout::name() )->toBe( 'standalone' );
} );

it( 'uses the configured layout first', function (): void {
    registerInertiaAdmin();
    config()->set( 'artisanpack.ecommerce-kanban-inertia.layout', ' shop ' );

    expect( Layout::name() )->toBe( 'shop' );
} );

it( 'ignores a blank configured layout', function (): void {
    config()->set( 'artisanpack.ecommerce-kanban-inertia.layout', '  ' );

    expect( Layout::name() )->toBe( 'standalone' );
} );

it( 'uses the ecommerce admin\'s shell when the Inertia admin is active', function (): void {
    registerInertiaAdmin();

    expect( Layout::name() )->toBe( 'admin' );
} );

it( 'does not take the Livewire admin for the Inertia admin\'s shell', function (): void {
    app( SatelliteRegistry::class )->register( [
        'package_name'    => 'artisanpack-ui/ecommerce-admin-livewire',
        'version'         => '2.0.0',
        'label'           => 'Admin (Livewire)',
        'migration_paths' => [],
        'config_keys'     => [],
        'meta_namespaces' => [],
        'tables'          => [],
        'columns'         => [],
        'product_types'   => [],
    ] );

    expect( Layout::name() )->toBe( 'standalone' );
} );

it( 'shares the layout and the brand\'s picker link with every page', function (): void {
    grantAbilities( [ 'kanbanBoard.viewAny' ] );

    $this->actingAs( makeUser() )
        ->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'ecommerceKanban.layout.name', 'standalone' )
            ->where( 'ecommerceKanban.layout.pickerUrl', route( 'artisanpack.ecommerce.kanban.boards.index', [ 'pick' => 1 ] ) ) );
} );

it( 'leaves the brand unlinked when the pickerUrl filter returns null', function (): void {
    grantAbilities( [ 'kanbanBoard.viewAny' ] );
    addFilter( Hooks::PICKER_URL, static fn (): ?string => null );

    $this->actingAs( makeUser() )
        ->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->assertInertia( fn ( Assert $page ) => $page->where( 'ecommerceKanban.layout.pickerUrl', null ) );
} );

it( 'loads the board\'s entry, filterable with layout.viteEntries', function (): void {
    expect( Layout::viteEntries() )->toBe( [ 'resources/js/ecommerce-kanban.tsx' ] );

    addFilter( Hooks::VITE_ENTRIES, static fn ( array $entries ): array => [ 'resources/css/app.css', ...$entries, '', 42 ] );

    expect( Layout::viteEntries() )->toBe( [ 'resources/css/app.css', 'resources/js/ecommerce-kanban.tsx' ] );
} );

it( 'loads the board\'s entry when layout.viteEntries returns something other than an array', function (): void {
    addFilter( Hooks::VITE_ENTRIES, static fn (): mixed => null );

    expect( Layout::viteEntries() )->toBe( [ 'resources/js/ecommerce-kanban.tsx' ] );
} );

it( 'takes a single entry path returned as a string from layout.viteEntries', function (): void {
    addFilter( Hooks::VITE_ENTRIES, static fn (): string => 'resources/js/my-board.tsx' );

    expect( Layout::viteEntries() )->toBe( [ 'resources/js/my-board.tsx' ] );
} );

it( 'loads the filtered entries in the root view, and nothing when the filter empties them', function (): void {
    grantAbilities( [ 'kanbanBoard.viewAny' ] );
    $this->withVite();
    Vite::useHotFile( __DIR__ . '/../../Fixtures/hot' );
    file_put_contents( __DIR__ . '/../../Fixtures/hot', 'http://vite.test' );

    try {
        addFilter( Hooks::VITE_ENTRIES, static fn ( array $entries ): array => [ 'resources/css/app.css', ...$entries ] );

        $html = $this->actingAs( makeUser() )->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )->assertOk()->getContent();

        expect( $html )->toContain( 'http://vite.test/resources/css/app.css' )
            ->toContain( 'http://vite.test/resources/js/ecommerce-kanban.tsx' );

        removeAllFilters( Hooks::VITE_ENTRIES );
        addFilter( Hooks::VITE_ENTRIES, static fn (): array => [] );

        $html = $this->actingAs( makeUser() )->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )->assertOk()->getContent();

        expect( $html )->not->toContain( 'http://vite.test' );
    } finally {
        @unlink( __DIR__ . '/../../Fixtures/hot' );
    }
} );
