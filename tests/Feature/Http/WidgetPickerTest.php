<?php

declare( strict_types=1 );

use ArtisanPackUI\Ecommerce\Contracts\KanbanCardWidget as KanbanCardWidgetContract;
use ArtisanPackUI\Ecommerce\Events\KanbanBoardConfigChanged;
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\KanbanCardWidget;
use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use ArtisanPackUI\Ecommerce\Models\Order;
use ArtisanPackUI\Ecommerce\Registries\KanbanCardWidgetRegistry;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Toasts;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach( function (): void {
    grantAbilities( [ 'kanbanBoard.viewAny', 'kanbanBoard.view', 'kanbanBoard.update' ] );
    $this->actingAs( makeUser() );
} );

/**
 * A widget picker route.
 *
 * @return string
 */
function widgetsRoute( string $name, KanbanBoard $board, array $query = [] ): string
{
    return kanbanRoute( 'boards.widgets.' . $name, [ 'board' => $board->id, ...$query ] );
}

/**
 * Previews `$entries` for `$column` (null for the board default).
 *
 * @return Illuminate\Testing\TestResponse
 */
function previewWidgets( KanbanBoard $board, ?KanbanColumn $column, array $entries ): Illuminate\Testing\TestResponse
{
    return test()->postJson( widgetsRoute( 'preview', $board ), [ 'column' => $column?->id, 'entries' => $entries ] );
}

it( 'opens for a column with its list and needs kanbanBoard.update', function (): void {
    [ $board, $columns ] = makeBoard( [ [ 'cards' => 0, 'card_widgets' => [ 'total', [ 'key' => 'tags', 'config' => [ 'max_tags' => 2 ] ] ] ] ] );

    $response = $this->getJson( widgetsRoute( 'show', $board, [ 'column' => $columns[0]->id ] ) )
        ->assertOk()
        ->assertJsonPath( 'title', 'Card widgets: Column 1' )
        ->assertJsonPath( 'columnId', $columns[0]->id )
        ->assertJsonPath( 'entries', [ [ 'key' => 'total', 'config' => [] ], [ 'key' => 'tags', 'config' => [ 'max_tags' => 2 ] ] ] )
        ->assertJsonPath( 'rows.0.key', 'total' )
        ->assertJsonPath( 'rows.0.provider', 'ecommerce' )
        ->assertJsonPath( 'rows.0.missing', false )
        ->assertJsonPath( 'source', 'This column uses its own widgets. Remove them all to use the board default.' )
        ->assertJsonPath( 'dragMessages.item', 'Widget' )
        ->assertJsonPath( 'urls', [ 'preview' => widgetsRoute( 'preview', $board ), 'save' => widgetsRoute( 'update', $board ) ] );

    expect( collect( $response->json( 'rows.1.fields' ) )->firstWhere( 'name', 'max_tags' ) )->toMatchArray( [ 'type' => 'number', 'supported' => true ] )
        ->and( array_column( $response->json( 'addOptions' ), 'id' ) )->not->toContain( 'total' )
        ->and( array_column( $response->json( 'catalog' ), 'key' ) )->toContain( 'total' );

    denyAbilities( [ 'kanbanBoard.update' ] );

    $this->getJson( widgetsRoute( 'show', $board, [ 'column' => $columns[0]->id ] ) )->assertForbidden();
} );

it( 'links the board default and each column to the picker only for editors', function (): void {
    [ $board, $columns ] = makeBoard( [ 0 ] );

    $this->get( kanbanRoute( 'boards.show', [ 'board' => $board->id ] ) )
        ->assertInertia( fn ( Assert $page ) => $page
            ->where( 'urls.widgets', widgetsRoute( 'show', $board ) )
            ->where( 'columns.0.urls.widgets', widgetsRoute( 'show', $board, [ 'column' => $columns[0]->id ] ) ) );

    denyAbilities( [ 'kanbanBoard.update' ] );

    $this->get( kanbanRoute( 'boards.show', [ 'board' => $board->id ] ) )
        ->assertInertia( fn ( Assert $page ) => $page->where( 'urls.widgets', null )->where( 'columns.0.urls.widgets', null ) );
} );

it( 'ignores a column from another board', function (): void {
    [ $board ]          = makeBoard( [ 0 ] );
    [ , $otherColumns ] = makeBoard( [ 0 ] );

    $this->getJson( widgetsRoute( 'show', $board, [ 'column' => $otherColumns[0]->id ] ) )->assertNotFound();
    previewWidgets( $board, $otherColumns[0], [] )->assertNotFound();
} );

