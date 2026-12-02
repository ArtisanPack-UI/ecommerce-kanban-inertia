<?php

/**
 * Filter options controller.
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
use ArtisanPackUI\EcommerceKanbanInertia\Support\BoardFilters;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * The filter bar's customer and product comboboxes, searched on the server
 * as their text changes (`search`), from the orders on the board only. The
 * selected values (the board's filter parameters) are always included.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
class FilterOptionsController extends Controller
{
    use HandlesBoard;

    /**
     * Customer options.
     *
     * @since 1.0.0
     *
     * @param  Request      $request  The request.
     * @param  KanbanBoard  $board    The board.
     *
     * @return JsonResponse
     */
    public function customers( Request $request, KanbanBoard $board ): JsonResponse
    {
        $this->authorizeBoard( $request, $board );

        return new JsonResponse( [ 'options' => BoardFilters::fromRequest( $board, $request )->customerOptions( $request->query( 'search', '' ) ) ] );
    }

    /**
     * Product options.
     *
     * @since 1.0.0
     *
     * @param  Request      $request  The request.
     * @param  KanbanBoard  $board    The board.
     *
     * @return JsonResponse
     */
    public function products( Request $request, KanbanBoard $board ): JsonResponse
    {
        $this->authorizeBoard( $request, $board );

        return new JsonResponse( [ 'options' => BoardFilters::fromRequest( $board, $request )->productOptions( $request->query( 'search', '' ) ) ] );
    }
}
