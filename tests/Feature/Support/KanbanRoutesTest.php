<?php

declare( strict_types=1 );

use ArtisanPackUI\EcommerceKanbanInertia\Support\KanbanRoutes;

it( 'uses the Livewire board\'s route names by default', function (): void {
    expect( KanbanRoutes::prefix() )->toBe( 'artisanpack.ecommerce.kanban.' )
        ->and( KanbanRoutes::name( 'boards.show' ) )->toBe( 'artisanpack.ecommerce.kanban.boards.show' )
        ->and( KanbanRoutes::pathPrefix() )->toBe( 'ecommerce-kanban' )
        ->and( KanbanRoutes::has( 'boards.index' ) )->toBeTrue()
        ->and( KanbanRoutes::has( 'nope' ) )->toBeFalse()
        ->and( KanbanRoutes::url( 'boards.index', [], false ) )->toBe( '/ecommerce-kanban' );
} );

it( 'adds the trailing dot to a configured name prefix', function (): void {
    config()->set( 'artisanpack.ecommerce-kanban-inertia.board.route_name_prefix', 'shop.kanban' );

    expect( KanbanRoutes::prefix() )->toBe( 'shop.kanban.' )
        ->and( KanbanRoutes::name( 'boards.index' ) )->toBe( 'shop.kanban.boards.index' );
} );

it( 'falls back to the default name prefix when the configured one is blank or not a string', function ( mixed $prefix ): void {
    config()->set( 'artisanpack.ecommerce-kanban-inertia.board.route_name_prefix', $prefix );

    expect( KanbanRoutes::prefix() )->toBe( KanbanRoutes::DEFAULT_PREFIX );
} )->with( [ 'blank' => '  ', 'null' => null, 'array' => [ [ 'x' ] ] ] );
