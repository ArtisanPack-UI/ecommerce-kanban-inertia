<?php

declare( strict_types=1 );

use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use ArtisanPackUI\Ecommerce\Models\Order;
use ArtisanPackUI\Ecommerce\Models\OrderBoardAssignment;
use ArtisanPackUI\Ecommerce\Models\OrderSubstatus;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Hooks;
use ArtisanPackUI\EcommerceKanbanInertia\Support\MoveErrors;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Toasts;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach( function (): void {
    grantAbilities( [ 'kanbanBoard.viewAny', 'kanbanBoard.view', 'kanbanCard.move' ] );
    $this->actingAs( makeUser() );
} );

afterEach( function (): void {
    removeAllFilters( 'ap.ecommerce.kanban.cardMoving' );
    removeAllActions( Hooks::CARD_MOVE_FAILED );
} );

/**
 * A board with processing columns (Printing, Packing) and a Cancelled exit
 * column, with `$printing` processing orders numbered P1… in Printing.
 *
 * @return array{0: KanbanBoard, 1: array<string, KanbanColumn>, 2: array<int, Order>}
 */
function movesBoard( int $printing = 3 ): array
{
    [ $board, $made ] = makeBoard( [
        [ 'cards' => 0, 'label_override' => 'Printing' ],
        [ 'cards' => 0, 'label_override' => 'Packing' ],
        [ 'cards' => 0, 'label_override' => 'Cancelled' ],
    ] );

    $made[0]->substatus->update( [ 'system_status' => 'processing' ] );
    $made[1]->substatus->update( [ 'system_status' => 'processing' ] );
    $made[2]->substatus->update( [ 'system_status' => 'cancelled', 'is_terminal' => true ] );

    $orders = [];

    for ( $i = 0; $i < $printing; $i++ ) {
        $orders[] = addCard( $made[0], [ 'order_number' => 'P' . ( $i + 1 ), 'system_status' => 'processing' ], [ 'position' => $i ] )->order;
    }

    return [ $board, [ 'printing' => $made[0]->fresh( 'substatus' ), 'packing' => $made[1]->fresh( 'substatus' ), 'cancelled' => $made[2]->fresh( 'substatus' ) ], $orders ];
}

/**
 * Order numbers in `$column`, in display order.
 *
 * @return array<int, string>
 */
function orderIn( KanbanColumn $column ): array
{
    return OrderBoardAssignment::query()
        ->active()
        ->where( 'board_id', $column->board_id )
        ->where( 'substatus_id', $column->substatus_id )
        ->orderBy( 'position' )
        ->orderBy( 'assigned_at' )
        ->orderBy( 'id' )
        ->with( 'order' )
        ->get()
        ->map( fn ( OrderBoardAssignment $card ): string => $card->order->order_number )
        ->all();
}

/**
 * The move URL of a card.
 *
 * @return string
 */
function moveUrl( KanbanBoard $board, Order|int $order ): string
{
    return route( 'artisanpack.ecommerce.kanban.boards.cards.move', [ 'board' => $board->id, 'order' => $order instanceof Order ? $order->id : $order ] );
}

it( 'moves a card to another column between the cards it was dropped between', function (): void {
    [ $board, $columns, $orders ] = movesBoard( 3 );
    addCard( $columns['packing'], [ 'order_number' => 'K1', 'system_status' => 'processing' ], [ 'position' => 0 ] );
    addCard( $columns['packing'], [ 'order_number' => 'K2', 'system_status' => 'processing' ], [ 'position' => 1 ] );
    $k1 = Order::query()->where( 'order_number', 'K1' )->value( 'id' );

    $this->postJson( moveUrl( $board, $orders[1] ), [ 'column' => $columns['packing']->id, 'position' => 'after', 'after_order' => $k1 ] )
        ->assertOk()
        ->assertJson( [ 'status' => 'moved', 'orderId' => $orders[1]->id, 'columnIds' => [ $columns['printing']->id, $columns['packing']->id ] ] );

    expect( orderIn( $columns['packing'] ) )->toBe( [ 'K1', 'P2', 'K2' ] )
        ->and( orderIn( $columns['printing'] ) )->toBe( [ 'P1', 'P3' ] );
} );