it( 'cleans the list it previews: added, reordered, and removed widgets come back as sent', function (): void {
    [ $board, $columns ] = makeBoard( [ 0 ] );

    previewWidgets( $board, $columns[0], [ [ 'key' => 'days-in-column', 'config' => [] ], [ 'key' => 'tags', 'config' => [] ], [ 'key' => 'total', 'config' => [] ] ] )
        ->assertOk()
        ->assertJsonPath( 'entries', [ [ 'key' => 'days-in-column', 'config' => [] ], [ 'key' => 'tags', 'config' => [] ], [ 'key' => 'total', 'config' => [] ] ] );

    previewWidgets( $board, $columns[0], [ 'oops', [ 'key' => 'total', 'config' => 'x' ], [ 'key' => 7 ], [ 'config' => [] ], [ 'key' => 'total' ] ] )
        ->assertOk()
        ->assertJsonPath( 'entries', [ [ 'key' => 'oops', 'config' => [] ], [ 'key' => 'total', 'config' => [] ] ] )
        ->assertJsonPath( 'rows.0.missing', true );

    expect( $columns[0]->fresh()->card_widgets )->toBe( [] );
} );

it( 'saves a column list with config, storing plain keys for widgets without settings', function (): void {
    Event::fake( [ KanbanBoardConfigChanged::class ] );
    [ $board, $columns ] = makeBoard( [ 0 ] );

    $this->putJson( widgetsRoute( 'update', $board ), [
        'column'  => $columns[0]->id,
        'entries' => [ [ 'key' => 'total', 'config' => [] ], [ 'key' => 'days-in-column', 'config' => [ 'stale_after_days' => '1' ] ] ],
    ] )
        ->assertOk()
        ->assertJson( [ 'status' => 'saved', 'message' => 'Card widgets saved.', 'columnId' => $columns[0]->id ] );

    expect( $columns[0]->fresh()->card_widgets )->toBe( [ 'total', [ 'key' => 'days-in-column', 'config' => [ 'stale_after_days' => 1 ] ] ] );
    Event::assertDispatched( KanbanBoardConfigChanged::class );
} );

it( 'goes back to the board with a toast after saving from an Inertia visit', function (): void {
    [ $board, $columns ] = makeBoard( [ 0 ] );
    $boardUrl            = kanbanRoute( 'boards.show', [ 'board' => $board->id ] );

    $this->from( $boardUrl )
        ->withHeaders( [ 'X-Inertia' => 'true' ] )
        ->put( widgetsRoute( 'update', $board ), [ 'column' => $columns[0]->id, 'entries' => [ [ 'key' => 'total', 'config' => [] ] ] ] )
        ->assertStatus( 303 )
        ->assertRedirect( $boardUrl );

    expect( Toasts::pull() )->toBe( [ [ 'title' => 'Card widgets saved.', 'description' => null, 'color' => 'success' ] ] );
} );

it( 'shows the engine\'s validation messages on the field', function (): void {
    [ $board, $columns ] = makeBoard( [ 0 ] );

    $this->putJson( widgetsRoute( 'update', $board ), [ 'column' => $columns[0]->id, 'entries' => [ [ 'key' => 'tags', 'config' => [ 'max_tags' => '0' ] ] ] ] )
        ->assertUnprocessable()
        ->assertJsonValidationErrors( [ 'entries.0.config.max_tags' ] );

    expect( $columns[0]->fresh()->card_widgets )->toBe( [] );
} );

it( 'edits the board default and says which list applies', function (): void {
    [ $board, $columns ] = makeBoard( [ 0 ] );

    $this->getJson( widgetsRoute( 'show', $board ) )
        ->assertJsonPath( 'title', 'Default card widgets' )
        ->assertJsonPath( 'columnId', null )
        ->assertJsonPath( 'source', 'No board default: columns without their own widgets use the store default.' )
        ->assertJsonPath( 'previewSource', 'Uses the first card on the board.' );

    previewWidgets( $board, null, [ [ 'key' => 'shipping-method', 'config' => [] ] ] )
        ->assertJsonPath( 'source', 'Columns without their own widgets use this list.' );

    $this->putJson( widgetsRoute( 'update', $board ), [ 'column' => null, 'entries' => [ [ 'key' => 'shipping-method', 'config' => [] ] ] ] )
        ->assertOk()
        ->assertJson( [ 'status' => 'saved', 'columnId' => null ] );

    expect( $board->fresh()->settings['card_widgets'] )->toBe( [ 'shipping-method' ] );

    $this->getJson( widgetsRoute( 'show', $board, [ 'column' => $columns[0]->id ] ) )
        ->assertJsonPath( 'source', 'This column has no widgets of its own, so it uses the board default.' );
} );

