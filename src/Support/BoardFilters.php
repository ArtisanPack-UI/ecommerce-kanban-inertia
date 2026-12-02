<?php

/**
 * Board filters.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Support;

use ArtisanPackUI\Ecommerce\Kanban\KanbanCardFilters;
use ArtisanPackUI\Ecommerce\Kanban\KanbanCardTags;
use ArtisanPackUI\Ecommerce\Models\Customer;
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\Order;
use ArtisanPackUI\Ecommerce\Models\OrderItem;
use ArtisanPackUI\Ecommerce\Models\Product;
use ArtisanPackUI\EcommerceKanbanInertia\Queries\VisibleCards;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The board's filter bar (spec §7.3), read from the query string.
 *
 * The Inertia counterpart of ecommerce-kanban-livewire's `FiltersCards`. The
 * filters keep the Livewire board's URL parameters, so a filtered board's
 * link works on either: `q` (order number or email), `customer`, `tags[]`,
 * `products[]`, `from` and `to` (placed dates, `Y-m-d`), `stale`,
 * `payment[]`, `fulfillment[]`, and `f[key]` for the satellite controls from
 * the `ap.ecommerceKanbanInertia.filters` filter ({@see FilterControls}).
 * Junk is ignored. The customer, product and tag options come only from the
 * orders on the board that the engine's card query leaves visible.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
final class BoardFilters
{
    /**
     * The most options a customer or product search returns.
     *
     * @since 1.0.0
     *
     * @var int
     */
    public const SEARCH_LIMIT = 20;

    /**
     * The query-string parameters the filters read.
     *
     * @since 1.0.0
     *
     * @var array<int, string>
     */
    public const PARAMETERS = [ 'q', 'customer', 'tags', 'products', 'from', 'to', 'stale', 'payment', 'fulfillment', 'f' ];

    /**
     * The engine filters, once read.
     *
     * @since 1.0.0
     *
     * @var KanbanCardFilters|null
     */
    private ?KanbanCardFilters $filters = null;

    /**
     * The satellite controls, once read.
     *
     * @since 1.0.0
     *
     * @var array<int, array{key: string, label: string, type: string, options: array<int, array{id: string, name: string}>}>|null
     */
    private ?array $controls = null;

    /**
     * Creates the filters.
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard           $board  The board.
     * @param  array<string, mixed>  $input  The query-string values.
     */
    public function __construct( private readonly KanbanBoard $board, private readonly array $input = [] )
    {
    }

    /**
     * The filters a request asks for.
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard  $board    The board.
     * @param  Request      $request  The request.
     *
     * @return self
     */
    public static function fromRequest( KanbanBoard $board, Request $request ): self
    {
        return new self( $board, $request->only( self::PARAMETERS ) );
    }

    /**
     * The filters as the engine's card query takes them.
     *
     * @since 1.0.0
     *
     * @return KanbanCardFilters
     */
    public function cardFilters(): KanbanCardFilters
    {
        return $this->filters ??= KanbanCardFilters::fromArray( [
            'search'             => is_scalar( $this->input['q'] ?? null ) ? (string) $this->input['q'] : null,
            'customer_id'        => $this->input['customer'] ?? null,
            'tags'               => $this->input['tags'] ?? [],
            'product_ids'        => $this->input['products'] ?? [],
            'placed_from'        => self::dateValue( $this->input['from'] ?? null ),
            'placed_to'          => self::dateValue( $this->input['to'] ?? null ),
            'stale'              => filter_var( $this->input['stale'] ?? false, FILTER_VALIDATE_BOOLEAN ),
            'payment_status'     => $this->input['payment'] ?? [],
            'fulfillment_status' => $this->input['fulfillment'] ?? [],
        ] + $this->extraValues() );
    }

    /**
     * Whether any filter is set.
     *
     * @since 1.0.0
     *
     * @return bool
     */
    public function isFiltered(): bool
    {
        return ! $this->cardFilters()->isEmpty();
    }

    /**
     * The filters as the filter bar shows them, cleaned of junk.
     *
     * @since 1.0.0
     *
     * @return array{q: string, customer: int|null, tags: array<int, string>, products: array<int, int>, from: string, to: string, stale: bool, payment: array<int, string>, fulfillment: array<int, string>, f: array<string, string>}
     */
    public function values(): array
    {
        $filters = $this->cardFilters();

        return [
            'q'           => (string) ( $filters->search ?? '' ),
            'customer'    => $filters->customerId,
            'tags'        => $filters->tags,
            'products'    => $filters->productIds,
            'from'        => (string) ( self::dateValue( $this->input['from'] ?? null ) ?? '' ),
            'to'          => (string) ( self::dateValue( $this->input['to'] ?? null ) ?? '' ),
            'stale'       => null !== $filters->movedBefore,
            'payment'     => $filters->paymentStatus,
            'fulfillment' => $filters->fulfillmentStatus,
            'f'           => $this->extraValues(),
        ];
    }

    /**
     * How many filters are set; the date range counts once.
     *
     * @since 1.0.0
     *
     * @return int
     */
    public function activeCount(): int
    {
        $filters = $this->cardFilters();

        return count( array_filter( [
            null !== $filters->search,
            null !== $filters->customerId,
            [] !== $filters->tags,
            [] !== $filters->productIds,
        ] ) ) + $this->moreCount();
    }

    /**
     * How many of the filters behind "More filters" are set.
     *
     * @since 1.0.0
     *
     * @return int
     */
    public function moreCount(): int
    {
        $filters = $this->cardFilters();

        return count( array_filter( [
            null !== $filters->placedFrom || null !== $filters->placedTo,
            null !== $filters->movedBefore,
            [] !== $filters->paymentStatus,
            [] !== $filters->fulfillmentStatus,
        ] ) ) + count( $filters->extra );
    }

    /**
     * The satellite filter controls.
     *
     * @since 1.0.0
     *
     * @return array<int, array{key: string, label: string, type: string, options: array<int, array{id: string, name: string}>}>
     */
    public function controls(): array
    {
        return $this->controls ??= FilterControls::for( $this->board );
    }

    /**
     * Customers with orders on the board matching `$search` (first name,
     * last name or email), plus the selected customer.
     *
     * @since 1.0.0
     *
     * @param  mixed  $search  The search text.
     *
     * @return array<int, array{id: int, name: string}>
     */
    public function customerOptions( mixed $search = '' ): array
    {
        $like  = self::like( $search );
        $query = $this->boardCustomers()
            ->orderBy( 'last_name' )
            ->orderBy( 'first_name' )
            ->orderBy( 'id' )
            ->limit( self::SEARCH_LIMIT );

        if ( null !== $like ) {
            $query->where( static function ( $match ) use ( $like ): void {
                foreach ( [ 'first_name', 'last_name', 'email' ] as $column ) {
                    $match->orWhereRaw( 'LOWER(' . $column . ") LIKE ? ESCAPE '!'", [ $like ] );
                }
            } );
        }

        $selected = $this->cardFilters()->customerId;

        return self::withSelected(
            $query->get()->map( static fn ( Customer $customer ): array => self::customerOption( $customer ) )->all(),
            null === $selected ? [] : [ $selected ],
            fn ( array $ids ): array => $this->boardCustomers()->whereKey( $ids )->get()->map( static fn ( Customer $customer ): array => self::customerOption( $customer ) )->all(),
        );
    }

    /**
     * Products on the board's orders matching `$search` (name or SKU), plus
     * the selected products.
     *
     * @since 1.0.0
     *
     * @param  mixed  $search  The search text.
     *
     * @return array<int, array{id: int, name: string}>
     */
    public function productOptions( mixed $search = '' ): array
    {
        $like  = self::like( $search );
        $query = $this->boardProducts()
            ->orderBy( 'name' )
            ->orderBy( 'id' )
            ->limit( self::SEARCH_LIMIT );

        if ( null !== $like ) {
            $query->where( static function ( $match ) use ( $like ): void {
                $match->orWhereRaw( "LOWER(name) LIKE ? ESCAPE '!'", [ $like ] )->orWhereRaw( "LOWER(sku) LIKE ? ESCAPE '!'", [ $like ] );
            } );
        }

        return self::withSelected(
            $query->get()->map( static fn ( Product $product ): array => self::productOption( $product ) )->all(),
            $this->cardFilters()->productIds,
            fn ( array $ids ): array => $this->boardProducts()->whereKey( $ids )->get()->map( static fn ( Product $product ): array => self::productOption( $product ) )->all(),
        );
    }

    /**
     * The selected customer's option, so the combobox can name it before a
     * search; empty when none is selected or the customer has no visible
     * order on the board.
     *
     * @since 1.0.0
     *
     * @return array<int, array{id: int, name: string}>
     */
    public function selectedCustomerOptions(): array
    {
        $selected = $this->cardFilters()->customerId;

        return null === $selected ? [] : $this->boardCustomers()->whereKey( [ $selected ] )->get()->map( static fn ( Customer $customer ): array => self::customerOption( $customer ) )->all();
    }

    /**
     * The selected products' options, as {@see self::selectedCustomerOptions()}.
     *
     * @since 1.0.0
     *
     * @return array<int, array{id: int, name: string}>
     */
    public function selectedProductOptions(): array
    {
        $selected = $this->cardFilters()->productIds;

        return [] === $selected ? [] : $this->boardProducts()->whereKey( $selected )->orderBy( 'name' )->orderBy( 'id' )->get()->map( static fn ( Product $product ): array => self::productOption( $product ) )->all();
    }

    /**
     * The tags on the board's most recent visible orders, through the
     * engine's `ap.ecommerce.kanban.orderTags` filter, in natural order.
     *
     * @since 1.0.0
     *
     * @return array<int, array{id: string, name: string}>
     */
    public function tagOptions(): array
    {
        $tags   = [];
        $orders = $this->boardOrders()->latest( 'id' )->limit( KanbanCardTags::MAX_ORDERS )->get();

        foreach ( $orders as $order ) {
            $orderTags = applyFilters( 'ap.ecommerce.kanban.orderTags', (array) ( $order->meta['tags'] ?? [] ), $order );

            foreach ( is_array( $orderTags ) ? $orderTags : [] as $tag ) {
                $tag = is_scalar( $tag ) ? trim( (string) $tag ) : '';

                if ( '' !== $tag ) {
                    $tags[ $tag ] = true;
                }
            }
        }

        $tags = array_map( 'strval', array_keys( $tags ) );
        natcasesort( $tags );

        return array_map( static fn ( string $tag ): array => [ 'id' => $tag, 'name' => $tag ], array_slice( array_values( $tags ), 0, KanbanCardTags::MAX_TAGS ) );
    }

    /**
     * The satellite controls' values: known keys with a scalar, non-empty
     * value only.
     *
     * @since 1.0.0
     *
     * @return array<string, string>
     */
    private function extraValues(): array
    {
        $controls = array_column( $this->controls(), null, 'key' );
        $extra    = [];

        foreach ( is_array( $this->input['f'] ?? null ) ? $this->input['f'] : [] as $key => $value ) {
            if ( isset( $controls[ $key ] ) && is_scalar( $value ) && '' !== (string) $value ) {
                $extra[ (string) $key ] = (string) $value;
            }
        }

        return $extra;
    }

    /**
     * Customers with a visible order on the board.
     *
     * @since 1.0.0
     *
     * @return Builder<Customer>
     */
    private function boardCustomers(): Builder
    {
        return Customer::query()->whereIn( 'id', $this->boardOrders()->whereNotNull( 'customer_id' )->select( 'customer_id' ) );
    }

    /**
     * Products on a visible order on the board.
     *
     * @since 1.0.0
     *
     * @return Builder<Product>
     */
    private function boardProducts(): Builder
    {
        return Product::query()->whereIn( 'id', OrderItem::query()->whereIn( 'order_id', $this->boardOrders()->select( 'id' ) )->whereNotNull( 'product_id' )->select( 'product_id' ) );
    }

    /**
     * The board's visible orders.
     *
     * @since 1.0.0
     *
     * @return Builder<Order>
     */
    private function boardOrders(): Builder
    {
        return Order::query()->whereIn( 'id', VisibleCards::orderIds( $this->board ) );
    }

    /**
     * Options with the selected ones the search left out added first.
     *
     * @since 1.0.0
     *
     * @param  array<int, array{id: int, name: string}>  $options   The search results.
     * @param  array<int, int>                           $selected  The selected ids.
     * @param  callable                                  $load      Loads options for ids.
     *
     * @return array<int, array{id: int, name: string}>
     */
    private static function withSelected( array $options, array $selected, callable $load ): array
    {
        $missing = array_values( array_diff( $selected, array_column( $options, 'id' ) ) );

        return [] === $missing ? $options : [ ...$load( $missing ), ...$options ];
    }

    /**
     * A case-insensitive `LIKE` pattern for search text (escaped with `!`),
     * or null for none.
     *
     * @since 1.0.0
     *
     * @param  mixed  $value  The search text.
     *
     * @return string|null
     */
    private static function like( mixed $value ): ?string
    {
        $value = is_scalar( $value ) ? mb_substr( trim( (string) $value ), 0, 100 ) : '';

        return '' === $value ? null : '%' . str_replace( [ '!', '%', '_' ], [ '!!', '!%', '!_' ], mb_strtolower( $value ) ) . '%';
    }

    /**
     * A `Y-m-d` date, or null.
     *
     * @since 1.0.0
     *
     * @param  mixed  $value  The raw value.
     *
     * @return string|null
     */
    private static function dateValue( mixed $value ): ?string
    {
        return is_string( $value ) && 1 === preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $value ) ? $value : null;
    }

    /**
     * A customer option: their name and email, or the email alone.
     *
     * @since 1.0.0
     *
     * @param  Customer  $customer  The customer.
     *
     * @return array{id: int, name: string}
     */
    private static function customerOption( Customer $customer ): array
    {
        $name = trim( (string) $customer->first_name . ' ' . (string) $customer->last_name );

        return [ 'id' => (int) $customer->id, 'name' => '' === $name ? (string) $customer->email : $name . ' (' . $customer->email . ')' ];
    }

    /**
     * A product option: its name and SKU, or the name alone.
     *
     * @since 1.0.0
     *
     * @param  Product  $product  The product.
     *
     * @return array{id: int, name: string}
     */
    private static function productOption( Product $product ): array
    {
        $sku = trim( (string) $product->sku );

        return [ 'id' => (int) $product->id, 'name' => '' === $sku ? (string) $product->name : $product->name . ' (' . $sku . ')' ];
    }
}