it( 'places a card before a card, at the top, or at the bottom', function (): void {
    [ $board, $columns, $orders ] = movesBoard( 3 );

    $this->postJson( moveUrl( $board, $orders[2] ), [ 'column' => $columns['printing']->id, 'position' => 'before', 'before_order' => $orders[0]->id ] )->assertOk();

    expect( orderIn( $columns['printing'] ) )->toBe( [ 'P3', 'P1', 'P2' ] );

    $this->postJson( moveUrl( $board, $orders[0] ), [ 'column' => $columns['packing']->id, 'position' => 'top' ] )->assertOk();
    $this->postJson( moveUrl( $board, $orders[1] ), [ 'column' => $columns['packing']->id, 'position' => 'bottom' ] )->assertOk();
    $this->postJson( moveUrl( $board, $orders[2] ), [ 'column' => $columns['packing']->id, 'position' => 'top' ] )->assertOk();

    expect( orderIn( $columns['packing'] ) )->toBe( [ 'P3', 'P1', 'P2' ] );
} );

it( 'goes back to the board after a move from an Inertia visit, keeping its filters', function (): void {
    [ $board, $columns, $orders ] = movesBoard( 1 );
    $boardUrl                     = route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id, 'q' => 'P1' ] );

    $this->from( $boardUrl )
        ->withHeaders( [ 'X-Inertia' => 'true' ] )
        ->post( moveUrl( $board, $orders[0] ), [ 'column' => $columns['packing']->id, 'position' => 'top' ] )
        ->assertStatus( 303 )
        ->assertRedirect( $boardUrl );

    expect( orderIn( $columns['packing'] ) )->toBe( [ 'P1' ] );
} );

it( 'refuses a move into a full column with a toast, and in JSON for the client to revert', function (): void {
    [ $board, $columns, $orders ] = movesBoard( 2 );
    $columns['packing']->update( [ 'wip_limit' => 1 ] );

    $this->postJson( moveUrl( $board, $orders[0] ), [ 'column' => $columns['packing']->id, 'position' => 'top' ] )->assertOk();

    $this->postJson( moveUrl( $board, $orders[1] ), [ 'column' => $columns['packing']->id, 'position' => 'top' ] )
        ->assertUnprocessable()
        ->assertJson( [ 'status' => 'rejected', 'code' => 'wip-limit-reached', 'message' => 'Packing is at its WIP limit.' ] );

    $this->withHeaders( [ 'X-Inertia' => 'true' ] )
        ->post( moveUrl( $board, $orders[1] ), [ 'column' => $columns['packing']->id, 'position' => 'top' ] )
        ->assertStatus( 303 );

    $this->flushHeaders();

    expect( Toasts::pull() )->toBe( [ [ 'title' => 'Packing is at its WIP limit.', 'description' => null, 'color' => 'error' ] ] )
        ->and( orderIn( $columns['printing'] ) )->toBe( [ 'P2' ] );
} );

it( 'maps each engine refusal to a translated message', function ( string $code, string $message ): void {
    expect( MoveErrors::message( $code, 'Packing' ) )->toBe( $message );
} )->with( [
    'not on board'      => [ 'not-on-board', 'This order is no longer on this board.' ],
    'wip limit'         => [ 'wip-limit-reached', 'Packing is at its WIP limit.' ],
    'hook veto'         => [ 'move-rejected', 'This move was blocked.' ],
    'column elsewhere'  => [ 'column-not-on-board', 'That column is not on this board.' ],
    'status transition' => [ 'invalid-status-transition', 'The order cannot move to Packing from its current status.' ],
    'incompatible'      => [ 'incompatible-column', 'Packing cannot hold this order at its current status.' ],
    'no entry column'   => [ 'no-entry-column', 'This board has no column that can hold this order.' ],
    'anything else'     => [ 'mystery', 'The card could not be moved.' ],
] );

