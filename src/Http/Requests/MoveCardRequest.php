<?php

/**
 * Request to move a card.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Http\Requests;

/**
 * Moves the `{order}` card to `column`, at `position`: `top`, `bottom`,
 * `after` the card of `after_order`, or `before` the card of
 * `before_order` (a drop between two cards sends one of the last two).
 * `confirmed` acknowledges a move into an exit column. `live_feedback`
 * says the page gets automation feedback from the engine's broadcasts, so
 * the move doesn't read it from the order timeline. Needs
 * `kanbanCard.move`.
 *
 * Whether the column and the neighbouring card are on the board is decided
 * when the move runs, so a refusal names the reason and fires the
 * `cardMoveFailed` action.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
class MoveCardRequest extends BoardRequest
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
            'column'        => [ 'required', 'integer' ],
            'position'      => [ 'required', 'in:top,bottom,after,before' ],
            'after_order'   => [ 'required_if:position,after', 'nullable', 'integer' ],
            'before_order'  => [ 'required_if:position,before', 'nullable', 'integer' ],
            'confirmed'     => [ 'sometimes', 'boolean' ],
            'live_feedback' => [ 'sometimes', 'boolean' ],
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
            'column'       => __( 'column' ),
            'position'     => __( 'position' ),
            'after_order'  => __( 'card' ),
            'before_order' => __( 'card' ),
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
        return 'kanbanCard.move';
    }
}