it( 'says the store default applies when neither the column nor the board chooses', function (): void {
    [ $board, $columns ] = makeBoard( [ 0 ] );

    $this->getJson( widgetsRoute( 'show', $board, [ 'column' => $columns[0]->id ] ) )
        ->assertJsonPath( 'source', 'Neither this column nor the board has widgets of its own, so the store default applies.' );
} );

it( 'lists widgets by their store label', function (): void {
    [ $board, $columns ] = makeBoard( [ 0 ] );
    KanbanCardWidget::query()->create( [ 'key' => 'total', 'label' => 'Order value', 'default_config' => [], 'provided_by' => 'ecommerce' ] );

    $response = $this->getJson( widgetsRoute( 'show', $board, [ 'column' => $columns[0]->id ] ) );

    expect( collect( $response->json( 'catalog' ) )->firstWhere( 'key', 'total' )['label'] )->toBe( 'Order value' )
        ->and( collect( $response->json( 'addOptions' ) )->firstWhere( 'id', 'total' )['name'] )->toBe( 'Order value' );
} );

it( 'previews a card from the board with the unsaved list', function (): void {
    [ $board, $columns ] = makeBoard( [ 0 ] );
    addCard( $columns[0], [ 'order_number' => 'PV-1', 'meta' => [ 'tags' => [ 'rush', 'gift', 'vip' ] ] ] );

    $this->getJson( widgetsRoute( 'show', $board, [ 'column' => $columns[0]->id ] ) )
        ->assertJsonPath( 'preview.number', 'PV-1' )
        ->assertJsonPath( 'preview.actions', [] )
        ->assertJsonPath( 'preview.urls.detail', null );

    $preview = previewWidgets( $board, $columns[0], [ [ 'key' => 'tags', 'config' => [ 'max_tags' => '1' ] ] ] )
        ->assertJsonPath( 'previewInvalid', false )
        ->json( 'preview.widgets' );

    expect( collect( $preview )->firstWhere( 'key', 'tags' )['value'] )->toBe( 'rush +2' )
        ->and( $columns[0]->fresh()->card_widgets )->toBe( [] );
} );

it( 'says when there is no card to preview', function (): void {
    [ $board, $columns ] = makeBoard( [ 0 ] );

    $this->getJson( widgetsRoute( 'show', $board, [ 'column' => $columns[0]->id ] ) )
        ->assertJsonPath( 'preview', null )
        ->assertJsonPath( 'previewInvalid', false )
        ->assertJsonPath( 'previewSource', 'Uses the first card in this column, or on the board when the column is empty.' );
} );

it( 'only previews a card the card query leaves visible', function (): void {
    [ $board, $columns ] = makeBoard( [ 0 ] );
    $hidden              = addCard( $columns[0], [ 'order_number' => 'SECRET-1' ] );

    addFilter( 'ap.ecommerce.kanban.cardQuery', function ( $query ) use ( $hidden ) {
        $query->where( $query->qualifyColumn( 'order_id' ), '!=', $hidden->order_id );

        return $query;
    } );

    $this->getJson( widgetsRoute( 'show', $board, [ 'column' => $columns[0]->id ] ) )->assertJsonPath( 'preview', null );
} );

it( 'skips the preview until the settings are valid', function (): void {
    [ $board, $columns ] = makeBoard( [ 0 ] );
    addCard( $columns[0], [ 'order_number' => 'PV-2' ] );

    previewWidgets( $board, $columns[0], [ [ 'key' => 'tags', 'config' => [ 'max_tags' => '0' ] ] ] )
        ->assertJsonPath( 'previewInvalid', true )
        ->assertJsonPath( 'preview', null );

    previewWidgets( $board, $columns[0], [ [ 'key' => 'tags', 'config' => [ 'max_tags' => '2' ] ] ] )
        ->assertJsonPath( 'previewInvalid', false )
        ->assertJsonPath( 'preview.number', 'PV-2' );
} );

