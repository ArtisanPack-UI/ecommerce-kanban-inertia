<?php

/**
 * Request to remove a column from a board.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Http\Requests;

/**
 * Removes the `{column}` with the one-time `token` its confirmation was
 * opened with. A column that holds cards needs `move_to`, the column they
 * go to (which also needs `kanbanCard.move`), and `confirm_exit` when that
 * column changes their order status to cancelled, refunded or failed.
 * Needs `kanbanBoard.update`.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
class DeleteColumnRequest extends BoardRequest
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
            'token'        => [ 'required', 'string', 'max:255' ],
            'move_to'      => [ 'nullable', 'integer' ],
            'confirm_exit' => [ 'sometimes', 'boolean' ],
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
