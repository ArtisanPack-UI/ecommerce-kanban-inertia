<?php

/**
 * Card detail controller.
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
use ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers\Concerns\HandlesBoard;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Requests\AddToBoardRequest;
use ArtisanPackUI\EcommerceKanbanInertia\Inertia\Presenters\CardDrawerPresenter;
use ArtisanPackUI\EcommerceKanbanInertia\Support\MoveErrors;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;

/**
 * The card slide-out (spec §7.6, §7.6.1), as ecommerce-kanban-livewire's
 * `CardDetail` serves it: the order view, and adding the order to another
 * board (optionally in a chosen column) with `kanbanBoard.update` on that
 * board.
 *
 * "Move to…", "Remove from board" and closing are the board's own: the
 * page hands off to its "Move to…" dialog and removal confirmation, which
 * use the card routes the slide-out's `urls` carry.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
class CardDetailController extends Controller
{
    use HandlesBoard;

    /**
     * The slide-out's data for a card. `announced` is the `announcedState`
     * the page last got for it, so a change of status or column is read
     * out. 404 for a card that isn't on the board (or that the card query
     * hides), 403 without `order.view`.
     *
     * @since 1.0.0
     *
     * @param  Request      $request  The request.
     * @param  KanbanBoard  $board    The board.
     * @param  int          $order    The card's order.
     *
     * @return JsonResponse
     */
    public function show( Request $request, KanbanBoard $board, int $order ): JsonResponse
    {
        $this->authorizeBoard( $request, $board );

        $model   = Order::query()->with( 'items.product' )->find( $order );
        $refusal = CardDrawerPresenter::refusal( $board, $model, $request->user() );

        if ( null !== $refusal ) {
            return self::refuse( $refusal );
        }

        $announced = is_string( $request->query( 'announced' ) ) ? mb_substr( (string) $request->query( 'announced' ), 0, 255 ) : null;

        return new JsonResponse( CardDrawerPresenter::present( $board, $model, $request->user(), $announced ) );
    }

    /**
     * The columns "Add to board" offers on `board` (the target), when the
     * user may add the order to it; an empty list otherwise.
     *
     * @since 1.0.0
     *
     * @param  Request      $request  The request (`board` names the target).
     * @param  KanbanBoard  $board    The board the slide-out is on.
     * @param  int          $order    The card's order.
     *
     * @return JsonResponse
     */
    public function columns( Request $request, KanbanBoard $board, int $order ): JsonResponse
    {
        $this->authorizeBoard( $request, $board );

        $model   = Order::query()->find( $order );
        $refusal = CardDrawerPresenter::refusal( $board, $model, $request->user() );

        if ( null !== $refusal ) {
            return self::refuse( $refusal );
        }

        $target = is_numeric( $request->query( 'board' ) ) ? (int) $request->query( 'board' ) : null;
        $boards = array_column( CardDrawerPresenter::assignableBoards( $model, $request->user() ), 'id' );

        return new JsonResponse( [
            'columns' => null !== $target && in_array( $target, $boards, true ) ? CardDrawerPresenter::addColumns( $target ) : [],
        ] );
    }

    /**
     * Puts the order on another board. A column that isn't on that board
     * is refused rather than swapped for the entry column, and an order
     * already on it is reported rather than added again.
     *
     * @since 1.0.0
     *
     * @param  AddToBoardRequest  $request  The request.
     * @param  KanbanBoard        $board    The board the slide-out is on.
     * @param  int                $order    The card's order.
     *
     * @throws ValidationException When the board or column isn't one the order can go on.
     *
     * @return JsonResponse|RedirectResponse
     */
    public function store( AddToBoardRequest $request, KanbanBoard $board, int $order ): JsonResponse|RedirectResponse
    {
        $model   = Order::query()->find( $order );
        $refusal = CardDrawerPresenter::refusal( $board, $model, $request->user() );

        if ( null !== $refusal ) {
            return $this->answer( $request, 'error', CardDrawerPresenter::refusalMessage( $refusal ), 'rejected', 'forbidden' === $refusal ? 403 : 404 );
        }

        $target = KanbanBoard::query()->where( 'is_active', true )->find( $request->integer( 'board' ) );

        if ( null === $target ) {
            throw ValidationException::withMessages( [ 'board' => __( 'Choose a board.' ) ] );
        }

        $this->authorizeKanban( $request, 'kanbanBoard.update', $target );

        $column = $request->filled( 'column' ) ? KanbanColumn::query()->where( 'board_id', $target->id )->find( $request->integer( 'column' ) ) : null;

        if ( $request->filled( 'column' ) && null === $column ) {
            throw ValidationException::withMessages( [ 'column' => __( 'Choose a column on that board.' ) ] );
        }

        if ( OrderBoardAssignment::query()->active()->where( 'board_id', $target->id )->where( 'order_id', $model->id )->exists() ) {
            return $this->answer( $request, 'info', __( 'Order :number is already on :board.', [ 'number' => $model->order_number, 'board' => $target->name ] ), 'unchanged', 200, [ 'orderId' => (int) $model->id ] );
        }

        $routes = app( KanbanRoutingService::class );
        $label  = $column?->displayLabel() ?? $routes->entryColumn( $target, $model )?->displayLabel() ?? '';

        try {
            $routes->assign( $model, $target, $column, self::actorId( $request ) );
        } catch ( EcommerceException $exception ) {
            return $this->answer( $request, 'error', MoveErrors::message( MoveErrors::code( $exception ), $label ), 'rejected', 422 );
        }

        return $this->answer( $request, 'success', __( 'Order :number added to :board.', [ 'number' => $model->order_number, 'board' => $target->name ] ), 'added', 200, [ 'orderId' => (int) $model->id ] );
    }

    /**
     * Refuses to open a card: 404 when it isn't on the board, 403 without
     * `order.view`.
     *
     * @since 1.0.0
     *
     * @param  string  $refusal  {@see CardDrawerPresenter::refusal()}.
     *
     * @return JsonResponse
     */
    private static function refuse( string $refusal ): JsonResponse
    {
        return new JsonResponse( [ 'status' => 'rejected', 'message' => CardDrawerPresenter::refusalMessage( $refusal ) ], 'forbidden' === $refusal ? 403 : 404 );
    }
}
