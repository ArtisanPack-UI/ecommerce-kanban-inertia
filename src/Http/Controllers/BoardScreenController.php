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

use ArtisanPackUI\EcommerceKanbanInertia\Inertia\Pages;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Authorization;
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
     * The board picker.
     *
     * @since 1.0.0
     *
     * @param  Request  $request  The request.
     *
     * @return Response
     */
    public function index( Request $request ): Response
    {
        abort_unless( Authorization::allows( $request->user(), 'kanbanBoard.viewAny' ), 403 );

        return Inertia::render( Pages::BOARDS_INDEX );
    }
}
