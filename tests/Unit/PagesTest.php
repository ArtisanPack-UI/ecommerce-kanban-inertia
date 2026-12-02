<?php

declare( strict_types=1 );

use ArtisanPackUI\EcommerceKanbanInertia\Inertia\Pages;

it( 'names pages EcommerceKanban/ followed by the screen path', function (): void {
    expect( Pages::BOARDS_INDEX )->toBe( 'EcommerceKanban/Boards/Index' )
        ->and( Pages::BOARDS_SHOW )->toBe( 'EcommerceKanban/Boards/Show' );
} );

it( 'tells board pages from the host\'s', function ( string $name, bool $isKanban ): void {
    expect( Pages::isKanbanPage( $name ) )->toBe( $isKanban );
} )->with( [
    'board picker'     => [ 'EcommerceKanban/Boards/Index', true ],
    'board'            => [ 'EcommerceKanban/Boards/Show', true ],
    'host page'        => [ 'Dashboard', false ],
    'bare prefix'      => [ 'EcommerceKanban/', false ],
    'prefix lookalike' => [ 'EcommerceKanbanX/Boards/Index', false ],
] );
