<?php

/**
 * Board automations.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Support;

use ArtisanPackUI\Ecommerce\Models\KanbanAutomation;
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;

/**
 * What the board shows of its automations (spec §7.10).
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
final class Automations
{
    /**
     * How many active automations run when a card moves into each column,
     * keyed by column id, for the column headers' automation badge.
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard  $board  The board.
     *
     * @return array<int, int>
     */
    public static function countsInto( KanbanBoard $board ): array
    {
        return KanbanAutomation::query()
            ->where( 'board_id', $board->id )
            ->where( 'is_active', true )
            ->selectRaw( 'to_column_id, count(*) as aggregate' )
            ->groupBy( 'to_column_id' )
            ->pluck( 'aggregate', 'to_column_id' )
            ->mapWithKeys( static fn ( mixed $count, mixed $id ): array => [ (int) $id => (int) $count ] )
            ->all();
    }
}
