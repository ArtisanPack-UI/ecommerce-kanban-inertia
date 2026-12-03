<?php

declare( strict_types=1 );

use ArtisanPackUI\Ecommerce\Events\KanbanBoardConfigChanged;
use ArtisanPackUI\Ecommerce\Models\KanbanAutomation;
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Registries\PromotionConditionRegistry;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Automations;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Toasts;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach( function (): void {
    grantAbilities( [ 'kanbanBoard.viewAny', 'kanbanBoard.view', 'kanbanBoard.update' ] );
    $this->actingAs( makeUser() );
} );

/**
 * A board with Packing → Shipped and three automations: one into Shipped
 * from Packing, one into Shipped from any column (switched off, with a
 * secret in its config), and one into Packing.
 *
 * @return array{0: KanbanBoard, 1: Illuminate\Support\Collection, 2: array<string, KanbanAutomation>}
 */
function automatedBoard(): array
{
    [ $board, $columns ] = makeBoard( [ [ 'cards' => 0, 'label_override' => 'Packing' ], [ 'cards' => 0, 'label_override' => 'Shipped' ] ] );

    $automations = [
        'email'   => KanbanAutomation::factory()->create( [ 'board_id' => $board->id, 'from_column_id' => $columns[0]->id, 'to_column_id' => $columns[1]->id, 'trigger_key' => 'send-email', 'trigger_config' => [] ] ),
        'webhook' => KanbanAutomation::factory()->create( [ 'board_id' => $board->id, 'to_column_id' => $columns[1]->id, 'trigger_key' => 'webhook', 'trigger_config' => [ 'secret' => 'shh' ], 'is_active' => false ] ),
        'packing' => KanbanAutomation::factory()->create( [ 'board_id' => $board->id, 'to_column_id' => $columns[0]->id ] ),
    ];

    return [ $board, $columns, $automations ];
}

/**
 * An automation route.
 *
 * @return string
 */
function automationRoute( string $name, KanbanBoard $board, ?KanbanAutomation $automation = null, array $query = [] ): string
{
    return kanbanRoute( 'boards.automations.' . $name, [ 'board' => $board->id, ...( null === $automation ? [] : [ 'automation' => $automation->id ] ), ...$query ] );
}

it( 'lists every automation on the board with its trigger, columns, conditions, and state', function (): void {
    [ $board, , $automations ] = automatedBoard();

    $response = $this->getJson( automationRoute( 'index', $board ) )
        ->assertOk()
        ->assertJsonPath( 'title', 'Automations on ' . $board->name )
        ->assertJsonPath( 'columnId', null )
        ->assertJsonPath( 'canUpdate', true )
        ->assertJsonPath( 'groups.0.key', 'board' )
        ->assertJsonPath( 'groups.0.heading', null )
        ->assertJsonPath( 'groups.0.rows.0', [
            'id'         => $automations['email']->id,
            'trigger'    => 'Send an email',
            'from'       => 'Packing',
            'to'         => 'Shipped',
            'conditions' => 'Runs for every order.',
            'active'     => true,
            'editUrl'    => null,
            'urls'       => [
                'update'   => automationRoute( 'update', $board, $automations['email'] ),
                'deletion' => automationRoute( 'deletion', $board, $automations['email'] ),
                'destroy'  => automationRoute( 'destroy', $board, $automations['email'] ),
            ],
        ] )
        ->assertJsonPath( 'groups.0.rows.1.trigger', 'Send a webhook' )
        ->assertJsonPath( 'groups.0.rows.1.from', 'Any column' )
        ->assertJsonPath( 'groups.0.rows.1.active', false );

    expect( array_column( $response->json( 'groups.0.rows' ), 'id' ) )->toBe( [ $automations['email']->id, $automations['webhook']->id, $automations['packing']->id ] )
        ->and( $response->getContent() )->not->toContain( 'shh' );
} );

it( 'splits a column into what runs into it and what runs out of it', function (): void {
    [ $board, $columns, $automations ] = automatedBoard();

    $packing = $this->getJson( automationRoute( 'index', $board, null, [ 'column' => $columns[0]->id ] ) )
        ->assertJsonPath( 'title', 'Automations for Packing' )
        ->assertJsonPath( 'columnId', $columns[0]->id )
        ->assertJsonPath( 'groups.0.heading', 'Into this column' )
        ->assertJsonPath( 'groups.1.heading', 'Out of this column' );

    expect( array_column( $packing->json( 'groups' ), 'key' ) )->toBe( [ 'into', 'out' ] )
        ->and( array_column( $packing->json( 'groups.0.rows' ), 'id' ) )->toBe( [ $automations['packing']->id ] )
        ->and( array_column( $packing->json( 'groups.1.rows' ), 'id' ) )->toBe( [ $automations['email']->id ] );

    $shipped = $this->getJson( automationRoute( 'index', $board, null, [ 'column' => $columns[1]->id ] ) );

    expect( array_column( $shipped->json( 'groups.0.rows' ), 'id' ) )->toBe( [ $automations['email']->id, $automations['webhook']->id ] )
        ->and( $shipped->json( 'groups.1.rows' ) )->toBe( [] );
} );

