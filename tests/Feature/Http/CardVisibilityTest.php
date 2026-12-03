<?php

declare( strict_types=1 );

use ArtisanPackUI\Ecommerce\Kanban\KanbanCardQuery;
use ArtisanPackUI\Ecommerce\Models\Customer;
use ArtisanPackUI\Ecommerce\Models\OrderItem;
use ArtisanPackUI\Ecommerce\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach( function (): void {
    grantAbilities( [ 'kanbanBoard.viewAny', 'kanbanBoard.view', 'kanbanBoard.update', 'kanbanCard.move', 'order.view' ] );
    $this->actingAs( makeUser() );
} );

afterEach( function (): void {
    removeAllFilters( KanbanCardQuery::HOOK );
} );

/**
 * A board with a SHOWN card and a HIDDEN card (customer Hidden Person,
 * product Hidden mug, tag `secret`) that a cardQuery filter hides; a second,
 * Cancelled exit column.
 *
 * @return array<string, mixed>
 */
function hiddenCardBoard(): array
{
    [ $board, $columns ] = makeBoard( [ [ 'cards' => 0, 'wip_limit' => 5 ], 0 ] );
    $columns[0]->substatus->update( [ 'system_status' => 'processing' ] );
    $columns[1]->substatus->update( [ 'system_status' => 'cancelled' ] );

    $customer = Customer::factory()->create( [ 'first_name' => 'Hidden', 'last_name' => 'Person' ] );
    $product  = Product::factory()->create( [ 'name' => 'Hidden mug' ] );
    $shown    = addCard( $columns[0], [ 'order_number' => 'SHOWN', 'system_status' => 'processing' ] )->order;
    $hidden   = addCard( $columns[0], [ 'order_number' => 'HIDDEN', 'system_status' => 'processing', 'customer_id' => $customer->id, 'meta' => [ 'tags' => [ 'secret' ] ] ] )->order;
    OrderItem::factory()->create( [ 'order_id' => $hidden->id, 'product_id' => $product->id ] );

    addFilter( KanbanCardQuery::HOOK, static fn ( Builder $query ): Builder => $query->where( $query->qualifyColumn( 'order_id' ), '!=', $hidden->id ) );

    return [ 'board' => $board, 'columns' => $columns, 'shown' => $shown, 'hidden' => $hidden, 'customer' => $customer, 'product' => $product ];
}

it( 'leaves a hidden card off the board, counted only in the WIP total', function (): void {
    $setup = hiddenCardBoard();

    $this->get( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $setup['board']->id ] ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'columns.0.cards', fn ( $cards ): bool => [ 'SHOWN' ] === collect( $cards )->pluck( 'number' )->all() )
            ->where( 'columns.0.count', 2 )
            ->where( 'matchingCards', 1 )
            ->where( 'totalCards', 2 ) );
} );

it( 'refuses to move a hidden card, and does not name it in an exit-column confirmation', function (): void {
    $setup = hiddenCardBoard();
    $url   = route( 'artisanpack.ecommerce.kanban.boards.cards.move', [ 'board' => $setup['board']->id, 'order' => $setup['hidden']->id ] );

    $response = $this->postJson( $url, [ 'column' => $setup['columns'][1]->id, 'position' => 'top' ] )
        ->assertUnprocessable()
        ->assertJson( [ 'status' => 'rejected', 'message' => 'This order is no longer on this board.' ] );

    expect( $response->getContent() )->not->toContain( 'HIDDEN' );
} );

it( 'still moves a visible card', function (): void {
    $setup = hiddenCardBoard();

    $this->postJson( route( 'artisanpack.ecommerce.kanban.boards.cards.move', [ 'board' => $setup['board']->id, 'order' => $setup['shown']->id ] ), [ 'column' => $setup['columns'][0]->id, 'position' => 'bottom' ] )
        ->assertOk();
} );

it( 'does not open "Move to…" or "Remove from board" for a hidden card', function (): void {
    $setup      = hiddenCardBoard();
    $parameters = [ 'board' => $setup['board']->id, 'order' => $setup['hidden']->id ];

    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.cards.move-options', $parameters ) )->assertNotFound();
    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.cards.removal', $parameters ) )->assertNotFound();
} );

it( 'refuses a confirmed removal when the card was hidden after the confirmation opened', function (): void {
    $setup      = hiddenCardBoard();
    removeAllFilters( KanbanCardQuery::HOOK );
    $parameters = [ 'board' => $setup['board']->id, 'order' => $setup['hidden']->id ];
    $token      = $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.cards.removal', $parameters ) )->assertOk()->json( 'token' );

    addFilter( KanbanCardQuery::HOOK, static fn ( Builder $query ): Builder => $query->where( $query->qualifyColumn( 'order_id' ), '!=', $setup['hidden']->id ) );

    $this->deleteJson( route( 'artisanpack.ecommerce.kanban.boards.cards.destroy', $parameters ), [ 'token' => $token ] )
        ->assertUnprocessable()
        ->assertJson( [ 'message' => 'This order is no longer on this board.' ] );
} );

it( 'leaves a hidden card\'s customer, products, and tags out of the filter options', function (): void {
    $setup = hiddenCardBoard();

    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.filters.customers', [ 'board' => $setup['board']->id, 'search' => 'hidden' ] ) )->assertJsonPath( 'options', [] );
    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.filters.products', [ 'board' => $setup['board']->id, 'search' => 'hidden' ] ) )->assertJsonPath( 'options', [] );

    $this->get( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $setup['board']->id, 'customer' => $setup['customer']->id ] ) )
        ->assertInertia( fn ( Assert $page ) => $page->where( 'filters.tags', [] )->where( 'filters.customers', [] ) );
} );
