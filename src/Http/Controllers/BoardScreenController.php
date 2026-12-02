<?php

/**
 * Board screen controller.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers;

use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\EcommerceKanbanInertia\Inertia\Pages;
use ArtisanPackUI\EcommerceKanbanInertia\Inertia\Presenters\BoardPickerPresenter;
use ArtisanPackUI\EcommerceKanbanInertia\Inertia\Presenters\BoardPresenter;
use ArtisanPackUI\EcommerceKanbanInertia\Queries\BoardsQuery;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Authorization;
use ArtisanPackUI\EcommerceKanbanInertia\Support\BoardFilters;
use ArtisanPackUI\EcommerceKanbanInertia\Support\BoardUrls;
use ArtisanPackUI\EcommerceKanbanInertia\Support\LastBoard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Renders the board's Inertia pages.
 *
 * Every board route is a controller action, so the routes survive
 * `route:cache`. Each action authorizes the screen (a denied user gets a
 * plain 403, as in ecommerce-kanban-livewire) and renders a stack-neutral
 * page name from {@see Pages} with props typed in
 * `@artisanpack-ui/ecommerce-kanban-core`.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
class BoardScreenController extends Controller
{
    /**
     * The board picker (spec §7.1).
     *
     * Unless `pick=1` is given, it sends the user straight to the board they
     * last opened, or to the only board when there is just one.
     *
     * @since 1.0.0
     *
     * @param  Request  $request  The request (`pick=1` shows the list).
     *
     * @return RedirectResponse|Response
     */
    public function index( Request $request ): Response|RedirectResponse
    {
        abort_unless( Authorization::allows( $request->user(), 'kanbanBoard.viewAny' ), 403 );

        $user   = $request->user();
        $boards = BoardsQuery::visibleTo( $user, false );
        $lastId = LastBoard::id( $user );

        if ( ! $request->boolean( 'pick' ) ) {
            $target = ( null !== $lastId ? $boards->firstWhere( 'id', $lastId ) : null )
                ?? ( 1 === $boards->count() ? $boards->first() : null );
            $url    = null !== $target ? BoardUrls::show( $target ) : null;

            if ( null !== $url ) {
                return redirect()->to( $url );
            }
        }

        // Counted only now: a redirect never shows them.
        return Inertia::render( Pages::BOARDS_INDEX, BoardPickerPresenter::present( BoardsQuery::withCounts( $boards ), $lastId ) );
    }

    /**
     * A board (spec §7.2): its header, filter bar (read from the query
     * string), and columns with their first page of cards.
     *
     * A switched-off board is hidden from the picker, so it is missing (404)
     * for anyone who can't edit it rather than forbidden, and opening one
     * isn't remembered as the user's last board.
     *
     * @since 1.0.0
     *
     * @param  Request      $request  The request.
     * @param  KanbanBoard  $board    The board.
     *
     * @return Response
     */
    public function show( Request $request, KanbanBoard $board ): Response
    {
        $user = $request->user();

        abort_unless( Authorization::allows( $user, 'kanbanBoard.view', $board ), 403 );
        abort_unless( Authorization::canOpenBoard( $user, $board ), 404 );

        if ( (bool) $board->is_active ) {
            LastBoard::remember( $user, $board );
        }

        $columns = $board->columns()->with( 'substatus' )->get();

        foreach ( $columns as $column ) {
            $column->setRelation( 'board', $board );
        }

        $presenter = new BoardPresenter( $board, $columns, BoardFilters::fromRequest( $board, $request ), $user );

        return Inertia::render( Pages::BOARDS_SHOW, $presenter->present() );
    }
}
