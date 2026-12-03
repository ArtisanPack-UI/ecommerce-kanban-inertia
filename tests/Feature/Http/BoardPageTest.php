<?php

declare( strict_types=1 );

use ArtisanPackUI\Ecommerce\Models\KanbanAutomation;
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\Order;
use ArtisanPackUI\Ecommerce\Models\OrderBoardAssignment;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Hooks;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach( function (): void {
    grantAbilities( [ 'kanbanBoard.viewAny', 'kanbanBoard.view' ] );
    $this->actingAs( makeUser() );
} );

afterEach( function (): void {
    removeAllFilters( Hooks::BOARD_TOOLBAR );
    removeAllFilters( Hooks::CARD_ACTIONS );
    removeAllFilters( Hooks::CARD_CLASSES );
    removeAllFilters( Hooks::WIDGET_VIEW );
    removeAllActions( Hooks::BOARD_RENDERED );
} );

/**
 * A board page's URL.
 *
 * @return string
 */
function boardUrl( KanbanBoard $board, array $query = [] ): string
{
    return route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id, ...$query ] );
}

it( 'renders columns in position order with overrides, then sub-status values', function (): void {
    [ $board, $columns ] = makeBoard( [
        [ 'cards' => 0, 'position' => 1, 'label_override' => 'Packing', 'color_override' => '#112233', 'icon_override' => 'archive-box' ],
        [ 'cards' => 0, 'position' => 0 ],
    ] );
    $columns[1]->substatus->update( [ 'label' => 'Awaiting label', 'color' => '#445566', 'icon' => 'o-tag' ] );

    $this->get( boardUrl( $board ) )
        ->assertOk()
        ->assertInertia( fn ( Assert $page ) => $page
            ->component( 'EcommerceKanban/Boards/Show' )
            ->has( 'columns', 2 )
            ->where( 'columns.0.id', $columns[1]->id )
            ->where( 'columns.0.label', 'Awaiting label' )
            ->where( 'columns.0.color', '#445566' )
            ->where( 'columns.0.icon', 'o-tag' )
            ->where( 'columns.1.label', 'Packing' )
            ->where( 'columns.1.color', '#112233' )
            ->where( 'columns.1.icon', 'o-archive-box' ) );
} );

it( 'drops unsafe colours', function (): void {
    [ $board ] = makeBoard( [ [ 'cards' => 0, 'color_override' => 'red;background:url(x)' ] ] );

    $this->get( boardUrl( $board ) )->assertInertia( fn ( Assert $page ) => $page->where( 'columns.0.color', null ) );
} );

it( 'sends the count, the WIP limit, exit columns, their status and the automation count', function (): void {
    [ $board, $columns ] = makeBoard( [ [ 'cards' => 2, 'wip_limit' => 3 ], [ 'cards' => 0, 'wip_limit' => 0 ] ] );
    $columns[1]->substatus->update( [ 'system_status' => 'cancelled' ] );
    KanbanAutomation::factory()->create( [ 'board_id' => $board->id, 'to_column_id' => $columns[1]->id, 'is_active' => true ] );
    KanbanAutomation::factory()->create( [ 'board_id' => $board->id, 'to_column_id' => $columns[1]->id, 'is_active' => false ] );

    $this->get( boardUrl( $board ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'columns.0.count', 2 )
            ->where( 'columns.0.matching', null )
            ->where( 'columns.0.wipLimit', 3 )
            ->where( 'columns.0.exit', false )
            ->where( 'columns.0.automations', 0 )
            ->where( 'columns.1.wipLimit', null )
            ->where( 'columns.1.exit', true )
            ->where( 'columns.1.status', 'Cancelled' )
            ->where( 'columns.1.automations', 1 )
            ->where( 'totalCards', 2 )
            ->where( 'matchingCards', 2 ) );
} );

it( 'sends an empty column and a board without columns', function (): void {
    [ $board ] = makeBoard( [ 0 ] );
    [ $empty ] = makeBoard( [] );

    $this->get( boardUrl( $board ) )->assertInertia( fn ( Assert $page ) => $page->where( 'columns.0.cards', [] )->where( 'columns.0.hasMore', false ) );
    $this->get( boardUrl( $empty ) )->assertInertia( fn ( Assert $page ) => $page->where( 'columns', [] ) );
} );

it( 'orders cards by their manual position and leaves out removed cards', function (): void {
    [ $board, $columns ] = makeBoard( [ 0 ] );
    addCard( $columns[0], [ 'order_number' => 'SECOND' ], [ 'position' => 1 ] );
    $first = addCard( $columns[0], [ 'order_number' => 'FIRST', 'email' => 'first@example.test' ], [ 'position' => 0 ] )->order;
    addCard( $columns[0], [ 'order_number' => 'GONE' ], [ 'removed_at' => now() ] );

    $this->get( boardUrl( $board ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'columns.0.count', 2 )
            ->has( 'columns.0.cards', 2 )
            ->where( 'columns.0.cards.0.number', 'FIRST' )
            ->where( 'columns.0.cards.0.orderId', $first->id )
            ->where( 'columns.0.cards.0.columnId', $columns[0]->id )
            ->where( 'columns.0.cards.0.idPrefix', 'ec-kb-card-' . $first->id )
            ->where( 'columns.0.cards.0.label', fn ( string $label ): bool => str_starts_with( $label, 'Order FIRST, ' ) )
            ->where( 'columns.0.cards.1.number', 'SECOND' ) );
} );

