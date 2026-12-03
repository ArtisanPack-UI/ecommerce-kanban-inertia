<?php

/**
 * Board picker props.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Inertia\Presenters;

use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\EcommerceKanbanInertia\Support\AdminLinks;
use ArtisanPackUI\EcommerceKanbanInertia\Support\BoardUrls;
use Illuminate\Support\Collection;

/**
 * Builds the board picker's props (`BoardsIndexPageProps` in
 * `@artisanpack-ui/ecommerce-kanban-core`), as ecommerce-kanban-livewire's
 * `BoardPicker` renders them: the boards in position order with their card
 * counts and links, which one the user opened last, and where to create a
 * board when there are none.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
final class BoardPickerPresenter
{
    /**
     * The picker's props.
     *
     * @since 1.0.0
     *
     * @param  Collection<int, KanbanBoard>  $boards       The boards the user can open, with `cards_count`.
     * @param  int|null                      $lastBoardId  The board the user opened last.
     *
     * @return array{boards: array<int, array<string, mixed>>, lastBoardId: int|null, createBoardUrl: string|null}
     */
    public static function present( Collection $boards, ?int $lastBoardId ): array
    {
        return [
            'boards'         => $boards->map( static fn ( KanbanBoard $board ): array => self::board( $board, $lastBoardId ) )->values()->all(),
            'lastBoardId'    => $lastBoardId,
            'createBoardUrl' => AdminLinks::createBoardUrl(),
        ];
    }

    /**
     * One board's card.
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard  $board        The board.
     * @param  int|null     $lastBoardId  The board the user opened last.
     *
     * @return array{id: int, key: string, name: string, description: string|null, url: string|null, cardsCount: int, cardsLabel: string, lastOpened: bool}
     */
    public static function board( KanbanBoard $board, ?int $lastBoardId ): array
    {
        $count = (int) $board->getAttribute( 'cards_count' );

        return [
            'id'          => (int) $board->id,
            'key'         => (string) $board->key,
            'name'        => (string) $board->name,
            'description' => filled( $board->description ) ? (string) $board->description : null,
            'url'         => BoardUrls::show( $board ),
            'cardsCount'  => $count,
            'cardsLabel'  => trans_choice( ':count card|:count cards', $count, [ 'count' => $count ] ),
            'lastOpened'  => $lastBoardId === (int) $board->id,
        ];
    }
}
