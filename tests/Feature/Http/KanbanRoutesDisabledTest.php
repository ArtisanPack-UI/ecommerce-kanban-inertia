<?php

declare( strict_types=1 );

use Illuminate\Support\Facades\Route;
use Tests\Concerns\DisablesKanbanRoutes;

uses( DisablesKanbanRoutes::class );

it( 'registers no board routes when routes_enabled is false', function (): void {
    expect( Route::has( 'artisanpack.ecommerce.kanban.boards.index' ) )->toBeFalse();
} );

it( 'still registers the middleware aliases, so a host can route the board itself', function (): void {
    expect( app( 'router' )->getMiddleware() )->toHaveKeys( [ 'ecommerce-kanban-inertia.throttle', 'ecommerce-kanban-inertia.inertia' ] );
} );

it( 'leaves Kanban out of the admin menu, since it would have nowhere to go', function (): void {
    expect( app( ArtisanPackUI\Ecommerce\Registries\AdminMenuRegistry::class )->has( 'kanban' ) )->toBeFalse();
} );
