<?php

/**
 * Card presenter.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Support;

use ArtisanPackUI\Ecommerce\Kanban\KanbanCardRenderer;
use ArtisanPackUI\Ecommerce\Kanban\Widgets\CustomerWidget;
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use ArtisanPackUI\Ecommerce\Models\Order;
use ArtisanPackUI\Ecommerce\Models\OrderBoardAssignment;
use ArtisanPackUI\Ecommerce\Support\LocalizedDate;
use Throwable;

/**
 * Builds a card's props (`KanbanCard` in `@artisanpack-ui/ecommerce-kanban-core`)
 * as ecommerce-kanban-livewire's `CardPresenter` does: the order number,
 * customer and placed date, the engine's widgets for the column, an
 * accessible name, and extra classes from {@see self::CLASSES_FILTER}.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
final class CardPresenter
{
    /**
     * The card classes filter.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const CLASSES_FILTER = 'ap.ecommerceKanbanInertia.cardClasses';

    /**
     * Creates the presenter.
     *
     * @since 1.0.0
     *
     * @param  KanbanCardRenderer  $renderer  The engine's widget renderer.
     */
    public function __construct( private readonly KanbanCardRenderer $renderer )
    {
    }

    /**
     * A card's props, without its actions.
     *
     * A widget renderer that throws is reported and the card shows no
     * widgets, so one broken widget doesn't break the board.
     *
     * @since 1.0.0
     *
     * @param  OrderBoardAssignment  $card    The card (its `order` loaded).
     * @param  KanbanColumn          $column  The column it is in.
     *
     * @return array{orderId: int, columnId: int, idPrefix: string, number: string, customer: string, placedAt: string, placedAtIso: string|null, widgets: array<int, array<string, mixed>>, label: string, classes: array<int, string>}
     */
    public function present( OrderBoardAssignment $card, KanbanColumn $column ): array
    {
        $order = $card->order;

        try {
            $widgets = $this->renderer->render( $order, $column );
        } catch ( Throwable $exception ) {
            report( $exception );
            $widgets = [];
        }

        $customer = self::customerName( $order );

        // The card names the customer itself, so the engine's customer
        // widget would only repeat it.
        $widgets = array_values( array_filter(
            $widgets,
            static fn ( array $widget ): bool => ! ( CustomerWidget::KEY === ( $widget['key'] ?? null ) && ( $widget['value'] ?? null ) === $customer ),
        ) );

        $number   = (string) $order->order_number;
        $idPrefix = 'ec-kb-card-' . (int) $order->id;

        return [
            'orderId'     => (int) $order->id,
            'columnId'    => (int) $column->id,
            'idPrefix'    => $idPrefix,
            'number'      => $number,
            'customer'    => $customer,
            'placedAt'    => LocalizedDate::format( $order->placed_at ),
            'placedAtIso' => $order->placed_at?->toIso8601String(),
            'widgets'     => array_map( static fn ( array $widget ): array => WidgetViews::present( $widget, $idPrefix ), $widgets ),
            'label'       => self::label( $number, $customer, $widgets ),
            'classes'     => self::classes( $order, $column ),
        ];
    }

    /**
     * The customer's name from the billing (else shipping) address, falling
     * back to the order email.
     *
     * @since 1.0.0
     *
     * @param  Order  $order  The order.
     *
     * @return string
     */
    public static function customerName( Order $order ): string
    {
        $address = (array) ( $order->billing_address ?? [] ) ?: (array) ( $order->shipping_address ?? [] );
        $name    = trim( ( (string) ( $address['first_name'] ?? '' ) ) . ' ' . ( (string) ( $address['last_name'] ?? '' ) ) );

        return '' !== $name ? $name : (string) $order->email;
    }

    /**
     * Extra classes from the cards classes filter: strings only, split on
     * whitespace, without duplicates.
     *
     * @since 1.0.0
     *
     * @param  Order         $order   The order.
     * @param  KanbanColumn  $column  The column.
     *
     * @return array<int, string>
     */
    private static function classes( Order $order, KanbanColumn $column ): array
    {
        /**
         * Filters the extra CSS classes on a card.
         *
         * @since 1.0.0
         *
         * @hook ap.ecommerceKanbanInertia.cardClasses
         *
         * @param  array<int, string>  $classes  The classes.
         * @param  Order               $order    The order.
         * @param  KanbanColumn        $column   The column.
         * @param  KanbanBoard  $board  The board.
         *
         * @return array<int, string>
         */
        $classes = applyFilters( self::CLASSES_FILTER, [], $order, $column, $column->board );
        $result  = [];

        foreach ( is_array( $classes ) ? $classes : [] as $class ) {
            if ( is_string( $class ) ) {
                array_push( $result, ...preg_split( '/\s+/', trim( $class ), -1, PREG_SPLIT_NO_EMPTY ) );
            }
        }

        return array_values( array_unique( $result ) );
    }

    /**
     * The card's accessible name: the order, the customer, and each
     * widget's value.
     *
     * @since 1.0.0
     *
     * @param  string                            $number    The order number.
     * @param  string                            $customer  The customer's name.
     * @param  array<int, array<string, mixed>>  $widgets   The widgets.
     *
     * @return string
     */
    private static function label( string $number, string $customer, array $widgets ): string
    {
        $parts = [ __( 'Order :number', [ 'number' => $number ] ), $customer ];

        foreach ( $widgets as $widget ) {
            $value = trim( (string) ( $widget['value'] ?? '' ) );

            if ( '' !== $value ) {
                $parts[] = $value;
            }
        }

        return implode( ', ', array_filter( $parts, static fn ( string $part ): bool => '' !== $part ) );
    }
}
