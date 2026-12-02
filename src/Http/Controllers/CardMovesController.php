<?php

/**
 * Card moves controller.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers;

use ArtisanPackUI\Ecommerce\Exceptions\EcommerceException;
use ArtisanPackUI\Ecommerce\Kanban\KanbanCardPlacement;
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use ArtisanPackUI\Ecommerce\Models\Order;
use ArtisanPackUI\Ecommerce\Services\KanbanBoardService;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers\Concerns\HandlesBoard;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Requests\MoveCardRequest;
use ArtisanPackUI\EcommerceKanbanInertia\Inertia\Presenters\BoardPresenter;
use ArtisanPackUI\EcommerceKanbanInertia\Queries\ColumnCardsQuery;
use ArtisanPackUI\EcommerceKanbanInertia\Support\AutomationFeedback;
use ArtisanPackUI\EcommerceKanbanInertia\Support\CardPresenter;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Hooks;
use ArtisanPackUI\EcommerceKanbanInertia\Support\MoveErrors;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Statuses;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Toasts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;

/**
 * Moves cards between and within columns (spec §7.2, D10), as
 * ecommerce-kanban-livewire's `MovesCards` does.
 *
 * `options()` is the "Move to…" dialog's data, read when it opens and when
 * its column changes. `move()` serves both the dialog and drag-and-drop: a
 * card moved into an exit column (cancelled, refunded, failed) from another
 * column needs `confirmed`, since it changes the whole order's status on
 * every board; the engine then decides, and a refusal (WIP limit, status
 * machine, a `cardMoving` veto, ...) fires the `cardMoveFailed` action and
 * answers with a translated message. A move that ran automations tells the
 * mover in one toast ({@see AutomationFeedback}), unless the page gets that
 * from the engine's broadcasts (`live_feedback`).
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
class CardMovesController extends Controller
{
    use HandlesBoard;

    /**
     * The "Move to…" dialog's data for a card: the board's columns (the
     * card's own marked, full ones disabled), and the cards of `column`
     * (the card's own by default) it can be placed after.
     *
     * @since 1.0.0
     *
     * @param  Request      $request  The request (`column` picks the target).
     * @param  KanbanBoard  $board    The board.
     * @param  int          $order    The card's order.
     *
     * @return JsonResponse
     */
    public function options( Request $request, KanbanBoard $board, int $order ): JsonResponse
    {
        $this->authorizeBoard( $request, $board );
        $this->authorizeKanban( $request, 'kanbanCard.move', $board );

        $columns = $this->columns( $board );
        $current = $this->cardColumn( $board, $columns, $order );

        if ( null === $current ) {
            return new JsonResponse( [ 'status' => 'rejected', 'message' => MoveErrors::message( 'not-on-board', '' ) ], 404 );
        }

        $counts  = ColumnCardsQuery::counts( $board, $columns );
        $options = [];

        foreach ( $columns as $column ) {
            $id     = (int) $column->id;
            $total  = $counts[ $id ]['total'] ?? 0;
            $full   = null !== $column->wip_limit && $column->wip_limit > 0 && $total >= $column->wip_limit;
            $isHere = $id === (int) $current->id;
            $name   = match ( true ) {
                $isHere => __( ':column (current column)', [ 'column' => $column->displayLabel() ] ),
                $full   => __( ':column (at its WIP limit)', [ 'column' => $column->displayLabel() ] ),
                default => $column->displayLabel(),
            };

            $options[] = [ 'id' => $id, 'name' => $name, 'disabled' => $full && ! $isHere ];
        }

        $target = $columns->firstWhere( 'id', $request->integer( 'column', (int) $current->id ) ) ?? $current;
        $cards  = [];

        // One more than shown, to tell whether the list was cut short.
        foreach ( ColumnCardsQuery::cards( $target, BoardPresenter::MOVE_AFTER_LIMIT + 2 ) as $card ) {
            if ( (int) $card->order_id !== $order ) {
                $cards[] = [ 'id' => (int) $card->order_id, 'name' => __( 'Order :number · :customer', [ 'number' => $card->order->order_number, 'customer' => CardPresenter::customerName( $card->order ) ] ) ];
            }
        }

        return new JsonResponse( [
            'number'          => (string) Order::query()->whereKey( $order )->value( 'order_number' ),
            'currentColumnId' => (int) $current->id,
            'columnId'        => (int) $target->id,
            'columns'         => $options,
            'cards'           => array_slice( $cards, 0, BoardPresenter::MOVE_AFTER_LIMIT ),
            'cardsTruncated'  => count( $cards ) > BoardPresenter::MOVE_AFTER_LIMIT,
        ] );
    }

    /**
     * Moves a card.
     *
     * An Inertia visit goes back to the board (refusals as an error toast,
     * an exit column without `confirmed` as a `confirmed` validation error).
     * A JSON request gets `{ status, message }`: `moved` (200, with the
     * automation feedback `toast` or null), `rejected` (422) or `confirm`
     * (409, with the `pending` move to confirm). An Inertia visit gets the
     * automation feedback as a toast.
     *
     * @since 1.0.0
     *
     * @param  MoveCardRequest  $request  The request.
     * @param  KanbanBoard      $board    The board.
     * @param  int              $order    The card's order.
     *
     * @throws ValidationException When an exit-column move isn't confirmed (Inertia).
     *
     * @return JsonResponse|RedirectResponse
     */
    public function move( MoveCardRequest $request, KanbanBoard $board, int $order ): JsonResponse|RedirectResponse
    {
        $columns = $this->columns( $board );
        $column  = $columns->firstWhere( 'id', $request->integer( 'column' ) );
        $model   = Order::query()->find( $order );

        if ( null === $column ) {
            return $this->refuse( $request, $board, 'column-not-on-board', null, $model );
        }

        $current = null === $model ? null : $this->cardColumn( $board, $columns, $order );

        // Refuse before the exit-column confirmation, which names the order.
        if ( null === $current ) {
            return $this->refuse( $request, $board, 'not-on-board', $column, $model );
        }

        if ( ! $request->boolean( 'confirmed' ) && in_array( $column->substatus?->system_status, Statuses::EXIT, true ) && (int) $current->id !== (int) $column->id ) {
            return $this->askToConfirm( $request, $model, $column );
        }

        $since = AutomationFeedback::start( $request->boolean( 'live_feedback' ) );

        try {
            app( KanbanBoardService::class )->move( $model, $column, self::actorId( $request ), null, self::placement( $request ) );
        } catch ( EcommerceException $exception ) {
            return $this->refuse( $request, $board, MoveErrors::code( $exception ), $column, $model );
        }

        $toast = AutomationFeedback::sinceMove( $model, $board, $since );

        if ( self::wantsJsonAnswer( $request ) ) {
            return new JsonResponse( [ 'status' => 'moved', 'message' => '', 'orderId' => $order, 'columnIds' => array_values( array_unique( [ (int) $current->id, (int) $column->id ] ) ), 'toast' => $toast ] );
        }

        if ( null !== $toast ) {
            Toasts::pushToast( $toast );
        }

        return back( 303 );
    }

    /**
     * Where the request asks for the card: after or before a card, at the
     * top or the bottom.
     *
     * @since 1.0.0
     *
     * @param  MoveCardRequest  $request  The request.
     *
     * @return KanbanCardPlacement
     */
    private static function placement( MoveCardRequest $request ): KanbanCardPlacement
    {
        return match ( $request->string( 'position' )->toString() ) {
            KanbanCardPlacement::AFTER  => KanbanCardPlacement::after( $request->integer( 'after_order' ) ),
            KanbanCardPlacement::BEFORE => KanbanCardPlacement::before( $request->integer( 'before_order' ) ),
            default                     => KanbanCardPlacement::end( $request->string( 'position' )->toString() ),
        };
    }

    /**
     * Asks to confirm a move into an exit column.
     *
     * @since 1.0.0
     *
     * @param  Request       $request  The request.
     * @param  Order         $order    The order.
     * @param  KanbanColumn  $column   The exit column.
     *
     * @throws ValidationException For an Inertia visit.
     *
     * @return JsonResponse
     */
    private function askToConfirm( Request $request, Order $order, KanbanColumn $column ): JsonResponse
    {
        $pending = [
            'number' => (string) $order->order_number,
            'column' => $column->displayLabel(),
            'status' => Statuses::label( 'system', $column->substatus?->system_status ),
        ];
        $title   = __( 'Move order :number to :column?', $pending );

        if ( ! self::wantsJsonAnswer( $request ) ) {
            throw ValidationException::withMessages( [ 'confirmed' => $title ] );
        }

        return new JsonResponse( [
            'status'  => 'confirm',
            'message' => $title,
            'pending' => [
                ...$pending,
                'description' => __( 'This changes the whole order\'s status to :status, on every board it is on.', [ 'status' => $pending['status'] ] ),
            ],
        ], 409 );
    }

    /**
     * Refuses a move: fires `cardMoveFailed` and answers with the code's
     * message.
     *
     * @since 1.0.0
     *
     * @param  Request            $request  The request.
     * @param  KanbanBoard        $board    The board.
     * @param  string             $code     The refusal code.
     * @param  KanbanColumn|null  $column   The target column, if it is on the board.
     * @param  Order|null         $order    The order, if it exists.
     *
     * @return JsonResponse|RedirectResponse
     */
    private function refuse( Request $request, KanbanBoard $board, string $code, ?KanbanColumn $column, ?Order $order = null ): JsonResponse|RedirectResponse
    {
        /**
         * Fires when the board refuses, or the engine rejects, a card move.
         *
         * @since 1.0.0
         *
         * @hook ap.ecommerceKanbanInertia.cardMoveFailed
         *
         * @param  string                                            $code    The `KanbanOperationException` code, or the board's own.
         * @param  Order|null                                        $order   The order.
         * @param  KanbanColumn|null                                 $column  The target column.
         * @param  KanbanBoard                                       $board   The board.
         * @param  \Illuminate\Contracts\Auth\Authenticatable|null  $user    The user.
         */
        doAction( Hooks::CARD_MOVE_FAILED, $code, $order, $column, $board, $request->user() );

        return $this->answer( $request, 'error', MoveErrors::message( $code, $column?->displayLabel() ?? '' ), 'rejected', 422, [ 'code' => $code ] );
    }
}