it( 'says "This move was blocked" when a cardMoving hook vetoes the move', function (): void {
    [ $board, $columns, $orders ] = movesBoard( 1 );
    addFilter( 'ap.ecommerce.kanban.cardMoving', fn (): ?array => null );

    $this->postJson( moveUrl( $board, $orders[0] ), [ 'column' => $columns['packing']->id, 'position' => 'top' ] )
        ->assertUnprocessable()
        ->assertJson( [ 'message' => 'This move was blocked.' ] );

    expect( orderIn( $columns['printing'] ) )->toBe( [ 'P1' ] );
} );

it( 'refuses a status move the order machine does not allow', function (): void {
    [ $board, $columns ] = movesBoard( 0 );
    $new                 = OrderSubstatus::factory()->forSystemStatus( 'pending' )->create( [ 'label' => 'New' ] );
    $newColumn           = KanbanColumn::factory()->create( [ 'board_id' => $board->id, 'substatus_id' => $new->id, 'position' => 9 ] );
    $complete            = addCard( $columns['printing'], [ 'order_number' => 'DONE', 'system_status' => 'complete' ] )->order;

    $this->postJson( moveUrl( $board, $complete ), [ 'column' => $newColumn->id, 'position' => 'top' ] )
        ->assertUnprocessable()
        ->assertJson( [ 'message' => 'The order cannot move to New from its current status.' ] );

    expect( $complete->fresh()->system_status )->toBe( 'complete' );
} );

it( 'refuses columns from other boards and orders that are not on the board, firing cardMoveFailed', function (): void {
    [ $board, $columns, $orders ] = movesBoard( 1 );
    [ , $elsewhere ]              = makeBoard( [ 1 ] );
    $failures                     = [];

    addAction( Hooks::CARD_MOVE_FAILED, static function ( string $code, ?Order $order, ?KanbanColumn $column, KanbanBoard $failedBoard ) use ( &$failures ): void {
        $failures[] = [ $code, $order?->order_number, $column?->displayLabel(), $failedBoard->id ];
    } );

    $this->postJson( moveUrl( $board, $orders[0] ), [ 'column' => $elsewhere[0]->id, 'position' => 'top' ] )
        ->assertUnprocessable()
        ->assertJson( [ 'message' => 'That column is not on this board.' ] );

    $stranger = Order::factory()->create( [ 'order_number' => 'X9' ] );

    $this->postJson( moveUrl( $board, $stranger ), [ 'column' => $columns['packing']->id, 'position' => 'top' ] )
        ->assertUnprocessable()
        ->assertJson( [ 'message' => 'This order is no longer on this board.' ] );

    $this->postJson( moveUrl( $board, 999999 ), [ 'column' => $columns['packing']->id, 'position' => 'top' ] )
        ->assertUnprocessable();

    expect( $failures )->toBe( [
        [ 'column-not-on-board', 'P1', null, $board->id ],
        [ 'not-on-board', 'X9', 'Packing', $board->id ],
        [ 'not-on-board', null, 'Packing', $board->id ],
    ] );
} );

it( 'refuses an order that is not on the board before the exit-column confirmation, without naming it', function (): void {
    [ $board, $columns ] = movesBoard( 0 );
    $stranger            = Order::factory()->create( [ 'order_number' => 'SECRET' ] );

    $response = $this->postJson( moveUrl( $board, $stranger ), [ 'column' => $columns['cancelled']->id, 'position' => 'top' ] )
        ->assertUnprocessable()
        ->assertJson( [ 'status' => 'rejected' ] );

    expect( $response->getContent() )->not->toContain( 'SECRET' );
} );

