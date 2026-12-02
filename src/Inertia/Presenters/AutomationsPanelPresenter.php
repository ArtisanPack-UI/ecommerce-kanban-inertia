<?php

/**
 * Automations panel data.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Inertia\Presenters;

use ArtisanPackUI\Ecommerce\Models\KanbanAutomation;
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use ArtisanPackUI\EcommerceKanbanInertia\Support\AdminLinks;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Automations;
use ArtisanPackUI\EcommerceKanbanInertia\Support\KanbanRoutes;
use Illuminate\Database\Eloquent\Collection;

/**
 * The automations panel's data (spec §7.9, D6), as ecommerce-kanban-livewire's
 * `AutomationsPanel` renders it (`AutomationsPanelResponse` in
 * `@artisanpack-ui/ecommerce-kanban-core`): for the whole board every
 * automation; for a column, those moving cards "into this column" and "out
 * of this column". Each row has the trigger, from → to, a conditions
 * summary, and whether it is on.
 *
 * Rows carry their switch and delete endpoints only for viewers with
 * `kanbanBoard.update`; "Add" and "Edit" link to the admin's automation
 * forms only when the admin is installed, and without it the panel is
 * list and toggle only (spec open question 1).
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
final class AutomationsPanelPresenter
{
    /**
     * The panel's data.
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard        $board      The board.
     * @param  KanbanColumn|null  $column     The column, or null for the whole board.
     * @param  bool               $canUpdate  Whether the viewer may switch and delete automations.
     *
     * @return array<string, mixed>
     */
    public static function present( KanbanBoard $board, ?KanbanColumn $column, bool $canUpdate ): array
    {
        $labels = self::labels( $board );

        return [
            'title'     => null === $column ? __( 'Automations on :board', [ 'board' => $board->name ] ) : __( 'Automations for :column', [ 'column' => $column->displayLabel() ] ),
            'columnId'  => null === $column ? null : (int) $column->id,
            'groups'    => self::groups( $board, $column, $labels, $canUpdate ),
            'canUpdate' => $canUpdate,
            'addUrl'    => $canUpdate ? AdminLinks::automationUrl( (int) $board->id ) : null,
        ];
    }

    /**
     * An automation's row.
     *
     * @since 1.0.0
     *
     * @param  KanbanAutomation    $automation  The automation.
     * @param  array<int, string>  $labels      Column labels by id.
     * @param  bool                $canUpdate   Whether the viewer may edit.
     *
     * @return array{id: int, trigger: string, from: string, to: string, conditions: string, active: bool, editUrl: string|null, urls: array{update: string|null, deletion: string|null, destroy: string|null}}
     */
    public static function row( KanbanAutomation $automation, array $labels, bool $canUpdate ): array
    {
        $route = [ 'board' => (int) $automation->board_id, 'automation' => (int) $automation->id ];

        return [
            'id'         => (int) $automation->id,
            'trigger'    => Automations::triggerLabel( (string) $automation->trigger_key ),
            'from'       => null === $automation->from_column_id ? __( 'Any column' ) : ( $labels[ (int) $automation->from_column_id ] ?? __( 'Unknown column' ) ),
            'to'         => $labels[ (int) $automation->to_column_id ] ?? __( 'Unknown column' ),
            'conditions' => Automations::conditionsSummary( $automation->conditions ),
            'active'     => (bool) $automation->is_active,
            'editUrl'    => $canUpdate ? AdminLinks::automationUrl( (int) $automation->board_id, (int) $automation->id ) : null,
            'urls'       => [
                'update'   => $canUpdate ? KanbanRoutes::url( 'boards.automations.update', $route ) : null,
                'deletion' => $canUpdate ? KanbanRoutes::url( 'boards.automations.deletion', $route ) : null,
                'destroy'  => $canUpdate ? KanbanRoutes::url( 'boards.automations.destroy', $route ) : null,
            ],
        ];
    }

    /**
     * Column labels by id for a board's automation rows.
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard  $board  The board.
     *
     * @return array<int, string>
     */
    public static function labels( KanbanBoard $board ): array
    {
        return KanbanColumn::query()
            ->where( 'board_id', $board->id )
            ->with( 'substatus' )
            ->get()
            ->mapWithKeys( static fn ( KanbanColumn $item ): array => [ (int) $item->id => $item->displayLabel() ] )
            ->all();
    }

    /**
     * The lists the panel shows: every automation for the board, or "into"
     * and "out of" for a column.
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard         $board      The board.
     * @param  KanbanColumn|null   $column     The column, or null for the board.
     * @param  array<int, string>  $labels     Column labels by id.
     * @param  bool                $canUpdate  Whether the viewer may edit.
     *
     * @return array<int, array{key: string, heading: string|null, empty: string, rows: array<int, array<string, mixed>>}>
     */
    private static function groups( KanbanBoard $board, ?KanbanColumn $column, array $labels, bool $canUpdate ): array
    {
        $automations = KanbanAutomation::query()->where( 'board_id', $board->id )->orderBy( 'id' )->get();
        $present     = static fn ( Collection $items ): array => $items->map( static fn ( KanbanAutomation $automation ): array => self::row( $automation, $labels, $canUpdate ) )->values()->all();

        if ( null === $column ) {
            return [
                [ 'key' => 'board', 'heading' => null, 'empty' => __( 'This board has no automations.' ), 'rows' => $present( $automations ) ],
            ];
        }

        $id = (int) $column->id;

        return [
            [
                'key'     => 'into',
                'heading' => __( 'Into this column' ),
                'empty'   => __( 'Nothing runs when a card moves into this column.' ),
                'rows'    => $present( $automations->filter( static fn ( KanbanAutomation $automation ): bool => $id === (int) $automation->to_column_id ) ),
            ],
            [
                'key'     => 'out',
                'heading' => __( 'Out of this column' ),
                'empty'   => __( 'Nothing runs only when a card leaves this column.' ),
                'rows'    => $present( $automations->filter( static fn ( KanbanAutomation $automation ): bool => $id === (int) $automation->from_column_id ) ),
            ],
        ];
    }
}
