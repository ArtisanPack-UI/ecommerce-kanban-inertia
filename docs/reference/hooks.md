---
title: Hooks
menu_order: 20
meta_description: Every server filter and action the Inertia kanban board fires, its client hooks, and the hooks from other packages it uses.
---

# Hooks

Every filter and action the board fires on the server, the client hooks the React and Vue boards fire, and the hooks from other packages the board uses.

Register server hooks with `addFilter()` and `addAction()` from `artisanpack-ui/hooks`, usually in a service provider's `boot()`. A filter gets the value first and must return it; every other argument is passed too, so declare only the ones you need. The names are constants on `ArtisanPackUI\EcommerceKanbanInertia\Support\Hooks`. Hooks run only after the board has been authorized for the viewer, so they never see a board the viewer can't open.

Register client hooks with `addAction()` and `addFilter()` from `@artisanpack-ui/hooks-js`. The names are in `HOOKS` from `@artisanpack-ui/ecommerce-kanban-core`.

The server hooks keep ecommerce-kanban-livewire's names and arguments, with the `ap.ecommerceKanbanInertia.` prefix instead of `ap.ecommerceKanbanLivewire.`. A satellite that extends the Livewire board extends this one the same way, except that `widgetView` names a client component key instead of a Blade view. Every hook here is **Since:** 1.0.0.

## Server filters

### Pages and layout

