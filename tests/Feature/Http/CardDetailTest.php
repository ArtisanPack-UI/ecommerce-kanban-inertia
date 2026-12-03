<?php

declare( strict_types=1 );

use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\Order;
use ArtisanPackUI\Ecommerce\Models\OrderBoardAssignment;
use ArtisanPackUI\Ecommerce\Models\OrderItem;
use ArtisanPackUI\Ecommerce\Models\OrderTimelineEntry;
use ArtisanPackUI\EcommerceKanbanInertia\Support\CardActions;
use ArtisanPackUI\EcommerceKanbanInertia\Support\CardDetailPresenter;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Statuses;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Toasts;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach( function (): void {
    grantAbilities( [ 'kanbanBoard.viewAny', 'kanbanBoard.view', 'order.view', 'kanbanCard.move' ] );
    $this->actingAs( makeUser() );
} );

/**
 * A Production board with order 1042 in Printing (and on a Shipping board
 * too, in Awaiting label).
 *
 * @return array{0: KanbanBoard, 1: Order}
 */
function detailOrder(): array
{
    [ $board, $columns ]   = makeBoard( [ [ 'cards' => 0, 'label_override' => 'Printing' ] ], [ 'name' => 'Production' ] );
    [ , $shippingColumns ] = makeBoard( [ [ 'cards' => 0, 'label_override' => 'Awaiting label' ] ], [ 'name' => 'Shipping' ] );

    $order = Order::factory()->create( [
        'order_number'       => '1042',
        'email'              => 'jane@example.test',
        'phone'              => '+1 555 0100',
        'system_status'      => 'processing',
        'payment_status'     => 'paid',
        'fulfillment_status' => 'unfulfilled',
        'currency'           => 'USD',
        'subtotal_amount'    => 12_000,
        'shipping_amount'    => 400,
        'tax_amount'         => 0,
        'total_amount'       => 12_400,
        'total_currency'     => 'USD',
        'shipping_address'   => [ 'first_name' => 'Jane', 'last_name' => 'Doe', 'address1' => '1 Main St', 'city' => 'Springfield', 'region_code' => 'IL', 'postal_code' => '62701', 'country_code' => 'us' ],
        'billing_address'    => [ 'first_name' => 'Jane', 'last_name' => 'Doe' ],
    ] );

    OrderItem::factory()->create( [ 'order_id' => $order->id, 'product_snapshot' => [ 'name' => 'Tour shirt', 'sku' => 'SHIRT-L', 'variant_name' => 'Large' ], 'quantity' => 2, 'total_amount' => 12_000, 'total_currency' => 'USD' ] );
    OrderTimelineEntry::query()->create( [ 'order_id' => $order->id, 'event_type' => 'order.placed', 'payload' => [] ] );
    OrderTimelineEntry::query()->create( [ 'order_id' => $order->id, 'event_type' => 'order.substatus_changed', 'payload' => [ 'to_id' => $columns[0]->substatus_id, 'board_id' => $board->id ] ] );

    foreach ( [ $columns[0], $shippingColumns[0] ] as $column ) {
        OrderBoardAssignment::factory()->create( [ 'order_id' => $order->id, 'board_id' => $column->board_id, 'substatus_id' => $column->substatus_id ] );
    }

    return [ $board, $order ];
}

/**
 * The detail route of a card.
 *
 * @return string
 */
function detailUrl( KanbanBoard $board, int $orderId, array $query = [] ): string
{
    return kanbanRoute( 'boards.cards.show', [ 'board' => $board->id, 'order' => $orderId, ...$query ] );
}

