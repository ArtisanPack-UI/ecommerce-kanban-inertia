<?php

/**
 * Card widget picker data.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Inertia\Presenters;

use ArtisanPackUI\Ecommerce\Contracts\DescribesConfig;
use ArtisanPackUI\Ecommerce\Kanban\KanbanWidgetList;
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\KanbanCardWidget;
use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use ArtisanPackUI\Ecommerce\Registries\KanbanCardWidgetRegistry;
use ArtisanPackUI\Ecommerce\Support\ConfigSchema;
use ArtisanPackUI\EcommerceKanbanInertia\Queries\VisibleCards;
use ArtisanPackUI\EcommerceKanbanInertia\Support\CardPresenter;
use ArtisanPackUI\EcommerceKanbanInertia\Support\KanbanRoutes;
use Closure;
use Illuminate\Support\Facades\Validator;

/**
 * The card widget picker's data (spec §7.8, D6), as ecommerce-kanban-livewire's
 * `WidgetPicker` renders it: which widgets a column's cards show, or the
 * board's default for columns that don't choose, in order, with each
 * widget's settings (`WidgetPickerResponse` in
 * `@artisanpack-ui/ecommerce-kanban-core`).
 *
 * The page edits the list itself (add, remove, reorder by dragging or
 * "Move up / down", settings forms) and posts it to the `widgets.preview`
 * route after each change, which answers with this data for the list as it
 * stands: the cleaned list, its rows, which list applies, and a card from
 * the board drawn with it (only once the settings are valid). A widget that
 * declares a `configSchema()` gets fields for its `text`, `textarea`,
 * `number`, `boolean` and `select` settings; other settings are kept as
 * stored.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
final class WidgetPickerPresenter
{
    /**
     * Config field types the picker renders a control for.
     *
     * @since 1.0.0
     *
     * @var array<int, string>
     */
    public const FIELD_TYPES = [ 'text', 'textarea', 'number', 'boolean', 'select' ];

    /**
     * Registered widgets by key, read once.
     *
     * @since 1.0.0
     *
     * @var array<string, array{key: string, label: string, provider: string}>|null
     */
    private ?array $catalog = null;

    /**
     * Creates the presenter.
     *
     * @since 1.0.0
     *
     * @param  KanbanBoard        $board   The board.
     * @param  KanbanColumn|null  $column  The column being edited; null for the board default.
     */
    public function __construct(
        private readonly KanbanBoard $board,
        private readonly ?KanbanColumn $column,
    ) {
    }

    /**
     * The list stored for the column, or the board default, as `{ key,
     * config }` entries.
     *
     * @since 1.0.0
     *
     * @return array<int, array{key: string, config: array<string, mixed>}>
     */
    public function storedEntries(): array
    {
        return KanbanWidgetList::normalize( null === $this->column ? ( $this->board->settings['card_widgets'] ?? [] ) : $this->column->card_widgets );
    }

    /**
     * The picker's data for `$entries` (the list as the page holds it).
     *
     * @since 1.0.0
     *
     * @param  mixed  $entries  The list, in any shape; cleaned first.
     *
     * @return array<string, mixed>
     */
    public function present( mixed $entries ): array
    {
        $entries = self::normalize( $entries );
        $list    = $this->storedList( $entries );
        $valid   = ! Validator::make( [ 'card_widgets' => $list ], KanbanWidgetList::rules( 'card_widgets', $list ) )->fails();
        $catalog = $this->catalog();
        $used    = array_column( $entries, 'key' );
        $route   = [ 'board' => $this->board->id ];

        return [
            'title'          => null === $this->column ? __( 'Default card widgets' ) : __( 'Card widgets: :column', [ 'column' => $this->column->displayLabel() ] ),
            'columnId'       => null === $this->column ? null : (int) $this->column->id,
            'entries'        => $entries,
            'rows'           => array_map( fn ( array $entry ): array => [
                'key'      => $entry['key'],
                'label'    => $catalog[ $entry['key'] ]['label'] ?? $entry['key'],
                'provider' => $catalog[ $entry['key'] ]['provider'] ?? null,
                'missing'  => ! isset( $catalog[ $entry['key'] ] ),
                'fields'   => $this->fields( $entry['key'] ),
            ], $entries ),
            'catalog'        => array_values( array_map( fn ( array $widget ): array => [ ...$widget, 'fields' => $this->fields( $widget['key'] ) ], $catalog ) ),
            'addOptions'     => array_values( array_map(
                static fn ( array $widget ): array => [ 'id' => $widget['key'], 'name' => $widget['label'] ],
                array_filter( $catalog, static fn ( array $widget ): bool => ! in_array( $widget['key'], $used, true ) ),
            ) ),
            'source'         => $this->sourceText( $entries ),
            'preview'        => $valid ? $this->preview( $list ) : null,
            'previewInvalid' => ! $valid,
            'previewSource'  => null === $this->column ? __( 'Uses the first card on the board.' ) : __( 'Uses the first card in this column, or on the board when the column is empty.' ),
            'dragMessages'   => BoardPresenter::dragMessages( 'widgets' ),
            'urls'           => [
                'preview' => KanbanRoutes::url( 'boards.widgets.preview', $route ),
                'save'    => KanbanRoutes::url( 'boards.widgets.update', $route ),
            ],
        ];
    }

    /**
     * The list as it is stored: a plain key for a widget without settings,
     * `{ key, config }` otherwise. For fields the picker renders, empty
     * values are dropped and numbers and booleans cast to what the schema
     * declares; any other setting is kept unchanged.
     *
     * @since 1.0.0
     *
     * @param  array<int, array{key: string, config: array<string, mixed>}>  $entries  The cleaned list.
     *
     * @return array<int, mixed>
     */
    public function storedList( array $entries ): array
    {
        $list = [];

        foreach ( $entries as $entry ) {
            $config   = [];
            $rendered = array_filter( $this->fields( $entry['key'] ), static fn ( array $field ): bool => $field['supported'] );
            $types    = array_column( $rendered, 'type', 'name' );

            foreach ( (array) ( $entry['config'] ?? [] ) as $name => $value ) {
                $type = $types[ $name ] ?? null;

                // Settings the picker has no control for are kept exactly as stored.
                if ( null === $type ) {
                    $config[ $name ] = $value;

                    continue;
                }

                if ( null === $value || '' === $value || ( 'boolean' !== $type && false === $value ) ) {
                    continue;
                }

                $config[ $name ] = match ( true ) {
                    'number' === $type && is_numeric( $value ) => str_contains( (string) $value, '.' ) ? (float) $value : (int) $value,
                    'boolean' === $type                        => (bool) $value,
                    default                                    => $value,
                };
            }

            $list[] = [] === $config ? $entry['key'] : [ 'key' => $entry['key'], 'config' => $config ];
        }

        return $list;
    }

    /**
     * A client-edited list made well-formed: string keys, array config, no
     * repeated widgets.
     *
     * @since 1.0.0
     *
     * @param  mixed  $entries  The list.
     *
     * @return array<int, array{key: string, config: array<string, mixed>}>
     */
    public static function normalize( mixed $entries ): array
    {
        return KanbanWidgetList::normalize( is_array( $entries ) ? $entries : [] );
    }

    /**
     * Registered widgets by key: label (the store's override first) and
     * provider.
     *
     * @since 1.0.0
     *
     * @return array<string, array{key: string, label: string, provider: string}>
     */
    private function catalog(): array
    {
        if ( null !== $this->catalog ) {
            return $this->catalog;
        }

        $registry  = app( KanbanCardWidgetRegistry::class );
        $overrides = KanbanCardWidget::query()->pluck( 'label', 'key' );
        $catalog   = [];

        foreach ( $registry->keys() as $key ) {
            $meta  = $registry->meta( $key );
            $label = $overrides[ $key ] ?? $meta['label'] ?? $registry->get( $key )->label();

            $catalog[ $key ] = [
                'key'      => $key,
                'label'    => (string) ( $label instanceof Closure ? $label() : $label ),
                'provider' => (string) ( $meta['provided_by'] ?? 'ecommerce' ),
            ];
        }

        return $this->catalog = $catalog;
    }

    /**
     * The config fields the picker renders for a widget. Fields of other
     * types are listed with `supported: false`.
     *
     * @since 1.0.0
     *
     * @param  string  $key  Widget key.
     *
     * @return array<int, array{name: string, type: string, label: string, help: string|null, required: bool, options: array<int, array{id: string, name: string}>, supported: bool}>
     */
    private function fields( string $key ): array
    {
        $registry = app( KanbanCardWidgetRegistry::class );
        $widget   = $registry->has( $key ) ? $registry->get( $key ) : null;

        if ( ! $widget instanceof DescribesConfig ) {
            return [];
        }

        return array_values( array_map( static fn ( array $field ): array => [
            'name'      => $field['name'],
            'type'      => $field['type'],
            'label'     => $field['label'],
            'help'      => $field['help'],
            'required'  => $field['required'],
            'options'   => array_values( array_map(
                static fn ( mixed $option ): array => [ 'id' => (string) ( $option['value'] ?? '' ), 'name' => (string) ( $option['label'] ?? $option['value'] ?? '' ) ],
                array_filter( (array) ( $field['options'] ?? [] ), 'is_array' ),
            ) ),
            'supported' => in_array( $field['type'], self::FIELD_TYPES, true ) && ! $field['multiple'],
        ], ConfigSchema::normalize( $widget->configSchema() ) ) );
    }

    /**
     * Which list applies, in words.
     *
     * @since 1.0.0
     *
     * @param  array<int, array{key: string, config: array<string, mixed>}>  $entries  The cleaned list.
     *
     * @return string
     */
    private function sourceText( array $entries ): string
    {
        $boardHasList = [] !== KanbanWidgetList::normalize( $this->board->settings['card_widgets'] ?? [] );

        return match ( true ) {
            null === $this->column && [] === $entries => __( 'No board default: columns without their own widgets use the store default.' ),
            null === $this->column                    => __( 'Columns without their own widgets use this list.' ),
            [] !== $entries                           => __( 'This column uses its own widgets. Remove them all to use the board default.' ),
            $boardHasList                             => __( 'This column has no widgets of its own, so it uses the board default.' ),
            default                                   => __( 'Neither this column nor the board has widgets of its own, so the store default applies.' ),
        };
    }

    /**
     * A card from the board presented with `$list`, or null when the board
     * has no cards the `ap.ecommerce.kanban.cardQuery` filter leaves
     * visible. The preview carries no actions or endpoints.
     *
     * @since 1.0.0
     *
     * @param  array<int, mixed>  $list  The list as it would be stored.
     *
     * @return array<string, mixed>|null
     */
    private function preview( array $list ): ?array
    {
        $board  = $this->board;
        $column = $this->column;
        $cards  = VisibleCards::query( $board )->with( 'order' );
        $cards->orderBy( $cards->qualifyColumn( 'position' ) )->orderBy( $cards->qualifyColumn( 'id' ) );
        $card   = null === $column ? null : ( clone $cards )->where( $cards->qualifyColumn( 'substatus_id' ), $column->substatus_id )->first();
        $card ??= $cards->first();

        if ( null === $card || null === $card->order ) {
            return null;
        }

        $host   = $column ?? $board->columns()->firstWhere( 'substatus_id', $card->substatus_id ) ?? $board->columns()->first();
        $sample = ( $host ?? new KanbanColumn( [ 'board_id' => $board->id, 'substatus_id' => $card->substatus_id ] ) )->replicate();
        $owner  = $board->replicate();

        $sample->id = $host?->id;

        if ( null === $column ) {
            $owner->settings      = [ ...(array) ( $board->settings ?? [] ), 'card_widgets' => $list ];
            $sample->card_widgets = [];
        } else {
            $sample->card_widgets = $list;
        }

        $sample->setRelation( 'board', $owner );

        return [
            ...app( CardPresenter::class )->present( $card, $sample ),
            'actions' => [],
            'urls'    => [ 'detail' => null, 'move' => null, 'moveOptions' => null, 'removal' => null, 'remove' => null ],
        ];
    }
}
