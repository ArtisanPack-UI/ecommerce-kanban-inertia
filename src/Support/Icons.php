<?php

/**
 * Icon names.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Support;

/**
 * Normalizes the icon names hooks and the engine hand the board (column
 * icons, card actions, widget icons) to the design system's names.
 *
 * A bare Heroicon name (`truck`) becomes its outline name (`o-truck`), as
 * ecommerce-kanban-livewire's `Icons` does. A name that already carries a
 * style prefix (`o-`, `s-`, `m-`, `c-`) or a set (`fa.truck`) is kept. The
 * Livewire board also drops names its Blade icon sets can't draw; here the
 * React or Vue icon component decides, and draws nothing for an unknown
 * name.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
final class Icons
{
    /**
     * The design system's name for an icon, or null for none.
     *
     * @since 1.0.0
     *
     * @param  string|null  $name  The icon name.
     *
     * @return string|null
     */
    public static function name( ?string $name ): ?string
    {
        $name = trim( (string) $name );

        if ( '' === $name || 1 !== preg_match( '/^[a-z0-9][a-z0-9.\-]*$/Di', $name ) ) {
            return null;
        }

        return str_contains( $name, '.' ) || 1 === preg_match( '/^[osmc]-/', $name ) ? $name : 'o-' . $name;
    }
}
