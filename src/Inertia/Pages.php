<?php

/**
 * Board page names.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Inertia;

/**
 * The stack-neutral names of the board's Inertia pages.
 *
 * Every page name is `EcommerceKanban/` followed by the screen's path, which
 * mirrors the ecommerce-kanban-livewire page view it ports
 * (`pages/boards/index.blade.php` becomes `EcommerceKanban/Boards/Index`). The
 * names carry no file extension or stack, so the same controller serves
 * `@artisanpack-ui/ecommerce-kanban-react` and
 * `@artisanpack-ui/ecommerce-kanban-vue`: each exports a resolver that maps
 * these names to its own page components.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
final class Pages
{
    /**
     * The prefix every board page name starts with.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const PREFIX = 'EcommerceKanban/';

    /**
     * The board picker (`boards.index`).
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const BOARDS_INDEX = self::PREFIX . 'Boards/Index';

    /**
     * A board (`boards.show`).
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const BOARDS_SHOW = self::PREFIX . 'Boards/Show';

    /**
     * Whether a page name belongs to the board.
     *
     * @since 1.0.0
     *
     * @param  string  $name  The page name.
     *
     * @return bool
     */
    public static function isKanbanPage( string $name ): bool
    {
        return str_starts_with( $name, self::PREFIX ) && strlen( $name ) > strlen( self::PREFIX );
    }
}
