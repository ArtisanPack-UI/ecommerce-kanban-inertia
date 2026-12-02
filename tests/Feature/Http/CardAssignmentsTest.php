<?php

declare( strict_types=1 );

use ArtisanPackUI\Ecommerce\Events\KanbanBoardAssignmentAdded;
use ArtisanPackUI\Ecommerce\Events\KanbanBoardAssignmentRemoved;
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use ArtisanPackUI\Ecommerce\Models\Order;
use ArtisanPackUI\Ecommerce\Models\OrderBoardAssignment;
use ArtisanPackUI\Ecommerce\Services\KanbanRoutingService;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Toasts;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;

beforeEach( function (): void {
    grantAbilities( [ 'kanbanBoard.viewAny', 'kanbanBoard.view', 'kanbanBoard.update', 'kanbanCard.move', 'order.view' ] );
    $this->actingAs( makeUser() );
} );

/**
 * A Production board with Printing and Packing columns (processing).
 *
 * @return array{0: KanbanBoard, 1: Illuminate\Support\Collection<int, KanbanColumn>}
 */
function assignmentBoard(): array
{
    [ $board, $columns ] = makeBoard( [ [ 'cards' => 0, 'label_override' => 'Printing' ], [ 'cards' => 0, 'label_override' => 'Packing' ] ], [ 'name' => 'Production' ] );

    foreach ( $columns as $column ) {
        $column->substatus->update( [ 'system_status' => 'processing' ] );
    }

    return [ $board, $columns ];
}

/**
 * The sub-status an order sits in on a board, or null when it isn't on it.
 *
 * @return int|null
 */
function onBoardIn( Order $order, KanbanBoard $board ): ?int
{
    $substatus = OrderBoardAssignment::query()->active()->where( 'order_id', $order->id )->where( 'board_id', $board->id )->value( 'substatus_id' );

    return null === $substatus ? null : (int) $substatus;
}

/**
 * Puts an existing order on a column's board.
 *
 * @return OrderBoardAssignment
 */
function placeOrder( Order $order, KanbanColumn $column ): OrderBoardAssignment
{
    return OrderBoardAssignment::factory()->create( [ 'order_id' => $order->id, 'board_id' => $column->board_id, 'substatus_id' => $column->substatus_id ] );
}

it( 'searches orders that are not on the board, with the columns they can go in', function (): void {
    [ $board, $columns ] = assignmentBoard();
    $reprint             = Order::factory()->create( [ 'order_number' => 'R-2001', 'system_status' => 'processing', 'total_amount' => 1250, 'currency' => 'USD', 'placed_at' => null ] );
    placeOrder( Order::factory()->create( [ 'order_number' => 'R-2002' ] ), $columns[0] );

    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.orders.search', [ 'board' => $board->id, 'q' => 'r-20' ] ) )
        ->assertOk()
        ->assertJsonCount( 1, 'results' )
        ->assertJsonPath( 'results.0.id', $reprint->id )
        ->assertJsonPath( 'results.0.name', fn ( string $name ): bool => str_starts_with( $name, 'Order R-2001 · ' ) )
        ->assertJsonPath( 'results.0.description', '$12.50' )
        ->assertJsonPath( 'columns', [
            [ 'id' => '', 'name' => 'Entry column (automatic)' ],
            [ 'id' => $columns[0]->id, 'name' => 'Printing' ],
            [ 'id' => $columns[1]->id, 'name' => 'Packing' ],
        ] );

    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.orders.search', [ 'board' => $board->id ] ) )->assertJsonPath( 'results', [] );
} );

