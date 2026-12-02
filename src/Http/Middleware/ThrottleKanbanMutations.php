<?php

/**
 * Board mutation rate-limit middleware.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Http\Middleware;

use ArtisanPackUI\EcommerceKanbanInertia\Support\Toasts;
use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs the board's writes through the engine's `ecommerce.admin.mutate`
 * limiter (spec §5.2; 120 a minute per user by default).
 *
 * Registered on every board route as `ecommerce-kanban-inertia.throttle`. A
 * request that changes data (any method but GET, HEAD and OPTIONS) costs
 * one attempt; page loads and the JSON reads the board makes (loading a
 * column, paging, polls, customer and product searches) are not counted, as
 * the board's read-only updates are not in ecommerce-kanban-livewire. A
 * route can opt a write-method request out with the `ecommerceKanbanRead`
 * route default.
 *
 * Over the limit, an Inertia request is sent back to the page it came from
 * with an error toast, so the form keeps its input. Other requests get a
 * 429 with `Retry-After` and a JSON body: `{ message, retry_after }`.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
class ThrottleKanbanMutations
{
    /**
     * The middleware alias.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const ALIAS = 'ecommerce-kanban-inertia.throttle';

    /**
     * The engine's rate limiter name.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const LIMITER = 'ecommerce.admin.mutate';

    /**
     * The route default that marks a write-method route as a read.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const READ_DEFAULT = 'ecommerceKanbanRead';

    /**
     * Creates the middleware.
     *
     * @since 1.0.0
     *
     * @param  RateLimiter  $limiter  The rate limiter.
     */
    public function __construct( private readonly RateLimiter $limiter )
    {
    }

    /**
     * Counts a write against the limiter, refusing it when over the limit.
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
        if ( self::onlyReads( $request ) ) {
            return $next( $request );
        }

        $definition = $this->limiter->limiter( self::LIMITER );

        if ( null === $definition ) {
            return $next( $request );
        }

        $limits = self::limits( $definition( $request ) );

        foreach ( $limits as $limit ) {
            $key = self::LIMITER . ':' . $limit->key;

            if ( $this->limiter->tooManyAttempts( $key, $limit->maxAttempts ) ) {
                return self::tooManyRequests( $request, $this->limiter->availableIn( $key ) );
            }
        }

        foreach ( $limits as $limit ) {
            $this->limiter->hit( self::LIMITER . ':' . $limit->key, $limit->decaySeconds );
        }

        return $next( $request );
    }

    /**
     * Whether a request only reads, and so is not counted.
     *
     * @since 1.0.0
     *
     * @param  Request  $request  The request.
     *
     * @return bool
     */
    public static function onlyReads( Request $request ): bool
    {
        if ( $request->isMethodSafe() ) {
            return true;
        }

        $route = $request->route();

        return is_object( $route ) && true === ( $route->defaults[ self::READ_DEFAULT ] ?? null );
    }

    /**
     * The response for a request over the limit.
     *
     * @since 1.0.0
     *
     * @param  Request  $request     The request.
     * @param  int      $retryAfter  Seconds until the limit resets.
     *
     * @return Response
     */
    public static function tooManyRequests( Request $request, int $retryAfter ): Response
    {
        $retryAfter = max( 1, $retryAfter );
        $message    = self::message( $retryAfter );

        if ( $request->hasHeader( 'X-Inertia' ) ) {
            Toasts::error( $message );

            return new RedirectResponse( url()->previous(), 303, [ 'Retry-After' => (string) $retryAfter ] );
        }

        return new JsonResponse(
            [
                'message'     => $message,
                'retry_after' => $retryAfter,
            ],
            429,
            [ 'Retry-After' => (string) $retryAfter ],
        );
    }

    /**
     * The message shown when the limit is reached.
     *
     * @since 1.0.0
     *
     * @param  int  $retryAfter  Seconds until the limit resets.
     *
     * @return string
     */
    public static function message( int $retryAfter ): string
    {
        return trans_choice(
            'Too many changes in a short time. Try again in :count second.|Too many changes in a short time. Try again in :count seconds.',
            $retryAfter,
            [ 'count' => $retryAfter ],
        );
    }

    /**
     * The `Limit` objects a limiter definition returned.
     *
     * @since 1.0.0
     *
     * @param  mixed  $result  A `Limit`, an array of them, or anything else.
     *
     * @return array<int, Limit>
     */
    private static function limits( mixed $result ): array
    {
        $limits = $result instanceof Limit ? [ $result ] : (array) $result;

        return array_values( array_filter( $limits, static fn ( mixed $limit ): bool => $limit instanceof Limit ) );
    }
}