it( 'asks before moving a card into an exit column, then moves it on confirmation', function (): void {
    [ $board, $columns, $orders ] = movesBoard( 1 );

    $this->postJson( moveUrl( $board, $orders[0] ), [ 'column' => $columns['cancelled']->id, 'position' => 'top' ] )
        ->assertStatus( 409 )
        ->assertJson( [
            'status'  => 'confirm',
            'message' => 'Move order P1 to Cancelled?',
            'pending' => [
                'number'      => 'P1',
                'column'      => 'Cancelled',
                'status'      => 'Cancelled',
                'description' => 'This changes the whole order\'s status to Cancelled, on every board it is on.',
            ],
        ] );

    expect( orderIn( $columns['printing'] ) )->toBe( [ 'P1' ] );

    $this->withHeaders( [ 'X-Inertia' => 'true' ] )
        ->post( moveUrl( $board, $orders[0] ), [ 'column' => $columns['cancelled']->id, 'position' => 'top' ] )
        ->assertSessionHasErrors( [ 'confirmed' => 'Move order P1 to Cancelled?' ] );

    expect( orderIn( $columns['printing'] ) )->toBe( [ 'P1' ] );

    $this->flushHeaders()
        ->postJson( moveUrl( $board, $orders[0] ), [ 'column' => $columns['cancelled']->id, 'position' => 'top', 'confirmed' => true ] )
        ->assertOk()
        ->assertJson( [ 'status' => 'moved' ] );

    expect( orderIn( $columns['cancelled'] ) )->toBe( [ 'P1' ] )
        ->and( $orders[0]->fresh()->system_status )->toBe( 'cancelled' );
} );

it( 'reorders within an exit column without asking again', function (): void {
    [ $board, $columns ] = movesBoard( 0 );
    $first               = addCard( $columns['cancelled'], [ 'order_number' => 'C1', 'system_status' => 'cancelled' ], [ 'position' => 0 ] )->order;
    addCard( $columns['cancelled'], [ 'order_number' => 'C2', 'system_status' => 'cancelled' ], [ 'position' => 1 ] );

    $this->postJson( moveUrl( $board, $first ), [ 'column' => $columns['cancelled']->id, 'position' => 'bottom' ] )->assertOk();

    expect( orderIn( $columns['cancelled'] ) )->toBe( [ 'C2', 'C1' ] );
} );

it( 'validates the column, the position, and the card to place next to', function (): void {
    [ $board, , $orders ] = movesBoard( 1 );

    $this->postJson( moveUrl( $board, $orders[0] ), [] )
        ->assertUnprocessable()
        ->assertJsonValidationErrors( [ 'column', 'position' ] );

    $this->postJson( moveUrl( $board, $orders[0] ), [ 'column' => 1, 'position' => 'sideways' ] )->assertJsonValidationErrors( [ 'position' ] );
    $this->postJson( moveUrl( $board, $orders[0] ), [ 'column' => 1, 'position' => 'after' ] )->assertJsonValidationErrors( [ 'after_order' ] );
    $this->postJson( moveUrl( $board, $orders[0] ), [ 'column' => 1, 'position' => 'before' ] )->assertJsonValidationErrors( [ 'before_order' ] );
} );

it( 'requires kanbanCard.move to move a card', function (): void {
    [ $board, $columns, $orders ] = movesBoard( 1 );
    denyAbilities( [ 'kanbanCard.move' ] );

    $this->postJson( moveUrl( $board, $orders[0] ), [ 'column' => $columns['packing']->id, 'position' => 'top' ] )
        ->assertForbidden()
        ->assertJson( [ 'message' => 'You are not allowed to do that.' ] );

    expect( orderIn( $columns['printing'] ) )->toBe( [ 'P1' ] );
} );

it( 'requires kanbanBoard.view, and hides a switched-off board from people who can\'t edit it', function (): void {
    [ $board, $columns, $orders ] = movesBoard( 1 );

    denyAbilities( [ 'kanbanBoard.view' ] );
    $this->postJson( moveUrl( $board, $orders[0] ), [ 'column' => $columns['packing']->id, 'position' => 'top' ] )->assertForbidden();

    grantAbilities( [ 'kanbanBoard.view' ] );
    denyAbilities( [ 'kanbanBoard.update' ] );
    $board->update( [ 'is_active' => false ] );
    $this->postJson( moveUrl( $board, $orders[0] ), [ 'column' => $columns['packing']->id, 'position' => 'top' ] )->assertNotFound();
} );