it( 'serves the order summary for the slide-out', function (): void {
    [ $board, $order ] = detailOrder();

    $response = $this->getJson( detailUrl( $board, $order->id ) )
        ->assertOk()
        ->assertJsonPath( 'detail.orderId', $order->id )
        ->assertJsonPath( 'detail.number', '1042' )
        ->assertJsonPath( 'detail.status', 'Processing' )
        ->assertJsonPath( 'detail.column', 'Printing' )
        ->assertJsonPath( 'detail.customer', 'Jane Doe' )
        ->assertJsonPath( 'detail.email', 'jane@example.test' )
        ->assertJsonPath( 'detail.phone', '+1 555 0100' )
        ->assertJsonPath( 'detail.shipping', [ 'Jane Doe', '1 Main St', 'Springfield, IL 62701', 'US' ] )
        ->assertJsonPath( 'detail.lines', [ [ 'name' => 'Tour shirt', 'variant' => 'Large', 'sku' => 'SHIRT-L', 'quantity' => 2, 'total' => '$120.00' ] ] )
        ->assertJsonPath( 'detail.totals', [
            [ 'label' => 'Subtotal', 'value' => '$120.00', 'strong' => false ],
            [ 'label' => 'Shipping', 'value' => '$4.00', 'strong' => false ],
            [ 'label' => 'Tax', 'value' => '$0.00', 'strong' => false ],
            [ 'label' => 'Total', 'value' => '$124.00', 'strong' => true ],
        ] )
        ->assertJsonPath( 'detail.payment.label', 'Paid' )
        ->assertJsonPath( 'detail.fulfillment.label', 'Unfulfilled' )
        ->assertJsonPath( 'detail.boards', [ [ 'board' => 'Shipping', 'column' => 'Awaiting label' ] ] )
        ->assertJsonPath( 'detail.adminUrl', null )
        ->assertJsonPath( 'can', [ 'move' => true, 'remove' => false ] )
        ->assertJsonPath( 'urls.self', detailUrl( $board, $order->id ) )
        ->assertJsonPath( 'urls.move', kanbanRoute( 'boards.cards.move', [ 'board' => $board->id, 'order' => $order->id ] ) )
        ->assertJsonPath( 'urls.remove', null );

    expect( array_column( $response->json( 'detail.timeline' ), 'text' ) )->toBe( [ 'Moved to Printing', 'Order placed' ] );
} );

it( 'gives the card an Open action that loads the slide-out, with a ?card= link fallback', function (): void {
    [ $board, $order ] = detailOrder();

    $this->get( kanbanRoute( 'boards.show', [ 'board' => $board->id ] ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'columns.0.cards.0.urls.detail', detailUrl( $board, $order->id ) )
            ->where( 'columns.0.cards.0.actions.0.key', 'open' )
            ->where( 'columns.0.cards.0.actions.0.event', CardActions::OPEN_EVENT )
            ->where( 'columns.0.cards.0.actions.0.url', kanbanRoute( 'boards.show', [ 'board' => $board->id, 'card' => $order->id ] ) )
            ->where( 'cardDetail', null ) );
} );

it( 'opens from ?card= on the board URL', function (): void {
    [ $board, $order ] = detailOrder();

    $this->get( kanbanRoute( 'boards.show', [ 'board' => $board->id, 'card' => $order->id ] ) )
        ->assertOk()
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'cardDetail.detail.orderId', $order->id )
            ->where( 'cardDetail.detail.customer', 'Jane Doe' )
            ->where( 'ecommerceKanban.toasts', [] ) );
} );

it( 'needs order.view and the order on this board', function (): void {
    [ $board, $order ] = detailOrder();
    $stranger          = Order::factory()->create();

    $this->getJson( detailUrl( $board, $stranger->id ) )->assertNotFound()->assertJson( [ 'status' => 'rejected', 'message' => 'This order is not on this board.' ] );
    $this->getJson( detailUrl( $board, 999999 ) )->assertNotFound();

    $this->get( kanbanRoute( 'boards.show', [ 'board' => $board->id, 'card' => $stranger->id ] ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'cardDetail', null )
            ->where( 'ecommerceKanban.toasts', [ [ 'title' => 'This order is not on this board.', 'description' => null, 'color' => 'error' ] ] ) );

    denyAbilities( [ 'order.view' ] );

    $this->getJson( detailUrl( $board, $order->id ) )->assertForbidden()->assertJson( [ 'message' => 'You are not allowed to view this order.' ] );

    $this->get( kanbanRoute( 'boards.show', [ 'board' => $board->id, 'card' => $order->id ] ) )
        ->assertOk()
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'cardDetail', null )
            ->where( 'ecommerceKanban.toasts.0.title', 'You are not allowed to view this order.' ) );
} );

it( 'ignores a ?card= that is not an order id', function (): void {
    [ $board ] = detailOrder();

    $this->get( kanbanRoute( 'boards.show', [ 'board' => $board->id, 'card' => 'nope' ] ) )
        ->assertOk()
        ->assertInertia( fn ( Assert $page ) => $page->where( 'cardDetail', null )->where( 'ecommerceKanban.toasts.0.title', 'This order is not on this board.' ) );
} );

