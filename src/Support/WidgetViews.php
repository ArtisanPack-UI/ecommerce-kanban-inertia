<?php

/**
 * Card widget views.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Support;

use Illuminate\Support\Str;

/**
 * Presents one widget payload from the engine's `KanbanCardRenderer` for the
 * React and Vue cards (spec §7.5).
 *
 * The Livewire board renders a widget with the Blade view a satellite
 * registered for its key, or the generic badge. Here the front end draws it:
 * `view` names the entry in the client `widgetViews` registry to draw it
 * with (the widget's key unless the {@see self::FILTER} filter names another),
 * and every widget also carries what the generic badge needs, which the
 * front end draws when nothing is registered under `view`: the tone's
 * design-system color, icon and screen-reader text, the icons, the tooltip,
 * and a safe link.
 *
 * ```php
 * addFilter( 'ap.ecommerceKanbanInertia.widgetView', fn ( ?string $view, string $key ): ?string => 'print-status' === $key ? 'print-provider.status' : $view );
 * ```
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
final class WidgetViews
{
    /**
     * The extension filter.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const FILTER = 'ap.ecommerceKanbanInertia.widgetView';

    /**
     * Each tone's design-system color and icon.
     *
     * @since 1.0.0
     *
     * @var array<string, array{color: string, icon: string|null}>
     */
    public const TONES = [
        'neutral' => [ 'color' => 'neutral', 'icon' => null ],
        'success' => [ 'color' => 'success', 'icon' => 'o-check-circle' ],
        'warning' => [ 'color' => 'warning', 'icon' => 'o-exclamation-triangle' ],
        'danger'  => [ 'color' => 'error', 'icon' => 'o-x-circle' ],
        'info'    => [ 'color' => 'info', 'icon' => 'o-information-circle' ],
    ];

    /**
     * Widget keys whose neutral tone reads as a tag: the info color, no icon.
     *
     * @since 1.0.0
     *
     * @var array<int, string>
     */
    public const TAG_KEYS = [ 'tags' ];

    /**
     * A widget payload, presented for the front end.
     *
     * @since 1.0.0
     *
     * @param  array<string, mixed>  $payload   The engine's payload: `key`, `label`, `value`, `tone`, and optionally `icon`, `tooltip`, `href`.
     * @param  string                $idPrefix  The card's id prefix, for the tooltip's id.
     *
     * @return array<string, mixed>
     */
    public static function present( array $payload, string $idPrefix = '' ): array
    {
        $key   = (string) ( $payload['key'] ?? '' );
        $tone  = self::tone( is_string( $payload['tone'] ?? null ) ? $payload['tone'] : null, $key );
        $icons = array_values( array_unique( array_filter( [ $tone['icon'], Icons::name( is_string( $payload['icon'] ?? null ) ? $payload['icon'] : null ) ] ) ) );

        /**
         * Filters the client widget view a card widget is drawn with.
         *
         * @since 1.0.0
         *
         * @hook ap.ecommerceKanbanInertia.widgetView
         *
         * @param  string|null           $view     The `widgetViews` registry key; null draws the widget's own key.
         * @param  string                $key      The widget key.
         * @param  array<string, mixed>  $payload  The widget payload.
         *
         * @return string|null
         */
        $view = applyFilters( self::FILTER, null, $key, $payload );

        return [
            ...$payload,
            'key'       => $key,
            'label'     => (string) ( $payload['label'] ?? '' ),
            'value'     => (string) ( $payload['value'] ?? '' ),
            'tone'      => isset( self::TONES[ (string) ( $payload['tone'] ?? '' ) ] ) ? (string) $payload['tone'] : 'neutral',
            'tooltip'   => filled( $payload['tooltip'] ?? null ) && is_scalar( $payload['tooltip'] ) ? (string) $payload['tooltip'] : null,
            'href'      => SafeUrl::of( $payload['href'] ?? null ),
            'view'      => is_string( $view ) && '' !== trim( $view ) ? trim( $view ) : $key,
            'color'     => $tone['color'],
            'toneIcon'  => $tone['icon'],
            'toneText'  => $tone['text'],
            'icons'     => $icons,
            'tooltipId' => '' !== $idPrefix ? $idPrefix . '-tip-' . Str::slug( '' !== $key ? $key : 'widget' ) : null,
        ];
    }

    /**
     * A tone's color, icon, and screen-reader text. Unknown tones are
     * neutral.
     *
     * @since 1.0.0
     *
     * @param  string|null  $tone  The payload's tone.
     * @param  string|null  $key   The widget key.
     *
     * @return array{color: string, icon: string|null, text: string|null}
     */
    public static function tone( ?string $tone, ?string $key = null ): array
    {
        $tone = isset( self::TONES[ (string) $tone ] ) ? (string) $tone : 'neutral';

        if ( 'neutral' === $tone && in_array( (string) $key, self::TAG_KEYS, true ) ) {
            return [ 'color' => 'info', 'icon' => null, 'text' => null ];
        }

        return self::TONES[ $tone ] + [ 'text' => match ( $tone ) {
            'success' => __( 'Good' ),
            'warning' => __( 'Needs attention' ),
            'danger'  => __( 'Problem' ),
            'info'    => __( 'Note' ),
            default   => null,
        } ];
    }
}
