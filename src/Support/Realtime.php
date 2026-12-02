<?php

/**
 * Real-time board sync.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Support;

use ArtisanPackUI\Ecommerce\Broadcasting\KanbanBoardBroadcast;
use ArtisanPackUI\Ecommerce\Listeners\BroadcastKanbanCardMoved;
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use ArtisanPackUI\EcommerceKanbanInertia\Queries\ColumnCardsQuery;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Keeps an open board in step with changes made elsewhere (spec §7.7, D9),
 * as ecommerce-kanban-livewire's `SyncsBoard` does.
 *
 * When `realtime.enabled` is on and the engine broadcasts
 * (`artisanpack.ecommerce.kanban.broadcast`), the page listens on the
 * private `ecommerce.kanban.board.{board}` channel for the engine's
 * `kanbanBoardEvent` with the host's Laravel Echo. Without Echo it polls
 * every `poll_interval` seconds (0 turns polling off): the board's `poll`
 * route answers with the {@see self::signatures()} the page compares with
 * the ones it was rendered with, and the page reloads only what changed.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
final class Realtime
{
    /**
     * How long (ms) after a move the page still turns the engine's
     * automation broadcasts for that card into a toast.
     *
     * @since 1.0.0
     *
     * @var int
     */
    public const FEEDBACK_WINDOW = 15000;

    /**
     * The real-time settings a board page needs (`KanbanRealtime` in
     * `@artisanpack-ui/ecommerce-kanban-core`).
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard           $board  The board.
     * @param  Authenticatable|null  $user   The viewer.
     *
     * @return array{echo: bool, channel: string, event: string, poll: int, user: int|null, feedbackWindow: int, messages: array<string, string>}
     */
    public static function props( KanbanBoard $board, ?Authenticatable $user ): array
    {
        $enabled = (bool) config( 'artisanpack.ecommerce-kanban-inertia.realtime.enabled', true );
        $poll    = $enabled ? max( 0, (int) config( 'artisanpack.ecommerce-kanban-inertia.realtime.poll_interval', 30 ) ) : 0;
        $id      = $user?->getAuthIdentifier();

        return [
            'echo'           => $enabled && (bool) config( 'artisanpack.ecommerce.kanban.broadcast', false ),
            'channel'        => BroadcastKanbanCardMoved::channel( (int) $board->id ),
            'event'          => '.' . KanbanBoardBroadcast::NAME,
            'poll'           => $poll,
            'user'           => is_numeric( $id ) ? (int) $id : null,
            'feedbackWindow' => self::FEEDBACK_WINDOW,
            'messages'       => [
                'live'       => __( 'Live' ),
                'polling'    => trans_choice( 'Updates every :count second|Updates every :count seconds', $poll, [ 'count' => $poll ] ),
                'offline'    => __( 'Offline' ),
                'off'        => __( 'Not updating automatically' ),
                'remoteMove' => __( 'This card was moved by someone else, so your move was canceled.' ),
            ],
        ];
    }

    /**
     * Fingerprints of the board for the polling fallback: `shape` (the
     * board's setup) and `columns` (each column's cards, by column id).
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard                     $board    The board.
     * @param  Collection<int, KanbanColumn>  $columns  Its columns, with their sub-status.
     *
     * @return array{shape: string, columns: array<int, string>}
     */
    public static function signatures( KanbanBoard $board, Collection $columns ): array
    {
        return [
            'shape'   => self::shape( $board, $columns ),
            'columns' => ColumnCardsQuery::signatures( $board, $columns ),
        ];
    }

    /**
     * A fingerprint of the board's setup: the board's stored attributes,
     * each column's (in order) with its sub-status, and the automation
     * badges. When it changes, the whole board reloads. Stored values are
     * used rather than `updated_at`, whose second precision can hide two
     * edits made in the same second.
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard                     $board    The board.
     * @param  Collection<int, KanbanColumn>  $columns  Its columns, with their sub-status.
     *
     * @return string
     */
    public static function shape( KanbanBoard $board, Collection $columns ): string
    {
        return md5( (string) json_encode( [
            'board'       => $board->getAttributes(),
            'columns'     => $columns->map( static fn ( KanbanColumn $column ): array => [
                'column'    => $column->getAttributes(),
                'substatus' => $column->substatus?->getAttributes(),
            ] )->values()->all(),
            'automations' => Automations::countsInto( $board ),
        ] ) );
    }
}