it( 'treats a card the card query hides as not on the board', function (): void {
    [ $board, $order ] = detailOrder();

    addFilter( 'ap.ecommerce.kanban.cardQuery', function ( $query ) use ( $order ) {
        $query->where( $query->qualifyColumn( 'order_id' ), '!=', $order->id );

        return $query;
    } );

    $this->getJson( detailUrl( $board, $order->id ) )->assertNotFound();
} );

it( 'hands Move to… and Remove from board to the board only for users who may', function (): void {
    [ $board, $order ] = detailOrder();

    grantAbilities( [ 'kanbanBoard.update' ] );

    $this->getJson( detailUrl( $board, $order->id ) )
        ->assertJsonPath( 'can', [ 'move' => true, 'remove' => true ] )
        ->assertJsonPath( 'urls.removal', kanbanRoute( 'boards.cards.removal', [ 'board' => $board->id, 'order' => $order->id ] ) );

    denyAbilities( [ 'kanbanCard.move', 'kanbanBoard.update' ] );

    $this->getJson( detailUrl( $board, $order->id ) )
        ->assertJsonPath( 'can', [ 'move' => false, 'remove' => false ] )
        ->assertJsonPath( 'urls.move', null )
        ->assertJsonPath( 'urls.moveOptions', null )
        ->assertJsonPath( 'urls.removal', null );
} );

it( 'links to the admin order screen only when the admin is installed', function (): void {
    [ $board, $order ] = detailOrder();

    $this->getJson( detailUrl( $board, $order->id ) )->assertJsonPath( 'detail.adminUrl', null );

    Route::get( 'admin/orders/{order}', static fn (): string => 'order' )->name( 'artisanpack.ecommerce.admin.orders.show' );
    Route::getRoutes()->refreshNameLookups();

    $this->getJson( detailUrl( $board, $order->id ) )->assertJsonPath( 'detail.adminUrl', url( 'admin/orders/' . $order->id ) );
} );

it( 'is denied without kanbanBoard.view, and missing on a switched-off board for viewers', function (): void {
    [ $board, $order ] = detailOrder();

    denyAbilities( [ 'kanbanBoard.view' ] );
    $this->getJson( detailUrl( $board, $order->id ) )->assertForbidden();

    grantAbilities( [ 'kanbanBoard.view' ] );
    $board->update( [ 'is_active' => false ] );
    $this->getJson( detailUrl( $board, $order->id ) )->assertNotFound();
} );

it( 'describes the engine automation timeline entries in words', function ( string $type, array $payload, string $text ): void {
    expect( CardDetailPresenter::describe( $type, $payload ) )->toBe( $text );
} )->with( [
    'fired'         => [ 'kanban.automation_fired', [ 'trigger_key' => 'update-order-field' ], 'Automation ran: Update an order field' ],
    'failed'        => [ 'kanban.automation_failed', [ 'trigger_key' => 'gone' ], 'Automation failed: Unavailable trigger (gone)' ],
    'field updated' => [ 'kanban.order_field_updated', [ 'field' => 'meta.priority' ], 'Order field meta.priority updated' ],
] );

it( 'lists only the other boards the viewer can see', function (): void {
    [ $board, $order ] = detailOrder();

    Gate::define( 'ecommerce.kanbanBoard.view', static fn ( $user, $subject = null ): bool => ! ( $subject instanceof KanbanBoard && 'Shipping' === $subject->name ) );

    expect( CardDetailPresenter::present( $order->load( 'items' ), $board, auth()->user() )['boards'] )->toBe( [] );

    $this->getJson( detailUrl( $board, $order->id ) )->assertJsonPath( 'detail.boards', [] );
} );