it( 'counts a move toward the mutation limiter', function (): void {
    [ $board, $columns, $orders ] = movesBoard( 1 );
    config()->set( 'artisanpack.ecommerce.rate_limits.admin.mutate.per_user', 1 );

    $this->postJson( moveUrl( $board, $orders[0] ), [ 'column' => $columns['packing']->id, 'position' => 'top' ] )->assertOk();
    $this->postJson( moveUrl( $board, $orders[0] ), [ 'column' => $columns['printing']->id, 'position' => 'top' ] )->assertStatus( 429 );

    Illuminate\Support\Facades\RateLimiter::clear( 'ecommerce.admin.mutate' );
} );

it( 'opens "Move to…" with the current column marked and full columns flagged', function (): void {
    [ $board, $columns, $orders ] = movesBoard( 2 );
    $columns['packing']->update( [ 'wip_limit' => 1 ] );
    addCard( $columns['packing'], [ 'order_number' => 'K1', 'system_status' => 'processing' ] );

    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.cards.move-options', [ 'board' => $board->id, 'order' => $orders[0]->id ] ) )
        ->assertOk()
        ->assertJson( [
            'number'          => 'P1',
            'currentColumnId' => $columns['printing']->id,
            'columnId'        => $columns['printing']->id,
            'columns'         => [
                [ 'id' => $columns['printing']->id, 'name' => 'Printing (current column)', 'disabled' => false ],
                [ 'id' => $columns['packing']->id, 'name' => 'Packing (at its WIP limit)', 'disabled' => true ],
                [ 'id' => $columns['cancelled']->id, 'name' => 'Cancelled', 'disabled' => false ],
            ],
            'cards'           => [ [ 'id' => $orders[1]->id ] ],
            'cardsTruncated'  => false,
        ] )
        ->assertJsonPath( 'cards.0.name', fn ( string $name ): bool => str_starts_with( $name, 'Order P2 · ' ) );
} );

it( 'lists the chosen column\'s cards in "Move to…", and says when the list is cut short', function (): void {
    [ $board, $columns, $orders ] = movesBoard( 1 );

    for ( $i = 0; $i < 52; $i++ ) {
        addCard( $columns['packing'], [ 'system_status' => 'processing' ], [ 'position' => $i ] );
    }

    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.cards.move-options', [ 'board' => $board->id, 'order' => $orders[0]->id, 'column' => $columns['packing']->id ] ) )
        ->assertOk()
        ->assertJsonPath( 'columnId', $columns['packing']->id )
        ->assertJsonCount( 50, 'cards' )
        ->assertJsonPath( 'cardsTruncated', true );
} );

it( 'does not open "Move to…" for a card that is not on the board, or without kanbanCard.move', function (): void {
    [ $board ] = movesBoard( 0 );
    $stranger  = Order::factory()->create();

    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.cards.move-options', [ 'board' => $board->id, 'order' => $stranger->id ] ) )
        ->assertNotFound()
        ->assertJson( [ 'message' => 'This order is no longer on this board.' ] );

    denyAbilities( [ 'kanbanCard.move' ] );

    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.cards.move-options', [ 'board' => $board->id, 'order' => $stranger->id ] ) )->assertForbidden();
} );

it( 'sends column labels in refusal toasts as plain text', function (): void {
    [ $board, $columns, $orders ] = movesBoard( 2 );
    $columns['packing']->update( [ 'wip_limit' => 1, 'label_override' => '<b>Packing</b>' ] );

    $this->postJson( moveUrl( $board, $orders[0] ), [ 'column' => $columns['packing']->id, 'position' => 'top' ] )->assertOk();

    $this->postJson( moveUrl( $board, $orders[1] ), [ 'column' => $columns['packing']->id, 'position' => 'top' ] )
        ->assertJson( [ 'message' => '<b>Packing</b> is at its WIP limit.' ] );
} );

it( 'shows the moved card in its new column on the next page load', function (): void {
    [ $board, $columns, $orders ] = movesBoard( 1 );

    $this->postJson( moveUrl( $board, $orders[0] ), [ 'column' => $columns['packing']->id, 'position' => 'top' ] )->assertOk();

    $this->get( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id ] ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'columns.0.cards', [] )
            ->where( 'columns.1.cards.0.number', 'P1' ) );
} );
