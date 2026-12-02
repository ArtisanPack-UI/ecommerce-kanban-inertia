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
use ArtisanPackUI\Ecommerce\Models\Order;
use ArtisanPackUI\EcommerceKanbanInertia\Inertia\Pages;
use ArtisanPackUI\EcommerceKanbanInertia\Inertia\Presenters\BoardPickerPresenter;
use ArtisanPackUI\EcommerceKanbanInertia\Inertia\Presenters\BoardPresenter;
use ArtisanPackUI\EcommerceKanbanInertia\Inertia\Presenters\CardDrawerPresenter;
use ArtisanPackUI\EcommerceKanbanInertia\Queries\BoardsQuery;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Authorization;
use ArtisanPackUI\EcommerceKanbanInertia\Support\BoardFilters;
use ArtisanPackUI\EcommerceKanbanInertia\Support\BoardUrls;
use ArtisanPackUI\EcommerceKanbanInertia\Support\KanbanRoutes;
use ArtisanPackUI\EcommerceKanbanInertia\Support\LastBoard;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Toasts;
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
     * `?card={order}` opens that card's slide-out (the card's "Open" link,
     * so an open card stays linkable): `cardDetail` carries it, or is null
     * with an error toast when the order isn't on the board or the user may
     * not view it.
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

        return Inertia::render( Pages::BOARDS_SHOW, [ ...$presenter->present(), 'cardDetail' => self::cardDetail( $request, $board ) ] );
    }

    /**
     * The slide-out for `?card=`, when the user may open it; null without
     * `?card=`, or with an error toast saying why it didn't open.
     *
     * @since 1.0.0
     *
     * @param  Request      $request  The request.
     * @param  KanbanBoard  $board    The board.
     *
     * @return array<string, mixed>|null
     */
    private static function cardDetail( Request $request, KanbanBoard $board ): ?array
    {
        $card = $request->query( 'card' );

        if ( null === $card || '' === $card ) {
            return null;
        }

        $order   = is_numeric( $card ) && 1 === preg_match( '/^' . KanbanRoutes::ID_PATTERN . '$/D', (string) $card ) ? Order::query()->with( 'items.product' )->find( (int) $card ) : null;
        $refusal = CardDrawerPresenter::refusal( $board, $order, $request->user() );

        if ( null !== $refusal ) {
            Toasts::error( CardDrawerPresenter::refusalMessage( $refusal ) );

            return null;
        }

        return CardDrawerPresenter::present( $board, $order, $request->user() );
    }
}