it( 'names only boards the viewer can see in the timeline', function (): void {
    [ $board, $order ] = detailOrder();
    [ $fraud ]         = makeBoard( [ [ 'cards' => 0, 'label_override' => 'Fraud check' ] ], [ 'name' => 'Fraud review', 'key' => 'fraud-review' ] );
    $shipping          = KanbanBoard::query()->where( 'name', 'Shipping' )->firstOrFail();
    $fraudColumn       = $fraud->columns()->firstOrFail();

    OrderTimelineEntry::query()->create( [ 'order_id' => $order->id, 'event_type' => 'kanban.assignment_added', 'payload' => [ 'board_id' => $fraud->id, 'board_key' => 'fraud-review', 'substatus_id' => $fraudColumn->substatus_id ] ] );
    OrderTimelineEntry::query()->create( [ 'order_id' => $order->id, 'event_type' => 'order.substatus_changed', 'payload' => [ 'to_id' => $fraudColumn->substatus_id, 'board_id' => $fraud->id ] ] );
    OrderTimelineEntry::query()->create( [ 'order_id' => $order->id, 'event_type' => 'kanban.assignment_removed', 'payload' => [ 'board_id' => $fraud->id, 'board_key' => 'fraud-review', 'substatus_id' => $fraudColumn->substatus_id ] ] );
    OrderTimelineEntry::query()->create( [ 'order_id' => $order->id, 'event_type' => 'kanban.assignment_added', 'payload' => [ 'board_id' => $shipping->id, 'board_key' => (string) $shipping->key, 'substatus_id' => 1 ] ] );

    Gate::define( 'ecommerce.kanbanBoard.view', static fn ( $user, $subject = null ): bool => ! ( $subject instanceof KanbanBoard && $subject->is( $fraud ) ) );

    $texts = array_column( CardDetailPresenter::timeline( $order, auth()->user() ), 'text' );

    expect( $texts )->toContain( 'Added to another board' )
        ->and( $texts )->toContain( 'Removed from another board' )
        ->and( $texts )->toContain( 'Added to board Shipping' )
        ->and( implode( ' ', $texts ) )->not->toContain( 'fraud-review' )
        ->and( implode( ' ', $texts ) )->not->toContain( 'Fraud' );

    $json = $this->getJson( detailUrl( $board, $order->id ) )->getContent();

    expect( $json )->not->toContain( 'fraud-review' )->and( $json )->not->toContain( 'Fraud check' );
} );

it( 'says "another board" for a board that has since been deleted', function (): void {
    [ , $order ] = detailOrder();

    OrderTimelineEntry::query()->create( [ 'order_id' => $order->id, 'event_type' => 'kanban.assignment_removed', 'payload' => [ 'board_id' => 999999, 'board_key' => 'gone-board' ] ] );

    expect( array_column( CardDetailPresenter::timeline( $order, auth()->user() ), 'text' ) )->toContain( 'Removed from another board' );
} );

it( 'announces only a change of status or column, not the whole drawer', function (): void {
    [ $board, $order ] = detailOrder();

    $first = $this->getJson( detailUrl( $board, $order->id ) )->assertJsonPath( 'announcement', '' );
    $state = $first->json( 'announcedState' );

    $this->getJson( detailUrl( $board, $order->id, [ 'announced' => $state ] ) )->assertJsonPath( 'announcement', '' );

    $order->update( [ 'system_status' => 'complete' ] );

    $this->getJson( detailUrl( $board, $order->id, [ 'announced' => $state ] ) )
        ->assertJsonPath( 'announcement', 'Order 1042 is now Complete in Printing.' );

    $this->getJson( detailUrl( $board, $order->id, [ 'announced' => '999|Processing|Printing' ] ) )->assertJsonPath( 'announcement', '' );
} );

it( 'sends payment and fulfillment as toned badges and colors the activity markers', function (): void {
    [ $board, $order ] = detailOrder();

    $response = $this->getJson( detailUrl( $board, $order->id ) )
        ->assertJsonPath( 'detail.payment', [ 'label' => 'Paid', 'tone' => 'success', 'color' => 'success', 'icon' => 'o-check-circle', 'toneText' => 'Good' ] )
        ->assertJsonPath( 'detail.fulfillment', [ 'label' => 'Unfulfilled', 'tone' => 'neutral', 'color' => 'neutral', 'icon' => null, 'toneText' => null ] );

    expect( array_column( $response->json( 'detail.timeline' ), 'color' ) )->toBe( [ 'info', 'primary' ] );
} );

it( 'maps payment and fulfillment states to widget tones', function ( string $type, ?string $value, string $tone ): void {
    expect( Statuses::tone( $type, $value ) )->toBe( $tone );
} )->with( [
    [ 'payment', 'paid', 'success' ],
    [ 'payment', 'pending', 'warning' ],
    [ 'payment', 'partially_refunded', 'info' ],
    [ 'payment', 'failed', 'danger' ],
    [ 'payment', 'refunded', 'neutral' ],
    [ 'fulfillment', 'fulfilled', 'success' ],
    [ 'fulfillment', 'partial', 'info' ],
    [ 'fulfillment', 'unfulfilled', 'neutral' ],
    [ 'fulfillment', null, 'neutral' ],
] );