it( 'adds an order to the entry column, as the acting user', function (): void {
    Event::fake( [ KanbanBoardAssignmentAdded::class ] );
    [ $board, $columns ] = assignmentBoard();
    $reprint             = Order::factory()->create( [ 'order_number' => 'R-2001', 'system_status' => 'processing' ] );

    $this->postJson( route( 'artisanpack.ecommerce.kanban.boards.cards.store', [ 'board' => $board->id ] ), [ 'order' => $reprint->id ] )
        ->assertOk()
        ->assertJson( [ 'status' => 'added', 'message' => 'Order R-2001 added to this board.', 'orderId' => $reprint->id ] );

    expect( onBoardIn( $reprint, $board ) )->toBe( $columns[0]->substatus_id );
    Event::assertDispatched( KanbanBoardAssignmentAdded::class, fn ( KanbanBoardAssignmentAdded $event ): bool => auth()->id() === $event->actorUserId );
} );

it( 'adds an order to a chosen column, and goes back to the board with a toast', function (): void {
    [ $board, $columns ] = assignmentBoard();
    $order               = Order::factory()->create( [ 'order_number' => 'R-3001', 'system_status' => 'processing' ] );
    $boardUrl            = route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id ] );

    $this->from( $boardUrl )
        ->withHeaders( [ 'X-Inertia' => 'true' ] )
        ->post( route( 'artisanpack.ecommerce.kanban.boards.cards.store', [ 'board' => $board->id ] ), [ 'order' => $order->id, 'column' => $columns[1]->id ] )
        ->assertStatus( 303 )
        ->assertRedirect( $boardUrl );

    expect( onBoardIn( $order, $board ) )->toBe( $columns[1]->substatus_id )
        ->and( Toasts::pull() )->toBe( [ [ 'title' => 'Order R-3001 added to this board.', 'description' => null, 'color' => 'success' ] ] );
} );

it( 'validates the order and column', function (): void {
    [ $board ]          = assignmentBoard();
    [ , $otherColumns ] = makeBoard( [ 0 ] );
    $order              = Order::factory()->create();

    $this->postJson( route( 'artisanpack.ecommerce.kanban.boards.cards.store', [ 'board' => $board->id ] ), [] )->assertJsonValidationErrors( [ 'order' ] );
    $this->postJson( route( 'artisanpack.ecommerce.kanban.boards.cards.store', [ 'board' => $board->id ] ), [ 'order' => $order->id, 'column' => $otherColumns[0]->id ] )->assertJsonValidationErrors( [ 'column' ] );
    $this->postJson( route( 'artisanpack.ecommerce.kanban.boards.cards.store', [ 'board' => $board->id ] ), [ 'order' => 999999 ] )
        ->assertJsonValidationErrors( [ 'order' => 'That order no longer exists.' ] );
} );

it( 'maps engine refusals to messages', function (): void {
    [ $board, $columns ] = assignmentBoard();
    $cancelled           = Order::factory()->create( [ 'system_status' => 'cancelled' ] );

    $this->postJson( route( 'artisanpack.ecommerce.kanban.boards.cards.store', [ 'board' => $board->id ] ), [ 'order' => $cancelled->id, 'column' => $columns[1]->id ] )
        ->assertUnprocessable()
        ->assertJson( [ 'status' => 'rejected', 'message' => 'Packing cannot hold this order at its current status.' ] );

    expect( onBoardIn( $cancelled, $board ) )->toBeNull();

    [ $empty ] = makeBoard( [] );

    $this->postJson( route( 'artisanpack.ecommerce.kanban.boards.cards.store', [ 'board' => $empty->id ] ), [ 'order' => $cancelled->id ] )
        ->assertJson( [ 'message' => 'This board has no column that can hold this order.' ] );
} );

it( 'says an order is already on the board instead of adding it again', function (): void {
    [ $board, $columns ] = assignmentBoard();
    $order               = Order::factory()->create( [ 'order_number' => 'A-1' ] );
    placeOrder( $order, $columns[0] );

    $this->postJson( route( 'artisanpack.ecommerce.kanban.boards.cards.store', [ 'board' => $board->id ] ), [ 'order' => $order->id, 'column' => $columns[1]->id ] )
        ->assertOk()
        ->assertJson( [ 'status' => 'unchanged', 'message' => 'Order A-1 is already on Production.' ] );

    expect( onBoardIn( $order, $board ) )->toBe( $columns[0]->substatus_id );
} );

