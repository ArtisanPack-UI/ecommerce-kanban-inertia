<?php

declare( strict_types=1 );

use ArtisanPackUI\Ecommerce\Contracts\KanbanAutomationTrigger;
use ArtisanPackUI\Ecommerce\Models\KanbanAutomation;
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use ArtisanPackUI\Ecommerce\Models\Order;
use ArtisanPackUI\Ecommerce\Registries\KanbanAutomationRegistry;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Toasts;

beforeEach( function (): void {
    grantAbilities( [ 'kanbanBoard.viewAny', 'kanbanBoard.view', 'kanbanCard.move' ] );
    $this->actingAs( makeUser() );

    $triggers = app( KanbanAutomationRegistry::class );

    $triggers->register( 'test-label', new class () implements KanbanAutomationTrigger {
        public function key(): string
        {
            return 'test-label';
        }

        public function label(): string
        {
            return 'Buy a <b>label</b>';
        }

        public function fire( Order $order, KanbanAutomation $automation, array $config ): void
        {
        }
    } );

    $triggers->register( 'test-broken', new class () implements KanbanAutomationTrigger {
        public function key(): string
        {
            return 'test-broken';
        }

        public function label(): string
        {
            return 'Notify the carrier';
        }

        public function fire( Order $order, KanbanAutomation $automation, array $config ): void
        {
            throw new RuntimeException( 'Carrier is down.' );
        }
    } );
} );

/**
 * Packing → Shipped with order `$number` in Packing.
 *
 * @return array{0: KanbanBoard, 1: Illuminate\Support\Collection<int, KanbanColumn>, 2: Order}
 */
function feedbackBoard( string $number = 'F-1' ): array
{
    [ $board, $columns ] = makeBoard( [ [ 'cards' => 0, 'label_override' => 'Packing' ], [ 'cards' => 0, 'label_override' => 'Shipped' ] ] );

    foreach ( $columns as $column ) {
        $column->substatus->update( [ 'system_status' => 'processing' ] );
    }

    $order = addCard( $columns[0], [ 'order_number' => $number, 'system_status' => 'processing' ] )->order;

    return [ $board, $columns, $order ];
}

/**
 * An automation on `$board` into `$to`.
 *
 * @return KanbanAutomation
 */
function automationInto( KanbanBoard $board, KanbanColumn $to, string $trigger ): KanbanAutomation
{
    return KanbanAutomation::factory()->create( [ 'board_id' => $board->id, 'to_column_id' => $to->id, 'trigger_key' => $trigger, 'trigger_config' => [] ] );
}

/**
 * Moves a card with a JSON request, as drag-and-drop does.
 *
 * @return Illuminate\Testing\TestResponse
 */
function moveForFeedback( KanbanBoard $board, Order $order, KanbanColumn $column, array $extra = [] ): Illuminate\Testing\TestResponse
{
    return test()->postJson( kanbanRoute( 'boards.cards.move', [ 'board' => $board->id, 'order' => $order->id ] ), [ 'column' => $column->id, 'position' => 'bottom', ...$extra ] );
}

/**
 * Asks for the toast of broadcast automation results.
 *
 * @return Illuminate\Testing\TestResponse
 */
function broadcastFeedback( KanbanBoard $board, mixed $orderId, array $fired = [], array $failed = [] ): Illuminate\Testing\TestResponse
{
    return test()->postJson( kanbanRoute( 'boards.automation-feedback', [ 'board' => $board->id ] ), [ 'order' => $orderId, 'fired' => $fired, 'failed' => $failed ] );
}

it( 'toasts the automations a move ran, in one toast', function (): void {
    [ $board, $columns, $order ] = feedbackBoard();
    automationInto( $board, $columns[1], 'test-label' );
    automationInto( $board, $columns[1], 'test-label' );

    moveForFeedback( $board, $order, $columns[1] )
        ->assertOk()
        ->assertJsonPath( 'status', 'moved' )
        ->assertJsonPath( 'toast', [
            'title'       => '2 automations ran for order F-1',
            'description' => 'Buy a <b>label</b>, Buy a <b>label</b>',
            'color'       => 'success',
        ] );
} );

it( 'names the failed trigger, and keeps the failure up longer', function (): void {
    [ $board, $columns, $order ] = feedbackBoard();
    automationInto( $board, $columns[1], 'test-label' );
    automationInto( $board, $columns[1], 'test-broken' );

    moveForFeedback( $board, $order, $columns[1] )->assertJsonPath( 'toast', [
        'title'       => '1 automation failed for order F-1',
        'description' => 'Failed: Notify the carrier. 1 other automation ran.',
        'color'       => 'error',
        'duration'    => 10000,
    ] );
} );

it( 'shows nothing when no automation runs', function (): void {
    [ $board, $columns, $order ] = feedbackBoard();
    automationInto( $board, $columns[0], 'test-label' );

    moveForFeedback( $board, $order, $columns[1] )->assertJsonPath( 'status', 'moved' )->assertJsonPath( 'toast', null );
} );

