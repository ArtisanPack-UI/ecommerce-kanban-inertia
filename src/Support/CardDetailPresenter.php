<?php

/**
 * Card detail presenter.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Support;

use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use ArtisanPackUI\Ecommerce\Models\Order;
use ArtisanPackUI\Ecommerce\Models\OrderBoardAssignment;
use ArtisanPackUI\Ecommerce\Models\OrderItem;
use ArtisanPackUI\Ecommerce\Models\OrderSubstatus;
use ArtisanPackUI\Ecommerce\Models\OrderTimelineEntry;
use ArtisanPackUI\Ecommerce\Support\LocalizedDate;
use ArtisanPackUI\Ecommerce\Support\MoneyFormatter;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Str;

/**
 * The card slide-out's order view (spec §7.6), as ecommerce-kanban-livewire's
 * `CardDetailPresenter` builds it: a mini order view from the engine's
 * order, its lines, its board assignments, and its timeline. Contact
 * details show to anyone with `order.view`, as on the admin's order screen.
 *
 * The keys are camelCase (`KanbanCardDetail` in
 * `@artisanpack-ui/ecommerce-kanban-core`), and what the Livewire view works
 * out while rendering comes ready to draw: the customer's `mailto:` link
 * (only for a valid address, encoded so it can't add mail headers) and each
 * payment and fulfillment badge's color, icon and tone text.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
final class CardDetailPresenter
{
    /**
     * Timeline entries shown.
     *
     * @since 1.0.0
     *
     * @var int
     */
    public const TIMELINE_ENTRIES = 5;

    /**
     * The Timeline marker (icon and color role) for each known event type.
     *
     * @since 1.0.0
     *
     * @var array<string, array{icon: string, color: string}>
     */
    public const MARKERS = [
        'order.placed'               => [ 'icon' => 'o-shopping-bag', 'color' => 'primary' ],
        'order.status_changed'       => [ 'icon' => 'o-arrows-right-left', 'color' => 'info' ],
        'order.substatus_changed'    => [ 'icon' => 'o-arrows-right-left', 'color' => 'info' ],
        'kanban.assignment_added'    => [ 'icon' => 'o-arrows-right-left', 'color' => 'info' ],
        'kanban.assignment_removed'  => [ 'icon' => 'o-arrows-right-left', 'color' => 'info' ],
        'kanban.automation_fired'    => [ 'icon' => 'o-bolt', 'color' => 'success' ],
        'kanban.automation_failed'   => [ 'icon' => 'o-bolt', 'color' => 'error' ],
        'payment.captured'           => [ 'icon' => 'o-check-circle', 'color' => 'success' ],
        'order.cancelled'            => [ 'icon' => 'o-x-circle', 'color' => 'error' ],
        'order.refunded'             => [ 'icon' => 'o-arrow-uturn-left', 'color' => 'warning' ],
        'note.added'                 => [ 'icon' => 'o-chat-bubble-left', 'color' => 'neutral' ],
        'order.edited'               => [ 'icon' => 'o-pencil', 'color' => 'neutral' ],
        'kanban.order_field_updated' => [ 'icon' => 'o-pencil', 'color' => 'neutral' ],
    ];

    /**
     * `$order`'s detail as seen from `$board`. "Other boards" lists only
     * the boards `$user` may view, and the timeline names only those.
     *
     * @since 1.0.0
     *
     * @param  Order                 $order  The order (with `items` loaded).
     * @param  KanbanBoard           $board  The board the slide-out is on.
     * @param  Authenticatable|null  $user   The viewer.
     *
     * @return array<string, mixed>
     */
    public static function present( Order $order, KanbanBoard $board, ?Authenticatable $user = null ): array
    {
        $currency    = (string) $order->currency;
        $money       = static fn ( mixed $amount ): string => MoneyFormatter::format( (int) $amount, $currency );
        $assignments = OrderBoardAssignment::query()->active()->where( 'order_id', $order->id )->with( [ 'board', 'substatus' ] )->get();
        $columns     = KanbanColumn::query()->whereIn( 'board_id', $assignments->pluck( 'board_id' ) )->with( 'substatus' )->get();
        $columnOf    = static fn ( OrderBoardAssignment $card ): ?KanbanColumn => $columns
            ->first( static fn ( KanbanColumn $column ): bool => (int) $column->board_id === (int) $card->board_id && (int) $column->substatus_id === (int) $card->substatus_id );
        $label       = static fn ( OrderBoardAssignment $card ): string => $columnOf( $card )?->displayLabel() ?? (string) $card->substatus?->label;
        $here        = $assignments->firstWhere( 'board_id', $board->id );
        $email       = (string) $order->email;

        return [
            'orderId'     => (int) $order->id,
            'number'      => (string) $order->order_number,
            'status'      => Statuses::label( 'system', $order->system_status ),
            'column'      => null === $here ? null : $label( $here ),
            'columnId'    => null === $here ? null : ( null === $columnOf( $here ) ? null : (int) $columnOf( $here )->id ),
            'customer'    => CardPresenter::customerName( $order ),
            'email'       => $email,
            'emailHref'   => false !== filter_var( $email, FILTER_VALIDATE_EMAIL ) ? 'mailto:' . rawurlencode( $email ) : null,
            'phone'       => filled( $order->phone ) ? (string) $order->phone : null,
            'placedAt'    => LocalizedDate::format( $order->placed_at ),
            'placedAtIso' => $order->placed_at?->toIso8601String(),
            'shipping'    => self::address( (array) ( $order->shipping_address ?? [] ) ),
            'lines'       => $order->items->map( static fn ( OrderItem $item ): array => [
                'name'     => (string) ( $item->product_snapshot['name'] ?? $item->product?->name ?? __( 'Deleted product' ) ),
                'variant'  => is_string( $item->product_snapshot['variant_name'] ?? null ) ? $item->product_snapshot['variant_name'] : null,
                'sku'      => is_string( $item->product_snapshot['sku'] ?? null ) ? $item->product_snapshot['sku'] : null,
                'quantity' => (int) $item->quantity,
                'total'    => $money( $item->total_amount ),
            ] )->values()->all(),
            'totals'      => array_values( array_filter( [
                [ 'label' => __( 'Subtotal' ), 'value' => $money( $order->subtotal_amount ), 'strong' => false ],
                (int) $order->discount_amount > 0 ? [ 'label' => __( 'Discount' ), 'value' => '−' . $money( $order->discount_amount ), 'strong' => false ] : null,
                [ 'label' => __( 'Shipping' ), 'value' => $money( $order->shipping_amount ), 'strong' => false ],
                [ 'label' => __( 'Tax' ), 'value' => $money( $order->tax_amount ), 'strong' => false ],
                [ 'label' => __( 'Total' ), 'value' => $money( $order->total_amount ), 'strong' => true ],
                (int) $order->total_refunded_amount > 0 ? [ 'label' => __( 'Refunded' ), 'value' => $money( $order->total_refunded_amount ), 'strong' => false ] : null,
            ] ) ),
            'payment'     => self::state( 'payment', $order->payment_status ),
            'fulfillment' => self::state( 'fulfillment', $order->fulfillment_status ),
            'boards'      => $assignments
                ->reject( static fn ( OrderBoardAssignment $card ): bool => (int) $card->board_id === (int) $board->id || null === $card->board )
                ->filter( static fn ( OrderBoardAssignment $card ): bool => Authorization::allows( $user, 'kanbanBoard.view', $card->board ) )
                ->map( static fn ( OrderBoardAssignment $card ): array => [ 'board' => (string) $card->board->name, 'column' => $label( $card ) ] )
                ->values()
                ->all(),
            'timeline'    => self::timeline( $order, $user ),
            'adminUrl'    => AdminLinks::orderUrl( (int) $order->id ),
        ];
    }

    /**
     * The order's latest timeline entries. A board `$user` may not view
     * (or one since deleted) is never named: "Added to another board"
     * rather than its key, and a move on it shows the sub-status label
     * rather than that board's column label. A board `$user` may view is
     * named by its name.
     *
     * @since 1.0.0
     *
     * @param  Order                 $order  The order.
     * @param  Authenticatable|null  $user   The viewer.
     *
     * @return array<int, array{id: int, text: string, date: string, dateIso: string|null, icon: string|null, color: string}>
     */
    public static function timeline( Order $order, ?Authenticatable $user = null ): array
    {
        $entries  = OrderTimelineEntry::query()->where( 'order_id', $order->id )->latest( 'id' )->limit( self::TIMELINE_ENTRIES )->get();
        $ids      = $entries->map( static fn ( OrderTimelineEntry $entry ): mixed => $entry->payload['to_id'] ?? null )->filter( static fn ( mixed $id ): bool => is_numeric( $id ) )->all();
        $boardIds = $entries->map( static fn ( OrderTimelineEntry $entry ): mixed => $entry->payload['board_id'] ?? null )->filter( static fn ( mixed $id ): bool => is_numeric( $id ) )->map( 'intval' )->unique()->values()->all();
        $labels   = OrderSubstatus::query()->whereKey( $ids )->pluck( 'label', 'id' );
        $columns  = [] === $ids ? collect() : KanbanColumn::query()->whereIn( 'substatus_id', $ids )->with( 'substatus' )->get()
            ->keyBy( static fn ( KanbanColumn $column ): string => $column->board_id . ':' . $column->substatus_id );
        $boards   = [] === $boardIds ? collect() : KanbanBoard::query()->whereKey( $boardIds )->get()
            ->filter( static fn ( KanbanBoard $board ): bool => Authorization::allows( $user, 'kanbanBoard.view', $board ) )
            ->keyBy( static fn ( KanbanBoard $board ): int => (int) $board->id );

        return $entries->map( static function ( OrderTimelineEntry $entry ) use ( $labels, $columns, $boards ): array {
            $payload = (array) $entry->payload;
            $to      = $payload['to_id'] ?? null;
            $boardId = is_numeric( $payload['board_id'] ?? null ) ? (int) $payload['board_id'] : null;
            $board   = null === $boardId ? null : $boards->get( $boardId );
            $column  = null !== $boardId && null === $board ? null : $columns->get( ( $payload['board_id'] ?? '' ) . ':' . $to );

            return [
                'id'      => (int) $entry->id,
                'text'    => self::describe( (string) $entry->event_type, [ ...$payload, 'to_label' => $column?->displayLabel() ?? $labels[ $to ] ?? null, 'board_name' => $board?->name ] ),
                'date'    => LocalizedDate::format( $entry->created_at ),
                'dateIso' => $entry->created_at?->toIso8601String(),
                ...self::marker( (string) $entry->event_type ),
            ];
        } )->values()->all();
    }

    /**
     * The Timeline marker for an event: its icon and color role.
     *
     * @since 1.0.0
     *
     * @param  string  $type  Timeline event type.
     *
     * @return array{icon: string|null, color: string}
     */
    public static function marker( string $type ): array
    {
        return self::MARKERS[ $type ] ?? [ 'icon' => null, 'color' => 'neutral' ];
    }

    /**
     * An address as display lines.
     *
     * @since 1.0.0
     *
     * @param  array<string, mixed>  $address  Stored address.
     *
     * @return array<int, string>
     */
    public static function address( array $address ): array
    {
        $part  = static fn ( string $key ): string => is_scalar( $address[ $key ] ?? null ) ? trim( (string) $address[ $key ] ) : '';
        $lines = [
            trim( $part( 'first_name' ) . ' ' . $part( 'last_name' ) ),
            $part( 'company' ),
            $part( 'address1' ),
            $part( 'address2' ),
            trim( implode( ' ', array_filter( [ $part( 'city' ) . ( '' !== $part( 'region_code' ) || '' !== $part( 'region' ) ? ',' : '' ), '' !== $part( 'region_code' ) ? $part( 'region_code' ) : $part( 'region' ), $part( 'postal_code' ) ] ) ) ),
            strtoupper( $part( 'country_code' ) ),
        ];

        return array_values( array_filter( $lines, static fn ( string $line ): bool => '' !== $line && ',' !== $line ) );
    }

    /**
     * A timeline entry in words. Board entries name the board by
     * `board_name`, which {@see self::timeline()} sets only for a board the
     * viewer may view; without it they read "another board".
     *
     * @since 1.0.0
     *
     * @param  string                $type     Event type.
     * @param  array<string, mixed>  $payload  Event payload.
     *
     * @return string
     */
    public static function describe( string $type, array $payload ): string
    {
        $value = static fn ( string $key ): string => is_scalar( $payload[ $key ] ?? null ) ? (string) $payload[ $key ] : '';

        return match ( $type ) {
            'order.placed'               => __( 'Order placed' ),
            'order.status_changed'       => __( 'Status changed from :from to :to', [ 'from' => Statuses::label( 'system', $value( 'from' ) ), 'to' => Statuses::label( 'system', $value( 'to' ) ) ] ),
            'order.substatus_changed'    => __( 'Moved to :column', [ 'column' => '' !== $value( 'to_label' ) ? $value( 'to_label' ) : __( 'another column' ) ] ),
            'order.cancelled'            => __( 'Order cancelled' ),
            'order.refunded'             => __( 'Order refunded' ),
            'order.edited'               => __( 'Order edited' ),
            'note.added'                 => __( 'Note added' ),
            'payment.captured'           => __( 'Payment captured' ),
            'kanban.assignment_added'    => '' === $value( 'board_name' ) ? __( 'Added to another board' ) : __( 'Added to board :board', [ 'board' => $value( 'board_name' ) ] ),
            'kanban.assignment_removed'  => '' === $value( 'board_name' ) ? __( 'Removed from another board' ) : __( 'Removed from board :board', [ 'board' => $value( 'board_name' ) ] ),
            'kanban.automation_fired'    => __( 'Automation ran: :trigger', [ 'trigger' => Automations::triggerLabel( $value( 'trigger_key' ) ) ] ),
            'kanban.automation_failed'   => __( 'Automation failed: :trigger', [ 'trigger' => Automations::triggerLabel( $value( 'trigger_key' ) ) ] ),
            'kanban.order_field_updated' => __( 'Order field :field updated', [ 'field' => $value( 'field' ) ] ),
            default                      => Str::headline( str_replace( '.', ' ', $type ) ),
        };
    }

    /**
     * What a payment or fulfillment badge needs: the state's label, its
     * widget tone, and that tone's color, icon and screen-reader text.
     *
     * @since 1.0.0
     *
     * @param  string       $type   `payment` or `fulfillment`.
     * @param  string|null  $value  The stored state.
     *
     * @return array{label: string, tone: string, color: string, icon: string|null, toneText: string|null}
     */
    private static function state( string $type, ?string $value ): array
    {
        $tone  = Statuses::tone( $type, $value );
        $style = WidgetViews::tone( $tone );

        return [
            'label'    => Statuses::label( $type, $value ),
            'tone'     => $tone,
            'color'    => (string) $style['color'],
            'icon'     => $style['icon'] ?? null,
            'toneText' => $style['text'] ?? null,
        ];
    }
}
