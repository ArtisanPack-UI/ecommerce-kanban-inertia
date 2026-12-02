<?php

/**
 * Columns controller.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers;

use ArtisanPackUI\Ecommerce\Exceptions\EcommerceException;
use ArtisanPackUI\Ecommerce\Exceptions\KanbanColumnNotEmptyException;
use ArtisanPackUI\Ecommerce\Exceptions\KanbanOperationException;
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use ArtisanPackUI\Ecommerce\Services\KanbanColumnService;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers\Concerns\HandlesBoard;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Requests\AddColumnRequest;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Requests\DeleteColumnRequest;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Requests\ReorderColumnsRequest;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Requests\SaveColumnRequest;
use ArtisanPackUI\EcommerceKanbanInertia\Queries\ColumnCardsQuery;
use ArtisanPackUI\EcommerceKanbanInertia\Support\ActionTokens;
use ArtisanPackUI\EcommerceKanbanInertia\Support\MoveErrors;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Statuses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Board edit mode (spec §7.9), as ecommerce-kanban-livewire's
 * `EditsColumns` does: adding, renaming, recoloring, limiting, reordering
 * and removing columns. Every action needs `kanbanBoard.update`, and goes
 * through the engine's `KanbanColumnService`, whose rule messages come back
 * as validation errors.
 *
 * Removing a column opens a confirmation with a one-time token. A column
 * that still holds cards needs a column to move them to (and
 * `kanbanCard.move`); when that column changes their order status
 * (cancelled, refunded, failed), the user confirms that too.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
class ColumnsController extends Controller
{
    use HandlesBoard;

    /**
     * The token action name for removing a column.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const DELETE_ACTION = 'delete-column';

    /**
     * Adds a column for a sub-status at the end of the board.
     *
     * @since 1.0.0
     *
     * @param  AddColumnRequest  $request  The request.
     * @param  KanbanBoard       $board    The board.
     *
     * @throws ValidationException When the engine refuses the sub-status.
     *
     * @return JsonResponse|RedirectResponse
     */
    public function store( AddColumnRequest $request, KanbanBoard $board ): JsonResponse|RedirectResponse
    {
        $column = null;

        $refusal = $this->write( $request, function () use ( $request, $board, &$column ): void {
            $column = app( KanbanColumnService::class )->create( $board, [ 'substatus_id' => $request->integer( 'substatus_id' ) ], self::actorId( $request ) );
        } );

        if ( null !== $refusal ) {
            return $refusal;
        }

        return $this->answer( $request, 'success', __( 'Column ":column" added.', [ 'column' => $column?->displayLabel() ?? '' ] ), 'added', 200, [ 'columnId' => (int) $column?->id ] );
    }

    /**
     * Saves a column's label, color, icon and WIP limit.
     *
     * @since 1.0.0
     *
     * @param  SaveColumnRequest  $request  The request.
     * @param  KanbanBoard        $board    The board.
     * @param  int                $column   The column.
     *
     * @throws ValidationException When the engine refuses a value.
     *
     * @return JsonResponse|RedirectResponse
     */
    public function update( SaveColumnRequest $request, KanbanBoard $board, int $column ): JsonResponse|RedirectResponse
    {
        $model = $this->boardColumn( $board, $column );

        $refusal = $this->write( $request, fn () => app( KanbanColumnService::class )->update( $model, $request->settings(), self::actorId( $request ) ) );

        if ( null !== $refusal ) {
            return $refusal;
        }

        return $this->answer( $request, 'success', __( 'Column ":column" saved.', [ 'column' => $model->fresh( 'substatus' )?->displayLabel() ?? $model->displayLabel() ] ), 'saved', 200, [ 'columnId' => (int) $model->id ] );
    }

    /**
     * Puts the columns in a new order. A list that no longer matches the
     * board's columns (someone added or removed one meanwhile) is refused,
     * and the client reloads the board.
     *
     * @since 1.0.0
     *
     * @param  ReorderColumnsRequest  $request  The request.
     * @param  KanbanBoard            $board    The board.
     *
     * @return JsonResponse|RedirectResponse
     */
    public function reorder( ReorderColumnsRequest $request, KanbanBoard $board ): JsonResponse|RedirectResponse
    {
        try {
            app( KanbanColumnService::class )->reorder( $board, array_values( (array) $request->input( 'columns', [] ) ), self::actorId( $request ) );
        } catch ( KanbanOperationException ) {
            return $this->answer( $request, 'error', __( 'The columns changed while you were editing. The board has been refreshed.' ), 'rejected', 409 );
        }

        if ( self::wantsJsonAnswer( $request ) ) {
            return new JsonResponse( [ 'status' => 'moved', 'message' => '' ] );
        }

        return back( 303 );
    }

    /**
     * Opens a column's removal: what to confirm, the columns its cards can
     * move to (with whether each changes their order status), and the
     * one-time token the removal must carry.
     *
     * @since 1.0.0
     *
     * @param  Request      $request  The request.
     * @param  KanbanBoard  $board    The board.
     * @param  int          $column   The column.
     *
     * @return JsonResponse
     */
    public function deletion( Request $request, KanbanBoard $board, int $column ): JsonResponse
    {
        $this->authorizeBoard( $request, $board );
        $this->authorizeKanban( $request, 'kanbanBoard.update', $board );

        $columns = $this->columns( $board );
        $model   = $columns->firstWhere( 'id', $column );

        abort_if( null === $model, 404 );

        $counts = ColumnCardsQuery::counts( $board, $columns );

        return new JsonResponse( [
            'label'   => $model->displayLabel(),
            'cards'   => (int) ( $counts[ $column ]['total'] ?? 0 ),
            'token'   => ActionTokens::mint( $request->user(), self::deleteScope( $board, $column ) ),
            'columns' => $columns
                ->reject( static fn ( KanbanColumn $other ): bool => (int) $other->id === $column )
                ->map( static fn ( KanbanColumn $other ): array => [
                    'id'     => (int) $other->id,
                    'name'   => $other->displayLabel(),
                    'exit'   => self::isExitColumn( $other ),
                    'status' => Statuses::label( 'system', $other->substatus?->system_status ),
                ] )
                ->values()
                ->all(),
        ] );
    }

    /**
     * Removes a column, once per token, moving its cards to `move_to`.
     *
     * @since 1.0.0
     *
     * @param  DeleteColumnRequest  $request  The request.
     * @param  KanbanBoard          $board    The board.
     * @param  int                  $column   The column.
     *
     * @throws ValidationException When the cards need a column, a status change isn't confirmed, or the engine won't move a card.
     *
     * @return JsonResponse|RedirectResponse
     */
    public function destroy( DeleteColumnRequest $request, KanbanBoard $board, int $column ): JsonResponse|RedirectResponse
    {
        $model  = $this->boardColumn( $board, $column );
        $moveTo = $request->filled( 'move_to' ) ? KanbanColumn::query()->with( 'substatus' )->where( 'board_id', $board->id )->find( $request->integer( 'move_to' ) ) : null;

        if ( null !== $moveTo ) {
            $this->authorizeKanban( $request, 'kanbanCard.move', $board );
        }

        // Checked before the token is spent, so confirming can retry it.
        if ( null !== $moveTo && (int) $moveTo->id !== (int) $model->id && self::isExitColumn( $moveTo ) && $model->cardCount() > 0 && ! $request->boolean( 'confirm_exit' ) ) {
            throw ValidationException::withMessages( [ 'confirm_exit' => __( 'Confirm that the orders\' status will change before removing the column.' ) ] );
        }

        $user  = $request->user();
        $token = $request->string( 'token' )->toString();
        $scope = self::deleteScope( $board, $column );
        $label = $model->displayLabel();

        if ( ! ActionTokens::isValid( $user, $scope, $token ) ) {
            return $this->answer( $request, 'warning', __( 'This action has expired. Reload the page and try again.' ), 'expired', 422 );
        }

        // The token is spent in the removal's transaction, so a removal that
        // fails, for any reason, leaves it usable for a retry.
        try {
            $removed = DB::transaction( function () use ( $user, $scope, $token, $model, $moveTo, $request ): bool {
                if ( ! ActionTokens::consume( $user, self::DELETE_ACTION, $scope, $token ) ) {
                    return false;
                }

                app( KanbanColumnService::class )->delete( $model, $moveTo, self::actorId( $request ) );

                return true;
            } );
        } catch ( KanbanColumnNotEmptyException $exception ) {
            throw ValidationException::withMessages( [ 'move_to' => trans_choice(
                'This column still has :count card. Choose a column to move it to.|This column still has :count cards. Choose a column to move them to.',
                $exception->cardCount,
                [ 'count' => $exception->cardCount ],
            ) ] );
        } catch ( KanbanOperationException $exception ) {
            return $this->answer( $request, 'error', __( 'Column ":column" could not be removed: :reason', [ 'column' => $label, 'reason' => $exception->getMessage() ] ), 'rejected', 422 );
        } catch ( EcommerceException $exception ) {
            // A card the engine won't move into the chosen column (its
            // status can't change that way, or the column can't hold it).
            throw ValidationException::withMessages( [ 'move_to' => MoveErrors::message( MoveErrors::code( $exception ), $moveTo?->displayLabel() ?? '' ) ] );
        }

        if ( ! $removed ) {
            return $this->answer( $request, 'warning', __( 'That action was already submitted. Nothing was changed the second time.' ), 'unchanged', 200 );
        }

        return $this->answer( $request, 'success', __( 'Column ":column" removed.', [ 'column' => $label ] ), 'removed', 200, [ 'columnId' => $column ] );
    }

    /**
     * A column on the board, or a 404.
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard  $board   The board.
     * @param  int          $column  The column id.
     *
     * @return KanbanColumn
     */
    private function boardColumn( KanbanBoard $board, int $column ): KanbanColumn
    {
        $model = $this->columns( $board )->firstWhere( 'id', $column );

        abort_if( null === $model, 404 );

        return $model;
    }

    /**
     * Runs a column write, turning an engine refusal into an answer.
     *
     * The engine's rule messages surface as its own validation errors on the
     * request's fields; any other refusal is an error toast.
     *
     * @since 1.0.0
     *
     * @param  Request   $request  The request.
     * @param  callable  $write    The write.
     *
     * @throws ValidationException When the engine refuses a value.
     *
     * @return JsonResponse|RedirectResponse|null Null when the write ran.
     */
    private function write( Request $request, callable $write ): JsonResponse|RedirectResponse|null
    {
        try {
            $write();
        } catch ( EcommerceException $exception ) {
            return $this->answer( $request, 'error', $exception->getMessage(), 'rejected', 422 );
        }

        return null;
    }

    /**
     * Whether moving a card into a column changes its order status to an
     * exit status.
     *
     * @since 1.0.0
     *
     * @param  KanbanColumn  $column  The column.
     *
     * @return bool
     */
    private static function isExitColumn( KanbanColumn $column ): bool
    {
        return in_array( $column->substatus?->system_status, Statuses::EXIT, true );
    }

    /**
     * The token scope of a column's removal.
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard  $board   The board.
     * @param  int          $column  The column.
     *
     * @return string
     */
    private static function deleteScope( KanbanBoard $board, int $column ): string
    {
        return self::DELETE_ACTION . '|' . $board->id . ':' . $column;
    }
}