it( 'only toasts automations from this move', function (): void {
    [ $board, $columns, $order ] = feedbackBoard();
    automationInto( $board, $columns[1], 'test-broken' );

    moveForFeedback( $board, $order, $columns[1] )->assertJsonPath( 'toast.color', 'error' );

    KanbanAutomation::query()->delete();

    moveForFeedback( $board, $order, $columns[0] )->assertJsonPath( 'toast', null );
} );

it( 'leaves feedback to the broadcasts while the page is live', function (): void {
    [ $board, $columns, $order ] = feedbackBoard();
    automationInto( $board, $columns[1], 'test-label' );

    moveForFeedback( $board, $order, $columns[1], [ 'live_feedback' => true ] )->assertJsonPath( 'status', 'moved' )->assertJsonPath( 'toast', null );
} );

it( 'queues the toast for an Inertia visit', function (): void {
    [ $board, $columns, $order ] = feedbackBoard();
    automationInto( $board, $columns[1], 'test-broken' );
    $boardUrl = kanbanRoute( 'boards.show', [ 'board' => $board->id ] );

    $this->from( $boardUrl )
        ->withHeaders( [ 'X-Inertia' => 'true' ] )
        ->post( kanbanRoute( 'boards.cards.move', [ 'board' => $board->id, 'order' => $order->id ] ), [ 'column' => $columns[1]->id, 'position' => 'bottom' ] )
        ->assertStatus( 303 )
        ->assertRedirect( $boardUrl );

    expect( Toasts::pull() )->toBe( [ [
        'title'       => '1 automation failed for order F-1',
        'description' => 'Failed: Notify the carrier.',
        'color'       => 'error',
        'duration'    => 10000,
    ] ] );
} );

it( 'toasts broadcast automation results for a card the actor moved', function (): void {
    [ $board, $columns, $order ] = feedbackBoard();
    $label                       = automationInto( $board, $columns[1], 'test-label' );
    $broken                      = automationInto( $board, $columns[1], 'test-broken' );

    broadcastFeedback( $board, $order->id, [ $label->id ], [ $broken->id, 'x' ] )
        ->assertOk()
        ->assertJsonPath( 'toast.title', '1 automation failed for order F-1' )
        ->assertJsonPath( 'toast.description', 'Failed: Notify the carrier. 1 other automation ran.' );

    broadcastFeedback( $board, $order->id, [ $label->id, $label->id ] )->assertJsonPath( 'toast.title', '1 automation ran for order F-1' );
} );

it( 'ignores broadcast results for other boards and orders', function (): void {
    [ $board, , $order ]            = feedbackBoard();
    [ $other, $otherColumns, $far ] = feedbackBoard( 'F-2' );
    $foreign                        = automationInto( $other, $otherColumns[1], 'test-label' );

    broadcastFeedback( $board, $order->id, [ $foreign->id ] )->assertJsonPath( 'toast', null );
    broadcastFeedback( $board, $far->id, [ $foreign->id ] )->assertJsonPath( 'toast', null );
    broadcastFeedback( $board, 999999, [ $foreign->id ] )->assertJsonPath( 'toast', null );
    broadcastFeedback( $board, $order->id )->assertJsonPath( 'toast', null );
    broadcastFeedback( $board, 'nope', [ $foreign->id ] )->assertJsonPath( 'toast', null );
    broadcastFeedback( $board, '99999999999999999999', [ $foreign->id ] )->assertJsonPath( 'toast', null );
} );

it( 'needs kanbanBoard.view for broadcast feedback, and does not count it as a write', function (): void {
    [ $board, , $order ] = feedbackBoard();

    Illuminate\Support\Facades\RateLimiter::for( 'ecommerce.admin.mutate', static fn () => Illuminate\Cache\RateLimiting\Limit::perMinute( 1 )->by( 'test' ) );

    broadcastFeedback( $board, $order->id, [ 1 ] )->assertOk();
    broadcastFeedback( $board, $order->id, [ 1 ] )->assertOk();

    denyAbilities( [ 'kanbanBoard.view' ] );

    broadcastFeedback( $board, $order->id, [ 1 ] )->assertForbidden();
} );

it( 'gives no broadcast feedback for a card the card query hides, or one removed from the board', function (): void {
    [ $board, $columns, $order ] = feedbackBoard();
    $label                       = automationInto( $board, $columns[1], 'test-label' );

    addFilter( 'ap.ecommerce.kanban.cardQuery', function ( $query ) use ( $order ) {
        $query->where( $query->qualifyColumn( 'order_id' ), '!=', $order->id );

        return $query;
    } );

    broadcastFeedback( $board, $order->id, [ $label->id ] )->assertJsonPath( 'toast', null );

    [ $other, $otherColumns, $gone ] = feedbackBoard( 'F-3' );
    $otherLabel                      = automationInto( $other, $otherColumns[1], 'test-label' );

    ArtisanPackUI\Ecommerce\Models\OrderBoardAssignment::query()->where( 'order_id', $gone->id )->update( [ 'removed_at' => now() ] );

    broadcastFeedback( $other, $gone->id, [ $otherLabel->id ] )->assertJsonPath( 'toast', null );
} );
