<?php

declare( strict_types=1 );

use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use Illuminate\Support\Facades\File;

beforeEach( function (): void {
    File::delete( config_path( 'artisanpack/ecommerce-kanban-inertia.php' ) );
    File::deleteDirectory( resource_path( 'views/vendor/ecommerce-kanban-inertia' ) );
} );

afterEach( function (): void {
    File::delete( config_path( 'artisanpack/ecommerce-kanban-inertia.php' ) );
    File::deleteDirectory( resource_path( 'views/vendor/ecommerce-kanban-inertia' ) );
} );

it( 'sets the board up for React', function (): void {
    $this->artisan( 'ecommerce-kanban-inertia:install', [ '--stack' => 'react' ] )
        ->expectsOutputToContain( 'npm install @artisanpack-ui/ecommerce-kanban-react @artisanpack-ui/ecommerce-kanban-core @inertiajs/react react react-dom' )
        ->expectsOutputToContain( 'resources/js/ecommerce-kanban.tsx' )
        ->expectsOutputToContain( "import { resolveEcommerceKanbanPage } from '@artisanpack-ui/ecommerce-kanban-react';" )
        ->expectsOutputToContain( 'createRoot(el).render(<App {...props} />);' )
        ->expectsOutputToContain( 'isEcommerceKanbanPage(name) ? resolveEcommerceKanbanPage(name) : resolveAppPage(name)' )
        ->assertSuccessful();

    $config = File::get( config_path( 'artisanpack/ecommerce-kanban-inertia.php' ) );

    expect( $config )->toContain( "'stack'     => 'react'," )
        ->toContain( "'entry'     => 'resources/js/ecommerce-kanban.tsx'," )
        ->and( File::exists( resource_path( 'views/vendor/ecommerce-kanban-inertia/app.blade.php' ) ) )->toBeTrue();
} );

it( 'sets the board up for Vue', function (): void {
    $this->artisan( 'ecommerce-kanban-inertia:install', [ '--stack' => 'Vue' ] )
        ->expectsOutputToContain( 'npm install @artisanpack-ui/ecommerce-kanban-vue @artisanpack-ui/ecommerce-kanban-core @inertiajs/vue3 vue' )
        ->expectsOutputToContain( 'npm install --save-dev @vitejs/plugin-vue' )
        ->expectsOutputToContain( 'resources/js/ecommerce-kanban.ts' )
        ->expectsOutputToContain( "import { resolveEcommerceKanbanPage } from '@artisanpack-ui/ecommerce-kanban-vue';" )
        ->assertSuccessful();

    expect( File::get( config_path( 'artisanpack/ecommerce-kanban-inertia.php' ) ) )
        ->toContain( "'stack'     => 'vue'," )
        ->toContain( "'entry'     => 'resources/js/ecommerce-kanban.ts'," );
} );

it( 'asks for the stack when none is given', function (): void {
    $this->artisan( 'ecommerce-kanban-inertia:install' )
        ->expectsChoice( 'Which front end will the board use?', 'vue', [ 'react', 'vue' ] )
        ->assertSuccessful();

    expect( File::get( config_path( 'artisanpack/ecommerce-kanban-inertia.php' ) ) )->toContain( "'stack'     => 'vue'," );
} );

it( 'defaults to React without a prompt when not interactive', function (): void {
    $this->artisan( 'ecommerce-kanban-inertia:install', [ '--no-interaction' => true ] )->assertSuccessful();

    expect( File::get( config_path( 'artisanpack/ecommerce-kanban-inertia.php' ) ) )->toContain( "'stack'     => 'react'," );
} );

it( 'refuses an unknown stack', function (): void {
    $this->artisan( 'ecommerce-kanban-inertia:install', [ '--stack' => 'svelte' ] )
        ->expectsOutputToContain( 'Choose a stack: react or vue.' )
        ->assertFailed();

    expect( File::exists( config_path( 'artisanpack/ecommerce-kanban-inertia.php' ) ) )->toBeFalse();
} );

it( 'warns instead of overwriting a published config that names another stack', function (): void {
    $this->artisan( 'ecommerce-kanban-inertia:install', [ '--stack' => 'vue' ] )->assertSuccessful();

    $this->artisan( 'ecommerce-kanban-inertia:install', [ '--stack' => 'react' ] )
        ->expectsOutputToContain( 'Set inertia.stack to react' )
        ->assertSuccessful();

    expect( File::get( config_path( 'artisanpack/ecommerce-kanban-inertia.php' ) ) )->toContain( "'stack'     => 'vue'," );

    $this->artisan( 'ecommerce-kanban-inertia:install', [ '--stack' => 'react', '--force' => true ] )->assertSuccessful();

    expect( File::get( config_path( 'artisanpack/ecommerce-kanban-inertia.php' ) ) )->toContain( "'stack'     => 'react'," );
} );

it( 'reports the engine version', function (): void {
    $this->artisan( 'ecommerce-kanban-inertia:install', [ '--stack' => 'react' ] )
        ->expectsOutputToContain( 'Engine version' )
        ->doesntExpectOutputToContain( 'Could not read the installed artisanpack-ui/ecommerce version' )
        ->assertSuccessful();
} );

it( 'warns when there is no active board and says how to create one', function (): void {
    KanbanBoard::factory()->create( [ 'is_active' => false ] );

    $this->artisan( 'ecommerce-kanban-inertia:install', [ '--stack' => 'react' ] )
        ->expectsOutputToContain( 'There are no active kanban boards yet.' )
        ->expectsOutputToContain( 'Or create one through the REST API: POST' )
        ->assertSuccessful();
} );

it( 'counts the active boards', function (): void {
    KanbanBoard::factory()->count( 2 )->create();

    $this->artisan( 'ecommerce-kanban-inertia:install', [ '--stack' => 'react' ] )
        ->expectsOutputToContain( 'Active boards' )
        ->doesntExpectOutputToContain( 'There are no active kanban boards yet.' )
        ->assertSuccessful();
} );

it( 'explains the polling fallback when broadcasting is off', function (): void {
    config()->set( 'artisanpack.ecommerce.kanban.broadcast', false );
    config()->set( 'broadcasting.default', 'null' );

    $this->artisan( 'ecommerce-kanban-inertia:install', [ '--stack' => 'react' ] )
        ->expectsOutputToContain( 'artisanpack.ecommerce.kanban.broadcast' )
        ->expectsOutputToContain( 'boards refresh every 30 seconds instead' )
        ->expectsOutputToContain( 'ECOMMERCE_KANBAN_BROADCAST=true' )
        ->expectsOutputToContain( 'php artisan install:broadcasting' )
        ->assertSuccessful();
} );

it( 'gives the Echo hint when broadcasting is set up', function (): void {
    config()->set( 'artisanpack.ecommerce.kanban.broadcast', true );
    config()->set( 'broadcasting.default', 'reverb' );

    $this->artisan( 'ecommerce-kanban-inertia:install', [ '--stack' => 'react' ] )
        ->expectsOutputToContain( 'window.Echo' )
        ->doesntExpectOutputToContain( 'refresh every' )
        ->assertSuccessful();
} );
