<?php

declare( strict_types=1 );

use ArtisanPackUI\Ecommerce\Events\KanbanBoardConfigChanged;
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use ArtisanPackUI\Ecommerce\Models\OrderSubstatus;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Toasts;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach( function (): void {
    grantAbilities( [ 'kanbanBoard.viewAny', 'kanbanBoard.view', 'kanbanBoard.update', 'kanbanCard.move' ] );
    $this->actingAs( makeUser() );
} );

/**
 * A board with columns A, B, and C (processing).
 *
 * @return array{0: KanbanBoard, 1: Illuminate\Support\Collection<int, KanbanColumn>}
 */
function editableBoard( array $cards = [ 0, 0, 0 ] ): array
{
    [ $board, $columns ] = makeBoard( array_map( static fn ( int $count, string $label ): array => [ 'cards' => $count, 'label_override' => $label ], $cards, array_slice( [ 'A', 'B', 'C' ], 0, count( $cards ) ) ) );

    foreach ( $columns as $column ) {
        $column->substatus->update( [ 'system_status' => 'processing' ] );
    }

    return [ $board, $columns ];
}

/**
 * The board's column labels, left to right.
 *
 * @return array<int, string>
 */
function columnLabels( KanbanBoard $board ): array
{
    return $board->columns()->with( 'substatus' )->get()->map( static fn ( KanbanColumn $column ): string => $column->displayLabel() )->all();
}

/**
 * A board-scoped route.
 *
 * @return string
 */
function boardRoute( string $name, KanbanBoard $board, array $parameters = [] ): string
{
    return route( 'artisanpack.ecommerce.kanban.boards.' . $name, [ 'board' => $board->id, ...$parameters ] );
}

it( 'sends edit mode\'s data only with kanbanBoard.update', function (): void {
    [ $board, $columns ] = editableBoard();
    $columns[0]->update( [ 'color_override' => '#10B981', 'wip_limit' => 4 ] );

    $this->get( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id ] ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'edit.advancedUrl', null )
            ->where( 'edit.urls.store', boardRoute( 'columns.store', $board ) )
            ->where( 'edit.urls.reorder', boardRoute( 'columns.reorder', $board ) )
            ->where( 'edit.dragMessages.item', 'Column' )
            ->where( 'edit.columns.0.id', $columns[0]->id )
            ->where( 'edit.columns.0.substatus', 'Column 1' )
            ->where( 'edit.columns.0.form', [ 'label_override' => 'A', 'color_override' => '#10B981', 'icon_override' => '', 'wip_limit' => '4' ] )
            ->where( 'edit.columns.0.urls.update', boardRoute( 'columns.update', $board, [ 'column' => $columns[0]->id ] ) ) );

    denyAbilities( [ 'kanbanBoard.update' ] );

    $this->get( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id ] ) )
        ->assertInertia( fn ( Assert $page ) => $page->where( 'edit', null )->where( 'can.edit', false ) );
} );

it( 'links "Advanced settings" to the admin board screen when the admin is installed', function (): void {
    [ $board ] = editableBoard();
    Route::get( 'admin/kanban-boards/{board}/edit', static fn (): string => 'edit' )->name( 'artisanpack.ecommerce.admin.kanban-boards.edit' );
    Route::getRoutes()->refreshNameLookups();

    $this->get( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id ] ) )
        ->assertInertia( fn ( Assert $page ) => $page->where( 'edit.advancedUrl', route( 'artisanpack.ecommerce.admin.kanban-boards.edit', [ 'board' => $board->id ] ) ) );
} );

it( 'reorders columns and tells the engine who did it', function (): void {
    Event::fake( [ KanbanBoardConfigChanged::class ] );
    [ $board, $columns ] = editableBoard();

    $this->putJson( boardRoute( 'columns.reorder', $board ), [ 'columns' => [ $columns[2]->id, $columns[0]->id, $columns[1]->id ] ] )
        ->assertOk()
        ->assertJson( [ 'status' => 'moved' ] );

    expect( columnLabels( $board ) )->toBe( [ 'C', 'A', 'B' ] );
    Event::assertDispatched( KanbanBoardConfigChanged::class );
} );

it( 'goes back to the board after a reorder from an Inertia visit', function (): void {
    [ $board, $columns ] = editableBoard();
    $boardUrl            = route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id ] );

    $this->from( $boardUrl )
        ->withHeaders( [ 'X-Inertia' => 'true' ] )
        ->put( boardRoute( 'columns.reorder', $board ), [ 'columns' => [ $columns[1]->id, $columns[0]->id, $columns[2]->id ] ] )
        ->assertStatus( 303 )
        ->assertRedirect( $boardUrl );

    expect( columnLabels( $board ) )->toBe( [ 'B', 'A', 'C' ] );
} );

