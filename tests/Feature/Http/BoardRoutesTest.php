<?php

declare( strict_types=1 );

use ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers\BoardScreenController;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Middleware\HandleKanbanInertiaRequests;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Middleware\ThrottleKanbanMutations;
use ArtisanPackUI\EcommerceKanbanInertia\Support\LastBoard;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

it( 'registers the board routes under the prefix with controller actions', function (): void {
    $index = Route::getRoutes()->getByName( 'artisanpack.ecommerce.kanban.boards.index' );
    $show  = Route::getRoutes()->getByName( 'artisanpack.ecommerce.kanban.boards.show' );

    expect( $index )->not->toBeNull()
        ->and( $index->uri() )->toBe( 'ecommerce-kanban' )
        ->and( $index->getActionName() )->toBe( BoardScreenController::class . '@index' )
        ->and( $show->uri() )->toBe( 'ecommerce-kanban/boards/{board}' )
        ->and( $show->getActionName() )->toBe( BoardScreenController::class . '@show' )
        ->and( $show->wheres )->toBe( [ 'board' => '[0-9]{1,18}' ] )
        ->and( $show->gatherMiddleware() )->toBe( [ 'web', 'auth', ThrottleKanbanMutations::class, HandleKanbanInertiaRequests::class ] );
} );

it( 'builds the fixed board URL the admin links to', function (): void {
    expect( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => 7 ] ) )->toEndWith( '/ecommerce-kanban/boards/7' );
} );

it( 'sends guests to authenticate', function (): void {
    [ $board ] = makeBoard();

    $this->getJson( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id ] ) )->assertUnauthorized();
} );

it( 'answers 403 on a board without kanbanBoard.view', function (): void {
    grantAbilities( [ 'kanbanBoard.viewAny' ] );
    [ $board ] = makeBoard();

    $this->actingAs( makeUser() )->get( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id ] ) )->assertForbidden();
} );

it( 'answers 404 for a board that does not exist or a non-numeric id', function (): void {
    grantAbilities( [ 'kanbanBoard.viewAny', 'kanbanBoard.view' ] );
    $this->actingAs( makeUser() );

    $this->get( '/ecommerce-kanban/boards/999' )->assertNotFound();
    $this->get( '/ecommerce-kanban/boards/production' )->assertNotFound();
} );

it( 'renders a board page with the board and remembers it', function (): void {
    grantAbilities( [ 'kanbanBoard.viewAny', 'kanbanBoard.view' ] );
    [ $board ] = makeBoard( [ 0 ], [ 'name' => 'Production' ] );
    $user      = makeUser();

    $this->actingAs( $user )
        ->get( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id ] ) )
        ->assertOk()
        ->assertInertia( fn ( Assert $page ) => $page
            ->component( 'EcommerceKanban/Boards/Show' )
            ->where( 'board.id', $board->id )
            ->where( 'board.key', $board->key )
            ->where( 'board.name', 'Production' )
            ->where( 'board.isActive', true ) );

    expect( LastBoard::id( $user ) )->toBe( $board->id );
} );

it( 'hides a switched-off board from people who can\'t edit it', function (): void {
    grantAbilities( [ 'kanbanBoard.viewAny', 'kanbanBoard.view' ] );
    denyAbilities( [ 'kanbanBoard.update' ] );
    [ $board ] = makeBoard( [ 0 ], [ 'name' => 'Retired', 'is_active' => false ] );

    $this->actingAs( makeUser() )->get( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id ] ) )->assertNotFound();
} );

it( 'opens a switched-off board for an editor, says so, and doesn\'t remember it', function (): void {
    grantAbilities( [ 'kanbanBoard.viewAny', 'kanbanBoard.view', 'kanbanBoard.update' ] );
    [ $board ] = makeBoard( [ 0 ], [ 'name' => 'Retired', 'is_active' => false ] );
    $user      = makeUser();

    $this->actingAs( $user )
        ->get( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id ] ) )
        ->assertOk()
        ->assertInertia( fn ( Assert $page ) => $page->where( 'board.isActive', false ) );

    expect( LastBoard::id( $user ) )->toBeNull();

    $this->get( route( 'artisanpack.ecommerce.kanban.boards.index', [ 'pick' => 1 ] ) )
        ->assertInertia( fn ( Assert $page ) => $page->where( 'boards', [] ) );
} );

it( 'sets the page direction from the locale', function ( string $locale, string $tag ): void {
    grantAbilities( [ 'kanbanBoard.viewAny', 'kanbanBoard.view' ] );
    [ $board ] = makeBoard( [ 0 ], [ 'name' => 'Production' ] );

    app()->setLocale( $locale );

    expect( $this->actingAs( makeUser() )
        ->get( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id ] ) )
        ->assertOk()
        ->getContent() )->toContain( $tag );
} )->with( [
    'Arabic'          => [ 'ar', '<html lang="ar" dir="rtl" class="ec-kb-standalone">' ],
    'Hebrew (Israel)' => [ 'he_IL', '<html lang="he-IL" dir="rtl" class="ec-kb-standalone">' ],
    'Portuguese (BR)' => [ 'pt_BR', '<html lang="pt-BR" dir="ltr" class="ec-kb-standalone">' ],
    'Japanese'        => [ 'ja', '<html lang="ja" dir="ltr" class="ec-kb-standalone">' ],
] );

it( 'answers 404, not an error, for an id too long to be one', function (): void {
    grantAbilities( [ 'kanbanBoard.viewAny', 'kanbanBoard.view', 'kanbanCard.move', 'kanbanBoard.update' ] );
    [ $board ] = makeBoard( [ 1 ] );
    $this->actingAs( makeUser() );
    $huge      = '99999999999999999999';

    $this->getJson( '/ecommerce-kanban/boards/' . $huge )->assertNotFound();
    $this->getJson( '/ecommerce-kanban/boards/' . $board->id . '/cards/' . $huge . '/move' )->assertNotFound();
    $this->getJson( '/ecommerce-kanban/boards/' . $board->id . '/columns/' . $huge . '/cards' )->assertNotFound();
    $this->deleteJson( '/ecommerce-kanban/boards/' . $board->id . '/columns/' . $huge, [ 'token' => 'x' ] )->assertNotFound();
} );