it( 'links each column header to its panel', function (): void {
    [ $board, $columns ] = automatedBoard();

    $this->get( kanbanRoute( 'boards.show', [ 'board' => $board->id ] ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'urls.automations', automationRoute( 'index', $board ) )
            ->where( 'columns.0.urls.automations', automationRoute( 'index', $board, null, [ 'column' => $columns[0]->id ] ) )
            ->where( 'columns.0.automations', 1 )
            ->where( 'columns.1.automations', 1 ) );
} );

it( 'ignores a column from another board', function (): void {
    [ $board ]          = automatedBoard();
    [ , $otherColumns ] = makeBoard( [ 0 ] );

    $this->getJson( automationRoute( 'index', $board, null, [ 'column' => $otherColumns[0]->id ] ) )->assertNotFound();
    $this->getJson( automationRoute( 'index', $board, null, [ 'column' => 'x' ] ) )->assertNotFound();
} );

it( 'shows an empty state', function (): void {
    [ $board, $columns ] = makeBoard( [ 0 ] );

    $this->getJson( automationRoute( 'index', $board ) )->assertJsonPath( 'groups.0.empty', 'This board has no automations.' )->assertJsonPath( 'groups.0.rows', [] );

    $this->getJson( automationRoute( 'index', $board, null, [ 'column' => $columns[0]->id ] ) )
        ->assertJsonPath( 'groups.0.empty', 'Nothing runs when a card moves into this column.' )
        ->assertJsonPath( 'groups.1.empty', 'Nothing runs only when a card leaves this column.' );
} );

it( 'lets viewers read the list without switching or deleting', function (): void {
    [ $board, , $automations ] = automatedBoard();
    denyAbilities( [ 'kanbanBoard.update' ] );

    $this->getJson( automationRoute( 'index', $board ) )
        ->assertOk()
        ->assertJsonPath( 'canUpdate', false )
        ->assertJsonPath( 'groups.0.rows.0.urls', [ 'update' => null, 'deletion' => null, 'destroy' => null ] );

    $this->putJson( automationRoute( 'update', $board, $automations['email'] ), [ 'active' => false ] )->assertForbidden();
    $this->getJson( automationRoute( 'deletion', $board, $automations['email'] ) )->assertForbidden();
    $this->deleteJson( automationRoute( 'destroy', $board, $automations['email'] ), [ 'token' => 'token' ] )->assertForbidden();

    expect( $automations['email']->fresh()->is_active )->toBeTrue();
} );

it( 'needs kanbanBoard.view to read the list, and is missing on a switched-off board for viewers', function (): void {
    [ $board ] = automatedBoard();

    denyAbilities( [ 'kanbanBoard.view' ] );
    $this->getJson( automationRoute( 'index', $board ) )->assertForbidden();

    grantAbilities( [ 'kanbanBoard.view' ] );
    denyAbilities( [ 'kanbanBoard.update' ] );
    $board->update( [ 'is_active' => false ] );
    $this->getJson( automationRoute( 'index', $board ) )->assertNotFound();
} );

it( 'switches an automation on and off and tells the other boards', function (): void {
    [ $board, , $automations ] = automatedBoard();
    Event::fake( [ KanbanBoardConfigChanged::class ] );

    $this->putJson( automationRoute( 'update', $board, $automations['email'] ), [ 'active' => false ] )
        ->assertOk()
        ->assertJson( [ 'status' => 'saved', 'message' => 'Automation switched off.', 'automationId' => $automations['email']->id, 'active' => false ] );

    expect( $automations['email']->fresh()->is_active )->toBeFalse();

    $this->putJson( automationRoute( 'update', $board, $automations['email'] ), [ 'active' => true ] )->assertJson( [ 'message' => 'Automation switched on.' ] );

    expect( $automations['email']->fresh()->is_active )->toBeTrue();

    Event::assertDispatched( KanbanBoardConfigChanged::class, fn ( KanbanBoardConfigChanged $event ): bool => (int) $event->board->id === (int) $board->id && KanbanBoardConfigChanged::BOARD_UPDATED === $event->change && auth()->id() === $event->actorUserId );
} );

