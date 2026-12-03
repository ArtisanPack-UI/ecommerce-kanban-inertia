<?php

/**
 * Board toasts.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Support;

/**
 * Queues toasts for the next board page the user sees.
 *
 * The Inertia counterpart of ecommerce-kanban-livewire's `SendsToasts`: a
 * controller action queues a toast and redirects, and the page that loads
 * next receives it in the `ecommerceKanban.toasts` shared prop, which the
 * React and Vue layouts hand to the toaster. Toasts are flashed to the
 * session, so each one is shown once.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
final class Toasts
{
    /**
     * The session key the queued toasts are flashed under.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const SESSION_KEY = 'ecommerce-kanban-inertia.toasts';

    /**
     * The toast colours the toaster draws. Any other colour is queued as `info`.
     *
     * @since 1.0.0
     *
     * @var array<int, string>
     */
    public const COLORS = [ 'success', 'warning', 'error', 'info' ];

    /**
     * Queues a success toast.
     *
     * @since 1.0.0
     *
     * @param  string       $title        The toast title.
     * @param  string|null  $description  Optional detail below the title.
     *
     * @return void
     */
    public static function success( string $title, ?string $description = null ): void
    {
        self::push( 'success', $title, $description );
    }

    /**
     * Queues a warning toast.
     *
     * @since 1.0.0
     *
     * @param  string       $title        The toast title.
     * @param  string|null  $description  Optional detail below the title.
     *
     * @return void
     */
    public static function warning( string $title, ?string $description = null ): void
    {
        self::push( 'warning', $title, $description );
    }

    /**
     * Queues an error toast.
     *
     * @since 1.0.0
     *
     * @param  string       $title        The toast title.
     * @param  string|null  $description  Optional detail below the title.
     *
     * @return void
     */
    public static function error( string $title, ?string $description = null ): void
    {
        self::push( 'error', $title, $description );
    }

    /**
     * Queues a toast.
     *
     * @since 1.0.0
     *
     * @param  string       $color        `success`, `warning`, `error` or `info`; any other value becomes `info`.
     * @param  string       $title        The toast title.
     * @param  string|null  $description  Optional detail below the title.
     * @param  int|null     $duration     How long (ms) it stays up; null for the toaster's default.
     *
     * @return void
     */
    public static function push( string $color, string $title, ?string $description = null, ?int $duration = null ): void
    {
        if ( ! app()->bound( 'session' ) ) {
            return;
        }

        $session = app( 'session' );
        $toasts  = (array) $session->get( self::SESSION_KEY, [] );

        $toasts[] = [
            'title'       => $title,
            'description' => $description,
            'color'       => in_array( $color, self::COLORS, true ) ? $color : 'info',
        ];

        if ( null !== $duration ) {
            $toasts[ array_key_last( $toasts ) ]['duration'] = $duration;
        }

        $session->flash( self::SESSION_KEY, $toasts );
    }

    /**
     * Queues a toast built elsewhere (`title`, `description`, `color` and an
     * optional `duration`), such as {@see AutomationFeedback}'s.
     *
     * @since 1.0.0
     *
     * @param  array{title: string, description?: string|null, color: string, duration?: int}  $toast  The toast.
     *
     * @return void
     */
    public static function pushToast( array $toast ): void
    {
        self::push( (string) $toast['color'], (string) $toast['title'], $toast['description'] ?? null, isset( $toast['duration'] ) ? (int) $toast['duration'] : null );
    }

    /**
     * The toasts queued for this request, removed from the session.
     *
     * @since 1.0.0
     *
     * @return array<int, array{title: string, description: string|null, color: string, duration?: int}>
     */
    public static function pull(): array
    {
        if ( ! app()->bound( 'session' ) ) {
            return [];
        }

        return array_values( array_filter(
            (array) app( 'session' )->pull( self::SESSION_KEY, [] ),
            static fn ( mixed $toast ): bool => is_array( $toast ) && isset( $toast['title'], $toast['color'] ),
        ) );
    }
}
