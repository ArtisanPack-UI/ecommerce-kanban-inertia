<?php

declare( strict_types=1 );

use ArtisanPackUI\EcommerceKanbanInertia\Support\KanbanRoutes;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\MovesKanbanRoutes;

uses( MovesKanbanRoutes::class );

it( 'moves the routes to the configured path and name prefixes', function (): void {
    expect( KanbanRoutes::prefix() )->toBe( 'store.inertia.' )
        ->and( KanbanRoutes::has( 'boards.index' ) )->toBeTrue()
        ->and( Route::has( 'artisanpack.ecommerce.kanban.boards.index' ) )->toBeFalse()
        ->and( KanbanRoutes::url( 'boards.index', [], false ) )->toBe( '/store-inertia' );
} );

it( 'serves the board picker at the moved path', function (): void {
    grantAbilities( [ 'kanbanBoard.viewAny' ] );

    $this->actingAs( makeUser() )
        ->get( '/store-inertia' )
        ->assertOk()
        ->assertInertia( fn ( $page ) => $page->component( 'EcommerceKanban/Boards/Index' )->where( 'ecommerceKanban.routes.namePrefix', 'store.inertia.' ) );
} );
