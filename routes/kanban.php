<?php

/**
 * Board routes.
 *
 * Every route is a controller action, so the routes survive `route:cache`.
 * Paths sit under `board.route_prefix` and names under
 * `board.route_name_prefix` (`artisanpack.ecommerce.kanban.` by default, the
 * names ecommerce-kanban-livewire uses: the ecommerce admin links to
 * `boards.show`). Every route runs `board.middleware`, then the mutation
 * limiter (which counts only writes) and the board's Inertia middleware.
 * They are named by class, not by their aliases.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

use ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers\BoardScreenController;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Middleware\HandleKanbanInertiaRequests;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Middleware\ThrottleKanbanMutations;
use ArtisanPackUI\EcommerceKanbanInertia\Support\KanbanRoutes;
use Illuminate\Support\Facades\Route;

Route::prefix( KanbanRoutes::pathPrefix() )
    ->middleware( [
        ...(array) config( 'artisanpack.ecommerce-kanban-inertia.board.middleware', [ 'web', 'auth' ] ),
        ThrottleKanbanMutations::class,
        HandleKanbanInertiaRequests::class,
    ] )
    ->name( KanbanRoutes::prefix() )
    ->group( static function (): void {
        Route::get( '/', [ BoardScreenController::class, 'index' ] )->name( 'boards.index' );
        Route::get( 'boards/{board}', [ BoardScreenController::class, 'show' ] )->whereNumber( 'board' )->name( 'boards.show' );
    } );
