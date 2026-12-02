<?php

/**
 * Card widget picker controller.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers;

use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use ArtisanPackUI\Ecommerce\Services\KanbanCardWidgetService;
use ArtisanPackUI\Ecommerce\Services\KanbanColumnService;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers\Concerns\HandlesBoard;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Requests\WidgetListRequest;
use ArtisanPackUI\EcommerceKanbanInertia\Inertia\Presenters\WidgetPickerPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;

/**
 * The card widget picker (spec §7.8, D6), as ecommerce-kanban-livewire's
 * `WidgetPicker` serves it: which widgets a column's cards show, or the
 * board's default for columns that don't choose, in order, with each
 * widget's settings. Every action needs `kanbanBoard.update`.
 *
 * `show()` opens the picker with the stored list; the page edits the list
 * and sends it to `preview()` after each change (a read: the mutation
 * limiter doesn't count it), then to `update()`, which saves it through the
 * engine. The engine's validation messages come back on `entries.*` fields.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
class WidgetsController extends Controller
{
    use HandlesBoard;

    /**
     * Opens the picker for `column`, or the board default without one (404
     * for a column that isn't on the board).
     *
     * @since 1.0.0
     *
     * @param  Request      $request  The request (`column` picks a column).
     * @param  KanbanBoard  $board    The board.
     *
     * @return JsonResponse
     */
    public function show( Request $request, KanbanBoard $board ): JsonResponse
    {
        $this->authorizeBoard( $request, $board );
        $this->authorizeKanban( $request, 'kanbanBoard.update', $board );

        $presenter = new WidgetPickerPresenter( $board, $this->column( $board, $request->query( 'column' ) ) );

        return new JsonResponse( $presenter->present( $presenter->storedEntries() ) );
    }

    /**
     * The picker's data for the list as the page holds it: the cleaned
     * list, which list applies, and the card preview.
     *
     * @since 1.0.0
     *
     * @param  WidgetListRequest  $request  The request.
     * @param  KanbanBoard        $board    The board.
     *
     * @return JsonResponse
     */
    public function preview( WidgetListRequest $request, KanbanBoard $board ): JsonResponse
    {
        $presenter = new WidgetPickerPresenter( $board, $this->column( $board, $request->input( 'column' ) ) );

        return new JsonResponse( $presenter->present( $request->input( 'entries', [] ) ) );
    }

    /**
     * Saves the list through the engine. A column deleted while the picker
     * was open is refused (and nothing is saved).
     *
     * @since 1.0.0
     *
     * @param  WidgetListRequest  $request  The request.
     * @param  KanbanBoard        $board    The board.
     *
     * @throws ValidationException When the engine refuses a setting.
     *
     * @return JsonResponse|RedirectResponse
     */
    public function update( WidgetListRequest $request, KanbanBoard $board ): JsonResponse|RedirectResponse
    {
        $columnId = $request->input( 'column' );
        $column   = null === $columnId ? null : KanbanColumn::query()->where( 'board_id', $board->id )->with( [ 'substatus', 'board' ] )->find( (int) $columnId );

        if ( null !== $columnId && null === $column ) {
            return $this->answer( $request, 'error', __( 'That column no longer exists, so its widgets were not saved.' ), 'rejected', 404 );
        }

        $presenter = new WidgetPickerPresenter( $board, $column );
        $list      = $presenter->storedList( WidgetPickerPresenter::normalize( $request->input( 'entries', [] ) ) );
        $actor     = self::actorId( $request );

        try {
            if ( null === $column ) {
                app( KanbanCardWidgetService::class )->setBoardWidgets( $board, $list, $actor );
            } else {
                app( KanbanColumnService::class )->update( $column, [ 'card_widgets' => $list ], $actor );
            }
        } catch ( ValidationException $exception ) {
            $errors = [];

            foreach ( $exception->errors() as $attribute => $messages ) {
                $errors[ (string) preg_replace( '/^card_widgets/', 'entries', (string) $attribute ) ] = $messages;
            }

            throw ValidationException::withMessages( $errors );
        }

        return $this->answer( $request, 'success', __( 'Card widgets saved.' ), 'saved', 200, [ 'columnId' => null === $column ? null : (int) $column->id ] );
    }

    /**
     * The column a picker request names, null for the board default, or a
     * 404 for a column that isn't on the board.
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard  $board  The board.
     * @param  mixed        $id     The `column` parameter.
     *
     * @return KanbanColumn|null
     */
    private function column( KanbanBoard $board, mixed $id ): ?KanbanColumn
    {
        if ( null === $id || '' === $id ) {
            return null;
        }

        $column = is_numeric( $id ) ? KanbanColumn::query()->where( 'board_id', $board->id )->with( [ 'substatus', 'board' ] )->find( (int) $id ) : null;

        abort_if( null === $column, 404 );

        return $column;
    }
}