it( 'refuses to save a column that was deleted while the picker was open', function (): void {
    [ $board, $columns ] = makeBoard( [ 0 ] );
    $columnId            = $columns[0]->id;

    $columns[0]->delete();

    $this->putJson( widgetsRoute( 'update', $board ), [ 'column' => $columnId, 'entries' => [ [ 'key' => 'total', 'config' => [] ] ] ] )
        ->assertNotFound()
        ->assertJson( [ 'status' => 'rejected', 'message' => 'That column no longer exists, so its widgets were not saved.' ] );

    expect( $board->fresh()->settings['card_widgets'] ?? [] )->toBe( [] );
} );

it( 'keeps settings it has no control for', function (): void {
    app( KanbanCardWidgetRegistry::class )->register( 'printful:status', new class () implements KanbanCardWidgetContract {
        public function key(): string
        {
            return 'printful:status';
        }

        public function label(): string
        {
            return 'Print status';
        }

        public function render( Order $order, KanbanColumn $column ): array
        {
            return [ 'label' => 'Print status', 'value' => 'Queued' ];
        }

        public function refreshSubscription( Order $order ): ?string
        {
            return null;
        }
    } );

    [ $board, $columns ] = makeBoard( [ [ 'cards' => 0, 'card_widgets' => [ [ 'key' => 'printful:status', 'config' => [ 'show_eta' => false, 'region' => 'eu' ] ] ] ] ] );

    $entries = $this->getJson( widgetsRoute( 'show', $board, [ 'column' => $columns[0]->id ] ) )->json( 'entries' );

    $this->putJson( widgetsRoute( 'update', $board ), [ 'column' => $columns[0]->id, 'entries' => [ ...$entries, [ 'key' => 'total', 'config' => [] ] ] ] )->assertOk();

    expect( $columns[0]->fresh()->card_widgets )->toBe( [ [ 'key' => 'printful:status', 'config' => [ 'show_eta' => false, 'region' => 'eu' ] ], 'total' ] );
} );

it( 'keeps view-only users out of the picker however it is reached', function (): void {
    [ $board, $columns ] = makeBoard( [ 1 ] );
    denyAbilities( [ 'kanbanBoard.update' ] );

    $this->getJson( widgetsRoute( 'show', $board ) )->assertForbidden();
    previewWidgets( $board, $columns[0], [] )->assertForbidden();
    $this->putJson( widgetsRoute( 'update', $board ), [ 'column' => $columns[0]->id, 'entries' => [] ] )->assertForbidden();

    expect( $columns[0]->fresh()->card_widgets )->toBe( [] );
} );

it( 'validates the list it is sent', function (): void {
    [ $board ] = makeBoard( [ 0 ] );

    previewWidgets( $board, null, [] )->assertOk();
    $this->postJson( widgetsRoute( 'preview', $board ), [] )->assertJsonValidationErrors( [ 'entries' ] );
    $this->putJson( widgetsRoute( 'update', $board ), [ 'entries' => 'nope' ] )->assertJsonValidationErrors( [ 'entries' ] );
    $this->putJson( widgetsRoute( 'update', $board ), [ 'entries' => array_fill( 0, 51, [ 'key' => 'total' ] ) ] )->assertJsonValidationErrors( [ 'entries' ] );
} );

it( 'does not count previews against the mutation limiter, but counts saves', function (): void {
    [ $board ] = makeBoard( [ 0 ] );

    Illuminate\Support\Facades\RateLimiter::for( 'ecommerce.admin.mutate', static fn () => Illuminate\Cache\RateLimiting\Limit::perMinute( 1 )->by( 'test' ) );

    previewWidgets( $board, null, [] )->assertOk();
    previewWidgets( $board, null, [] )->assertOk();
    $this->putJson( widgetsRoute( 'update', $board ), [ 'column' => null, 'entries' => [] ] )->assertOk();
    $this->putJson( widgetsRoute( 'update', $board ), [ 'column' => null, 'entries' => [] ] )->assertTooManyRequests();
} );

it( 'describes each setting field, flagging those it has no control for', function (): void {
    [ $board, $columns ] = makeBoard( [ 0 ] );

    $fields = previewWidgets( $board, $columns[0], [ [ 'key' => 'days-in-column', 'config' => [] ] ] )->json( 'rows.0.fields' );

    expect( $fields )->not->toBe( [] );

    foreach ( $fields as $field ) {
        expect( array_keys( $field ) )->toBe( [ 'name', 'type', 'label', 'help', 'required', 'options', 'supported' ] );
    }
} );
