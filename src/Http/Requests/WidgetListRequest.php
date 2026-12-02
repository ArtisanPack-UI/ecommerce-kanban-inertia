<?php

/**
 * Request carrying a card widget list.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Http\Requests;

/**
 * A card widget list as the picker holds it, for a preview or a save:
 * `column` (null for the board default) and `entries`, `{ key, config }`
 * entries in order. The list is cleaned, not refused, when malformed; the
 * engine validates the settings on save. Needs `kanbanBoard.update`.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
class WidgetListRequest extends BoardRequest
{
    /**
     * The most widgets a list may hold.
     *
     * @since 1.0.0
     *
     * @var int
     */
    public const MAX_ENTRIES = 50;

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
            'column'  => [ 'nullable', 'integer' ],
            'entries' => [ 'present', 'array', 'max:' . self::MAX_ENTRIES ],
        ];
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
