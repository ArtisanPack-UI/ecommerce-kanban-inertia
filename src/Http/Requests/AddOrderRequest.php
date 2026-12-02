<?php

/**
 * Request to add an order to a board.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Http\Requests;

use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use Illuminate\Validation\Rule;

/**
 * Adds `order` to the board, in `column` or (empty) the entry column the
 * board's routing picks. Needs `kanbanBoard.update`.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
class AddOrderRequest extends BoardRequest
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
            'order'  => [ 'required', 'integer' ],
            'column' => [ 'nullable', 'integer', Rule::in( KanbanColumn::query()->where( 'board_id', $this->board()->id )->pluck( 'id' )->map( 'intval' )->all() ) ],
        ];
    }

    /**
     * The attribute names in validation messages.
     *
     * @since 1.0.0
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'order'  => __( 'order' ),
            'column' => __( 'column' ),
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
