<?php

declare( strict_types=1 );

use ArtisanPackUI\Ecommerce\Kanban\KanbanCardFilters;
use ArtisanPackUI\Ecommerce\Kanban\KanbanCardQuery;
use ArtisanPackUI\Ecommerce\Models\Customer;
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\OrderItem;
use ArtisanPackUI\Ecommerce\Models\Product;
use ArtisanPackUI\EcommerceKanbanInertia\Support\FilterControls;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach( function (): void {
    grantAbilities( [ 'kanbanBoard.viewAny', 'kanbanBoard.view' ] );
    $this->actingAs( makeUser() );
} );

afterEach( function (): void {
    removeAllFilters( FilterControls::FILTER );
    removeAllFilters( KanbanCardQuery::HOOK );
    Carbon::setTestNow();
} );

/**
 * Two columns: Printing (W-1 wholesale, R-1 rush) and Packing (W-2 wholesale).
 *
 * @return array{0: KanbanBoard, 1: Illuminate\Support\Collection<int, ArtisanPackUI\Ecommerce\Models\KanbanColumn>}
 */
function filterBoard(): array
{
    [ $board, $columns ] = makeBoard( [ [ 'cards' => 0, 'wip_limit' => 2 ], 0 ] );

    addCard( $columns[0], [ 'order_number' => 'W-1', 'meta' => [ 'tags' => [ 'wholesale' ] ], 'payment_status' => 'paid' ], [ 'position' => 0 ] );
    addCard( $columns[0], [ 'order_number' => 'R-1', 'meta' => [ 'tags' => [ 'rush' ] ], 'email' => 'rush@example.test' ], [ 'position' => 1 ] );
    addCard( $columns[1], [ 'order_number' => 'W-2', 'meta' => [ 'tags' => [ 'wholesale' ] ], 'fulfillment_status' => 'partial' ] );

    return [ $board, $columns ];
}

/**
 * The order numbers a board page shows, column by column.
 *
 * @return array<int, string>
 */
function shownCards( $test, KanbanBoard $board, array $query = [] ): array
{
    $props = $test->get( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id, ...$query ] ) )->assertOk()->viewData( 'page' )['props'];

    return collect( $props['columns'] )->flatMap( static fn ( array $column ): array => array_column( $column['cards'], 'number' ) )->all();
}

it( 'sends the filter options: statuses, tags from the board, and satellite controls', function (): void {
    [ $board ] = filterBoard();

    $this->get( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id ] ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'filters.values', [ 'q' => '', 'customer' => null, 'tags' => [], 'products' => [], 'from' => '', 'to' => '', 'stale' => false, 'payment' => [], 'fulfillment' => [], 'f' => [] ] )
            ->where( 'filters.active', 0 )
            ->where( 'filters.more', 0 )
            ->where( 'filters.tags', [ [ 'id' => 'rush', 'name' => 'rush' ], [ 'id' => 'wholesale', 'name' => 'wholesale' ] ] )
            ->where( 'filters.payment.1', [ 'id' => 'paid', 'name' => 'Paid' ] )
            ->where( 'filters.fulfillment.1', [ 'id' => 'partial', 'name' => 'Partially fulfilled' ] )
            ->where( 'filters.controls', [] )
            ->where( 'filters.customers', [] )
            ->where( 'filters.products', [] ) );
} );

it( 'searches by order number and email', function (): void {
    [ $board ] = filterBoard();

    expect( shownCards( $this, $board ) )->toBe( [ 'W-1', 'R-1', 'W-2' ] )
        ->and( shownCards( $this, $board, [ 'q' => 'w-2' ] ) )->toBe( [ 'W-2' ] )
        ->and( shownCards( $this, $board, [ 'q' => 'rush@' ] ) )->toBe( [ 'R-1' ] );
} );

it( 'filters by tag, payment, and fulfillment status, and sends filtered and real counts', function (): void {
    [ $board ] = filterBoard();

    expect( shownCards( $this, $board, [ 'tags' => [ 'wholesale' ] ] ) )->toBe( [ 'W-1', 'W-2' ] )
        ->and( shownCards( $this, $board, [ 'payment' => [ 'paid' ] ] ) )->toBe( [ 'W-1' ] )
        ->and( shownCards( $this, $board, [ 'fulfillment' => [ 'partial' ] ] ) )->toBe( [ 'W-2' ] );

    $this->get( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id, 'tags' => [ 'rush' ] ] ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'columns.0.count', 2 )
            ->where( 'columns.0.matching', 1 )
            ->where( 'columns.1.count', 1 )
            ->where( 'columns.1.matching', 0 )
            ->where( 'columns.1.cards', [] )
            ->where( 'matchingCards', 1 )
            ->where( 'totalCards', 3 )
            ->where( 'filters.active', 1 )
            ->where( 'filters.values.tags', [ 'rush' ] ) );
} );

