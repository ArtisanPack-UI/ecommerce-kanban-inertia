<?php

/**
 * Automations controller.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers;

use ArtisanPackUI\Ecommerce\Events\KanbanBoardConfigChanged;
use ArtisanPackUI\Ecommerce\Models\KanbanAutomation;
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers\Concerns\HandlesBoard;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Requests\DeleteAutomationRequest;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Requests\SetAutomationActiveRequest;
use ArtisanPackUI\EcommerceKanbanInertia\Inertia\Presenters\AutomationsPanelPresenter;
use ArtisanPackUI\EcommerceKanbanInertia\Support\ActionTokens;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Authorization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Throwable;

/**
 * The automations panel (spec §7.9, D6), as ecommerce-kanban-livewire's
 * `AutomationsPanel` serves it: what fires when a card enters or leaves a
 * column.
 *
 * Anyone who can view the board can read the list. With
 * `kanbanBoard.update` an automation can be switched on or off and deleted
 * (confirmed, once per one-time token, {@see ActionTokens}). A change is
 * broadcast as a board config change, so other open boards update their
 * column badges; a failing listener is reported, not turned into a failed
 * request, since the change is already saved.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
class AutomationsController extends Controller
{
    use HandlesBoard;

    /**
     * The token action name for deleting an automation.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const DELETE_ACTION = 'delete-automation';

    /**
     * The panel's data for the whole board, or for `column` (404 for a
     * column that isn't on the board).
     *
     * @since 1.0.0
     *
     * @param  Request      $request  The request (`column` picks a column).
     * @param  KanbanBoard  $board    The board.
     *
     * @return JsonResponse
     */
    public function index( Request $request, KanbanBoard $board ): JsonResponse
    {
        $this->authorizeBoard( $request, $board );

        $column = null;

        if ( null !== $request->query( 'column' ) && '' !== $request->query( 'column' ) ) {
            $column = is_numeric( $request->query( 'column' ) )
                ? KanbanColumn::query()->where( 'board_id', $board->id )->with( 'substatus' )->find( (int) $request->query( 'column' ) )
                : null;

            abort_if( null === $column, 404 );
        }

        return new JsonResponse( AutomationsPanelPresenter::present( $board, $column, Authorization::allows( $request->user(), 'kanbanBoard.update', $board ) ) );
    }

    /**
     * Switches an automation on or off. Setting the state it already has
     * changes nothing (`unchanged`), so a repeated or late request can't
     * flip it back.
     *
     * @since 1.0.0
     *
     * @param  SetAutomationActiveRequest  $request     The request.
     * @param  KanbanBoard                 $board       The board.
     * @param  int                         $automation  The automation.
     *
     * @return JsonResponse|RedirectResponse
     */
    public function update( SetAutomationActiveRequest $request, KanbanBoard $board, int $automation ): JsonResponse|RedirectResponse
    {
        $model  = $this->automation( $board, $automation );
        $active = $request->boolean( 'active' );

        if ( (bool) $model->is_active === $active ) {
            if ( self::wantsJsonAnswer( $request ) ) {
                return new JsonResponse( [ 'status' => 'unchanged', 'message' => '', 'automationId' => (int) $model->id, 'active' => $active ] );
            }

            return back( 303 );
        }

        $model->is_active = $active;
        $model->save();

        self::changed( $request, $board );

        return $this->answer( $request, 'success', $active ? __( 'Automation switched on.' ) : __( 'Automation switched off.' ), 'saved', 200, [ 'automationId' => (int) $model->id, 'active' => $active ] );
    }

    /**
     * Opens an automation's delete confirmation: its row and the one-time
     * token the delete must carry.
     *
     * @since 1.0.0
     *
     * @param  Request      $request     The request.
     * @param  KanbanBoard  $board       The board.
     * @param  int          $automation  The automation.
     *
     * @return JsonResponse
     */
    public function deletion( Request $request, KanbanBoard $board, int $automation ): JsonResponse
    {
        $this->authorizeBoard( $request, $board );
        $this->authorizeKanban( $request, 'kanbanBoard.update', $board );

        $model = $this->automation( $board, $automation );

        return new JsonResponse( [
            ...AutomationsPanelPresenter::row( $model, AutomationsPanelPresenter::labels( $board ), true ),
            'token' => ActionTokens::mint( $request->user(), self::deleteScope( $board, (int) $model->id ) ),
        ] );
    }

    /**
     * Deletes an automation, once per token.
     *
     * @since 1.0.0
     *
     * @param  DeleteAutomationRequest  $request     The request.
     * @param  KanbanBoard              $board       The board.
     * @param  int                      $automation  The automation.
     *
     * @return JsonResponse|RedirectResponse
     */
    public function destroy( DeleteAutomationRequest $request, KanbanBoard $board, int $automation ): JsonResponse|RedirectResponse
    {
        $model = $this->automation( $board, $automation );
        $user  = $request->user();
        $token = $request->string( 'token' )->toString();
        $scope = self::deleteScope( $board, (int) $model->id );

        if ( ! ActionTokens::isValid( $user, $scope, $token ) ) {
            return $this->answer( $request, 'warning', __( 'This action has expired. Reload the page and try again.' ), 'expired', 422 );
        }

        // The token is spent in the delete's transaction, so a delete that
        // fails, for any reason, leaves it usable for a retry.
        $deleted = DB::transaction( static function () use ( $user, $scope, $token, $model ): ?bool {
            if ( ! ActionTokens::consume( $user, self::DELETE_ACTION, $scope, $token ) ) {
                return null;
            }

            return (bool) $model->delete();
        } );

        if ( null === $deleted ) {
            return $this->answer( $request, 'warning', __( 'That action was already submitted. Nothing was changed the second time.' ), 'unchanged', 200 );
        }

        // A `deleting` listener kept the automation: the token is spent, and
        // there is nothing to report, as in the Livewire panel.
        if ( ! $deleted ) {
            if ( self::wantsJsonAnswer( $request ) ) {
                return new JsonResponse( [ 'status' => 'unchanged', 'message' => '', 'automationId' => (int) $model->id ] );
            }

            return back( 303 );
        }

        self::changed( $request, $board );

        return $this->answer( $request, 'success', __( 'Automation deleted.' ), 'removed', 200, [ 'automationId' => (int) $model->id ] );
    }

    /**
     * An automation on the board, or a 404.
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard  $board       The board.
     * @param  int          $automation  The automation id.
     *
     * @return KanbanAutomation
     */
    private function automation( KanbanBoard $board, int $automation ): KanbanAutomation
    {
        $model = KanbanAutomation::query()->where( 'board_id', $board->id )->find( $automation );

        abort_if( null === $model, 404 );

        return $model;
    }

    /**
     * Tells other open boards that the board's setup changed. Runs after
     * the change is saved, so a listener that throws (a broadcaster that is
     * down, say) is reported instead of failing the request, and the panel
     * never shows a state the database doesn't hold.
     *
     * @since 1.0.0
     *
     * @param  Request      $request  The request.
     * @param  KanbanBoard  $board    The board.
     *
     * @return void
     */
    private static function changed( Request $request, KanbanBoard $board ): void
    {
        try {
            Event::dispatch( new KanbanBoardConfigChanged( $board, KanbanBoardConfigChanged::BOARD_UPDATED, null, self::actorId( $request ) ) );
        } catch ( Throwable $exception ) {
            report( $exception );
        }
    }

    /**
     * The token scope of an automation's delete.
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard  $board       The board.
     * @param  int          $automation  The automation.
     *
     * @return string
     */
    private static function deleteScope( KanbanBoard $board, int $automation ): string
    {
        return self::DELETE_ACTION . '|' . $board->id . ':' . $automation;
    }
}
