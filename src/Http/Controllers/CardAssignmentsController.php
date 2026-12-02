<?php

/**
 * Card assignments controller.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers;

use ArtisanPackUI\Ecommerce\Exceptions\EcommerceException;
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use ArtisanPackUI\Ecommerce\Models\Order;
use ArtisanPackUI\Ecommerce\Models\OrderBoardAssignment;
use ArtisanPackUI\Ecommerce\Services\KanbanRoutingService;
use ArtisanPackUI\Ecommerce\Support\LocalizedDate;
use ArtisanPackUI\Ecommerce\Support\MoneyFormatter;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers\Concerns\HandlesBoard;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Requests\AddOrderRequest;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Requests\RemoveCardRequest;
use ArtisanPackUI\EcommerceKanbanInertia\Queries\VisibleCards;
use ArtisanPackUI\EcommerceKanbanInertia\Support\ActionTokens;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Authorization;
use ArtisanPackUI\EcommerceKanbanInertia\Support\CardPresenter;
use ArtisanPackUI\EcommerceKanbanInertia\Support\MoveErrors;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Adds orders to a board and removes cards from it (spec §7.2), as
 * ecommerce-kanban-livewire's `ManagesAssignments` does. Every action
 * needs `kanbanBoard.update`.
 *
 * "Add order" searches the orders that aren't on the board (and that the
 * user may view) and adds one to a chosen column or the entry column.
 * "Remove from board" opens a confirmation with a one-time token
 * ({@see ActionTokens}), so a double-submitted removal changes nothing the
 * second time.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
class CardAssignmentsController extends Controller
{
    use HandlesBoard;

    /**
     * The token action name for a removal.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const REMOVE_ACTION = 'remove-card';

    /**
     * The most orders an "Add order" search returns.
     *
     * @since 1.0.0
     *
     * @var int
     */
    public const SEARCH_LIMIT = 10;

    /**
     * Orders matching `q` (order number or email) that aren't on the board,
     * newest first, with the columns they can go in.
     *
     * @since 1.0.0
     *
     * @param  Request      $request  The request.
     * @param  KanbanBoard  $board    The board.
     *
     * @return JsonResponse
     */
    public function search( Request $request, KanbanBoard $board ): JsonResponse
    {
        $this->authorizeBoard( $request, $board );
        $this->authorizeKanban( $request, 'kanbanBoard.update', $board );

        return new JsonResponse( [
            'results' => $this->results( $request, $board ),
            'columns' => [
                [ 'id' => '', 'name' => __( 'Entry column (automatic)' ) ],
                ...$this->columns( $board )->map( static fn ( KanbanColumn $column ): array => [ 'id' => (int) $column->id, 'name' => $column->displayLabel() ] )->all(),
            ],
        ] );
    }

    /**
     * Adds an order to the board.
     *
     * @since 1.0.0
     *
     * @param  AddOrderRequest  $request  The request.
     * @param  KanbanBoard      $board    The board.
     *
     * @throws ValidationException When the order is gone or the user may not view it.
     *
     * @return JsonResponse|RedirectResponse
     */
    public function store( AddOrderRequest $request, KanbanBoard $board ): JsonResponse|RedirectResponse
    {
        $order = Order::query()->find( $request->integer( 'order' ) );

        if ( null === $order || ! Authorization::allows( $request->user(), 'order.view', $order ) ) {
            throw ValidationException::withMessages( [ 'order' => __( 'That order no longer exists.' ) ] );
        }

        if ( OrderBoardAssignment::query()->active()->where( 'board_id', $board->id )->where( 'order_id', $order->id )->exists() ) {
            return $this->answer( $request, 'info', __( 'Order :number is already on :board.', [ 'number' => $order->order_number, 'board' => $board->name ] ), 'unchanged', 200, [ 'orderId' => (int) $order->id ] );
        }

        $column = $request->filled( 'column' ) ? KanbanColumn::query()->where( 'board_id', $board->id )->find( $request->integer( 'column' ) ) : null;
        $routes = app( KanbanRoutingService::class );
        $label  = $column?->displayLabel() ?? $routes->entryColumn( $board, $order )?->displayLabel() ?? '';

        try {
            $routes->assign( $order, $board, $column, self::actorId( $request ) );
        } catch ( EcommerceException $exception ) {
            return $this->answer( $request, 'error', MoveErrors::message( MoveErrors::code( $exception ), $label ), 'rejected', 422 );
        }

        return $this->answer( $request, 'success', __( 'Order :number added to this board.', [ 'number' => $order->order_number ] ), 'added', 200, [ 'orderId' => (int) $order->id ] );
    }

    /**
     * Opens a removal: the order number to confirm and the one-time token
     * the removal must carry. 404 for a card that isn't on the board.
     *
     * @since 1.0.0
     *
     * @param  Request      $request  The request.
     * @param  KanbanBoard  $board    The board.
     * @param  int          $order    The card's order.
     *
     * @return JsonResponse
     */
    public function removal( Request $request, KanbanBoard $board, int $order ): JsonResponse
    {
        $this->authorizeBoard( $request, $board );
        $this->authorizeKanban( $request, 'kanbanBoard.update', $board );

        if ( null === VisibleCards::assignment( $board, $order ) ) {
            return new JsonResponse( [ 'status' => 'rejected', 'message' => MoveErrors::message( 'not-on-board', '' ) ], 404 );
        }

        return new JsonResponse( [
            'number' => (string) Order::query()->whereKey( $order )->value( 'order_number' ),
            'token'  => ActionTokens::mint( $request->user(), self::removeScope( $board, $order ) ),
        ] );
    }

    /**
     * Removes a card from the board, once per token.
     *
     * @since 1.0.0
     *
     * @param  RemoveCardRequest  $request  The request.
     * @param  KanbanBoard        $board    The board.
     * @param  int                $order    The card's order.
     *
     * @return JsonResponse|RedirectResponse
     */
    public function destroy( RemoveCardRequest $request, KanbanBoard $board, int $order ): JsonResponse|RedirectResponse
    {
        $model = Order::query()->find( $order );

        // The card may have been hidden since the confirmation opened.
        if ( null === $model || null === VisibleCards::assignment( $board, $order ) ) {
            return $this->answer( $request, 'error', MoveErrors::message( 'not-on-board', '' ), 'rejected', 422 );
        }

        $user  = $request->user();
        $token = $request->string( 'token' )->toString();
        $scope = self::removeScope( $board, $order );

        if ( ! ActionTokens::isValid( $user, $scope, $token ) ) {
            return $this->answer( $request, 'warning', __( 'This action has expired. Reload the page and try again.' ), 'expired', 422 );
        }

        // The token is spent in the removal's transaction, so a removal that
        // fails, for any reason, leaves it usable for a retry.
        try {
            $removed = DB::transaction( function () use ( $user, $scope, $token, $model, $board, $request ): bool {
                if ( ! ActionTokens::consume( $user, self::REMOVE_ACTION, $scope, $token ) ) {
                    return false;
                }

                app( KanbanRoutingService::class )->remove( $model, $board, self::actorId( $request ) );

                return true;
            } );
        } catch ( EcommerceException $exception ) {
            return $this->answer( $request, 'error', MoveErrors::message( MoveErrors::code( $exception ), '' ), 'rejected', 422 );
        }

        if ( ! $removed ) {
            return $this->answer( $request, 'warning', __( 'That action was already submitted. Nothing was changed the second time.' ), 'unchanged', 200 );
        }

        return $this->answer( $request, 'success', __( 'Order :number removed from this board.', [ 'number' => $model->order_number ] ), 'removed', 200, [ 'orderId' => $order ] );
    }

    /**
     * The "Add order" search results.
     *
     * @since 1.0.0
     *
     * @param  Request      $request  The request.
     * @param  KanbanBoard  $board    The board.
     *
     * @return array<int, array{id: int, name: string, description: string}>
     */
    private function results( Request $request, KanbanBoard $board ): array
    {
        $search = is_scalar( $request->query( 'q' ) ) ? mb_substr( trim( (string) $request->query( 'q' ) ), 0, 100 ) : '';

        if ( '' === $search ) {
            return [];
        }

        $like = '%' . str_replace( [ '!', '%', '_' ], [ '!!', '!%', '!_' ], mb_strtolower( $search ) ) . '%';
        $user = $request->user();

        // Matches are read newest first, 50 at a time, until enough of them
        // pass `order.view`, so orders the user may not view can't crowd out
        // older ones they may.
        return Order::query()
            ->whereNotIn( 'id', OrderBoardAssignment::query()->active()->where( 'board_id', $board->id )->select( 'order_id' ) )
            ->where( static function ( $match ) use ( $like ): void {
                $match->orWhereRaw( "LOWER(order_number) LIKE ? ESCAPE '!'", [ $like ] )
                    ->orWhereRaw( "LOWER(email) LIKE ? ESCAPE '!'", [ $like ] );
            } )
            ->lazyByIdDesc( 50 )
            ->filter( static fn ( Order $order ): bool => Authorization::allows( $user, 'order.view', $order ) )
            ->take( self::SEARCH_LIMIT )
            ->map( static fn ( Order $order ): array => [
                'id'          => (int) $order->id,
                'name'        => __( 'Order :number · :customer', [ 'number' => $order->order_number, 'customer' => CardPresenter::customerName( $order ) ] ),
                'description' => null === $order->placed_at
                    ? MoneyFormatter::format( (int) $order->total_amount, (string) $order->currency )
                    : __( ':total · placed :date', [
                        'total' => MoneyFormatter::format( (int) $order->total_amount, (string) $order->currency ),
                        'date'  => LocalizedDate::format( $order->placed_at ),
                    ] ),
            ] )
            ->values()
            ->all();
    }

    /**
     * The token scope of a card's removal.
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard  $board  The board.
     * @param  int          $order  The card's order.
     *
     * @return string
     */
    private static function removeScope( KanbanBoard $board, int $order ): string
    {
        return self::REMOVE_ACTION . '|' . $board->id . ':' . $order;
    }
}
