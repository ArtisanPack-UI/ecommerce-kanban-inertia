<?php

declare( strict_types=1 );

use ArtisanPackUI\Ecommerce\Kanban\KanbanCardQuery;
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Hooks;
use ArtisanPackUI\EcommerceKanbanInertia\Support\LastBoard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach( function (): void {
    grantAbilities( [ 'kanbanBoard.viewAny', 'kanbanBoard.view' ] );
    $this->user = makeUser();
    $this->actingAs( $this->user );
} );

/**
 * The picker page's URL, listing even when there's a board to open.
 *
 * @return string
 */
function pickerUrl(): string
{
    return route( 'artisanpack.ecommerce.kanban.boards.index', [ 'pick' => 1 ] );
}

it( 'lists active boards in position order with descriptions and card counts', function (): void {
    [ $shipping ] = makeBoard( [ 1, 2 ], [ 'name' => 'Shipping', 'description' => 'Ready to ship', 'position' => 2 ] );
    makeBoard( [ 1 ], [ 'name' => 'Production', 'position' => 1 ] );
    makeBoard( [ 4 ], [ 'name' => 'Returns', 'position' => 0, 'is_active' => false ] );

    $this->get( pickerUrl() )
        ->assertOk()
        ->assertInertia( fn ( Assert $page ) => $page
            ->component( 'EcommerceKanban/Boards/Index' )
            ->has( 'boards', 2 )
            ->where( 'boards.0.name', 'Production' )
            ->where( 'boards.0.description', null )
            ->where( 'boards.0.cardsCount', 1 )
            ->where( 'boards.0.cardsLabel', '1 card' )
            ->where( 'boards.1.name', 'Shipping' )
            ->where( 'boards.1.key', $shipping->key )
            ->where( 'boards.1.description', 'Ready to ship' )
            ->where( 'boards.1.cardsLabel', '3 cards' )
            ->where( 'boards.1.url', route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $shipping->id ] ) )
            ->where( 'boards.1.lastOpened', false ) );
} );

it( 'translates the card counts', function (): void {
    makeBoard( [ 2 ], [ 'name' => 'Production' ] );
    makeBoard( [ 0 ], [ 'name' => 'Shipping' ] );
    app()->setLocale( 'es' );

    $this->get( pickerUrl() )
        ->assertInertia( fn ( Assert $page ) => $page->where( 'boards.0.cardsLabel', trans_choice( ':count card|:count cards', 2, [ 'count' => 2 ], 'es' ) ) );
} );

it( 'hides boards the user may not view', function (): void {
    makeBoard( [ 0 ], [ 'name' => 'Production' ] );
    makeBoard( [ 0 ], [ 'name' => 'Payroll' ] );
    makeBoard( [ 0 ], [ 'name' => 'Shipping' ] );
    Gate::define( 'ecommerce.kanbanBoard.view', static fn ( $user, KanbanBoard $board ): bool => 'Payroll' !== $board->name );

    $this->get( pickerUrl() )
        ->assertInertia( fn ( Assert $page ) => $page
            ->has( 'boards', 2 )
            ->where( 'boards.0.name', 'Production' )
            ->where( 'boards.1.name', 'Shipping' ) );
} );

it( 'redirects to the last viewed board unless asked to pick', function (): void {
    makeBoard( [ 0 ], [ 'name' => 'Production' ] );
    [ $shipping ] = makeBoard( [ 0 ], [ 'name' => 'Shipping' ] );
    LastBoard::remember( $this->user, $shipping );

    $this->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->assertRedirect( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $shipping->id ] ) );

    $this->get( pickerUrl() )
        ->assertOk()
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'lastBoardId', $shipping->id )
            ->where( 'boards.1.lastOpened', true )
            ->where( 'boards.0.lastOpened', false ) );
} );

it( 'ignores a last board that is now inactive or hidden', function (): void {
    makeBoard( [ 0 ], [ 'name' => 'Production' ] );
    makeBoard( [ 0 ], [ 'name' => 'Packing' ] );
    [ $shipping ] = makeBoard( [ 0 ], [ 'name' => 'Shipping' ] );
    LastBoard::remember( $this->user, $shipping );
    $shipping->update( [ 'is_active' => false ] );

    $this->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->assertOk()
        ->assertInertia( fn ( Assert $page ) => $page->component( 'EcommerceKanban/Boards/Index' )->has( 'boards', 2 ) );
} );

it( 'goes straight to the only board', function (): void {
    [ $board ] = makeBoard( [ 0 ] );

    $this->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->assertRedirect( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id ] ) );
} );