it( 'rejects a stale column order, so the client reloads the board', function (): void {
    [ $board, $columns ] = editableBoard();

    $this->putJson( boardRoute( 'columns.reorder', $board ), [ 'columns' => [ $columns[1]->id, $columns[0]->id ] ] )
        ->assertStatus( 409 )
        ->assertJson( [ 'status' => 'rejected', 'message' => 'The columns changed while you were editing. The board has been refreshed.' ] );

    $this->putJson( boardRoute( 'columns.reorder', $board ), [] )->assertJsonValidationErrors( [ 'columns' ] );

    expect( columnLabels( $board ) )->toBe( [ 'A', 'B', 'C' ] );
} );

it( 'edits a column and shows the engine\'s validation messages', function (): void {
    [ $board, $columns ] = editableBoard();
    $url                 = boardRoute( 'columns.update', $board, [ 'column' => $columns[0]->id ] );

    $this->putJson( $url, [ 'label_override' => 'A', 'color_override' => 'green', 'icon_override' => '', 'wip_limit' => '0' ] )
        ->assertJsonValidationErrors( [ 'color_override', 'wip_limit' ] );

    $this->putJson( $url, [ 'label_override' => 'QC', 'color_override' => '#10B981', 'icon_override' => 'o-check', 'wip_limit' => '10' ] )
        ->assertOk()
        ->assertJson( [ 'status' => 'saved', 'message' => 'Column "QC" saved.', 'columnId' => $columns[0]->id ] );

    $column = $columns[0]->fresh();

    expect( $column->label_override )->toBe( 'QC' )
        ->and( $column->color_override )->toBe( '#10B981' )
        ->and( $column->icon_override )->toBe( 'o-check' )
        ->and( $column->wip_limit )->toBe( 10 );

    $this->putJson( $url, [ 'label_override' => '  ', 'color_override' => '', 'icon_override' => '', 'wip_limit' => '' ] )->assertOk();

    expect( $columns[0]->fresh()->label_override )->toBeNull()
        ->and( $columns[0]->fresh()->wip_limit )->toBeNull();
} );

it( 'goes back to the board with a toast after saving a column from an Inertia visit', function (): void {
    [ $board, $columns ] = editableBoard();

    $this->withHeaders( [ 'X-Inertia' => 'true' ] )
        ->put( boardRoute( 'columns.update', $board, [ 'column' => $columns[1]->id ] ), [ 'label_override' => 'Packing' ] )
        ->assertStatus( 303 );

    $this->flushHeaders();

    expect( Toasts::pull() )->toBe( [ [ 'title' => 'Column "Packing" saved.', 'description' => null, 'color' => 'success' ] ] );
} );

it( 'ignores a column from another board', function (): void {
    [ $board ]          = editableBoard();
    [ , $otherColumns ] = makeBoard( [ 0 ] );

    $this->putJson( boardRoute( 'columns.update', $board, [ 'column' => $otherColumns[0]->id ] ), [ 'label_override' => 'Hijack' ] )->assertNotFound();
    $this->getJson( boardRoute( 'columns.deletion', $board, [ 'column' => $otherColumns[0]->id ] ) )->assertNotFound();
    $this->deleteJson( boardRoute( 'columns.destroy', $board, [ 'column' => $otherColumns[0]->id ] ), [ 'token' => 'x' ] )->assertNotFound();

    expect( $otherColumns[0]->fresh()->label_override )->not->toBe( 'Hijack' );
} );

it( 'adds a column for a sub-status not on the board, grouped by system status', function (): void {
    [ $board, $columns ] = editableBoard();
    $qc                  = OrderSubstatus::factory()->create( [ 'system_status' => 'processing', 'label' => 'Quality check' ] );
    $hold                = OrderSubstatus::factory()->create( [ 'system_status' => 'on_hold', 'label' => 'Waiting on customer' ] );

    $options = $this->get( route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id ] ) )->viewData( 'page' )['props']['edit']['substatusOptions'];
    $ids     = collect( $options )->flatMap( static fn ( array $group ): array => array_column( $group['options'], 'id' ) )->all();

    expect( $ids )->toContain( $qc->id, $hold->id )
        ->not->toContain( $columns[0]->substatus_id )
        ->and( count( $options ) )->toBeGreaterThanOrEqual( 2 )
        ->and( collect( $options )->pluck( 'label' )->all() )->toContain( 'Processing' );

    $this->postJson( boardRoute( 'columns.store', $board ), [] )->assertJsonValidationErrors( [ 'substatus_id' ] );
    $this->postJson( boardRoute( 'columns.store', $board ), [ 'substatus_id' => $columns[0]->substatus_id ] )->assertJsonValidationErrors( [ 'substatus_id' ] );

    $this->postJson( boardRoute( 'columns.store', $board ), [ 'substatus_id' => $qc->id ] )
        ->assertOk()
        ->assertJson( [ 'status' => 'added', 'message' => 'Column "Quality check" added.' ] );

    expect( $board->columns()->pluck( 'substatus_id' )->last() )->toBe( $qc->id );
} );