it( 'filters by customer and product, with server-searched options', function (): void {
    [ $board, $columns ] = filterBoard();
    $customer            = Customer::factory()->create( [ 'first_name' => 'Grace', 'last_name' => 'Hopper', 'email' => 'grace@example.test' ] );
    $shirt               = Product::factory()->create( [ 'name' => 'Tour shirt', 'sku' => 'SHIRT-1' ] );
    $mine                = addCard( $columns[1], [ 'order_number' => 'C-1', 'customer_id' => $customer->id ] );
    OrderItem::factory()->create( [ 'order_id' => $mine->order_id, 'product_id' => $shirt->id ] );

    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.filters.customers', [ 'board' => $board->id, 'search' => 'hopp' ] ) )
        ->assertOk()
        ->assertExactJson( [ 'options' => [ [ 'id' => $customer->id, 'name' => 'Grace Hopper (grace@example.test)' ] ] ] );

    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.filters.products', [ 'board' => $board->id, 'search' => 'shirt-1' ] ) )
        ->assertOk()
        ->assertExactJson( [ 'options' => [ [ 'id' => $shirt->id, 'name' => 'Tour shirt (SHIRT-1)' ] ] ] );

    expect( shownCards( $this, $board, [ 'customer' => $customer->id ] ) )->toBe( [ 'C-1' ] )
        ->and( shownCards( $this, $board, [ 'products' => [ $shirt->id ] ] ) )->toBe( [ 'C-1' ] );

    $this->get( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id, 'customer' => $customer->id, 'products' => [ $shirt->id ] ] ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'filters.customers', [ [ 'id' => $customer->id, 'name' => 'Grace Hopper (grace@example.test)' ] ] )
            ->where( 'filters.products', [ [ 'id' => $shirt->id, 'name' => 'Tour shirt (SHIRT-1)' ] ] ) );
} );

it( 'keeps the selected customer in the options a search returns', function (): void {
    [ $board, $columns ] = filterBoard();
    $grace               = Customer::factory()->create( [ 'first_name' => 'Grace', 'last_name' => 'Hopper' ] );
    $ada                 = Customer::factory()->create( [ 'first_name' => 'Ada', 'last_name' => 'Lovelace' ] );
    addCard( $columns[0], [ 'customer_id' => $grace->id ] );
    addCard( $columns[0], [ 'customer_id' => $ada->id ] );

    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.filters.customers', [ 'board' => $board->id, 'search' => 'ada', 'customer' => $grace->id ] ) )
        ->assertOk()
        ->assertJsonPath( 'options.*.id', [ $grace->id, $ada->id ] );
} );

it( 'filters by placed date range and stale cards', function (): void {
    Carbon::setTestNow( '2026-06-15 12:00:00' );
    [ $board, $columns ] = makeBoard( [ 0 ] );
    addCard( $columns[0], [ 'order_number' => 'OLD', 'placed_at' => '2026-05-01 09:00:00' ], [ 'moved_at' => '2026-05-01 09:00:00' ] );
    addCard( $columns[0], [ 'order_number' => 'NEW', 'placed_at' => '2026-06-14 09:00:00' ], [ 'moved_at' => '2026-06-15 09:00:00' ] );

    expect( shownCards( $this, $board, [ 'from' => '2026-06-01' ] ) )->toBe( [ 'NEW' ] )
        ->and( shownCards( $this, $board, [ 'to' => '2026-05-31' ] ) )->toBe( [ 'OLD' ] )
        ->and( shownCards( $this, $board, [ 'stale' => 1 ] ) )->toBe( [ 'OLD' ] );

    $this->get( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id, 'from' => '2026-06-01', 'to' => '2026-06-30', 'stale' => 1 ] ) )
        ->assertInertia( fn ( Assert $page ) => $page->where( 'filters.active', 2 )->where( 'filters.more', 2 )->where( 'filters.values.stale', true ) );
} );

it( 'reads filters from the URL and ignores junk', function (): void {
    [ $board ] = filterBoard();

    expect( shownCards( $this, $board, [ 'tags' => [ 'rush' ], 'q' => [ 'not', 'a', 'string' ], 'customer' => 'abc', 'from' => 'yesterday' ] ) )->toBe( [ 'R-1' ] );

    $this->get( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id, 'q' => [ 'x' ], 'customer' => 'abc', 'from' => 'yesterday', 'f' => [ 'unknown' => 'x' ] ] ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'filters.values.q', '' )
            ->where( 'filters.values.customer', null )
            ->where( 'filters.values.from', '' )
            ->where( 'filters.values.f', [] )
            ->where( 'filters.active', 0 ) );
} );