it( 'goes back to the board with a toast after a switch from an Inertia visit', function (): void {
    [ $board, , $automations ] = automatedBoard();
    $boardUrl                  = kanbanRoute( 'boards.show', [ 'board' => $board->id ] );

    $this->from( $boardUrl )
        ->withHeaders( [ 'X-Inertia' => 'true' ] )
        ->put( automationRoute( 'update', $board, $automations['email'] ), [ 'active' => false ] )
        ->assertStatus( 303 )
        ->assertRedirect( $boardUrl );

    expect( Toasts::pull() )->toBe( [ [ 'title' => 'Automation switched off.', 'description' => null, 'color' => 'success' ] ] );
} );

it( 'reports a failing board-change listener instead of failing a saved switch', function (): void {
    [ $board, , $automations ] = automatedBoard();
    Event::listen( KanbanBoardConfigChanged::class, function (): void {
        throw new RuntimeException( 'Broadcaster is down.' );
    } );

    $this->putJson( automationRoute( 'update', $board, $automations['email'] ), [ 'active' => false ] )
        ->assertOk()
        ->assertJson( [ 'status' => 'saved', 'message' => 'Automation switched off.' ] );

    expect( $automations['email']->fresh()->is_active )->toBeFalse();
} );

it( 'sets the state rather than flipping it, so a repeated request changes nothing', function (): void {
    [ $board, , $automations ] = automatedBoard();
    Event::fake( [ KanbanBoardConfigChanged::class ] );

    $this->putJson( automationRoute( 'update', $board, $automations['email'] ), [ 'active' => false ] )->assertJson( [ 'status' => 'saved' ] );
    $this->putJson( automationRoute( 'update', $board, $automations['email'] ), [ 'active' => false ] )->assertJson( [ 'status' => 'unchanged', 'active' => false ] );

    expect( $automations['email']->fresh()->is_active )->toBeFalse();

    Event::assertDispatchedTimes( KanbanBoardConfigChanged::class, 1 );
} );

it( 'validates the state', function (): void {
    [ $board, , $automations ] = automatedBoard();

    $this->putJson( automationRoute( 'update', $board, $automations['email'] ), [] )->assertJsonValidationErrors( [ 'active' ] );
    $this->putJson( automationRoute( 'update', $board, $automations['email'] ), [ 'active' => 'maybe' ] )->assertJsonValidationErrors( [ 'active' ] );
} );

it( 'leaves automations on other boards alone', function (): void {
    [ $board ]   = automatedBoard();
    [ , , $own ] = automatedBoard();

    $this->putJson( automationRoute( 'update', $board, $own['email'] ), [ 'active' => false ] )->assertNotFound();
    $this->getJson( automationRoute( 'deletion', $board, $own['email'] ) )->assertNotFound();
    $this->deleteJson( automationRoute( 'destroy', $board, $own['email'] ), [ 'token' => 'x' ] )->assertNotFound();

    expect( $own['email']->fresh()->is_active )->toBeTrue();
} );

it( 'deletes an automation once per confirmation token', function (): void {
    [ $board, , $automations ] = automatedBoard();
    Event::fake( [ KanbanBoardConfigChanged::class ] );

    $token = $this->getJson( automationRoute( 'deletion', $board, $automations['packing'] ) )
        ->assertOk()
        ->assertJsonPath( 'id', $automations['packing']->id )
        ->assertJsonPath( 'to', 'Packing' )
        ->json( 'token' );

    $this->deleteJson( automationRoute( 'destroy', $board, $automations['packing'] ), [ 'token' => $token ] )
        ->assertOk()
        ->assertJson( [ 'status' => 'removed', 'message' => 'Automation deleted.', 'automationId' => $automations['packing']->id ] );

    expect( KanbanAutomation::query()->find( $automations['packing']->id ) )->toBeNull();
    Event::assertDispatched( KanbanBoardConfigChanged::class );

    // A token is for one automation only.
    $this->deleteJson( automationRoute( 'destroy', $board, $automations['email'] ), [ 'token' => $token ] )
        ->assertUnprocessable()
        ->assertJson( [ 'status' => 'expired', 'message' => 'This action has expired. Reload the page and try again.' ] );

    expect( KanbanAutomation::query()->find( $automations['email']->id ) )->not->toBeNull();
} );

it( 'refuses a second use of the same token for the same automation', function (): void {
    [ $board, , $automations ] = automatedBoard();

    // Keep the automation so the replay reaches the token check.
    KanbanAutomation::deleting( static fn (): bool => false );

    $token = $this->getJson( automationRoute( 'deletion', $board, $automations['email'] ) )->json( 'token' );

    $this->deleteJson( automationRoute( 'destroy', $board, $automations['email'] ), [ 'token' => $token ] )->assertJson( [ 'status' => 'unchanged', 'message' => '' ] );

    $this->deleteJson( automationRoute( 'destroy', $board, $automations['email'] ), [ 'token' => $token ] )
        ->assertOk()
        ->assertJson( [ 'status' => 'unchanged', 'message' => 'That action was already submitted. Nothing was changed the second time.' ] );

    expect( $automations['email']->fresh() )->not->toBeNull();
} );

