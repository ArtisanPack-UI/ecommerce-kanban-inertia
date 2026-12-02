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
}
