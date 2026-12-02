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
use ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers\CardAssignmentsController;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers\CardMovesController;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers\ColumnCardsController;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers\ColumnsController;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers\FilterOptionsController;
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
        Route::get( 'boards/{board}', [ BoardScreenController::class, 'show' ] )->where( 'board', KanbanRoutes::ID_PATTERN )->name( 'boards.show' );

        Route::prefix( 'boards/{board}' )->where( [ 'board' => KanbanRoutes::ID_PATTERN ] )->name( 'boards.' )->group( static function (): void {
            Route::get( 'columns/{column}/cards', [ ColumnCardsController::class, 'index' ] )->where( 'column', KanbanRoutes::ID_PATTERN )->name( 'columns.cards' );
            Route::post( 'columns', [ ColumnsController::class, 'store' ] )->name( 'columns.store' );
            Route::put( 'columns/order', [ ColumnsController::class, 'reorder' ] )->name( 'columns.reorder' );
            Route::put( 'columns/{column}', [ ColumnsController::class, 'update' ] )->where( 'column', KanbanRoutes::ID_PATTERN )->name( 'columns.update' );
            Route::get( 'columns/{column}/deletion', [ ColumnsController::class, 'deletion' ] )->where( 'column', KanbanRoutes::ID_PATTERN )->name( 'columns.deletion' );
            Route::delete( 'columns/{column}', [ ColumnsController::class, 'destroy' ] )->where( 'column', KanbanRoutes::ID_PATTERN )->name( 'columns.destroy' );
            Route::get( 'filters/customers', [ FilterOptionsController::class, 'customers' ] )->name( 'filters.customers' );
            Route::get( 'filters/products', [ FilterOptionsController::class, 'products' ] )->name( 'filters.products' );
            Route::get( 'orders', [ CardAssignmentsController::class, 'search' ] )->name( 'orders.search' );
            Route::post( 'cards', [ CardAssignmentsController::class, 'store' ] )->name( 'cards.store' );
            Route::get( 'cards/{order}/move', [ CardMovesController::class, 'options' ] )->where( 'order', KanbanRoutes::ID_PATTERN )->name( 'cards.move-options' );
            Route::post( 'cards/{order}/move', [ CardMovesController::class, 'move' ] )->where( 'order', KanbanRoutes::ID_PATTERN )->name( 'cards.move' );
            Route::get( 'cards/{order}/removal', [ CardAssignmentsController::class, 'removal' ] )->where( 'order', KanbanRoutes::ID_PATTERN )->name( 'cards.removal' );
            Route::delete( 'cards/{order}', [ CardAssignmentsController::class, 'destroy' ] )->where( 'order', KanbanRoutes::ID_PATTERN )->name( 'cards.destroy' );
        } );
    } );
