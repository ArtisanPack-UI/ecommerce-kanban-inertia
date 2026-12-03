<?php

/**
 * Board controller helpers.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers\Concerns;

use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use ArtisanPackUI\EcommerceKanbanInertia\Queries\VisibleCards;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Authorization;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Toasts;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Authorization, lookups and responses shared by the board's controllers.
 *
 * Every board request re-checks that the user may open the board, as the
 * Livewire board's `hydrate()` does on every update. A write answers an
 * Inertia visit by going back to the page with a toast (the board keeps
 * its filters, which live in the URL), and a JSON request (drag-and-drop,
 * which reverts the card itself) with `{ status, message }`.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
trait HandlesBoard
{
    /**
     * Refuses a user who may not open the board: 403 without
     * `kanbanBoard.view`, 404 for a switched-off board they can't edit.
     *
     * @since 1.0.0
     *
     * @param  Request      $request  The request.
     * @param  KanbanBoard  $board    The board.
     *
     * @return void
     */
    protected function authorizeBoard( Request $request, KanbanBoard $board ): void
    {
        abort_unless( Authorization::allows( $request->user(), 'kanbanBoard.view', $board ), 403 );
        abort_unless( Authorization::canOpenBoard( $request->user(), $board ), 404 );
    }

    /**
     * Refuses (403) a user without an ability on the board.
     *
     * @since 1.0.0
     *
     * @param  Request      $request  The request.
     * @param  string       $ability  The `{resource}.{action}` ability.
     * @param  KanbanBoard  $board    The board.
     *
     * @return void
     */
    protected function authorizeKanban( Request $request, string $ability, KanbanBoard $board ): void
    {
        if ( ! Authorization::allows( $request->user(), $ability, $board ) ) {
            abort( 403, __( 'You are not allowed to do that.' ) );
        }
    }

    /**
     * The board's columns, in position order, with their sub-status and the
     * board set.
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard  $board  The board.
     *
     * @return Collection<int, KanbanColumn>
     */
    protected function columns( KanbanBoard $board ): Collection
    {
        $columns = $board->columns()->with( 'substatus' )->get();

        foreach ( $columns as $column ) {
            $column->setRelation( 'board', $board );
        }

        return $columns;
    }

    /**
     * The column a visible card is in, or null when the order isn't on the
     * board or its card is hidden.
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard                    $board    The board.
     * @param  Collection<int, KanbanColumn>  $columns  The board's columns.
     * @param  int                            $orderId  The order.
     *
     * @return KanbanColumn|null
     */
    protected function cardColumn( KanbanBoard $board, Collection $columns, int $orderId ): ?KanbanColumn
    {
        $substatusId = VisibleCards::assignment( $board, $orderId )?->substatus_id;

        return null === $substatusId ? null : $columns->firstWhere( 'substatus_id', (int) $substatusId );
    }

    /**
     * The acting user's id, for the engine's audit trail.
     *
     * @since 1.0.0
     *
     * @param  Request  $request  The request.
     *
     * @return int|null
     */
    protected static function actorId( Request $request ): ?int
    {
        $id = $request->user()?->getAuthIdentifier();

        return is_numeric( $id ) ? (int) $id : null;
    }

    /**
     * Whether to answer with JSON rather than a redirect.
     *
     * @since 1.0.0
     *
     * @param  Request  $request  The request.
     *
     * @return bool
     */
    protected static function wantsJsonAnswer( Request $request ): bool
    {
        return $request->expectsJson() && ! $request->hasHeader( 'X-Inertia' );
    }

    /**
     * Answers a write: a toast and back to the page, or JSON.
     *
     * @since 1.0.0
     *
     * @param  Request               $request  The request.
     * @param  string                $color    The toast color: success, info, warning or error.
     * @param  string                $message  The message.
     * @param  string                $status   The JSON status.
     * @param  int                   $code     The JSON HTTP status.
     * @param  array<string, mixed>  $data     More JSON keys.
     *
     * @return JsonResponse|RedirectResponse
     */
    protected function answer( Request $request, string $color, string $message, string $status = 'ok', int $code = 200, array $data = [] ): JsonResponse|RedirectResponse
    {
        if ( self::wantsJsonAnswer( $request ) ) {
            return new JsonResponse( [ 'status' => $status, 'message' => $message, ...$data ], $code );
        }

        Toasts::push( $color, $message );

        return back( 303 );
    }
}