it( 'gives every timeline event a marker, with a plain neutral dot for unknown ones', function (): void {
    expect( CardDetailPresenter::marker( 'kanban.automation_fired' ) )->toBe( [ 'icon' => 'o-bolt', 'color' => 'success' ] )
        ->and( CardDetailPresenter::marker( 'kanban.automation_failed' )['color'] )->toBe( 'error' )
        ->and( CardDetailPresenter::marker( 'order.substatus_changed' )['color'] )->toBe( 'info' )
        ->and( CardDetailPresenter::marker( 'something.else' ) )->toBe( [ 'icon' => null, 'color' => 'neutral' ] );
} );

it( 'links only a valid customer email, encoded so it cannot add mail headers', function (): void {
    [ $board, $order ] = detailOrder();

    $this->getJson( detailUrl( $board, $order->id ) )->assertJsonPath( 'detail.emailHref', 'mailto:jane%40example.test' );

    $order->forceFill( [ 'email' => 'jane@example.test?bcc=evil@example.test' ] )->save();

    $this->getJson( detailUrl( $board, $order->id ) )
        ->assertJsonPath( 'detail.emailHref', null )
        ->assertJsonPath( 'detail.email', 'jane@example.test?bcc=evil@example.test' );
} );

it( 'offers the boards the viewer may add the order to, and their columns', function (): void {
    [ $board, $order ]                = detailOrder();
    [ $wholesale, $wholesaleColumns ] = makeBoard( [ [ 'cards' => 0, 'label_override' => 'Quote' ], [ 'cards' => 0, 'label_override' => 'Invoice' ] ], [ 'name' => 'Wholesale' ] );
    makeBoard( [ 0 ], [ 'name' => 'Archived', 'is_active' => false ] );

    $this->getJson( detailUrl( $board, $order->id ) )->assertJsonPath( 'addBoards', [] );

    grantAbilities( [ 'kanbanBoard.update' ] );

    $this->getJson( detailUrl( $board, $order->id ) )
        ->assertJsonPath( 'addBoards', [ [ 'id' => $wholesale->id, 'name' => 'Wholesale' ] ] );

    $columnsUrl = kanbanRoute( 'boards.cards.assignments.columns', [ 'board' => $board->id, 'order' => $order->id ] );

    $this->getJson( $columnsUrl . '?board=' . $wholesale->id )
        ->assertOk()
        ->assertJsonPath( 'columns', [
            [ 'id' => '', 'name' => 'Entry column (automatic)' ],
            [ 'id' => $wholesaleColumns[0]->id, 'name' => 'Quote' ],
            [ 'id' => $wholesaleColumns[1]->id, 'name' => 'Invoice' ],
        ] );

    // The order is on Shipping already, and a made-up board offers nothing.
    $shipping = KanbanBoard::query()->where( 'name', 'Shipping' )->firstOrFail();

    $this->getJson( $columnsUrl . '?board=' . $shipping->id )->assertJsonPath( 'columns', [] );
    $this->getJson( $columnsUrl . '?board=999999' )->assertJsonPath( 'columns', [] );
    $this->getJson( $columnsUrl )->assertJsonPath( 'columns', [] );
} );

it( 'adds the order to another board, in its entry column or a chosen one', function (): void {
    grantAbilities( [ 'kanbanBoard.update' ] );
    [ $board, $order ]                = detailOrder();
    [ $wholesale, $wholesaleColumns ] = makeBoard( [ [ 'cards' => 0, 'label_override' => 'Quote' ], [ 'cards' => 0, 'label_override' => 'Invoice' ] ], [ 'name' => 'Wholesale' ] );

    foreach ( $wholesaleColumns as $column ) {
        $column->substatus->update( [ 'system_status' => 'processing' ] );
    }

    $url = kanbanRoute( 'boards.cards.assignments.store', [ 'board' => $board->id, 'order' => $order->id ] );

    $this->postJson( $url, [ 'board' => $wholesale->id, 'column' => $wholesaleColumns[1]->id ] )
        ->assertOk()
        ->assertJson( [ 'status' => 'added', 'message' => 'Order 1042 added to Wholesale.', 'orderId' => $order->id ] );

    expect( OrderBoardAssignment::query()->active()->where( 'board_id', $wholesale->id )->where( 'order_id', $order->id )->value( 'substatus_id' ) )->toBe( $wholesaleColumns[1]->substatus_id );

    $this->postJson( $url, [ 'board' => $wholesale->id ] )
        ->assertOk()
        ->assertJson( [ 'status' => 'unchanged', 'message' => 'Order 1042 is already on Wholesale.' ] );
} );

