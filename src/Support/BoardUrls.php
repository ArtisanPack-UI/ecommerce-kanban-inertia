<?php

/**
 * Board URLs.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Support;

use ArtisanPackUI\Ecommerce\Models\KanbanBoard;

/**
 * URLs of the board screens, named through {@see KanbanRoutes}.
 *
 * With `board.routes_enabled` off the package registers no routes, so a host
 * that serves the board pages itself supplies its own URLs through the
 * {@see Hooks::BOARD_URL} and {@see Hooks::PICKER_URL} filters.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
final class BoardUrls
{
    /**
     * The board picker route, after the name prefix.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const INDEX_ROUTE = 'boards.index';

    /**
     * The board route, after the name prefix (the ecommerce admin links to
     * `artisanpack.ecommerce.kanban.boards.show`).
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const SHOW_ROUTE = 'boards.show';

    /**
     * A board's URL, if it has one.
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard           $board  The board.
     * @param  array<string, mixed>  $query  Query-string parameters.
     *
     * @return string|null
     */
    public static function show( KanbanBoard $board, array $query = [] ): ?string
    {
        $url = KanbanRoutes::has( self::SHOW_ROUTE ) ? KanbanRoutes::url( self::SHOW_ROUTE, [ 'board' => $board->id, ...$query ] ) : null;

        /**
         * Filters a board's URL, for a host that serves the board pages itself.
         *
         * @since 1.0.0
         *
         * @hook ap.ecommerceKanbanInertia.boardUrl
         *
         * @param  string|null           $url    The URL, or null without the package's routes.
         * @param  KanbanBoard           $board  The board.
         * @param  array<string, mixed>  $query  Query-string parameters.
         *
         * @return string|null
         */
        $url = applyFilters( Hooks::BOARD_URL, $url, $board, $query );

        return is_string( $url ) && '' !== $url ? $url : null;
    }

    /**
     * The board picker's URL (always listing, never redirecting), if any.
     *
     * @since 1.0.0
     *
     * @return string|null
     */
    public static function picker(): ?string
    {
        $url = KanbanRoutes::has( self::INDEX_ROUTE ) ? KanbanRoutes::url( self::INDEX_ROUTE, [ 'pick' => 1 ] ) : null;

        /**
         * Filters the board picker's URL, for a host that serves the board
         * pages itself.
         *
         * @since 1.0.0
         *
         * @hook ap.ecommerceKanbanInertia.pickerUrl
         *
         * @param  string|null  $url  The URL, or null without the package's routes.
         *
         * @return string|null
         */
        $url = applyFilters( Hooks::PICKER_URL, $url );

        return is_string( $url ) && '' !== $url ? $url : null;
    }
}