it( 'redirects an Inertia visit too', function (): void {
    [ $board ] = makeBoard( [ 0 ] );

    $this->withHeaders( [ 'X-Inertia' => 'true', 'X-Inertia-Version' => '' ] )
        ->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->assertRedirect( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id ] ) );
} );

it( 'stays on the picker when the only board has no URL', function (): void {
    makeBoard( [ 0 ] );
    addFilter( Hooks::BOARD_URL, static fn (): ?string => null );

    try {
        $this->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
            ->assertOk()
            ->assertInertia( fn ( Assert $page ) => $page->where( 'boards.0.url', null ) );
    } finally {
        removeAllFilters( Hooks::BOARD_URL );
    }
} );

it( 'remembers the board a user opens, per user', function (): void {
    makeBoard( [ 0 ], [ 'name' => 'Production' ] );
    [ $shipping ] = makeBoard( [ 0 ], [ 'name' => 'Shipping' ] );

    $this->get( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $shipping->id ] ) )->assertOk();

    $this->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->assertRedirect( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $shipping->id ] ) );

    $this->get( pickerUrl() )->assertOk()->assertInertia( fn ( Assert $page ) => $page->where( 'boards.0.name', 'Production' ) );

    expect( LastBoard::id( makeUser() ) )->toBeNull();
} );

it( 'shows an empty state without boards, with no create link outside the admin', function (): void {
    $this->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->assertOk()
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'boards', [] )
            ->where( 'lastBoardId', null )
            ->where( 'createBoardUrl', null ) );
} );

it( 'links the empty state to the admin when it is installed', function (): void {
    Route::get( 'admin/kanban-boards', static fn (): string => 'boards' )->name( 'artisanpack.ecommerce.admin.kanban-boards.index' );
    Route::getRoutes()->refreshNameLookups();

    $this->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->assertInertia( fn ( Assert $page ) => $page->where( 'createBoardUrl', route( 'artisanpack.ecommerce.admin.kanban-boards.index' ) ) );
} );

it( 'points board links where the boardUrl filter says', function (): void {
    makeBoard( [ 0 ], [ 'name' => 'Production' ] );
    [ $shipping ] = makeBoard( [ 0 ], [ 'name' => 'Shipping' ] );
    addFilter( Hooks::BOARD_URL, static fn ( ?string $url, KanbanBoard $board ): string => '/shop/kanban/' . $board->key );

    try {
        $this->get( pickerUrl() )
            ->assertInertia( fn ( Assert $page ) => $page->where( 'boards.1.url', '/shop/kanban/' . $shipping->key ) );
    } finally {
        removeAllFilters( Hooks::BOARD_URL );
    }
} );

it( 'is denied without kanbanBoard.viewAny', function (): void {
    denyAbilities( [ 'kanbanBoard.viewAny' ] );

    $this->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )->assertForbidden();
} );

it( 'sends guests to authenticate', function (): void {
    auth()->logout();

    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.index' ) )->assertUnauthorized();
} );

it( 'counts only the cards the engine\'s card query leaves visible', function (): void {
    [ $board, $columns ] = makeBoard( [ 3 ], [ 'name' => 'Production' ] );
    makeBoard( [ 0 ], [ 'name' => 'Shipping' ] );
    $hidden = addCard( $columns[0] );

    addFilter( KanbanCardQuery::HOOK, static fn ( Builder $query ): Builder => $query->where( $query->qualifyColumn( 'order_id' ), '!=', $hidden->order_id ) );

    try {
        $this->get( pickerUrl() )->assertInertia( fn ( Assert $page ) => $page->where( 'boards.0.cardsCount', 3 ) );
    } finally {
        removeAllFilters( KanbanCardQuery::HOOK );
    }
} );

it( 'counts no cards before redirecting to a board', function (): void {
    makeBoard( [ 3 ], [ 'name' => 'Production' ] );
    [ $shipping ] = makeBoard( [ 3 ], [ 'name' => 'Shipping' ] );
    LastBoard::remember( $this->user, $shipping );

    $counts = 0;
    Illuminate\Support\Facades\DB::listen( static function ( $query ) use ( &$counts ): void {
        if ( str_contains( $query->sql, 'count(' ) && str_contains( $query->sql, 'order_board_assignments' ) ) {
            $counts++;
        }
    } );

    $this->get( route( 'artisanpack.ecommerce.kanban.boards.index' ) )
        ->assertRedirect( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $shipping->id ] ) );

    expect( $counts )->toBe( 0 );
} );
