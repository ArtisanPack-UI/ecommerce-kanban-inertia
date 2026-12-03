<?php

/**
 * Board props.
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
use ArtisanPackUI\Ecommerce\Models\OrderBoardAssignment;
use ArtisanPackUI\EcommerceKanbanInertia\Queries\BoardsQuery;
use ArtisanPackUI\EcommerceKanbanInertia\Queries\ColumnCardsQuery;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Authorization;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Automations;
use ArtisanPackUI\EcommerceKanbanInertia\Support\BoardFilters;
use ArtisanPackUI\EcommerceKanbanInertia\Support\BoardToolbar;
use ArtisanPackUI\EcommerceKanbanInertia\Support\BoardUrls;
use ArtisanPackUI\EcommerceKanbanInertia\Support\CardActions;
use ArtisanPackUI\EcommerceKanbanInertia\Support\CardPresenter;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Hooks;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Icons;
use ArtisanPackUI\EcommerceKanbanInertia\Support\KanbanRoutes;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Realtime;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Statuses;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Builds a board page's props (`BoardsShowProps` in
 * `@artisanpack-ui/ecommerce-kanban-core`), as ecommerce-kanban-livewire's
 * `Board` component renders them: the header (board switcher, toolbar), the
 * filter bar, the columns with their first page of cards, and what the user
 * may do, with the real-time settings and the fingerprints the polling
 * fallback compares with. Runs the `boardRendered` action with the columns
 * it shows.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
final class BoardPresenter
{
    /**
     * The most cards a column shows, however far "Show more" goes.
     *
     * @since 1.0.0
     *
     * @var int
     */
    public const MAX_CARDS_PER_COLUMN = 500;

    /**
     * The most cards the "Move to…" dialog offers to place a card after.
     *
     * @since 1.0.0
     *
     * @var int
     */
    public const MOVE_AFTER_LIMIT = 50;

    /**
     * The card presenter, once resolved.
     *
     * @since 1.0.0
     *
     * @var CardPresenter|null
     */
    private ?CardPresenter $cardPresenter = null;

    /**
     * The card actions builder, once made.
     *
     * @since 1.0.0
     *
     * @var CardActions|null
     */
    private ?CardActions $cardActions = null;

    /**
     * Whether the user may move cards and edit the board, once checked.
     *
     * @since 1.0.0
     *
     * @var array{move: bool, edit: bool}|null
     */
    private ?array $abilities = null;

    /**
     * Creates the presenter.
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard                    $board    The board.
     * @param  Collection<int, KanbanColumn>  $columns  Its columns, with their sub-status and board.
     * @param  BoardFilters                   $filters  The filter bar's filters.
     * @param  Authenticatable|null           $user     The viewer.
     */
    public function __construct(
        private readonly KanbanBoard $board,
        private readonly Collection $columns,
        private readonly BoardFilters $filters,
        private readonly ?Authenticatable $user,
    ) {
    }

    /**
     * The board page's props.
     *
     * @since 1.0.0
     *
     * @return array<string, mixed>
     */
    public function present(): array
    {
        $board   = $this->board;
        $counts  = ColumnCardsQuery::counts( $board, $this->columns, $this->filters->cardFilters() );
        $columns = $this->presentColumns( $this->columns, $counts );
        $canMove = Authorization::allows( $this->user, 'kanbanCard.move', $board );
        $canEdit = Authorization::allows( $this->user, 'kanbanBoard.update', $board );

        /**
         * Fires after the board's props are built, with what it shows.
         *
         * @since 1.0.0
         *
         * @hook ap.ecommerceKanbanInertia.boardRendered
         *
         * @param  KanbanBoard                       $board    The board.
         * @param  array<int, array<string, mixed>>  $columns  The presented columns, with their cards.
         * @param  Authenticatable|null              $user     The viewer.
         */
        doAction( Hooks::BOARD_RENDERED, $board, $columns, $this->user );

        return [
            'board'         => [
                'id'          => (int) $board->id,
                'key'         => (string) $board->key,
                'name'        => (string) $board->name,
                'description' => filled( $board->description ) ? (string) $board->description : null,
                'isActive'    => (bool) $board->is_active,
            ],
            'boards'        => $this->switcher(),
            'pickerUrl'     => BoardUrls::picker(),
            'toolbar'       => ( new BoardToolbar( $board, $this->user ) )->actions(),
            'storageKey'    => 'ecommerce-kanban.collapsed.' . $board->id,
            'can'           => [
                'move' => $canMove,
                'edit' => $canEdit,
            ],
            'columns'       => $columns,
            'matchingCards' => array_sum( array_column( $counts, 'count' ) ),
            'totalCards'    => array_sum( array_column( $counts, 'total' ) ),
            'perColumn'     => self::perColumn(),
            'maxPerColumn'  => self::MAX_CARDS_PER_COLUMN,
            'filters'       => [
                'values'      => $this->filters->values(),
                'active'      => $this->filters->activeCount(),
                'more'        => $this->filters->moreCount(),
                'payment'     => Statuses::options( 'payment' ),
                'fulfillment' => Statuses::options( 'fulfillment' ),
                'tags'        => $this->filters->tagOptions(),
                'customers'   => $this->filters->selectedCustomerOptions(),
                'products'    => $this->filters->selectedProductOptions(),
                'controls'    => $this->filters->controls(),
            ],
            'dragMessages'  => self::dragMessages(),
            'edit'          => $canEdit ? BoardEditPresenter::present( $board, $this->columns ) : null,
            'realtime'      => Realtime::props( $board, $this->user ),
            'signatures'    => Realtime::signatures( $board, $this->columns ),
            'urls'          => [
                'customers'          => KanbanRoutes::url( 'boards.filters.customers', [ 'board' => $board->id ] ),
                'products'           => KanbanRoutes::url( 'boards.filters.products', [ 'board' => $board->id ] ),
                'orderSearch'        => $canEdit ? KanbanRoutes::url( 'boards.orders.search', [ 'board' => $board->id ] ) : null,
                'addOrder'           => $canEdit ? KanbanRoutes::url( 'boards.cards.store', [ 'board' => $board->id ] ) : null,
                'automations'        => KanbanRoutes::url( 'boards.automations.index', [ 'board' => $board->id ] ),
                'widgets'            => $canEdit ? KanbanRoutes::url( 'boards.widgets.show', [ 'board' => $board->id ] ) : null,
                'poll'               => KanbanRoutes::url( 'boards.poll', [ 'board' => $board->id ] ),
                'refreshCards'       => KanbanRoutes::url( 'boards.cards.index', [ 'board' => $board->id ] ),
                'automationFeedback' => KanbanRoutes::url( 'boards.automation-feedback', [ 'board' => $board->id ] ),
            ],
        ];
    }

    /**
     * Columns presented for the board, each with up to `$limit` cards when it
     * has any matching.
     *
     * @since 1.0.0
     *
     * @param  Collection<int, KanbanColumn>                 $columns  The columns to present.
     * @param  array<int, array{count: int, total: int}>     $counts   Matching and total cards per column.
     * @param  int|null                                      $limit    Cards per column; `cards.per_column` when null.
     *
     * @return array<int, array<string, mixed>>
     */
    public function presentColumns( Collection $columns, array $counts, ?int $limit = null ): array
    {
        $limit       = min( self::MAX_CARDS_PER_COLUMN, max( 1, $limit ?? self::perColumn() ) );
        $filters     = $this->filters->cardFilters();
        $filtered    = ! $filters->isEmpty();
        $automations = Automations::countsInto( $this->board );
        $canEdit     = Authorization::allows( $this->user, 'kanbanBoard.update', $this->board );
        $presented   = [];

        foreach ( $columns as $column ) {
            $id    = (int) $column->id;
            $count = $counts[ $id ]['count'] ?? 0;
            $cards = [];

            if ( $count > 0 ) {
                foreach ( ColumnCardsQuery::cards( $column, $limit, $filters ) as $card ) {
                    $cards[] = $this->presentCard( $card, $column );
                }
            }

            $presented[] = [
                'id'          => $id,
                'label'       => $column->displayLabel(),
                'color'       => self::safeHex( $column->color_override ?? $column->substatus?->color ),
                'icon'        => Icons::name( $column->icon_override ?? $column->substatus?->icon ),
                'wipLimit'    => null !== $column->wip_limit && $column->wip_limit > 0 ? (int) $column->wip_limit : null,
                'count'       => $counts[ $id ]['total'] ?? 0,
                'matching'    => $filtered ? $count : null,
                'exit'        => in_array( $column->substatus?->system_status, Statuses::EXIT, true ),
                'status'      => Statuses::label( 'system', $column->substatus?->system_status ),
                'automations' => $automations[ $id ] ?? 0,
                'cards'       => $cards,
                'hasMore'     => $count > count( $cards ) && count( $cards ) < self::MAX_CARDS_PER_COLUMN,
                'urls'        => [
                    'cards'       => KanbanRoutes::url( 'boards.columns.cards', [ 'board' => $this->board->id, 'column' => $id ] ),
                    'automations' => KanbanRoutes::url( 'boards.automations.index', [ 'board' => $this->board->id, 'column' => $id ] ),
                    'widgets'     => $canEdit ? KanbanRoutes::url( 'boards.widgets.show', [ 'board' => $this->board->id, 'column' => $id ] ) : null,
                ],
            ];
        }

        return $presented;
    }

    /**
     * A card as the board shows it: the presented card with its actions and
     * the endpoints the user may call.
     *
     * @since 1.0.0
     *
     * @param  OrderBoardAssignment  $card    The card, with its order.
     * @param  KanbanColumn          $column  The column it is in.
     *
     * @return array<string, mixed>
     */
    public function presentCard( OrderBoardAssignment $card, KanbanColumn $column ): array
    {
        $this->cardPresenter ??= app( CardPresenter::class );
        $this->cardActions ??= new CardActions( $this->board, $this->user );
        $this->abilities ??= [
            'move' => Authorization::allows( $this->user, 'kanbanCard.move', $this->board ),
            'edit' => Authorization::allows( $this->user, 'kanbanBoard.update', $this->board ),
        ];

        return [
            ...$this->cardPresenter->present( $card, $column ),
            'actions' => $this->cardActions->for( $card->order, $column ),
            'urls'    => $this->cardUrls( (int) $card->order_id, $this->abilities['move'], $this->abilities['edit'] ),
        ];
    }

    /**
     * How many cards a column shows at first, and how many more each "Show
     * more" adds.
     *
     * @since 1.0.0
     *
     * @return int
     */
    public static function perColumn(): int
    {
        return max( 1, (int) config( 'artisanpack.ecommerce-kanban-inertia.cards.per_column', 25 ) );
    }

    /**
     * The drag-and-drop announcements, translated. `{item}`, `{position}`,
     * `{total}` and `{container}` are filled in by the client.
     *
     * @since 1.0.0
     *
     * @param  string  $kind  What is dragged: `cards`, `columns` or `widgets`.
     *
     * @return array<string, string>
     */
    public static function dragMessages( string $kind = 'cards' ): array
    {
        $overrides = match ( $kind ) {
            'columns' => [
                'instructions' => __( 'Press Space or Enter to pick up the column. While holding it, use the arrow keys to move it, Home or End to jump to the start or end, Space or Enter to drop, and Escape to cancel.' ),
                'item'         => __( 'Column' ),
                'container'    => __( 'the board' ),
            ],
            'widgets' => [
                'instructions' => __( 'Press Space or Enter to pick up the widget. While holding it, use the arrow keys to move it, Home or End to jump to the top or bottom, Space or Enter to drop, and Escape to cancel.' ),
                'item'         => __( 'Widget' ),
                'container'    => __( 'the widget list' ),
            ],
            default => [],
        };

        return [
            'instructions'     => __( 'Press Space or Enter to pick up the card. While holding it, use the arrow keys to move it within a column or between columns, Home or End to jump to the top or bottom, Space or Enter to drop, and Escape to cancel.' ),
            'grabbed'          => __( '{item} grabbed. Position {position} of {total} in {container}.' ),
            'moved'            => __( '{item} moved to position {position} of {total} in {container}.' ),
            'movedToContainer' => __( '{item} moved to {container}, position {position} of {total}.' ),
            'dropped'          => __( '{item} dropped in {container}, position {position} of {total}.' ),
            'cancelled'        => __( 'Move cancelled. {item} returned to {container}, position {position} of {total}.' ),
            'rejected'         => __( '{item} cannot be dropped in {container}.' ),
            'reverted'         => __( '{item} moved back to {container}, position {position} of {total}.' ),
            'noContainer'      => __( 'There is no other column in that direction.' ),
            'item'             => __( 'Card' ),
            'container'        => __( 'the column' ),
            ...$overrides,
        ];
    }

    /**
     * The other boards in the header's switcher: the active boards the user
     * may view, with the current one marked.
     *
     * @since 1.0.0
     *
     * @return array<int, array{id: int, name: string, url: string|null, current: bool}>
     */
    private function switcher(): array
    {
        $boards = BoardsQuery::visibleTo( $this->user, false )->map( fn ( KanbanBoard $board ): array => [
            'id'      => (int) $board->id,
            'name'    => (string) $board->name,
            'url'     => BoardUrls::show( $board ),
            'current' => (int) $board->id === (int) $this->board->id,
        ] );

        return $boards->values()->all();
    }

    /**
     * A card's endpoints, for what the user may do with it.
     *
     * @since 1.0.0
     *
     * @param  int   $orderId  The card's order.
     * @param  bool  $canMove  Whether the user may move cards.
     * @param  bool  $canEdit  Whether the user may edit the board.
     *
     * @return array{detail: string, move: string|null, moveOptions: string|null, removal: string|null, remove: string|null}
     */
    private function cardUrls( int $orderId, bool $canMove, bool $canEdit ): array
    {
        $parameters = [ 'board' => $this->board->id, 'order' => $orderId ];

        return [
            'detail'      => KanbanRoutes::url( 'boards.cards.show', $parameters ),
            'move'        => $canMove ? KanbanRoutes::url( 'boards.cards.move', $parameters ) : null,
            'moveOptions' => $canMove ? KanbanRoutes::url( 'boards.cards.move-options', $parameters ) : null,
            'removal'     => $canEdit ? KanbanRoutes::url( 'boards.cards.removal', $parameters ) : null,
            'remove'      => $canEdit ? KanbanRoutes::url( 'boards.cards.destroy', $parameters ) : null,
        ];
    }

    /**
     * A `#rrggbb` color, or null for anything else.
     *
     * @since 1.0.0
     *
     * @param  mixed  $color  The color.
     *
     * @return string|null
     */
    private static function safeHex( mixed $color ): ?string
    {
        return is_string( $color ) && 1 === preg_match( '/^#[0-9A-Fa-f]{6}$/D', $color ) ? $color : null;
    }
}
