<?php

declare( strict_types=1 );

use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use ArtisanPackUI\Ecommerce\Models\OrderBoardAssignment;
use ArtisanPackUI\Ecommerce\Models\OrderSubstatus;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach( function (): void {
    grantAbilities( [ 'kanbanBoard.viewAny', 'kanbanBoard.view', 'kanbanCard.move', 'order.view' ] );
    $this->actingAs( makeUser() );
} );

/**
 * The board page's props.
 *
 * @return array<string, mixed>
 */
function realtimePageProps( KanbanBoard $board ): array
{
    $props = [];

    test()->get( kanbanRoute( 'boards.show', [ 'board' => $board->id ] ) )->assertInertia( function ( Assert $page ) use ( &$props ): void {
        $props = $page->toArray()['props'];
    } );

    return $props;
}

/**
 * The board's poll answer.
 *
 * @return array{shape: string, columns: array<string, string>}
 */
function pollBoard( KanbanBoard $board ): array
{
    return test()->getJson( kanbanRoute( 'boards.poll', [ 'board' => $board->id ] ) )->assertOk()->json();
}

it( 'tells the page to listen on the board channel when Echo can be used', function (): void {
    [ $board ] = makeBoard( [ 0 ] );
    config()->set( 'artisanpack.ecommerce.kanban.broadcast', true );

    expect( realtimePageProps( $board )['realtime'] )->toMatchArray( [
        'echo'           => true,
        'channel'        => 'ecommerce.kanban.board.' . $board->id,
        'event'          => '.kanbanBoardEvent',
        'poll'           => 30,
        'user'           => auth()->id(),
        'feedbackWindow' => 15000,
    ] );
} );

it( 'falls back to polling without engine broadcasts, and turns both off when disabled', function (): void {
    [ $board ] = makeBoard( [ 0 ] );

    expect( realtimePageProps( $board )['realtime'] )->toMatchArray( [ 'echo' => false, 'poll' => 30 ] );

    config()->set( 'artisanpack.ecommerce-kanban-inertia.realtime.poll_interval', 0 );
    expect( realtimePageProps( $board )['realtime']['poll'] )->toBe( 0 );

    config()->set( 'artisanpack.ecommerce-kanban-inertia.realtime.poll_interval', -5 );
    expect( realtimePageProps( $board )['realtime']['poll'] )->toBe( 0 );

    config()->set( 'artisanpack.ecommerce-kanban-inertia.realtime.poll_interval', 30 );
    config()->set( 'artisanpack.ecommerce.kanban.broadcast', true );
    config()->set( 'artisanpack.ecommerce-kanban-inertia.realtime.enabled', false );
    expect( realtimePageProps( $board )['realtime'] )->toMatchArray( [ 'echo' => false, 'poll' => 0 ] );
} );

it( 'sends the connection indicator\'s labels', function (): void {
    [ $board ] = makeBoard( [ 0 ] );

    expect( realtimePageProps( $board )['realtime']['messages'] )->toBe( [
        'live'       => 'Live',
        'polling'    => 'Updates every 30 seconds',
        'offline'    => 'Offline',
        'off'        => 'Not updating automatically',
        'remoteMove' => 'This card was moved by someone else, so your move was canceled.',
    ] );

    config()->set( 'artisanpack.ecommerce-kanban-inertia.realtime.poll_interval', 1 );

    expect( realtimePageProps( $board )['realtime']['messages']['polling'] )->toBe( 'Updates every 1 second' );
} );

it( 'sends the sync endpoints and the fingerprints the page was rendered with', function (): void {
    [ $board, $columns ] = makeBoard( [ 1, 0 ] );

    $props = realtimePageProps( $board );

    expect( $props['urls'] )->toMatchArray( [
        'poll'               => kanbanRoute( 'boards.poll', [ 'board' => $board->id ] ),
        'refreshCards'       => kanbanRoute( 'boards.cards.index', [ 'board' => $board->id ] ),
        'automationFeedback' => kanbanRoute( 'boards.automation-feedback', [ 'board' => $board->id ] ),
    ] )
        ->and( $props['signatures'] )->toBe( pollBoard( $board ) )
        ->and( array_keys( $props['signatures']['columns'] ) )->toBe( [ $columns[0]->id, $columns[1]->id ] )
        ->and( $props['signatures']['columns'][ $columns[1]->id ] )->toBe( '' );
} );

