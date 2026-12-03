<?php

/**
 * Extension hooks.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Support;

/**
 * Every `ap.ecommerceKanbanInertia.*` server hook the board offers. They keep
 * ecommerce-kanban-livewire's hook names and arguments with this package's
 * prefix, so a satellite that extends the Livewire board extends this one
 * the same way. Register them with `addFilter()` / `addAction()` from a
 * service provider's `boot()`.
 *
 * Hooks only run for what the viewer may already see: the board has been
 * authorized before any of them run.
 *
 * Filters:
 *
 * - {@see self::SHARED_PROPS} — `( array $props, Request $request ): array`,
 *   the `ecommerceKanban` prop every page receives ({@see SharedProps}).
 *
 * - {@see self::BOARD_URL} — `( ?string $url, KanbanBoard $board, array $query ): ?string`
 *   and {@see self::PICKER_URL} — `( ?string $url ): ?string`, where board
 *   and picker links point when the host serves the board pages itself
 *   ({@see BoardUrls}).
 *
 *   ```php
 *   addFilter( 'ap.ecommerceKanbanInertia.boardUrl', fn ( ?string $url, KanbanBoard $board ): string => route( 'shop.kanban', $board ) );
 *   ```
 *
 * - {@see self::VITE_ENTRIES} — `( array $entries ): array`, the Vite
 *   entries the root view loads ({@see Layout::viteEntries()}).
 *
 *   ```php
 *   addFilter( 'ap.ecommerceKanbanInertia.layout.viteEntries', fn ( array $entries ): array => [ 'resources/css/app.css', ...$entries ] );
 *   ```
 *
 * - {@see self::WIDGET_VIEW} — `( ?string $view, string $key, array $payload ): ?string`,
 *   the client `widgetViews` registry key a card widget is drawn with
 *   ({@see WidgetViews}).
 *
 * - {@see self::CARD_ACTIONS} — `( array $actions, Order $order, KanbanColumn $column, KanbanBoard $board ): array`,
 *   a card's actions menu ({@see CardActions}).
 *
 *   ```php
 *   addFilter( 'ap.ecommerceKanbanInertia.cardActions', function ( array $actions ): array {
 *       $actions[] = [ 'key' => 'reprint', 'label' => __( 'Reprint' ), 'icon' => 'o-printer', 'ability' => 'order.update', 'event' => 'print-provider.reprint' ];
 *
 *       return $actions;
 *   } );
 *   ```
 *
 * - {@see self::FILTERS} — `( array $controls, KanbanBoard $board ): array`,
 *   extra filter bar controls, paired with the engine's
 *   `ap.ecommerce.kanban.cardQuery` ({@see FilterControls}).
 *
 * - {@see self::BOARD_TOOLBAR} — `( array $actions, KanbanBoard $board, ?Authenticatable $user ): array`,
 *   extra buttons in the board header ({@see BoardToolbar}).
 *
 * - {@see self::CARD_CLASSES} — `( array $classes, Order $order, KanbanColumn $column, KanbanBoard $board ): array`,
 *   extra CSS classes on a card ({@see CardPresenter}).
 *
 * Actions:
 *
 * - {@see self::BOARD_RENDERED} — `( KanbanBoard $board, array $columns, ?Authenticatable $user )`,
 *   after a board page's props are built; `$columns` is what it shows.
 *
 * - {@see self::CARD_MOVE_FAILED} — `( string $code, ?Order $order, ?KanbanColumn $column, KanbanBoard $board, ?Authenticatable $user )`,
 *   when the board refuses or the engine rejects a move; `$code` is a
 *   `KanbanOperationException` code (`wip-limit-reached`, …).
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
final class Hooks
{
    /**
     * The shared props filter.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const SHARED_PROPS = SharedProps::FILTER;

    /**
     * The board URL filter.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const BOARD_URL = 'ap.ecommerceKanbanInertia.boardUrl';

    /**
     * The board picker URL filter.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const PICKER_URL = 'ap.ecommerceKanbanInertia.pickerUrl';

    /**
     * The root view's Vite entries filter.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const VITE_ENTRIES = 'ap.ecommerceKanbanInertia.layout.viteEntries';

    /**
     * The card widget view filter.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const WIDGET_VIEW = WidgetViews::FILTER;

    /**
     * The card actions filter.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const CARD_ACTIONS = CardActions::FILTER;

    /**
     * The filter bar controls filter.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const FILTERS = FilterControls::FILTER;

    /**
     * The board header actions filter.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const BOARD_TOOLBAR = BoardToolbar::FILTER;

    /**
     * The card CSS classes filter.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const CARD_CLASSES = CardPresenter::CLASSES_FILTER;

    /**
     * The action run after a board page's props are built.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const BOARD_RENDERED = 'ap.ecommerceKanbanInertia.boardRendered';

    /**
     * The action run when a card move is refused.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const CARD_MOVE_FAILED = 'ap.ecommerceKanbanInertia.cardMoveFailed';
}
