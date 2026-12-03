<?php

/**
 * Column cards controller.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers;

use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers\Concerns\HandlesBoard;
use ArtisanPackUI\EcommerceKanbanInertia\Inertia\Presenters\BoardPresenter;
use ArtisanPackUI\EcommerceKanbanInertia\Queries\ColumnCardsQuery;
use ArtisanPackUI\EcommerceKanbanInertia\Support\BoardFilters;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * One column with its cards, for "Show more", for a column expanded after
 * the page loaded, and for refreshing the columns a move changed, without
 * reloading the board.
 *
 * `limit` is how many cards to return (the column's first page by default,
 * at most {@see BoardPresenter::MAX_CARDS_PER_COLUMN}); the board's filter
 * parameters apply as on the page.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
class ColumnCardsController extends Controller
{
    use HandlesBoard;

    /**
     * The column, presented as on the board.
     *
     * @since 1.0.0
     *
     * @param  Request      $request  The request.
     * @param  KanbanBoard  $board    The board.
     * @param  int          $column   The column.
     *
     * @return JsonResponse
     */
    public function index( Request $request, KanbanBoard $board, int $column ): JsonResponse
    {
        $this->authorizeBoard( $request, $board );

        $columns = $this->columns( $board )->where( 'id', $column )->values();

        abort_if( $columns->isEmpty(), 404 );

        $filters   = BoardFilters::fromRequest( $board, $request );
        $presenter = new BoardPresenter( $board, $columns, $filters, $request->user() );
        $limit     = min( BoardPresenter::MAX_CARDS_PER_COLUMN, max( BoardPresenter::perColumn(), $request->integer( 'limit' ) ) );
        $counts    = ColumnCardsQuery::counts( $board, $columns, $filters->cardFilters() );

        return new JsonResponse( [ 'column' => $presenter->presentColumns( $columns, $counts, $limit )[0] ] );
    }
}