it( 'polls the board from the database: only the columns that changed get a new fingerprint', function (): void {
    [ $board, $columns ] = makeBoard( [ 0, 1 ] );

    $before = pollBoard( $board );

    addCard( $columns[0], [ 'order_number' => 'POLLED-1' ] );

    $after = pollBoard( $board );

    expect( $after['shape'] )->toBe( $before['shape'] )
        ->and( array_keys( array_diff_assoc( $after['columns'], $before['columns'] ) ) )->toBe( [ $columns[0]->id ] )
        ->and( pollBoard( $board ) )->toBe( $after );

    $this->travel( 5 )->seconds();
    OrderBoardAssignment::query()->where( 'substatus_id', $columns[1]->substatus_id )->first()->order->update( [ 'email' => 'changed@example.test' ] );

    expect( array_keys( array_diff_assoc( pollBoard( $board )['columns'], $after['columns'] ) ) )->toBe( [ $columns[1]->id ] );
} );

it( 'notices a column edit made in the same second', function (): void {
    [ $board, $columns ] = makeBoard( [ 0 ] );
    $this->freezeSecond();

    $before = pollBoard( $board );

    $columns[0]->update( [ 'label_override' => 'Renamed' ] );

    expect( pollBoard( $board )['shape'] )->not->toBe( $before['shape'] );
} );

it( 'notices a reorder within a column', function (): void {
    [ $board, $columns ] = makeBoard( [ 0, 0 ] );
    $first               = addCard( $columns[0], [], [ 'position' => 0 ] );
    $second              = addCard( $columns[0], [], [ 'position' => 1 ] );

    $before = pollBoard( $board );

    $first->update( [ 'position' => 1 ] );
    $second->update( [ 'position' => 0 ] );

    expect( array_keys( array_diff_assoc( pollBoard( $board )['columns'], $before['columns'] ) ) )->toBe( [ $columns[0]->id ] );
} );

it( 'changes the board\'s shape when a column is added or removed, or an automation switched', function (): void {
    [ $board, $columns ] = makeBoard( [ 0, 0 ] );

    $before = pollBoard( $board );

    $columns[1]->delete();
    $removed = pollBoard( $board );

    expect( $removed['shape'] )->not->toBe( $before['shape'] )
        ->and( array_keys( $removed['columns'] ) )->toBe( [ $columns[0]->id ] );

    KanbanColumn::factory()->create( [ 'board_id' => $board->id, 'substatus_id' => OrderSubstatus::factory()->create( [ 'label' => 'Quality check' ] )->id, 'position' => 9 ] );

    expect( pollBoard( $board )['shape'] )->not->toBe( $removed['shape'] );

    $added = pollBoard( $board );

    ArtisanPackUI\Ecommerce\Models\KanbanAutomation::factory()->create( [ 'board_id' => $board->id, 'to_column_id' => $columns[0]->id ] );

    expect( pollBoard( $board )['shape'] )->not->toBe( $added['shape'] );
} );

it( 'leaves hidden cards out of the fingerprints, but counts them', function (): void {
    [ $board, $columns ] = makeBoard( [ 0 ] );
    $hidden              = addCard( $columns[0], [ 'order_number' => 'SECRET-1' ] );

    addFilter( 'ap.ecommerce.kanban.cardQuery', function ( $query ) use ( $hidden ) {
        $query->where( $query->qualifyColumn( 'order_id' ), '!=', $hidden->order_id );

        return $query;
    } );

    $before = pollBoard( $board );

    expect( $before['columns'][ $columns[0]->id ] )->toBe( md5( 'hidden:1' ) );

    $this->travel( 5 )->seconds();
    $hidden->order->update( [ 'email' => 'changed@example.test' ] );

    expect( pollBoard( $board ) )->toBe( $before );
} );

it( 'needs kanbanBoard.view for every sync route', function (): void {
    [ $board, $columns ] = makeBoard( [ 1 ] );
    $card                = OrderBoardAssignment::query()->firstOrFail();

    denyAbilities( [ 'kanbanBoard.view' ] );

    $this->getJson( kanbanRoute( 'boards.poll', [ 'board' => $board->id ] ) )->assertForbidden();
    $this->getJson( kanbanRoute( 'boards.cards.index', [ 'board' => $board->id, 'orders' => [ $card->order_id ] ] ) )->assertForbidden();
    $this->postJson( kanbanRoute( 'boards.automation-feedback', [ 'board' => $board->id ] ), [ 'order' => $card->order_id, 'fired' => [ 1 ] ] )->assertForbidden();

    grantAbilities( [ 'kanbanBoard.view' ] );
    $board->update( [ 'is_active' => false ] );

    $this->getJson( kanbanRoute( 'boards.poll', [ 'board' => $board->id ] ) )->assertNotFound();
} );

