<?php

/**
 * Automation feedback after a move.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Support;

use ArtisanPackUI\Ecommerce\Models\KanbanAutomation;
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\Order;
use ArtisanPackUI\Ecommerce\Models\OrderTimelineEntry;
use ArtisanPackUI\EcommerceKanbanInertia\Queries\VisibleCards;

/**
 * Tells the person who moved a card which automations ran or failed for it
 * (spec §7.10), in one toast per move however many ran, as
 * ecommerce-kanban-livewire's `ShowsAutomationFeedback` does.
 *
 * The engine runs automations in the move's request and writes a
 * `kanban.automation_fired` or `kanban.automation_failed` timeline entry
 * for each, so {@see self::sinceMove()} reads the entries the move wrote.
 * When the page is live over Echo it sends `live_feedback`, the move skips
 * that read ({@see self::start()} is null), and the page batches the
 * engine's `automation-fired` / `automation-failed` broadcasts for the
 * cards this browser moved and sends them to the board's
 * `automation-feedback` route ({@see self::fromBroadcast()}). Either way
 * only the actor sees the toast.
 *
 * Toasts are plain text: a failure toast names each failed trigger, with no
 * link, since the moved card is on the board already.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
final class AutomationFeedback
{
    /**
     * The most automation ids one broadcast batch is read for.
     *
     * @since 1.0.0
     *
     * @var int
     */
    public const MAX_IDS = 50;

    /**
     * How long (ms) a failure toast stays up.
     *
     * @since 1.0.0
     *
     * @var int
     */
    public const FAILURE_DURATION = 10000;

    /**
     * Where to start reading timeline entries for a move: the latest entry
     * id now, or null when the page gets feedback from broadcasts.
     *
     * @since 1.0.0
     *
     * @param  bool  $live  Whether the page is live over Echo.
     *
     * @return int|null
     */
    public static function start( bool $live ): ?int
    {
        return $live ? null : (int) OrderTimelineEntry::query()->max( 'id' );
    }

    /**
     * The toast for the automations a move ran, from the timeline entries
     * written after `$since` for this board; null when none ran (or the
     * page gets feedback from broadcasts).
     *
     * @since 1.0.0
     *
     * @param  Order        $order  The moved card's order.
     * @param  KanbanBoard  $board  The board.
     * @param  int|null     $since  {@see self::start()}.
     *
     * @return array{title: string, description: string|null, color: string, duration?: int}|null
     */
    public static function sinceMove( Order $order, KanbanBoard $board, ?int $since ): ?array
    {
        if ( null === $since ) {
            return null;
        }

        $fired  = [];
        $failed = [];

        $entries = OrderTimelineEntry::query()
            ->where( 'order_id', $order->id )
            ->where( 'id', '>', $since )
            ->whereIn( 'event_type', [ 'kanban.automation_fired', 'kanban.automation_failed' ] )
            ->orderBy( 'id' )
            ->get( [ 'id', 'event_type', 'payload' ] );

        foreach ( $entries as $entry ) {
            $payload = (array) $entry->payload;

            if ( (int) ( $payload['board_id'] ?? 0 ) !== (int) $board->id ) {
                continue;
            }

            $key = (string) ( $payload['trigger_key'] ?? '' );

            if ( 'kanban.automation_failed' === $entry->event_type ) {
                $failed[] = $key;
            } else {
                $fired[] = $key;
            }
        }

        return self::toast( $order, $fired, $failed );
    }

    /**
     * The toast for the automations the engine broadcast as fired or failed
     * for a card this browser moved. Ids of automations on other boards are
     * ignored, as are orders without a card on this board that the
     * `ap.ecommerce.kanban.cardQuery` filter leaves visible (stricter than
     * the Livewire board, which only asks that the order was ever on it, so
     * hidden orders' numbers can't be read through this route).
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard        $board    The board.
     * @param  int                $orderId  The moved card's order.
     * @param  array<int, mixed>  $fired    Ids of automations that ran.
     * @param  array<int, mixed>  $failed   Ids of automations that failed.
     *
     * @return array{title: string, description: string|null, color: string, duration?: int}|null
     */
    public static function fromBroadcast( KanbanBoard $board, int $orderId, array $fired, array $failed ): ?array
    {
        $ids    = static fn ( array $values ): array => array_slice( array_values( array_unique( array_map( 'intval', array_filter( $values, 'is_numeric' ) ) ) ), 0, self::MAX_IDS );
        $fired  = $ids( $fired );
        $failed = $ids( $failed );

        if ( [] === $fired && [] === $failed ) {
            return null;
        }

        $order = Order::query()->find( $orderId );

        // Only a card the viewer can see on the board: the toast names the
        // order, so a card the engine's card query hides (or one no longer
        // on the board) gets nothing.
        if ( null === $order || null === VisibleCards::assignment( $board, $orderId ) ) {
            return null;
        }

        $triggers = KanbanAutomation::query()
            ->where( 'board_id', $board->id )
            ->whereIn( 'id', [ ...$fired, ...$failed ] )
            ->pluck( 'trigger_key', 'id' );

        $keys = static fn ( array $list ): array => array_values( array_filter( array_map( static fn ( int $id ): ?string => isset( $triggers[ $id ] ) ? (string) $triggers[ $id ] : null, $list ) ) );

        return self::toast( $order, $keys( $fired ), $keys( $failed ) );
    }

    /**
     * One toast for a move's automations: an error naming each failed
     * trigger (and how many others ran), or a success naming those that
     * ran; null when nothing ran. Toasts render as text, so nothing here
     * is escaped.
     *
     * @since 1.0.0
     *
     * @param  Order               $order   The moved card's order.
     * @param  array<int, string>  $fired   Trigger keys that ran.
     * @param  array<int, string>  $failed  Trigger keys that failed.
     *
     * @return array{title: string, description: string|null, color: string, duration?: int}|null
     */
    private static function toast( Order $order, array $fired, array $failed ): ?array
    {
        $number = (string) $order->order_number;
        $labels = static fn ( array $keys ): string => implode( ', ', array_map( static fn ( string $key ): string => Automations::triggerLabel( $key ), $keys ) );

        if ( [] !== $failed ) {
            $description = __( 'Failed: :triggers.', [ 'triggers' => $labels( $failed ) ] );

            if ( [] !== $fired ) {
                $description .= ' ' . trans_choice( ':count other automation ran.|:count other automations ran.', count( $fired ), [ 'count' => count( $fired ) ] );
            }

            return [
                'title'       => trans_choice( ':count automation failed for order :number|:count automations failed for order :number', count( $failed ), [ 'count' => count( $failed ), 'number' => $number ] ),
                'description' => $description,
                'color'       => 'error',
                'duration'    => self::FAILURE_DURATION,
            ];
        }

        if ( [] === $fired ) {
            return null;
        }

        return [
            'title'       => trans_choice( ':count automation ran for order :number|:count automations ran for order :number', count( $fired ), [ 'count' => count( $fired ), 'number' => $number ] ),
            'description' => $labels( $fired ),
            'color'       => 'success',
        ];
    }
}