it( 'only finds and adds orders the user may view', function (): void {
    [ $board ] = assignmentBoard();
    $visible   = Order::factory()->create( [ 'order_number' => 'V-1', 'system_status' => 'processing' ] );
    $hidden    = Order::factory()->create( [ 'order_number' => 'V-2', 'system_status' => 'processing' ] );

    Gate::define( 'ecommerce.order.view', fn ( $user, $order = null ): bool => ! ( $order instanceof Order && $order->is( $hidden ) ) );

    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.orders.search', [ 'board' => $board->id, 'q' => 'V-' ] ) )
        ->assertJsonPath( 'results.*.id', [ $visible->id ] );

    $this->postJson( route( 'artisanpack.ecommerce.kanban.boards.cards.store', [ 'board' => $board->id ] ), [ 'order' => $hidden->id ] )
        ->assertJsonValidationErrors( [ 'order' ] );

    expect( onBoardIn( $hidden, $board ) )->toBeNull();
} );

it( 'removes a card after confirmation, once per token', function (): void {
    Event::fake( [ KanbanBoardAssignmentRemoved::class ] );
    [ $board, $columns ] = assignmentBoard();
    $card                = addCard( $columns[0], [ 'order_number' => 'D-1', 'system_status' => 'processing' ] );
    $parameters          = [ 'board' => $board->id, 'order' => $card->order_id ];

    $token = $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.cards.removal', $parameters ) )
        ->assertOk()
        ->assertJsonPath( 'number', 'D-1' )
        ->json( 'token' );

    $this->deleteJson( route( 'artisanpack.ecommerce.kanban.boards.cards.destroy', $parameters ), [ 'token' => $token ] )
        ->assertOk()
        ->assertJson( [ 'status' => 'removed', 'message' => 'Order D-1 removed from this board.' ] );

    expect( onBoardIn( $card->order, $board ) )->toBeNull();
    Event::assertDispatchedTimes( KanbanBoardAssignmentRemoved::class, 1 );

    // A replayed token changes nothing.
    app( KanbanRoutingService::class )->assign( $card->order, $board, $columns[0] );

    $this->deleteJson( route( 'artisanpack.ecommerce.kanban.boards.cards.destroy', $parameters ), [ 'token' => $token ] )
        ->assertOk()
        ->assertJson( [ 'status' => 'unchanged', 'message' => 'That action was already submitted. Nothing was changed the second time.' ] );

    expect( onBoardIn( $card->order, $board ) )->not->toBeNull();
} );

it( 'refuses a removal with a token for another card or a forged one', function (): void {
    [ $board, $columns ] = assignmentBoard();
    $first               = addCard( $columns[0] );
    $second              = addCard( $columns[0] );

    $token = $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.cards.removal', [ 'board' => $board->id, 'order' => $first->order_id ] ) )->json( 'token' );

    $this->deleteJson( route( 'artisanpack.ecommerce.kanban.boards.cards.destroy', [ 'board' => $board->id, 'order' => $second->order_id ] ), [ 'token' => $token ] )
        ->assertUnprocessable()
        ->assertJson( [ 'status' => 'expired', 'message' => 'This action has expired. Reload the page and try again.' ] );

    $this->deleteJson( route( 'artisanpack.ecommerce.kanban.boards.cards.destroy', [ 'board' => $board->id, 'order' => $first->order_id ] ), [ 'token' => 'forged.123.abc' ] )
        ->assertJson( [ 'status' => 'expired' ] );

    $this->deleteJson( route( 'artisanpack.ecommerce.kanban.boards.cards.destroy', [ 'board' => $board->id, 'order' => $first->order_id ] ), [] )
        ->assertJsonValidationErrors( [ 'token' ] );

    expect( onBoardIn( $second->order, $board ) )->not->toBeNull();
} );