it( 're-presents just the changed cards', function (): void {
    [ $board, $columns ] = makeBoard( [ [ 'cards' => 0, 'card_widgets' => [ 'total' ] ] ] );
    $card                = addCard( $columns[0], [ 'order_number' => 'C-1', 'total_amount' => 1_000, 'total_currency' => 'USD', 'currency' => 'USD' ] );
    $other               = addCard( $columns[0], [ 'order_number' => 'C-2' ] );

    $card->order->update( [ 'total_amount' => 5_000 ] );

    $response = $this->getJson( kanbanRoute( 'boards.cards.index', [ 'board' => $board->id ] ) . '?orders[]=' . $card->order_id . '&orders[]=' . $card->order_id . '&orders[]=x' )
        ->assertOk()
        ->assertJsonPath( 'refresh', false );

    $cards = $response->json( 'cards' );

    expect( array_keys( $cards ) )->toBe( [ $card->order_id ] )
        ->and( $cards[ $card->order_id ]['number'] )->toBe( 'C-1' )
        ->and( $cards[ $card->order_id ]['columnId'] )->toBe( $columns[0]->id )
        ->and( collect( $cards[ $card->order_id ]['widgets'] )->firstWhere( 'key', 'total' )['value'] )->toBe( '$50.00' )
        ->and( $cards[ $card->order_id ]['urls']['move'] )->toBe( kanbanRoute( 'boards.cards.move', [ 'board' => $board->id, 'order' => $card->order_id ] ) )
        ->and( $cards[ $card->order_id ]['actions'][0]['key'] )->toBe( 'open' )
        ->and( $cards )->not->toHaveKey( $other->order_id );
} );

it( 'answers an empty object when there is nothing to refresh', function (): void {
    [ $board ] = makeBoard( [ 0 ] );

    expect( $this->getJson( kanbanRoute( 'boards.cards.index', [ 'board' => $board->id ] ) )->assertOk()->getContent() )->toBe( '{"refresh":false,"cards":{}}' );
} );

it( 'asks for a reload when filters are set or too many cards changed, and skips foreign cards', function (): void {
    [ $board, $columns ] = makeBoard( [ 0, 0 ] );
    [ , $elsewhere ]     = makeBoard( [ 0 ] );
    $card                = addCard( $columns[1] );
    $foreign             = addCard( $elsewhere[0] );
    $url                 = kanbanRoute( 'boards.cards.index', [ 'board' => $board->id ] );

    $this->getJson( $url . '?orders[]=' . $foreign->order_id )->assertJsonPath( 'refresh', false )->assertJsonPath( 'cards', [] );

    $this->getJson( $url . '?orders[]=' . $card->order_id . '&q=anything' )->assertJsonPath( 'refresh', true );

    $many = implode( '&', array_map( static fn ( int $id ): string => 'orders[]=' . $id, range( 1, 26 ) ) );

    $this->getJson( $url . '?' . $many )->assertJsonPath( 'refresh', true );
} );

it( 'applies the card-query hook to targeted refreshes', function (): void {
    [ $board, $columns ] = makeBoard( [ 0 ] );
    $visible             = addCard( $columns[0] );
    $hidden              = addCard( $columns[0] );

    addFilter( 'ap.ecommerce.kanban.cardQuery', function ( $query ) use ( $hidden ) {
        $query->where( $query->qualifyColumn( 'order_id' ), '!=', $hidden->order_id );

        return $query;
    } );

    $cards = $this->getJson( kanbanRoute( 'boards.cards.index', [ 'board' => $board->id ] ) . '?orders[]=' . $visible->order_id . '&orders[]=' . $hidden->order_id )->json( 'cards' );

    expect( array_keys( $cards ) )->toBe( [ $visible->order_id ] );
} );

it( 'answers a card the slide-out re-reads after a remote change', function (): void {
    [ $board, $columns ] = makeBoard( [ 0 ] );
    $card                = addCard( $columns[0], [ 'payment_status' => 'pending' ] );
    $url                 = kanbanRoute( 'boards.cards.show', [ 'board' => $board->id, 'order' => $card->order_id ] );

    $this->getJson( $url )->assertJsonPath( 'detail.payment.label', 'Pending' );

    $card->order->update( [ 'payment_status' => 'paid' ] );

    $this->getJson( $url )->assertJsonPath( 'detail.payment.label', 'Paid' );
} );