| Filter | Constant | Arguments | Return | Applied when | Docs |
| --- | --- | --- | --- | --- | --- |
| `ap.ecommerceKanbanInertia.sharedProps` | `SHARED_PROPS` (`SharedProps::FILTER`) | `array $props` (`locale`, `direction`, `routes`, `layout`, `toasts`), `Request $request` | The `ecommerceKanban` prop. Add keys; keep the ones there. A non-array is ignored. | Every board page response | [Shared props](../frontend/shared-props.md) |
| `ap.ecommerceKanbanInertia.layout.viteEntries` | `VITE_ENTRIES` | `array $entries` (`[ inertia.entry ]`) | Vite entry paths. Empty and non-string entries are dropped; an empty array loads nothing; a single path string is loaded on its own; any other non-array is ignored. | Rendering the root view | [Root view](../frontend/root-view.md) |
| `ap.ecommerceKanbanInertia.boardUrl` | `BOARD_URL` | `?string $url` (the `boards.show` URL, or `null` when that route isn't registered), `KanbanBoard $board`, `array $query` (such as `[ 'card' => 1004 ]`) | The board's URL, or `null` for none. An empty string means `null`. | Every link to a board: the board picker, the switcher, the redirect from the picker, and a card's "Open" action | [Pages](../frontend/pages.md) |
| `ap.ecommerceKanbanInertia.pickerUrl` | `PICKER_URL` | `?string $url` (the `boards.index` URL with `?pick=1`, or `null` when that route isn't registered) | The picker's URL, or `null` for none | Building the layout's brand link (`layout.pickerUrl`) | [Layouts](../frontend/layouts.md) |

Use the URL filters when you serve the board pages from your own routes, so every link goes there.

### Cards

| Filter | Constant | Arguments | Return | Applied when | Docs |
| --- | --- | --- | --- | --- | --- |
| `ap.ecommerceKanbanInertia.cardActions` | `CARD_ACTIONS` (`CardActions::FILTER`) | `array $actions` (the core `open`, `move` and `remove`), `Order $order`, `KanbanColumn $column`, `KanbanBoard $board` | Actions: `key`, `label`, optional `icon` and `ability`, and a `url`, an `event`, or both. A non-array is ignored, keeping the core actions | Presenting each card, and each card the board refreshes | [Card and toolbar actions](../extending/card-actions.md) |
| `ap.ecommerceKanbanInertia.cardClasses` | `CARD_CLASSES` (`CardPresenter::CLASSES_FILTER`) | `array $classes` (empty), `Order $order`, `KanbanColumn $column`, `KanbanBoard $board` | Extra CSS classes on the card. Strings only; each is split on whitespace, and repeats are dropped. | Presenting each card | [Card and toolbar actions](../extending/card-actions.md) |
| `ap.ecommerceKanbanInertia.widgetView` | `WIDGET_VIEW` (`WidgetViews::FILTER`) | `?string $view` (`null`), `string $key` (the widget's key), `array $payload` (the engine's widget payload) | The client `widgetViews` registry key that draws this widget, or `null` to use the widget's own key. Surrounding spaces are trimmed. | Presenting each widget on a card, and each widget in the widget picker's preview | [Card widgets](../extending/card-widgets.md) |

Action entries are checked on the server before they are sent:

- An action needs a non-empty `key` and `label`, and a `url`, an `event`, or both. `url` must be `http(s)`, `mailto:` or relative; anything else is dropped, and an action left with neither is dropped.
- An action with an `ability` is dropped unless the viewer holds it on the board.
- `icon` is a design-system icon name, such as `o-printer`.
- Keys are unique: the first action with a key wins, and a later action can't take over a core key (`open`, `move`, `remove`).
- The board handles the core actions itself. Choosing any other action with an `event` fires the `HOOKS.cardAction` client hook; with a `url`, a plain click fires the event and a modified click follows the link.

### Board

| Filter | Constant | Arguments | Return | Applied when | Docs |
| --- | --- | --- | --- | --- | --- |
| `ap.ecommerceKanbanInertia.boardToolbar` | `BOARD_TOOLBAR` (`BoardToolbar::FILTER`) | `array $actions` (empty), `KanbanBoard $board`, `?Authenticatable $user` | Header buttons, in the card action shape and checked the same way. Pressing one fires the `HOOKS.toolbarAction` client hook with `{ event, boardId }`. | Building the board page's header | [Card and toolbar actions](../extending/card-actions.md) |
| `ap.ecommerceKanbanInertia.filters` | `FILTERS` (`FilterControls::FILTER`) | `array $controls` (empty), `KanbanBoard $board` | Extra filter bar controls: `key`, `label`, `type` (`toggle`, `select` or `text`; `text` when missing) and, for `select`, `options` (each `id` and `name`, or `value` and `label`) | Building the filter bar | [Filter controls](../extending/filter-controls.md) |

A filter control is dropped when its `key` doesn't match `^[a-z][a-z0-9_]{0,39}$` or is one of the engine's built-in filter keys (`KanbanCardFilters::KEYS`: `search`, `customer_id`, `tags`, `tag_match`, `product_ids`, `placed_from`, `placed_to`, `moved_before`, `stale`, `payment_status`, `fulfillment_status`), its label is empty, its type is unknown, or a `select` has no options. The first control with a key wins. A control only draws the input: its value travels in the URL as `f[{key}]` and reaches the engine as `KanbanCardFilters::$extra[{key}]`. Pair it with the engine's `ap.ecommerce.kanban.cardQuery` filter, which gets those filters, to change which cards match.

## Server actions

| Action | Constant | Arguments | Fired when |
| --- | --- | --- | --- |
| `ap.ecommerceKanbanInertia.boardRendered` | `BOARD_RENDERED` | `KanbanBoard $board`, `array $columns` (the presented columns, with their cards), `?Authenticatable $user` | After a board page's props are built: each full or partial Inertia visit to `boards.show`, including filter changes and the reload after a write. The JSON reads (Show more, the card refresh, polling) don't fire it. Keep it cheap. |
| `ap.ecommerceKanbanInertia.cardMoveFailed` | `CARD_MOVE_FAILED` | `string $code`, `?Order $order`, `?KanbanColumn $column` (the target, `null` when it isn't on the board), `KanbanBoard $board`, `?Authenticatable $user` | When the board refuses a move or the engine rejects it, before the refusal is answered |

`$code` is one of `wip-limit-reached`, `invalid-status-transition`, `incompatible-column`, `move-rejected`, `not-on-board`, `column-not-on-board`, `no-entry-column` or `unknown`. See [Moving cards](../usage/moving-cards.md). A move that only needs the exit-column confirmation isn't a failure, and a drop the browser refuses before sending it never reaches the server.

The card slide-out, the automations panel, the widget picker and real-time sync fire no hooks of their own, as in the Livewire board.

## Client hooks

The React and Vue boards fire these with `@artisanpack-ui/hooks-js`. The names are properties of `HOOKS`, and all start with `CLIENT_HOOK_PREFIX` (`ap.ecommerceKanban.`).

| Hook | Constant | Type | Arguments | Return | Fired when | Docs |
| --- | --- | --- | --- | --- | --- | --- |
| `ap.ecommerceKanban.register` | `HOOKS.register` | Action | `registries: EcommerceKanbanRegistries` (`widgetViews`, `layouts`) | None | Once, before the first board page renders | [Client hooks](../extending/client-hooks.md) |
| `ap.ecommerceKanban.pageProps` | `HOOKS.pageProps` | Filter | `props` (the page's props), `pageName: string` (such as `EcommerceKanban/Boards/Show`) | The props | Before every board page renders | [Client hooks](../extending/client-hooks.md) |
| `ap.ecommerceKanban.toast` | `HOOKS.toast` | Filter | `toast: KanbanToast` (`title`, `description`, `color`, optional `duration`) | The toast, or `null` to drop it | Before each toast is shown | [Toasts](../frontend/toasts.md) |
| `ap.ecommerceKanban.cardAction` | `HOOKS.cardAction` | Action | `{ event, orderId, columnId, boardId }` | None | A card action from `cardActions` other than `open`, `move` and `remove` is chosen | [Card and toolbar actions](../extending/card-actions.md) |
| `ap.ecommerceKanban.toolbarAction` | `HOOKS.toolbarAction` | Action | `{ event, boardId }` | None | A header button from `boardToolbar` is pressed | [Card and toolbar actions](../extending/card-actions.md) |

Register a component under `HOOKS.register` with the key the server names:

| Registry | Server key from |
| --- | --- |
| `widgetViews` | A widget's `view`: its key in the engine's `KanbanCardWidgetRegistry`, or what `ap.ecommerceKanbanInertia.widgetView` returns |
| `layouts` | `ecommerceKanban.layout.name`: the `layout` config key, or `standalone` / `admin` |

A widget view or layout with nothing registered falls back to the generic widget badge or the standalone layout.

## Hooks from other packages

Every read and write goes through the engine's services, so the engine's kanban hooks apply to the board the same way they apply to the Livewire board and the REST API.

| Hook | Owner | Type | How the board uses it |
| --- | --- | --- | --- |
| `ap.ecommerce.kanban.cardQuery` | `artisanpack-ui/ecommerce` | Filter: `Builder $query`, `KanbanCardFilters $filters`, `KanbanBoard $board` | Decides which cards a board shows. The board applies it on every card path (see [below](#apecommercekanbancardquery-is-a-visibility-boundary)). |
| `ap.ecommerce.kanban.orderTags` | `artisanpack-ui/ecommerce` | Filter: `array $tags`, `Order $order` | **Applied by the board** when it builds the Tags filter's options, so tags your filter adds or removes show there the same way they do on cards. |
| `ap.ecommerce.kanban.cardMoving` | `artisanpack-ui/ecommerce` | Filter | Can block a move. The board answers a blocked move with "This move was blocked." (`move-rejected`) and fires `cardMoveFailed`. |
| `ap.ecommerce.kanban.widgetRendered` | `artisanpack-ui/ecommerce` | Filter | Changes a widget's payload before the board presents it. |
| `ap.ecommerce.kanban.cardRelations` | `artisanpack-ui/ecommerce` | Filter: `array $relations` | The relations eager-loaded with each card's order, for widgets that read more. |
| `ap.ecommerce.kanban.automationFired` | `artisanpack-ui/ecommerce` | Action | Fired by the engine for each automation a move runs. The board's automation feedback toast reports them. |

Other engine kanban hooks (`cardMoved`, `boardAssignmentAdded`, `boardAssignmentRemoved`, `routingBoards`, `updatableOrderFields`, …) run as usual. See the [ecommerce engine docs](https://docs.artisanpackui.dev/ecommerce/home).

### `ap.ecommerce.kanban.cardQuery` is a visibility boundary

The board applies the engine's `cardQuery` filter on every card path, not only when it lists cards, through `Queries\VisibleCards` and the engine's `KanbanCardQuery`. A card the filter hides is:

- left out of the columns, the visible and matching counts, Show more and the card refresh;
- refused for moves, "Move to…" and "Remove from board" (`not-on-board`);
- not opened by the card slide-out, including `?card={order}` on the board URL;
- left out of the Customer, Products and Tags filter options, the widget picker's preview and the board picker's card counts.

The board applies the filter with its own filter bar cleared, so a hidden card stays hidden whatever the viewer filters by. A column's WIP total (`count`) still includes hidden cards, because the engine enforces WIP limits against every card: the number shows, but no hidden card's content does. See [Filters](../usage/filters.md).

## Examples

### Add a card action

```php
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use ArtisanPackUI\Ecommerce\Models\Order;

addFilter( 'ap.ecommerceKanbanInertia.cardActions', function ( array $actions, Order $order, KanbanColumn $column, KanbanBoard $board ): array {
	$actions[] = [
		'key'     => 'reprint',
		'label'   => __( 'Reprint label' ),
		'icon'    => 'o-printer',
		'ability' => 'order.update',
		'event'   => 'print-provider.reprint',
	];

	return $actions;
} );
```

Then handle the event in the browser:

```ts
import { addAction } from '@artisanpack-ui/hooks-js';
import { HOOKS } from '@artisanpack-ui/ecommerce-kanban-core';

addAction(HOOKS.cardAction, ({ event, orderId }) => {
  if (event === 'print-provider.reprint') {
    reprintLabel(orderId);
  }
});
```

### Highlight large orders

```php
use ArtisanPackUI\Ecommerce\Models\Order;

addFilter( 'ap.ecommerceKanbanInertia.cardClasses', function ( array $classes, Order $order ): array {
	return $order->total_amount > 50_000 ? [ ...$classes, 'shop-card-large' ] : $classes;
} );
```

The board doesn't style classes it doesn't know. Add a rule to a stylesheet you load (see `layout.viteEntries`), built on the card's `ec-kb-card` class and the design system's tokens:

```css
.ec-kb-card.shop-card-large {
  border-inline-start: 4px solid var(--apui-color-warning);
}
```

### Draw a widget with your own component

```php
addFilter( 'ap.ecommerceKanbanInertia.widgetView', function ( ?string $view, string $key ): ?string {
	return 'print-status' === $key ? 'print-provider.status' : $view;
} );
```

```ts
import { addAction } from '@artisanpack-ui/hooks-js';
import { HOOKS } from '@artisanpack-ui/ecommerce-kanban-core';
import PrintStatusWidget from './PrintStatusWidget';

addAction(HOOKS.register, (registries) => {
  registries.widgetViews.register('print-provider.status', PrintStatusWidget);
});
```

### Load your own stylesheet in the root view

```php
addFilter( 'ap.ecommerceKanbanInertia.layout.viteEntries', function ( array $entries ): array {
	return [ 'resources/css/app.css', ...$entries ];
} );
```

### Log refused moves

```php
use ArtisanPackUI\Ecommerce\Models\Order;
use Illuminate\Support\Facades\Log;

addAction( 'ap.ecommerceKanbanInertia.cardMoveFailed', function ( string $code, ?Order $order ): void {
	Log::info( 'Kanban move refused', [ 'code' => $code, 'order' => $order?->id ] );
} );
```
