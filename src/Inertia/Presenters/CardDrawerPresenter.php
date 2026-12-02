<?php

/**
 * Card slide-out data.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Inertia\Presenters;

use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use ArtisanPackUI\Ecommerce\Models\Order;
use ArtisanPackUI\Ecommerce\Models\OrderBoardAssignment;
use ArtisanPackUI\EcommerceKanbanInertia\Queries\VisibleCards;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Authorization;
use ArtisanPackUI\EcommerceKanbanInertia\Support\CardDetailPresenter;
use ArtisanPackUI\EcommerceKanbanInertia\Support\KanbanRoutes;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * The card slide-out (spec §7.6, §7.6.1), as ecommerce-kanban-livewire's
 * `CardDetail` renders it (`CardDetailResponse` in
 * `@artisanpack-ui/ecommerce-kanban-core`): the order view, what the viewer
 * may do with the card ("Move to…" with `kanbanCard.move`, "Remove from
 * board" with `kanbanBoard.update`), the boards they may add the order to,
 * and the endpoints.
 *
 * Opening needs `order.view`, and the order must be on the board with a card
 * the `ap.ecommerce.kanban.cardQuery` filter leaves visible
 * ({@see self::refusal()}).
 *
 * When the open card changes, the page reads it again with the
 * `announcedState` it last got: the answer's `announcement` then reads out
 * a change of status or column, and nothing else.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
final class CardDrawerPresenter
{
    /**
     * Why `$user` can't open the order's card on `$board`: `not-on-board`,
     * `forbidden`, or null when they can.
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard           $board  The board.
     * @param  Order|null            $order  The order, if it exists.
     * @param  Authenticatable|null  $user   The viewer.
     *
     * @return string|null
     */
    public static function refusal( KanbanBoard $board, ?Order $order, ?Authenticatable $user ): ?string
    {
        if ( null === $order || null === VisibleCards::assignment( $board, (int) $order->id ) ) {
            return 'not-on-board';
        }

        return Authorization::allows( $user, 'order.view', $order ) ? null : 'forbidden';
    }

    /**
     * The refusal's message.
     *
     * @since 1.0.0
     *
     * @param  string  $refusal  {@see self::refusal()}.
     *
     * @return string
     */
    public static function refusalMessage( string $refusal ): string
    {
        return 'forbidden' === $refusal ? __( 'You are not allowed to view this order.' ) : __( 'This order is not on this board.' );
    }

    /**
     * The slide-out's data for an order `$user` may open.
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard           $board      The board.
     * @param  Order                 $order      The order, with `items.product` loaded.
     * @param  Authenticatable|null  $user       The viewer.
     * @param  string|null           $announced  The `announcedState` the page last got, if any.
     *
     * @return array<string, mixed>
     */
    public static function present( KanbanBoard $board, Order $order, ?Authenticatable $user, ?string $announced = null ): array
    {
        $detail  = CardDetailPresenter::present( $order, $board, $user );
        $state   = $detail['orderId'] . '|' . $detail['status'] . '|' . ( $detail['column'] ?? '' );
        $canMove = Authorization::allows( $user, 'kanbanCard.move', $board );
        $canEdit = Authorization::allows( $user, 'kanbanBoard.update', $board );
        $route   = [ 'board' => $board->id, 'order' => (int) $order->id ];

        return [
            'detail'         => $detail,
            'announcement'   => self::announcement( $detail, $state, $announced ),
            'announcedState' => $state,
            'can'            => [
                'move'   => $canMove,
                'remove' => $canEdit,
            ],
            'addBoards'      => self::assignableBoards( $order, $user ),
            'urls'           => [
                'self'        => KanbanRoutes::url( 'boards.cards.show', $route ),
                'addColumns'  => KanbanRoutes::url( 'boards.cards.assignments.columns', $route ),
                'addToBoard'  => KanbanRoutes::url( 'boards.cards.assignments.store', $route ),
                'move'        => $canMove ? KanbanRoutes::url( 'boards.cards.move', $route ) : null,
                'moveOptions' => $canMove ? KanbanRoutes::url( 'boards.cards.move-options', $route ) : null,
                'removal'     => $canEdit ? KanbanRoutes::url( 'boards.cards.removal', $route ) : null,
                'remove'      => $canEdit ? KanbanRoutes::url( 'boards.cards.destroy', $route ) : null,
            ],
        ];
    }

    /**
     * Active boards the order isn't on that `$user` may add it to.
     *
     * @since 1.0.0
     *
     * @param  Order                 $order  The open order.
     * @param  Authenticatable|null  $user   The viewer.
     *
     * @return array<int, array{id: int, name: string}>
     */
    public static function assignableBoards( Order $order, ?Authenticatable $user ): array
    {
        return KanbanBoard::query()
            ->where( 'is_active', true )
            ->whereNotIn( 'id', OrderBoardAssignment::query()->active()->where( 'order_id', $order->id )->select( 'board_id' ) )
            ->orderBy( 'position' )
            ->orderBy( 'id' )
            ->get()
            ->filter( static fn ( KanbanBoard $board ): bool => Authorization::allows( $user, 'kanbanBoard.update', $board ) )
            ->map( static fn ( KanbanBoard $board ): array => [ 'id' => (int) $board->id, 'name' => (string) $board->name ] )
            ->values()
            ->all();
    }

    /**
     * The columns "Add to board" offers on a board: the automatic entry
     * column first (an empty id), then the board's columns in order.
     *
     * @since 1.0.0
     *
     * @param  int  $boardId  The target board.
     *
     * @return array<int, array{id: int|string, name: string}>
     */
    public static function addColumns( int $boardId ): array
    {
        return [
            [ 'id' => '', 'name' => __( 'Entry column (automatic)' ) ],
            ...KanbanColumn::query()->where( 'board_id', $boardId )->with( 'substatus' )->orderBy( 'position' )->orderBy( 'id' )->get()
                ->map( static fn ( KanbanColumn $column ): array => [ 'id' => (int) $column->id, 'name' => $column->displayLabel() ] )
                ->all(),
        ];
    }

    /**
     * What to announce about the open card: its new status and column when
     * either changed since `$announced` for the same card, else nothing.
     * Only the change is read out, not the whole drawer.
     *
     * @since 1.0.0
     *
     * @param  array<string, mixed>  $detail     The presented order.
     * @param  string                $state      The card's state now.
     * @param  string|null           $announced  The state the page last got.
     *
     * @return string
     */
    private static function announcement( array $detail, string $state, ?string $announced ): string
    {
        if ( null === $announced || $announced === $state || ! str_starts_with( $announced, $detail['orderId'] . '|' ) ) {
            return '';
        }

        return null === $detail['column']
            ? __( 'Order :number is now :status.', [ 'number' => $detail['number'], 'status' => $detail['status'] ] )
            : __( 'Order :number is now :status in :column.', [ 'number' => $detail['number'], 'status' => $detail['status'], 'column' => $detail['column'] ] );
    }
}