it( 'removes an empty column once per token', function (): void {
    [ $board, $columns ] = editableBoard();
    $parameters          = [ 'column' => $columns[1]->id ];

    $opened = $this->getJson( boardRoute( 'columns.deletion', $board, $parameters ) )
        ->assertOk()
        ->assertJson( [ 'label' => 'B', 'cards' => 0 ] )
        ->assertJsonPath( 'columns.*.id', [ $columns[0]->id, $columns[2]->id ] );

    $this->deleteJson( boardRoute( 'columns.destroy', $board, $parameters ), [ 'token' => $opened->json( 'token' ) ] )
        ->assertOk()
        ->assertJson( [ 'status' => 'removed', 'message' => 'Column "B" removed.' ] );

    expect( columnLabels( $board ) )->toBe( [ 'A', 'C' ] );

    $this->deleteJson( boardRoute( 'columns.destroy', $board, $parameters ), [ 'token' => $opened->json( 'token' ) ] )->assertNotFound();
} );

it( 'refuses a replayed or foreign token', function (): void {
    [ $board, $columns ] = editableBoard();
    $token               = $this->getJson( boardRoute( 'columns.deletion', $board, [ 'column' => $columns[0]->id ] ) )->json( 'token' );

    $this->deleteJson( boardRoute( 'columns.destroy', $board, [ 'column' => $columns[1]->id ] ), [ 'token' => $token ] )
        ->assertUnprocessable()
        ->assertJson( [ 'status' => 'expired', 'message' => 'This action has expired. Reload the page and try again.' ] );

    expect( columnLabels( $board ) )->toBe( [ 'A', 'B', 'C' ] );
} );

it( 'refuses to remove a column with cards until a destination is chosen, then retries with the same token', function (): void {
    [ $board, $columns ] = editableBoard( [ 0, 2, 0 ] );
    $parameters          = [ 'column' => $columns[1]->id ];

    $token = $this->getJson( boardRoute( 'columns.deletion', $board, $parameters ) )
        ->assertJson( [ 'cards' => 2 ] )
        ->json( 'token' );

    $this->deleteJson( boardRoute( 'columns.destroy', $board, $parameters ), [ 'token' => $token ] )
        ->assertJsonValidationErrors( [ 'move_to' => 'This column still has 2 cards. Choose a column to move them to.' ] );

    expect( KanbanColumn::query()->find( $columns[1]->id ) )->not->toBeNull();

    $this->deleteJson( boardRoute( 'columns.destroy', $board, $parameters ), [ 'token' => $token, 'move_to' => $columns[0]->id ] )->assertOk();

    expect( KanbanColumn::query()->find( $columns[1]->id ) )->toBeNull()
        ->and( $columns[0]->cardCount() )->toBe( 2 );
} );

it( 'needs kanbanCard.move to move cards out of a removed column, and ignores another board\'s column', function (): void {
    [ $board, $columns ] = editableBoard( [ 1, 0 ] );
    [ , $otherColumns ]  = makeBoard( [ 0 ] );
    $parameters          = [ 'column' => $columns[0]->id ];
    $token               = $this->getJson( boardRoute( 'columns.deletion', $board, $parameters ) )->json( 'token' );

    $this->deleteJson( boardRoute( 'columns.destroy', $board, $parameters ), [ 'token' => $token, 'move_to' => $otherColumns[0]->id ] )
        ->assertJsonValidationErrors( [ 'move_to' ] );

    denyAbilities( [ 'kanbanCard.move' ] );

    $this->deleteJson( boardRoute( 'columns.destroy', $board, $parameters ), [ 'token' => $token, 'move_to' => $columns[1]->id ] )->assertForbidden();

    expect( KanbanColumn::query()->find( $columns[0]->id ) )->not->toBeNull();
} );

it( 'shows why a column can\'t be removed when its cards can\'t move to the chosen column', function (): void {
    [ $board, $columns ] = editableBoard( [ 0, 0 ] );
    addCard( $columns[0], [ 'order_number' => 'DONE', 'system_status' => 'complete' ] );
    $columns[1]->substatus->update( [ 'system_status' => 'pending' ] );
    $parameters = [ 'column' => $columns[0]->id ];
    $token      = $this->getJson( boardRoute( 'columns.deletion', $board, $parameters ) )->json( 'token' );

    $this->deleteJson( boardRoute( 'columns.destroy', $board, $parameters ), [ 'token' => $token, 'move_to' => $columns[1]->id ] )
        ->assertJsonValidationErrors( [ 'move_to' ] );

    expect( KanbanColumn::query()->find( $columns[0]->id ) )->not->toBeNull();
} );

