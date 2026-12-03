<?php

/**
 * Request to delete an automation.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Http\Requests;

/**
 * Deletes an automation with the one-time `token` its confirmation was
 * opened with. Needs `kanbanBoard.update`.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
class DeleteAutomationRequest extends BoardRequest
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
            'token' => [ 'required', 'string', 'max:255' ],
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