it( 'sends the first page of a column and says there are more', function (): void {
    config()->set( 'artisanpack.ecommerce-kanban-inertia.cards.per_column', 2 );
    [ $board, $columns ] = makeBoard( [ 3 ] );

    $this->get( boardUrl( $board ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'perColumn', 2 )
            ->where( 'maxPerColumn', 500 )
            ->has( 'columns.0.cards', 2 )
            ->where( 'columns.0.hasMore', true )
            ->where( 'columns.0.urls.cards', route( 'artisanpack.ecommerce.kanban.boards.columns.cards', [ 'board' => $board->id, 'column' => $columns[0]->id ] ) ) );
} );

it( 'lists the boards in the header switcher and marks the current one', function (): void {
    [ $production ] = makeBoard( [ 0 ], [ 'name' => 'Production', 'position' => 0 ] );
    [ $shipping ]   = makeBoard( [ 0 ], [ 'name' => 'Shipping', 'position' => 1 ] );
    makeBoard( [ 0 ], [ 'name' => 'Archive', 'is_active' => false ] );

    $this->get( boardUrl( $production ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'board.name', 'Production' )
            ->where( 'boards', [
                [ 'id' => $production->id, 'name' => 'Production', 'url' => boardUrl( $production ), 'current' => true ],
                [ 'id' => $shipping->id, 'name' => 'Shipping', 'url' => boardUrl( $shipping ), 'current' => false ],
            ] )
            ->where( 'pickerUrl', route( 'artisanpack.ecommerce.kanban.boards.index', [ 'pick' => 1 ] ) )
            ->where( 'storageKey', 'ecommerce-kanban.collapsed.' . $production->id ) );
} );

it( 'says what the user may do, and offers card actions and endpoints to match', function ( array $granted, bool $move, bool $edit, array $actions ): void {
    grantAbilities( $granted );
    [ $board, $columns ] = makeBoard( [ 1 ] );
    $orderId             = (int) OrderBoardAssignment::query()->where( 'board_id', $board->id )->value( 'order_id' );

    $this->get( boardUrl( $board ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'can', [ 'move' => $move, 'edit' => $edit ] )
            ->where( 'columns.0.cards.0.actions', fn ( $list ): bool => collect( $list )->pluck( 'key' )->all() === $actions )
            ->where( 'columns.0.cards.0.urls.move', $move ? route( 'artisanpack.ecommerce.kanban.boards.cards.move', [ 'board' => $board->id, 'order' => $orderId ] ) : null )
            ->where( 'columns.0.cards.0.urls.remove', $edit ? route( 'artisanpack.ecommerce.kanban.boards.cards.destroy', [ 'board' => $board->id, 'order' => $orderId ] ) : null )
            ->where( 'urls.addOrder', $edit ? route( 'artisanpack.ecommerce.kanban.boards.cards.store', [ 'board' => $board->id ] ) : null ) );
} )->with( [
    'read only' => [ [], false, false, [ 'open' ] ],
    'mover'     => [ [ 'kanbanCard.move' ], true, false, [ 'open', 'move' ] ],
    'editor'    => [ [ 'kanbanCard.move', 'kanbanBoard.update' ], true, true, [ 'open', 'move', 'remove' ] ],
] );

it( 'links Open to the card on the board', function (): void {
    [ $board, $columns ] = makeBoard( [ 1 ] );
    $orderId             = (int) OrderBoardAssignment::query()->where( 'board_id', $board->id )->value( 'order_id' );

    $this->get( boardUrl( $board ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'columns.0.cards.0.actions.0', [
                'key'   => 'open',
                'label' => 'Open',
                'icon'  => 'o-arrow-top-right-on-square',
                'url'   => boardUrl( $board, [ 'card' => $orderId ] ),
                'event' => 'ec-kb-open-card',
            ] ) );
} );

it( 'sends the translated drag announcements', function (): void {
    [ $board ] = makeBoard( [ 0 ] );
    app()->setLocale( 'de' );

    $this->get( boardUrl( $board ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'dragMessages.item', __( 'Card', [], 'de' ) )
            ->where( 'dragMessages.grabbed', __( '{item} grabbed. Position {position} of {total} in {container}.', [], 'de' ) ) );
} );

