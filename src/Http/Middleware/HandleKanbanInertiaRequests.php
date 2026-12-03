<?php

/**
 * Inertia request handling for the board routes.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Http\Middleware;

use ArtisanPackUI\EcommerceKanbanInertia\Support\KanbanRoutes;
use ArtisanPackUI\EcommerceKanbanInertia\Support\SharedProps;
use Closure;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Inertia\Ssr\ExcludesSsrPaths;
use Inertia\Ssr\Gateway;
use Symfony\Component\HttpFoundation\Response;
use WeakMap;

/**
 * Renders board pages into the board's root view and shares the props every
 * board page reads, under the `ecommerceKanban` key.
 *
 * Registered as `ecommerce-kanban-inertia.inertia` and added last to the board route
 * group, so it runs after any Inertia middleware the host has in its `web`
 * group: the board's root view wins, and the host's own shared props are
 * kept.
 *
 * Board pages render in the browser only: the middleware turns Inertia's
 * server-side rendering off for board requests, so a host that renders its
 * own pages on the server never sends a board page to its SSR server.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
class HandleKanbanInertiaRequests extends Middleware
{
    /**
     * The middleware alias.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const ALIAS = 'ecommerce-kanban-inertia.inertia';

    /**
     * The board path patterns already excluded from each SSR gateway.
     *
     * @since 1.0.0
     *
     * @var WeakMap<object, array<string, true>>|null
     */
    private static ?WeakMap $excludedPaths = null;

    /**
     * Turns server-side rendering off for the board request, then handles it.
     *
     * `inertia.ssr.enabled` is switched off only while the request runs and
     * put back afterwards, so a long-lived worker (Octane, queue) keeps the
     * host's setting for its own pages. On Inertia 3 the board's paths are
     * also excluded from the SSR gateway, which applies even when the host
     * decides SSR with `Inertia::disableSsr()` instead of the config.
     *
     * @since 1.0.0
     *
     * @param  Request  $request  The request.
     * @param  Closure  $next     The next middleware.
     *
     * @return Response
     */
    public function handle( Request $request, Closure $next ): Response
    {
        $previous = config( 'inertia.ssr.enabled', true );

        config( [ 'inertia.ssr.enabled' => false ] );
        self::excludeBoardPathsFromSsr();

        try {
            return parent::handle( $request, $next );
        } finally {
            config( [ 'inertia.ssr.enabled' => $previous ] );
        }
    }

    /**
     * The root view board pages render into (`inertia.root_view`).
     *
     * @since 1.0.0
     *
     * @param  Request  $request  The request.
     *
     * @return string The view name.
     */
    public function rootView( Request $request ): string
    {
        $view = config( 'artisanpack.ecommerce-kanban-inertia.inertia.root_view' );

        return is_string( $view ) && '' !== $view ? $view : 'ecommerce-kanban-inertia::app';
    }

    /**
     * The props shared with every board page.
     *
     * @since 1.0.0
     *
     * @param  Request  $request  The request.
     *
     * @return array<string, mixed>
     */
    public function share( Request $request ): array
    {
        return [
            ...parent::share( $request ),
            SharedProps::KEY => static fn (): array => SharedProps::resolve( $request ),
        ];
    }

    /**
     * Excludes the board's paths from an SSR gateway that supports it
     * (Inertia 3), once per gateway and route prefix.
     *
     * @since 1.0.0
     *
     * @return void
     */
    private static function excludeBoardPathsFromSsr(): void
    {
        if ( ! interface_exists( ExcludesSsrPaths::class ) || ! app()->bound( Gateway::class ) ) {
            return;
        }

        $gateway = app( Gateway::class );

        if ( ! $gateway instanceof ExcludesSsrPaths ) {
            return;
        }

        self::$excludedPaths ??= new WeakMap();

        $prefix = KanbanRoutes::pathPrefix();
        $done   = self::$excludedPaths[ $gateway ] ?? [];

        if ( isset( $done[ $prefix ] ) ) {
            return;
        }

        $gateway->except( '' === $prefix ? [ '*' ] : [ $prefix, $prefix . '/*' ] );

        $done[ $prefix ]                  = true;
        self::$excludedPaths[ $gateway ]  = $done;
    }
}
