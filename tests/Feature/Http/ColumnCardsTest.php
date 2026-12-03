<?php

declare( strict_types=1 );

use ArtisanPackUI\EcommerceKanbanInertia\Inertia\Presenters\BoardPresenter;

beforeEach( function (): void {
    grantAbilities( [ 'kanbanBoard.viewAny', 'kanbanBoard.view' ] );
    $this->actingAs( makeUser() );
    config()->set( 'artisanpack.ecommerce-kanban-inertia.cards.per_column', 2 );
} );

/**
 * A column's cards URL.
 *
 * @return string
 */
function columnCardsUrl( $board, $column, array $query = [] ): string
{
    return route( 'artisanpack.ecommerce.kanban.boards.columns.cards', [ 'board' => $board->id, 'column' => $column->id, ...$query ] );
}

it( 'pages a column with Show more', function (): void {
    [ $board, $columns ] = makeBoard( [ 5 ] );

    $this->getJson( columnCardsUrl( $board, $columns[0] ) )
        ->assertOk()
        ->assertJsonPath( 'column.id', $columns[0]->id )
        ->assertJsonCount( 2, 'column.cards' )
        ->assertJsonPath( 'column.hasMore', true );

    $this->getJson( columnCardsUrl( $board, $columns[0], [ 'limit' => 4 ] ) )
        ->assertJsonCount( 4, 'column.cards' )
        ->assertJsonPath( 'column.hasMore', true );

    $this->getJson( columnCardsUrl( $board, $columns[0], [ 'limit' => 6 ] ) )
        ->assertJsonCount( 5, 'column.cards' )
        ->assertJsonPath( 'column.hasMore', false );
} );

it( 'never sends fewer than the first page, or more than MAX_CARDS_PER_COLUMN', function (): void {
    config()->set( 'artisanpack.ecommerce-kanban-inertia.cards.per_column', 1 );
    [ $board, $columns ] = makeBoard( [ 3 ] );

    $this->getJson( columnCardsUrl( $board, $columns[0], [ 'limit' => 0 ] ) )->assertJsonCount( 1, 'column.cards' );
    $this->getJson( columnCardsUrl( $board, $columns[0], [ 'limit' => 'x' ] ) )->assertJsonCount( 1, 'column.cards' );
} );

it( 'caps a column at MAX_CARDS_PER_COLUMN and stops offering Show more there', function (): void {
    [ $board, $columns ] = makeBoard( [ BoardPresenter::MAX_CARDS_PER_COLUMN + 1 ] );

    $this->getJson( columnCardsUrl( $board, $columns[0], [ 'limit' => 9999 ] ) )
        ->assertJsonCount( BoardPresenter::MAX_CARDS_PER_COLUMN, 'column.cards' )
        ->assertJsonPath( 'column.count', BoardPresenter::MAX_CARDS_PER_COLUMN + 1 )
        ->assertJsonPath( 'column.hasMore', false );
} );

it( 'keeps filters when sending a column', function (): void {
    [ $board, $columns ] = makeBoard( [ 0 ] );
    addCard( $columns[0], [ 'order_number' => 'A-1' ] );
    addCard( $columns[0], [ 'order_number' => 'B-1' ] );

    $this->getJson( columnCardsUrl( $board, $columns[0], [ 'q' => 'b-1' ] ) )
        ->assertJsonPath( 'column.cards.*.number', [ 'B-1' ] )
        ->assertJsonPath( 'column.matching', 1 )
        ->assertJsonPath( 'column.count', 2 );
} );

it( 'ignores columns from other boards', function (): void {
    [ $board ]          = makeBoard( [ 1 ] );
    [ , $otherColumns ] = makeBoard( [ 1 ] );

    $this->getJson( columnCardsUrl( $board, $otherColumns[0] ) )->assertNotFound();
} );

it( 'refuses a column without kanbanBoard.view', function (): void {
    [ $board, $columns ] = makeBoard( [ 1 ] );
    denyAbilities( [ 'kanbanBoard.view' ] );

    $this->getJson( columnCardsUrl( $board, $columns[0] ) )->assertForbidden();
} );

it( 'does not count reading a column toward the mutation limiter', function (): void {
    [ $board, $columns ] = makeBoard( [ 1 ] );
    config()->set( 'artisanpack.ecommerce.rate_limits.admin.mutate.per_user', 1 );

    foreach ( range( 1, 3 ) as $attempt ) {
        $this->getJson( columnCardsUrl( $board, $columns[0] ) )->assertOk();
    }
} );