it( 'refuses a removal for a card that is not on the board', function (): void {
    [ $board ] = assignmentBoard();
    $stranger  = Order::factory()->create();

    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.cards.removal', [ 'board' => $board->id, 'order' => $stranger->id ] ) )
        ->assertNotFound()
        ->assertJson( [ 'message' => 'This order is no longer on this board.' ] );

    $this->deleteJson( route( 'artisanpack.ecommerce.kanban.boards.cards.destroy', [ 'board' => $board->id, 'order' => $stranger->id ] ), [ 'token' => 'x' ] )
        ->assertUnprocessable()
        ->assertJson( [ 'message' => 'This order is no longer on this board.' ] );
} );

it( 'refuses every assignment action without kanbanBoard.update', function (): void {
    [ $board, $columns ] = assignmentBoard();
    $card                = addCard( $columns[0] );
    $order               = Order::factory()->create();
    denyAbilities( [ 'kanbanBoard.update' ] );

    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.orders.search', [ 'board' => $board->id, 'q' => 'x' ] ) )->assertForbidden();
    $this->postJson( route( 'artisanpack.ecommerce.kanban.boards.cards.store', [ 'board' => $board->id ] ), [ 'order' => $order->id ] )->assertForbidden();
    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.cards.removal', [ 'board' => $board->id, 'order' => $card->order_id ] ) )->assertForbidden();
    $this->deleteJson( route( 'artisanpack.ecommerce.kanban.boards.cards.destroy', [ 'board' => $board->id, 'order' => $card->order_id ] ), [ 'token' => 'x' ] )->assertForbidden();

    expect( onBoardIn( $order, $board ) )->toBeNull()
        ->and( onBoardIn( $card->order, $board ) )->not->toBeNull();
} );

it( 'leaves the token usable when a removal fails part-way, so a retry removes the card', function (): void {
    [ $board, $columns ] = assignmentBoard();
    $card                = addCard( $columns[0], [ 'order_number' => 'F-1', 'system_status' => 'processing' ] );
    $parameters          = [ 'board' => $board->id, 'order' => $card->order_id ];
    $token               = $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.cards.removal', $parameters ) )->json( 'token' );

    $service = app( KanbanRoutingService::class );

    $this->mock( KanbanRoutingService::class )
        ->shouldReceive( 'remove' )
        ->andThrow( new RuntimeException( 'Database went away.' ) );

    $this->deleteJson( route( 'artisanpack.ecommerce.kanban.boards.cards.destroy', $parameters ), [ 'token' => $token ] )->assertServerError();

    expect( onBoardIn( $card->order, $board ) )->not->toBeNull();

    $this->app->instance( KanbanRoutingService::class, $service );

    $this->deleteJson( route( 'artisanpack.ecommerce.kanban.boards.cards.destroy', $parameters ), [ 'token' => $token ] )
        ->assertOk()
        ->assertJson( [ 'status' => 'removed' ] );

    expect( onBoardIn( $card->order, $board ) )->toBeNull();
} );

it( 'finds an order the user may view behind more than a page of ones they may not', function (): void {
    [ $board ] = assignmentBoard();
    $visible   = Order::factory()->create( [ 'order_number' => 'S-0000', 'system_status' => 'processing' ] );

    for ( $i = 1; $i <= 55; $i++ ) {
        Order::factory()->create( [ 'order_number' => sprintf( 'S-%04d', $i ), 'system_status' => 'processing' ] );
    }

    Gate::define( 'ecommerce.order.view', fn ( $user, $order = null ): bool => ! ( $order instanceof Order ) || $order->is( $visible ) );

    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.orders.search', [ 'board' => $board->id, 'q' => 'S-' ] ) )
        ->assertOk()
        ->assertJsonPath( 'results.*.id', [ $visible->id ] );
} );