it( 'presents widgets with what the generic badge needs and the view to draw them with', function (): void {
    [ $board, $columns ] = makeBoard( [ 0 ] );
    $columns[0]->update( [ 'card_widgets' => [ 'payment-status' ] ] );
    $order = addCard( $columns[0], [ 'payment_status' => 'paid' ] )->order;
    addFilter( Hooks::WIDGET_VIEW, static fn ( ?string $view, string $key ): ?string => 'payment-status' === $key ? 'shop.payment' : $view );

    $this->get( boardUrl( $board ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'columns.0.cards.0.widgets.0.key', 'payment-status' )
            ->where( 'columns.0.cards.0.widgets.0.view', 'shop.payment' )
            ->where( 'columns.0.cards.0.widgets.0.tone', 'success' )
            ->where( 'columns.0.cards.0.widgets.0.color', 'success' )
            ->where( 'columns.0.cards.0.widgets.0.toneIcon', 'o-check-circle' )
            ->where( 'columns.0.cards.0.widgets.0.toneText', 'Good' )
            ->where( 'columns.0.cards.0.widgets.0.icons', fn ( $icons ): bool => 'o-check-circle' === collect( $icons )->first() )
            ->where( 'columns.0.cards.0.widgets.0.tooltipId', 'ec-kb-card-' . $order->id . '-tip-payment-status' ) );
} );

it( 'adds header buttons from boardToolbar, dropping those the viewer may not use', function (): void {
    [ $board ] = makeBoard( [ 0 ] );
    addFilter( Hooks::BOARD_TOOLBAR, static fn ( array $actions ): array => [
        ...$actions,
        [ 'key' => 'rush', 'label' => 'Rush mode', 'icon' => 'bolt', 'event' => 'rush.toggle' ],
        [ 'key' => 'admin', 'label' => 'Admin only', 'ability' => 'kanbanBoard.update', 'event' => 'admin.thing' ],
        [ 'key' => 'bad', 'label' => 'Bad link', 'url' => 'javascript:alert(1)' ],
    ] );

    $this->get( boardUrl( $board ) )
        ->assertInertia( fn ( Assert $page ) => $page->where( 'toolbar', [
            [ 'key' => 'rush', 'label' => 'Rush mode', 'icon' => 'o-bolt', 'url' => null, 'event' => 'rush.toggle' ],
        ] ) );
} );

it( 'adds card actions and classes from their filters', function (): void {
    [ $board ] = makeBoard( [ 1 ] );
    addFilter( Hooks::CARD_ACTIONS, static fn ( array $actions ): array => [ ...$actions, [ 'key' => 'reprint', 'label' => 'Reprint', 'event' => 'print.reprint' ] ] );
    addFilter( Hooks::CARD_CLASSES, static fn ( array $classes ): array => [ ...$classes, 'shop-rush  shop-big', 42, 'shop-rush' ] );

    $this->get( boardUrl( $board ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'columns.0.cards.0.actions.1.key', 'reprint' )
            ->where( 'columns.0.cards.0.classes', [ 'shop-rush', 'shop-big' ] ) );
} );

it( 'keeps the core card actions when the cardActions filter returns something other than an array', function (): void {
    [ $board ] = makeBoard( [ 1 ] );
    grantAbilities( [ 'kanbanCard.move', 'kanbanBoard.update' ] );
    addFilter( Hooks::CARD_ACTIONS, static fn (): mixed => null );

    $this->get( boardUrl( $board ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'columns.0.cards.0.actions.0.key', 'open' )
            ->where( 'columns.0.cards.0.actions.1.key', 'move' )
            ->where( 'columns.0.cards.0.actions.2.key', 'remove' ) );
} );

it( 'runs boardRendered with what the board shows', function (): void {
    [ $board ] = makeBoard( [ 1, 0 ], [ 'name' => 'Production' ] );
    $seen      = null;

    addAction( Hooks::BOARD_RENDERED, static function ( KanbanBoard $rendered, array $columns, $user ) use ( &$seen ): void {
        $seen = [ $rendered->name, count( $columns ), count( $columns[0]['cards'] ), null !== $user ];
    } );

    $this->get( boardUrl( $board ) )->assertOk();

    expect( $seen )->toBe( [ 'Production', 2, 1, true ] );
} );

it( 'runs no hook for a viewer who may not see the board', function (): void {
    [ $board ] = makeBoard( [ 1 ] );
    $ran       = false;
    addAction( Hooks::BOARD_RENDERED, static function () use ( &$ran ): void {
        $ran = true;
    } );
    denyAbilities( [ 'kanbanBoard.view' ] );

    $this->get( boardUrl( $board ) )->assertForbidden();

    expect( $ran )->toBeFalse();
} );

it( 'renders a column of 25 cards in the same number of queries as a column of 5', function (): void {
    [ $small ] = makeBoard( [ 5 ] );
    [ $large ] = makeBoard( [ 25 ] );

    $count = function ( KanbanBoard $board ): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get( boardUrl( $board ) )->assertOk();
        $queries = count( DB::getQueryLog() );
        DB::disableQueryLog();

        return $queries;
    };

    $count( $small );

    expect( $count( $large ) )->toBe( $count( $small ) );
} );

it( 'loads a board from its id and 404s for one that does not exist', function (): void {
    $this->get( '/ecommerce-kanban/boards/' . ( (int) Order::query()->max( 'id' ) + 999 ) )->assertNotFound();
} );