it( 'adds satellite filter controls paired with the engine card query', function (): void {
    [ $board, $columns ] = filterBoard();
    addCard( $columns[0], [ 'order_number' => 'G-1', 'meta' => [ 'gift' => true ] ] );

    addFilter( FilterControls::FILTER, fn ( array $controls ): array => [
        ...$controls,
        [ 'key' => 'gift', 'label' => 'Gift orders', 'type' => 'toggle' ],
        [ 'key' => 'search', 'label' => 'Shadows a core filter', 'type' => 'text' ],
        [ 'key' => 'Bad Key', 'label' => 'Bad key', 'type' => 'text' ],
        [ 'key' => 'channel', 'label' => 'Channel', 'type' => 'select' ],
        [ 'key' => 'region', 'label' => 'Region', 'type' => 'select', 'options' => [ [ 'value' => 'eu', 'label' => 'Europe' ] ] ],
    ] );
    addFilter( KanbanCardQuery::HOOK, function ( Builder $query, KanbanCardFilters $filters ): Builder {
        if ( filter_var( $filters->extra['gift'] ?? false, FILTER_VALIDATE_BOOLEAN ) ) {
            $query->whereHas( 'order', fn ( Builder $orders ) => $orders->where( 'meta->gift', true ) );
        }

        return $query;
    } );

    $this->get( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id ] ) )
        ->assertInertia( fn ( Assert $page ) => $page->where( 'filters.controls', [
            [ 'key' => 'gift', 'label' => 'Gift orders', 'type' => 'toggle', 'options' => [] ],
            [ 'key' => 'region', 'label' => 'Region', 'type' => 'select', 'options' => [ [ 'id' => 'eu', 'name' => 'Europe' ] ] ],
        ] ) );

    expect( shownCards( $this, $board, [ 'f' => [ 'gift' => '1' ] ] ) )->toBe( [ 'G-1' ] );

    $this->get( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id, 'f' => [ 'gift' => '1' ] ] ) )
        ->assertInertia( fn ( Assert $page ) => $page->where( 'filters.values.f', [ 'gift' => '1' ] )->where( 'filters.more', 1 )->where( 'filters.active', 1 ) );
} );

it( 'only offers customers and products from orders on this board', function (): void {
    [ $board, $columns ] = filterBoard();
    [ , $otherColumns ]  = makeBoard( [ 0 ] );
    $here                = Customer::factory()->create( [ 'first_name' => 'Ada', 'last_name' => 'Here' ] );
    $elsewhere           = Customer::factory()->create( [ 'first_name' => 'Ada', 'last_name' => 'Elsewhere' ] );
    $nowhere             = Customer::factory()->create( [ 'first_name' => 'Ada', 'last_name' => 'Nowhere' ] );
    $onBoard             = Product::factory()->create( [ 'name' => 'Board mug' ] );
    $offBoard            = Product::factory()->create( [ 'name' => 'Other mug' ] );

    OrderItem::factory()->create( [ 'order_id' => addCard( $columns[0], [ 'customer_id' => $here->id ] )->order_id, 'product_id' => $onBoard->id ] );
    OrderItem::factory()->create( [ 'order_id' => addCard( $otherColumns[0], [ 'customer_id' => $elsewhere->id ] )->order_id, 'product_id' => $offBoard->id ] );

    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.filters.customers', [ 'board' => $board->id, 'search' => 'ada', 'customer' => $nowhere->id ] ) )
        ->assertJsonPath( 'options.*.id', [ $here->id ] );

    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.filters.products', [ 'board' => $board->id, 'search' => 'mug', 'products' => [ $offBoard->id ] ] ) )
        ->assertJsonPath( 'options.*.id', [ $onBoard->id ] );

    $this->get( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id, 'customer' => $nowhere->id, 'products' => [ $offBoard->id ] ] ) )
        ->assertInertia( fn ( Assert $page ) => $page->where( 'filters.customers', [] )->where( 'filters.products', [] ) );
} );

it( 'searches as empty when the search text is not a string', function (): void {
    [ $board, $columns ] = filterBoard();
    $customer            = Customer::factory()->create();
    addCard( $columns[0], [ 'customer_id' => $customer->id ] );

    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.filters.customers', [ 'board' => $board->id, 'search' => [ 'x' ] ] ) )
        ->assertJsonPath( 'options.*.id', [ $customer->id ] );
} );

it( 'refuses the option searches without kanbanBoard.view', function (): void {
    [ $board ] = filterBoard();
    denyAbilities( [ 'kanbanBoard.view' ] );

    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.filters.customers', [ 'board' => $board->id ] ) )->assertForbidden();
    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.filters.products', [ 'board' => $board->id ] ) )->assertForbidden();
} );
