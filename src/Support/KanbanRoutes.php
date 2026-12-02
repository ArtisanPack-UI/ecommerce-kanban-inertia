<?php

/**
 * Board route names.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Support;

use Illuminate\Support\Facades\Route;

/**
 * Builds the board's route names from `board.route_name_prefix`.
 *
 * The prefix defaults to `artisanpack.ecommerce.kanban.`, the names
 * ecommerce-kanban-livewire uses. Package code names its routes through
 * this class so an app running both boards side by side can give this one
 * another prefix.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
final class KanbanRoutes
{
    /**
     * The default route-name prefix, shared with ecommerce-kanban-livewire.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const DEFAULT_PREFIX = 'artisanpack.ecommerce.kanban.';

    /**
     * The pattern of an id in a route: up to 18 digits, so every match fits
     * a PHP integer and a longer one is a 404 rather than an error.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const ID_PATTERN = '[0-9]{1,18}';

    /**
     * The configured route-name prefix, always ending in a dot.
     *
     * @since 1.0.0
     *
     * @return string The prefix, for example `artisanpack.ecommerce.kanban.`.
     */
    public static function prefix(): string
    {
        $prefix = config( 'artisanpack.ecommerce-kanban-inertia.board.route_name_prefix', self::DEFAULT_PREFIX );
        $prefix = is_string( $prefix ) ? trim( $prefix ) : '';

        if ( '' === $prefix ) {
            return self::DEFAULT_PREFIX;
        }

        return rtrim( $prefix, '.' ) . '.';
    }

    /**
     * The full name of a board route.
     *
     * @since 1.0.0
     *
     * @param  string  $name  The name after the prefix, for example `boards.index`.
     *
     * @return string The full route name.
     */
    public static function name( string $name ): string
    {
        return self::prefix() . $name;
    }

    /**
     * Whether a board route is registered.
     *
     * @since 1.0.0
     *
     * @param  string  $name  The name after the prefix.
     *
     * @return bool
     */
    public static function has( string $name ): bool
    {
        return Route::has( self::name( $name ) );
    }

    /**
     * The URL of a board route.
     *
     * @since 1.0.0
     *
     * @param  string                $name        The name after the prefix.
     * @param  array<string, mixed>  $parameters  The route parameters.
     * @param  bool                  $absolute    Whether to return an absolute URL.
     *
     * @return string The URL.
     */
    public static function url( string $name, array $parameters = [], bool $absolute = true ): string
    {
        return route( self::name( $name ), $parameters, $absolute );
    }

    /**
     * The URI prefix every board path sits under.
     *
     * @since 1.0.0
     *
     * @return string The prefix without surrounding slashes, for example `ecommerce-kanban`.
     */
    public static function pathPrefix(): string
    {
        return trim( (string) config( 'artisanpack.ecommerce-kanban-inertia.board.route_prefix', 'ecommerce-kanban' ), '/' );
    }
}
