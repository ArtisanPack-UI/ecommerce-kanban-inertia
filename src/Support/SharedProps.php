<?php

/**
 * Props shared with every board page.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Support;

use Illuminate\Http\Request;

/**
 * Builds the `ecommerceKanban` shared prop (typed as `EcommerceKanbanSharedProps`
 * in `@artisanpack-ui/ecommerce-kanban-core`).
 *
 * Feature areas add their keys here (the layout, real-time settings);
 * satellites and hosts add theirs with the
 * `ap.ecommerceKanbanInertia.sharedProps` filter.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
final class SharedProps
{
    /**
     * The shared prop's key.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const KEY = 'ecommerceKanban';

    /**
     * The filter that can change the shared props.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const FILTER = 'ap.ecommerceKanbanInertia.sharedProps';

    /**
     * The shared props for a request.
     *
     * @since 1.0.0
     *
     * @param  Request  $request  The request.
     *
     * @return array<string, mixed>
     */
    public static function resolve( Request $request ): array
    {
        $locale = app()->getLocale();

        $props = [
            'locale'    => $locale,
            'direction' => Translations::direction( $locale ),
            'routes'    => [
                'namePrefix' => KanbanRoutes::prefix(),
                'base'       => KanbanRoutes::has( 'boards.index' ) ? KanbanRoutes::url( 'boards.index' ) : url( KanbanRoutes::pathPrefix() ),
            ],
            'layout'    => Layout::props(),
            'toasts'    => Toasts::pull(),
        ];

        /**
         * Filters the props shared with every board page under `ecommerceKanban`.
         *
         * @since 1.0.0
         *
         * @hook ap.ecommerceKanbanInertia.sharedProps
         *
         * @param  array<string, mixed>  $props    The shared props.
         * @param  Request               $request  The request.
         *
         * @return array<string, mixed>
         */
        $filtered = applyFilters( self::FILTER, $props, $request );

        return is_array( $filtered ) ? $filtered : $props;
    }
}
