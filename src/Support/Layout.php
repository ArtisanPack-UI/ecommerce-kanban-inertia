<?php

/**
 * Board layout.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Support;

use ArtisanPackUI\Ecommerce\Registries\SatelliteRegistry;
use Throwable;

/**
 * Picks the layout the board pages render in, and the Vite entries the root
 * view loads.
 *
 * The Inertia counterpart of ecommerce-kanban-livewire's `LayoutResolver`.
 * The layout is drawn by the React or Vue package, so the server only names
 * it in the `ecommerceKanban.layout` shared prop: the `layout` config value
 * when one is set, `admin` (the ecommerce admin's shell) when
 * ecommerce-admin-inertia is installed and active, and `standalone`
 * otherwise. The front end looks the name up in its `layouts` registry and
 * draws the standalone layout for a name with nothing registered.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
final class Layout
{
    /**
     * The package's own layout: a Navbar with the brand tile and the theme
     * toggle over the page.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const STANDALONE = 'standalone';

    /**
     * The ecommerce admin's shell.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const ADMIN = 'admin';

    /**
     * The Inertia admin satellite's package name.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const ADMIN_PACKAGE = 'artisanpack-ui/ecommerce-admin-inertia';

    /**
     * The layout name the board pages render in.
     *
     * @since 1.0.0
     *
     * @return string
     */
    public static function name(): string
    {
        $configured = config( 'artisanpack.ecommerce-kanban-inertia.layout' );

        if ( is_string( $configured ) && '' !== trim( $configured ) ) {
            return trim( $configured );
        }

        return self::adminInstalled() ? self::ADMIN : self::STANDALONE;
    }

    /**
     * The `ecommerceKanban.layout` shared prop: the layout name and the
     * board picker URL the brand links to (null leaves the brand unlinked).
     *
     * @since 1.0.0
     *
     * @return array{name: string, pickerUrl: string|null}
     */
    public static function props(): array
    {
        return [
            'name'      => self::name(),
            'pickerUrl' => BoardUrls::picker(),
        ];
    }

    /**
     * The Vite entries the root view loads: the `inertia.entry` that boots
     * the board, filterable with {@see Hooks::VITE_ENTRIES} (to add the
     * host's stylesheet, say). Return an empty array to load nothing.
     *
     * @since 1.0.0
     *
     * @return array<int, string>
     */
    public static function viteEntries(): array
    {
        $entry = config( 'artisanpack.ecommerce-kanban-inertia.inertia.entry' );
        $entry = is_string( $entry ) && '' !== $entry ? $entry : 'resources/js/ecommerce-kanban.tsx';

        /**
         * Filters the Vite entries the board's root view loads.
         *
         * @since 1.0.0
         *
         * @hook ap.ecommerceKanbanInertia.layout.viteEntries
         *
         * @param  array<int, string>  $entries  The entries; the board's `inertia.entry` by default.
         *
         * @return array<int, string>
         */
        $entries = applyFilters( Hooks::VITE_ENTRIES, [ $entry ] );
        if ( is_string( $entries ) && '' !== $entries ) {
            $entries = [ $entries ];
        }

        $entries = is_array( $entries ) ? $entries : [ $entry ];

        return array_values( array_filter( $entries, static fn ( mixed $entry ): bool => is_string( $entry ) && '' !== $entry ) );
    }

    /**
     * Whether the Inertia admin satellite is installed and active.
     *
     * @since 1.0.0
     *
     * @return bool
     */
    public static function adminInstalled(): bool
    {
        try {
            $satellites = app( SatelliteRegistry::class );

            return $satellites->has( self::ADMIN_PACKAGE ) && $satellites->isActive( self::ADMIN_PACKAGE );
        } catch ( Throwable ) {
            return false;
        }
    }
}