it( 'goes back to the board with a toast after adding to a board from an Inertia visit', function (): void {
    grantAbilities( [ 'kanbanBoard.update' ] );
    [ $board, $order ]                = detailOrder();
    [ $wholesale, $wholesaleColumns ] = makeBoard( [ [ 'cards' => 0, 'label_override' => 'Quote' ] ], [ 'name' => 'Wholesale' ] );
    $wholesaleColumns[0]->substatus->update( [ 'system_status' => 'processing' ] );
    $boardUrl = kanbanRoute( 'boards.show', [ 'board' => $board->id ] );

    $this->from( $boardUrl )
        ->withHeaders( [ 'X-Inertia' => 'true' ] )
        ->post( kanbanRoute( 'boards.cards.assignments.store', [ 'board' => $board->id, 'order' => $order->id ] ), [ 'board' => $wholesale->id ] )
        ->assertStatus( 303 )
        ->assertRedirect( $boardUrl );

    expect( Toasts::pull() )->toBe( [ [ 'title' => 'Order 1042 added to Wholesale.', 'description' => null, 'color' => 'success' ] ] );
} );

it( 'refuses a missing board, a column from another board, and a board the user may not edit', function (): void {
    grantAbilities( [ 'kanbanBoard.update' ] );
    [ $board, $order ]      = detailOrder();
    [ $wholesale ]          = makeBoard( [ 0 ], [ 'name' => 'Wholesale' ] );
    [ $archived ]           = makeBoard( [ 0 ], [ 'name' => 'Archived', 'is_active' => false ] );
    [ , $elsewhereColumns ] = makeBoard( [ 0 ] );
    $url                    = kanbanRoute( 'boards.cards.assignments.store', [ 'board' => $board->id, 'order' => $order->id ] );

    $this->postJson( $url, [] )->assertJsonValidationErrors( [ 'board' => 'Choose a board.' ] );
    $this->postJson( $url, [ 'board' => 999999 ] )->assertJsonValidationErrors( [ 'board' => 'Choose a board.' ] );
    $this->postJson( $url, [ 'board' => $archived->id ] )->assertJsonValidationErrors( [ 'board' => 'Choose a board.' ] );
    $this->postJson( $url, [ 'board' => $wholesale->id, 'column' => $elsewhereColumns[0]->id ] )->assertJsonValidationErrors( [ 'column' => 'Choose a column on that board.' ] );

    Gate::define( 'ecommerce.kanbanBoard.update', static fn ( $user, $subject = null ): bool => ! ( $subject instanceof KanbanBoard && $subject->is( $wholesale ) ) );

    $this->postJson( $url, [ 'board' => $wholesale->id ] )->assertForbidden();

    expect( OrderBoardAssignment::query()->where( 'board_id', $wholesale->id )->exists() )->toBeFalse();
} );

it( 'maps an engine refusal to a message when adding to a board', function (): void {
    grantAbilities( [ 'kanbanBoard.update' ] );
    [ $board, $order ]                = detailOrder();
    [ $wholesale, $wholesaleColumns ] = makeBoard( [ [ 'cards' => 0, 'label_override' => 'Refunds' ] ], [ 'name' => 'Wholesale' ] );
    $wholesaleColumns[0]->substatus->update( [ 'system_status' => 'refunded' ] );

    $this->postJson( kanbanRoute( 'boards.cards.assignments.store', [ 'board' => $board->id, 'order' => $order->id ] ), [ 'board' => $wholesale->id, 'column' => $wholesaleColumns[0]->id ] )
        ->assertUnprocessable()
        ->assertJson( [ 'status' => 'rejected', 'message' => 'Refunds cannot hold this order at its current status.' ] );
} );

it( 'will not add an order the user may not view, or one not on this board', function (): void {
    grantAbilities( [ 'kanbanBoard.update' ] );
    [ $board, $order ] = detailOrder();
    [ $wholesale ]     = makeBoard( [ 0 ], [ 'name' => 'Wholesale' ] );
    $stranger          = Order::factory()->create();

    $this->postJson( kanbanRoute( 'boards.cards.assignments.store', [ 'board' => $board->id, 'order' => $stranger->id ] ), [ 'board' => $wholesale->id ] )->assertNotFound();

    denyAbilities( [ 'order.view' ] );

    $this->postJson( kanbanRoute( 'boards.cards.assignments.store', [ 'board' => $board->id, 'order' => $order->id ] ), [ 'board' => $wholesale->id ] )
        ->assertForbidden()
        ->assertJson( [ 'message' => 'You are not allowed to view this order.' ] );
} );