it( 'does nothing when deleting without a confirmation token', function (): void {
    [ $board, , $automations ] = automatedBoard();

    $this->deleteJson( automationRoute( 'destroy', $board, $automations['email'] ), [] )->assertJsonValidationErrors( [ 'token' ] );
    $this->deleteJson( automationRoute( 'destroy', $board, $automations['email'] ), [ 'token' => 'bogus' ] )->assertJson( [ 'status' => 'expired' ] );

    expect( KanbanAutomation::query()->count() )->toBe( 3 );
} );

it( 'is list and toggle only without the admin', function (): void {
    [ $board ] = automatedBoard();

    $this->getJson( automationRoute( 'index', $board ) )
        ->assertJsonPath( 'addUrl', null )
        ->assertJsonPath( 'groups.0.rows.0.editUrl', null )
        ->assertJsonPath( 'groups.0.rows.0.urls.update', fn ( ?string $url ): bool => null !== $url );
} );

it( 'links Add and Edit to the admin automation forms when the admin is installed', function (): void {
    [ $board, , $automations ] = automatedBoard();
    Route::get( 'admin/kanban-boards/{board}/edit', static fn (): string => 'edit' )->name( 'artisanpack.ecommerce.admin.kanban-boards.edit' );
    Route::getRoutes()->refreshNameLookups();

    $this->getJson( automationRoute( 'index', $board ) )
        ->assertJsonPath( 'addUrl', url( 'admin/kanban-boards/' . $board->id . '/edit?automation=new#board-automations-heading' ) )
        ->assertJsonPath( 'groups.0.rows.0.editUrl', url( 'admin/kanban-boards/' . $board->id . '/edit?automation=' . $automations['email']->id . '#board-automations-heading' ) );

    denyAbilities( [ 'kanbanBoard.update' ] );

    $this->getJson( automationRoute( 'index', $board ) )
        ->assertJsonPath( 'addUrl', null )
        ->assertJsonPath( 'groups.0.rows.0.editUrl', null );
} );

it( 'labels triggers that are no longer installed', function (): void {
    [ $board, $columns ] = makeBoard( [ 0 ] );
    KanbanAutomation::factory()->create( [ 'board_id' => $board->id, 'to_column_id' => $columns[0]->id, 'trigger_key' => 'gone-trigger' ] );

    $this->getJson( automationRoute( 'index', $board ) )->assertJsonPath( 'groups.0.rows.0.trigger', 'Unavailable trigger (gone-trigger)' );
} );

it( 'summarizes conditions', function (): void {
    $conditions = app( PromotionConditionRegistry::class );
    $type       = $conditions->keys()[0];
    $label      = $conditions->get( $type )->label();

    expect( Automations::conditionsSummary( [] ) )->toBe( 'Runs for every order.' )
        ->and( Automations::conditionsSummary( null ) )->toBe( 'Runs for every order.' )
        ->and( Automations::conditionsSummary( [ 'all' => [] ] ) )->toBe( 'Runs for every order.' )
        ->and( Automations::conditionsSummary( [ [ 'type' => $type, 'config' => [] ] ] ) )->toBe( 'Runs when the order matches ' . $label . '.' )
        ->and( Automations::conditionsSummary( [ 'all' => [ [ 'type' => $type ], [ 'type' => 'unknown-type' ] ] ] ) )->toBe( 'Runs when the order matches all of: ' . $label . ', unknown-type.' )
        ->and( Automations::conditionsSummary( [ 'type' => $type ] ) )->toBe( 'Runs when the order matches ' . $label . '.' )
        ->and( Automations::conditionsSummary( [ 'any' => [ [ 'type' => $type ] ] ] ) )->toBe( 'Runs for orders that match nested conditions.' )
        ->and( Automations::conditionsSummary( [ 'all' => [ [ 'not' => [ 'type' => $type ] ] ] ] ) )->toBe( 'Runs for orders that match nested conditions.' );
} );

it( 'counts the deletion and switch as writes, and the list as a read', function (): void {
    [ $board, , $automations ] = automatedBoard();

    Illuminate\Support\Facades\RateLimiter::for( 'ecommerce.admin.mutate', static fn () => Illuminate\Cache\RateLimiting\Limit::perMinute( 1 )->by( 'test' ) );

    $this->getJson( automationRoute( 'index', $board ) )->assertOk();
    $this->getJson( automationRoute( 'index', $board ) )->assertOk();
    $this->putJson( automationRoute( 'update', $board, $automations['email'] ), [ 'active' => false ] )->assertOk();
    $this->putJson( automationRoute( 'update', $board, $automations['email'] ), [ 'active' => true ] )->assertTooManyRequests();
} );
