<?php

/**
 * Request to add an open card's order to another board.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Http\Requests;

/**
 * Adds the slide-out's order to `board` (another active board), in `column`
 * or (empty) the entry column that board's routing picks. Needs the board
 * the slide-out is on to be open to the user; the controller checks
 * `kanbanBoard.update` on the target board.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
class AddToBoardRequest extends BoardRequest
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
            'board'  => [ 'required', 'integer' ],
            'column' => [ 'nullable', 'integer' ],
        ];
    }

    /**
     * The messages for the rules, as the slide-out words them.
     *
     * @since 1.0.0
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'board.required' => __( 'Choose a board.' ),
            'board.integer'  => __( 'Choose a board.' ),
            'column.integer' => __( 'Choose a column on that board.' ),
        ];
    }

    /**
     * The ability the request needs on the board the slide-out is on.
     *
     * @since 1.0.0
     *
     * @return string
     */
    protected function ability(): string
    {
        return 'kanbanBoard.view';
    }
}
