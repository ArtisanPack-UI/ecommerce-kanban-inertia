<?php

/**
 * Board sync controller.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers;

use ArtisanPackUI\Ecommerce\Kanban\KanbanCardFilters;
use ArtisanPackUI\Ecommerce\Kanban\KanbanCardQuery;
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers\Concerns\HandlesBoard;
use ArtisanPackUI\EcommerceKanbanInertia\Inertia\Presenters\BoardPresenter;
use ArtisanPackUI\EcommerceKanbanInertia\Support\AutomationFeedback;
use ArtisanPackUI\EcommerceKanbanInertia\Support\BoardFilters;
use ArtisanPackUI\EcommerceKanbanInertia\Support\KanbanRoutes;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Realtime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Keeps an open board in step with changes made elsewhere (spec §7.7, D9),
 * as ecommerce-kanban-livewire's `SyncsBoard` does, without server-side
 * page state: the page holds what it last saw and asks for what changed.
 *
 * - `poll()`: the polling fallback. The board's fingerprints
 *   ({@see Realtime::signatures()}); the page compares them with the ones
 *   it has, reloads the board when `shape` differs, and re-reads only the
 *   columns whose fingerprint changed (their `cards` route).
 * - `cards()`: re-presents the cards behind `card-updated` broadcasts, or
 *   asks for a reload when the board is filtered or too many changed.
 * - `automationFeedback()`: one toast for the engine's automation
 *   broadcasts about a card this browser moved ({@see AutomationFeedback}).
 *
 * Card moves, reorders, additions and removals name their columns, which
 * the page re-reads with their `cards` route; a `config-changed` broadcast
 * reloads the board. Every route is a read: the mutation limiter doesn't
 * count them.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
class BoardSyncController extends Controller
{
    use HandlesBoard;

    /**
     * Most cards one refresh re-presents; more ask for a reload.
     *
     * @since 1.0.0
     *
     * @var int
     */
    public const MAX_CARD_REFRESH = 25;

    /**
     * The board's fingerprints, for the polling fallback.
     *
     * @since 1.0.0
     *
     * @param  Request      $request  The request.
     * @param  KanbanBoard  $board    The board.
     *
     * @return JsonResponse
     */
    public function poll( Request $request, KanbanBoard $board ): JsonResponse
    {
        $this->authorizeBoard( $request, $board );

        return new JsonResponse( Realtime::signatures( $board, $this->columns( $board ) ) );
    }

    /**
     * The cards of `orders[]` as the board shows them, keyed by order id,
     * for a page to swap in. `refresh: true` asks for a reload instead: a
     * filter is set (the change may hide or show a card) or more than
     * {@see self::MAX_CARD_REFRESH} cards changed. Cards that aren't on the
     * board, or that the engine's card query hides, are left out.
     *
     * @since 1.0.0
     *
     * @param  Request      $request  The request (`orders[]`, plus the board's filter parameters).
     * @param  KanbanBoard  $board    The board.
     *
     * @return JsonResponse
     */
    public function cards( Request $request, KanbanBoard $board ): JsonResponse
    {
        $this->authorizeBoard( $request, $board );

        $requested = $request->query( 'orders' );
        $ids       = array_slice( array_values( array_unique( array_map( 'intval', array_filter( is_array( $requested ) ? $requested : [], 'is_numeric' ) ) ) ), 0, self::MAX_CARD_REFRESH + 1 );

        if ( [] === $ids ) {
            return new JsonResponse( [ 'refresh' => false, 'cards' => (object) [] ] );
        }

        $filters = BoardFilters::fromRequest( $board, $request );

        if ( ! $filters->cardFilters()->isEmpty() || count( $ids ) > self::MAX_CARD_REFRESH ) {
            return new JsonResponse( [ 'refresh' => true, 'cards' => (object) [] ] );
        }

        $columns   = $this->columns( $board );
        $presenter = new BoardPresenter( $board, $columns, $filters, $request->user() );

        // The board's own card query, so `ap.ecommerce.kanban.cardQuery`
        // restrictions apply here as they do to the whole board.
        $query = KanbanCardQuery::for( $board )->filter( KanbanCardFilters::none() )->builder();
        $found = $query->whereIn( $query->qualifyColumn( 'order_id' ), $ids )->get();
        $cards = [];

        foreach ( $found as $card ) {
            $column = $columns->firstWhere( 'substatus_id', (int) $card->substatus_id );

            if ( null !== $column && null !== $card->order ) {
                $cards[ (int) $card->order_id ] = $presenter->presentCard( $card, $column );
            }
        }

        return new JsonResponse( [ 'refresh' => false, 'cards' => (object) $cards ] );
    }

    /**
     * One toast for the automations the engine broadcast as fired
     * (`fired[]`) or failed (`failed[]`) for a card this browser moved
     * (`order`); `toast` is null when there is nothing to say.
     *
     * @since 1.0.0
     *
     * @param  Request      $request  The request.
     * @param  KanbanBoard  $board    The board.
     *
     * @return JsonResponse
     */
    public function automationFeedback( Request $request, KanbanBoard $board ): JsonResponse
    {
        $this->authorizeBoard( $request, $board );

        $order  = $request->input( 'order' );
        $fired  = $request->input( 'fired', [] );
        $failed = $request->input( 'failed', [] );

        if ( ! is_numeric( $order ) || 1 !== preg_match( '/^' . KanbanRoutes::ID_PATTERN . '$/D', (string) $order ) ) {
            return new JsonResponse( [ 'toast' => null ] );
        }

        return new JsonResponse( [
            'toast' => AutomationFeedback::fromBroadcast( $board, (int) $order, is_array( $fired ) ? $fired : [], is_array( $failed ) ? $failed : [] ),
        ] );
    }
}
