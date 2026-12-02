<?php

/**
 * Pest configuration and shared test helpers.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use ArtisanPackUI\Ecommerce\Models\Order;
use ArtisanPackUI\Ecommerce\Models\OrderBoardAssignment;
use ArtisanPackUI\Ecommerce\Models\OrderSubstatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Tests\Fixtures\User;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Feature tests boot the package, the engine, and Inertia in Testbench.
| Unit tests run without a Laravel application.
|
*/

pest()->extend( Tests\TestCase::class )
    ->use( RefreshDatabase::class )
    ->in( 'Feature' );

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
*/

if ( ! function_exists( 'makeUser' ) ) {
    /**
     * Creates a user.
     *
     * @since 1.0.0
     *
     * @param  array<string, mixed>  $attributes  Attribute overrides.
     *
     * @return User
     */
    function makeUser( array $attributes = [] ): User
    {
        static $sequence = 0;
        $sequence++;

        return User::query()->create( $attributes + [
            'name'     => 'User ' . $sequence,
            'email'    => 'user' . $sequence . '-' . uniqid() . '@example.test',
            'password' => 'secret',
        ] );
    }
}

if ( ! function_exists( 'grantAbilities' ) ) {
    /**
     * Grants engine abilities (`{resource}.{action}`) to every user.
     *
     * @since 1.0.0
     *
     * @param  array<int, string>  $abilities  The abilities.
     *
     * @return void
     */
    function grantAbilities( array $abilities ): void
    {
        foreach ( $abilities as $ability ) {
            Gate::define( 'ecommerce.' . $ability, static fn (): bool => true );
        }
    }
}

if ( ! function_exists( 'denyAbilities' ) ) {
    /**
     * Defines `ecommerce.{ability}` gates that deny every user.
     *
     * @since 1.0.0
     *
     * @param  array<int, string>  $abilities  `{resource}.{action}` abilities.
     *
     * @return void
     */
    function denyAbilities( array $abilities ): void
    {
        foreach ( $abilities as $ability ) {
            Gate::define( 'ecommerce.' . $ability, static fn (): bool => false );
        }
    }
}

if ( ! function_exists( 'makeBoard' ) ) {
    /**
     * Creates a board with one column per entry in `$columns`, each holding
     * that many cards. A column entry is a card count, or an array of column
     * attributes plus a `cards` count.
     *
     * @since 1.0.0
     *
     * @param  array<int, array<string, mixed>|int>  $columns     Columns, left to right.
     * @param  array<string, mixed>                  $attributes  Board attributes.
     *
     * @return array{0: KanbanBoard, 1: Collection<int, KanbanColumn>}
     */
    function makeBoard( array $columns = [ 1 ], array $attributes = [] ): array
    {
        $board = KanbanBoard::factory()->create( $attributes );
        $made  = collect();

        foreach ( array_values( $columns ) as $position => $spec ) {
            $spec      = is_array( $spec ) ? $spec : [ 'cards' => $spec ];
            $cards     = (int) ( $spec['cards'] ?? 0 );
            $substatus = OrderSubstatus::factory()->create( [ 'label' => 'Column ' . ( $position + 1 ), 'position' => $position ] );
            $column    = KanbanColumn::factory()->create( array_merge(
                [ 'board_id' => $board->id, 'substatus_id' => $substatus->id, 'position' => $position ],
                Arr::except( $spec, [ 'cards' ] ),
            ) );

            for ( $i = 0; $i < $cards; $i++ ) {
                addCard( $column );
            }

            $made->push( $column );
        }

        return [ $board, $made ];
    }
}

if ( ! function_exists( 'addCard' ) ) {
    /**
     * Places a new order on `$column`'s board, in that column.
     *
     * @since 1.0.0
     *
     * @param  KanbanColumn          $column      The column.
     * @param  array<string, mixed>  $order       Order attributes.
     * @param  array<string, mixed>  $assignment  Assignment attributes.
     *
     * @return OrderBoardAssignment
     */
    function addCard( KanbanColumn $column, array $order = [], array $assignment = [] ): OrderBoardAssignment
    {
        return OrderBoardAssignment::factory()->create( $assignment + [
            'order_id'     => Order::factory()->create( $order )->id,
            'board_id'     => $column->board_id,
            'substatus_id' => $column->substatus_id,
        ] );
    }
}

if ( ! function_exists( 'kanbanRoute' ) ) {
    /**
     * A board route's URL, by its name without the route-name prefix.
     *
     * @since 1.0.0
     *
     * @param  string                $name        The route name, such as `boards.cards.show`.
     * @param  array<string, mixed>  $parameters  Route parameters and query values.
     *
     * @return string
     */
    function kanbanRoute( string $name, array $parameters = [] ): string
    {
        return route( 'artisanpack.ecommerce.kanban.' . $name, $parameters );
    }
}
