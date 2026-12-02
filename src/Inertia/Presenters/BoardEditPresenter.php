<?php

/**
 * Board edit mode props.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Inertia\Presenters;

use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use ArtisanPackUI\Ecommerce\Models\OrderSubstatus;
use ArtisanPackUI\EcommerceKanbanInertia\Support\AdminLinks;
use ArtisanPackUI\EcommerceKanbanInertia\Support\KanbanRoutes;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Statuses;
use Illuminate\Database\Eloquent\Collection;

/**
 * Builds the `edit` prop of a board page for a user who may edit the board
 * (`BoardEdit` in `@artisanpack-ui/ecommerce-kanban-core`): what "Edit
 * board" mode and its column dialogs need, as ecommerce-kanban-livewire's
 * `EditsColumns` renders them.
 *
 * Edit mode itself is the page's own state; the server keeps no flag for
 * it.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
final class BoardEditPresenter
{
    /**
     * The `edit` prop.
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard                    $board    The board.
     * @param  Collection<int, KanbanColumn>  $columns  Its columns, with their sub-status.
     *
     * @return array<string, mixed>
     */
    public static function present( KanbanBoard $board, Collection $columns ): array
    {
        return [
            'advancedUrl'      => AdminLinks::boardEditUrl( (int) $board->id ),
            'substatusOptions' => self::substatusOptions( $columns ),
            'dragMessages'     => BoardPresenter::dragMessages( 'columns' ),
            'columns'          => $columns->map( static fn ( KanbanColumn $column ): array => [
                'id'        => (int) $column->id,
                'substatus' => (string) $column->substatus?->label,
                'form'      => [
                    'label_override' => (string) $column->label_override,
                    'color_override' => (string) $column->color_override,
                    'icon_override'  => (string) $column->icon_override,
                    'wip_limit'      => null === $column->wip_limit ? '' : (string) $column->wip_limit,
                ],
                'urls'      => [
                    'update'   => KanbanRoutes::url( 'boards.columns.update', [ 'board' => $board->id, 'column' => $column->id ] ),
                    'deletion' => KanbanRoutes::url( 'boards.columns.deletion', [ 'board' => $board->id, 'column' => $column->id ] ),
                    'destroy'  => KanbanRoutes::url( 'boards.columns.destroy', [ 'board' => $board->id, 'column' => $column->id ] ),
                ],
            ] )->values()->all(),
            'urls'             => [
                'store'   => KanbanRoutes::url( 'boards.columns.store', [ 'board' => $board->id ] ),
                'reorder' => KanbanRoutes::url( 'boards.columns.reorder', [ 'board' => $board->id ] ),
            ],
        ];
    }

    /**
     * The sub-statuses no column on the board uses, grouped under their
     * order status, for "Add column".
     *
     * @since 1.0.0
     *
     * @param  Collection<int, KanbanColumn>  $columns  The board's columns.
     *
     * @return array<int, array{label: string, options: array<int, array{id: int, name: string}>}>
     */
    private static function substatusOptions( Collection $columns ): array
    {
        $used   = $columns->pluck( 'substatus_id' )->map( static fn ( mixed $id ): int => (int) $id )->all();
        $groups = [];

        $substatuses = OrderSubstatus::query()
            ->whereNotIn( 'id', $used )
            ->orderBy( 'system_status' )
            ->orderBy( 'position' )
            ->orderBy( 'id' )
            ->get();

        foreach ( $substatuses as $substatus ) {
            $groups[ Statuses::label( 'system', $substatus->system_status ) ][] = [ 'id' => (int) $substatus->id, 'name' => (string) $substatus->label ];
        }

        return array_map( static fn ( string $label, array $options ): array => [ 'label' => $label, 'options' => $options ], array_keys( $groups ), $groups );
    }
}