it( 'asks before removing a column moves its cards into an exit column', function (): void {
    [ $board, $columns ] = editableBoard( [ 2, 0 ] );
    $columns[1]->substatus->update( [ 'system_status' => 'cancelled' ] );
    $parameters = [ 'column' => $columns[0]->id ];

    $opened = $this->getJson( boardRoute( 'columns.deletion', $board, $parameters ) )
        ->assertJsonPath( 'columns.0', [ 'id' => $columns[1]->id, 'name' => 'B', 'exit' => true, 'status' => 'Cancelled' ] );

    $this->deleteJson( boardRoute( 'columns.destroy', $board, $parameters ), [ 'token' => $opened->json( 'token' ), 'move_to' => $columns[1]->id ] )
        ->assertJsonValidationErrors( [ 'confirm_exit' => 'Confirm that the orders\' status will change before removing the column.' ] );

    expect( $columns[0]->cardCount() )->toBe( 2 );

    $this->deleteJson( boardRoute( 'columns.destroy', $board, $parameters ), [ 'token' => $opened->json( 'token' ), 'move_to' => $columns[1]->id, 'confirm_exit' => true ] )
        ->assertOk();

    expect( KanbanColumn::query()->find( $columns[0]->id ) )->toBeNull()
        ->and( $columns[1]->cardCount() )->toBe( 2 );
} );

it( 'needs no extra confirmation to move a removed column\'s cards into a non-exit column', function (): void {
    [ $board, $columns ] = editableBoard( [ 2, 0 ] );
    $parameters          = [ 'column' => $columns[0]->id ];
    $token               = $this->getJson( boardRoute( 'columns.deletion', $board, $parameters ) )->json( 'token' );

    $this->deleteJson( boardRoute( 'columns.destroy', $board, $parameters ), [ 'token' => $token, 'move_to' => $columns[1]->id ] )->assertOk();

    expect( $columns[1]->cardCount() )->toBe( 2 );
} );

it( 'refuses every edit-mode action without kanbanBoard.update', function (): void {
    [ $board, $columns ] = editableBoard();
    $qc                  = OrderSubstatus::factory()->create( [ 'system_status' => 'processing' ] );
    denyAbilities( [ 'kanbanBoard.update' ] );

    $this->putJson( boardRoute( 'columns.reorder', $board ), [ 'columns' => [ $columns[2]->id, $columns[1]->id, $columns[0]->id ] ] )->assertForbidden();
    $this->putJson( boardRoute( 'columns.update', $board, [ 'column' => $columns[0]->id ] ), [ 'label_override' => 'X' ] )->assertForbidden();
    $this->postJson( boardRoute( 'columns.store', $board ), [ 'substatus_id' => $qc->id ] )->assertForbidden();
    $this->getJson( boardRoute( 'columns.deletion', $board, [ 'column' => $columns[0]->id ] ) )->assertForbidden();
    $this->deleteJson( boardRoute( 'columns.destroy', $board, [ 'column' => $columns[0]->id ] ), [ 'token' => 'x' ] )->assertForbidden();

    expect( columnLabels( $board ) )->toBe( [ 'A', 'B', 'C' ] );
} );

it( 'leaves the token usable when a column removal fails part-way, so a retry removes it', function (): void {
    [ $board, $columns ] = editableBoard();
    $parameters          = [ 'column' => $columns[1]->id ];
    $token               = $this->getJson( boardRoute( 'columns.deletion', $board, $parameters ) )->json( 'token' );
    $service             = app( ArtisanPackUI\Ecommerce\Services\KanbanColumnService::class );

    $this->mock( ArtisanPackUI\Ecommerce\Services\KanbanColumnService::class )
        ->shouldReceive( 'delete' )
        ->andThrow( new RuntimeException( 'Database went away.' ) );

    $this->deleteJson( boardRoute( 'columns.destroy', $board, $parameters ), [ 'token' => $token ] )->assertServerError();

    expect( columnLabels( $board ) )->toBe( [ 'A', 'B', 'C' ] );

    $this->app->instance( ArtisanPackUI\Ecommerce\Services\KanbanColumnService::class, $service );

    $this->deleteJson( boardRoute( 'columns.destroy', $board, $parameters ), [ 'token' => $token ] )
        ->assertOk()
        ->assertJson( [ 'status' => 'removed' ] );

    expect( columnLabels( $board ) )->toBe( [ 'A', 'C' ] );
} );
