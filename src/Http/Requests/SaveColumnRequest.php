<?php

/**
 * Request to save a column's settings.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Http\Requests;

/**
 * Saves the `{column}` dialog: `label_override`, `color_override`,
 * `icon_override` and `wip_limit`, each blank to use the sub-status's own
 * value (or no limit). The engine applies the column rules (a `#rrggbb`
 * color, a positive limit, ...) and its messages come back as errors on
 * these fields. Needs `kanbanBoard.update`.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
class SaveColumnRequest extends BoardRequest
{
    /**
     * The validation rules.
     *
     * @since 1.0.0
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'label_override' => [ 'nullable', 'string', 'max:255' ],
            'color_override' => [ 'nullable', 'string', 'max:32' ],
            'icon_override'  => [ 'nullable', 'string', 'max:100' ],
            'wip_limit'      => [ 'nullable' ],
        ];
    }

    /**
     * The column settings to save: blanks become null and a whole-number
     * limit an integer.
     *
     * @since 1.0.0
     *
     * @return array{label_override: mixed, color_override: mixed, icon_override: mixed, wip_limit: mixed}
     */
    public function settings(): array
    {
        $blank = static fn ( mixed $value ): mixed => is_string( $value ) && '' === trim( $value ) ? null : ( is_string( $value ) ? trim( $value ) : $value );
        $data  = [
            'label_override' => $blank( $this->input( 'label_override' ) ),
            'color_override' => $blank( $this->input( 'color_override' ) ),
            'icon_override'  => $blank( $this->input( 'icon_override' ) ),
            'wip_limit'      => $blank( $this->input( 'wip_limit' ) ),
        ];

        if ( is_string( $data['wip_limit'] ) && ctype_digit( $data['wip_limit'] ) ) {
            $data['wip_limit'] = (int) $data['wip_limit'];
        }

        return $data;
    }

    /**
     * The ability the request needs on the board.
     *
     * @since 1.0.0
     *
     * @return string
     */
    protected function ability(): string
    {
        return 'kanbanBoard.update';
    }
}
