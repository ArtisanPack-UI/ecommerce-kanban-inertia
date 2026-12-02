<?php

/**
 * Base request for a board write.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Http\Requests;

use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Authorization;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Authorizes a write on the `{board}` route parameter before it is
 * validated: the user may open the board (403 without `kanbanBoard.view`,
 * 404 for a switched-off board they can't edit) and holds the request's
 * {@see self::ability()} on it.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
abstract class BoardRequest extends FormRequest
{
    /**
     * The board the request acts on.
     *
     * @since 1.0.0
     *
     * @return KanbanBoard
     */
    public function board(): KanbanBoard
    {
        $board = $this->route( 'board' );

        return $board instanceof KanbanBoard ? $board : KanbanBoard::query()->findOrFail( (int) $board );
    }

    /**
     * Whether the user may make the request.
     *
     * @since 1.0.0
     *
     * @return bool
     */
    public function authorize(): bool
    {
        $board = $this->board();
        $user  = $this->user();

        abort_unless( Authorization::allows( $user, 'kanbanBoard.view', $board ), 403 );
        abort_unless( Authorization::canOpenBoard( $user, $board ), 404 );

        return Authorization::allows( $user, $this->ability(), $board );
    }

    /**
     * The ability the request needs on the board.
     *
     * @since 1.0.0
     *
     * @return string
     */
    abstract protected function ability(): string;

    /**
     * Refuses the request with the board's own message.
     *
     * @since 1.0.0
     *
     * @return void
     */
    protected function failedAuthorization(): void
    {
        abort( 403, __( 'You are not allowed to do that.' ) );
    }
}
