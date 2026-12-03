---
title: Routes
menu_order: 40
meta_description: Every board route, with its method, path, name, request, ability, response and rate limit, plus the middleware and publish tags.
---

# Routes

Every board route is a controller action registered from `routes/kanban.php`, so the routes work with `php artisan route:cache`. This page lists all of them.

## Conventions

- **Paths** are relative to `board.route_prefix` (`/ecommerce-kanban` by default).
- **Names** are relative to `board.route_name_prefix` (`artisanpack.ecommerce.kanban.`), the names ecommerce-kanban-livewire uses, so `boards.show` is `artisanpack.ecommerce.kanban.boards.show`. Build them with `KanbanRoutes::name()` or `KanbanRoutes::url()` so a changed prefix is respected.
- **Ids** in a path (`{board}`, `{column}`, `{order}`, `{automation}`) are 1 to 18 digits (`KanbanRoutes::ID_PATTERN`). `{board}` is bound to the engine's `KanbanBoard`, so an unknown board answers `404`.
- **Pages** are Inertia page names. See [Pages](../frontend/pages.md).
- **JSON** routes answer a plain JSON body that a page fetches itself. The `-core` type of each body is named in the table.
- **Writes** answer in one of two ways. An Inertia visit goes back to the page (`303`) with the result as a toast; validation errors come back as Inertia form errors under the key named. Any other request that expects JSON gets `{ status, message, … }` with the status code listed, and validation errors as Laravel's usual `422` JSON.
- **Abilities** are the engine's, checked against the board. See [Authorization](../advanced/authorization.md).

```php
use ArtisanPackUI\EcommerceKanbanInertia\Support\KanbanRoutes;

$boardUrl  = KanbanRoutes::url( 'boards.show', [ 'board' => $board->id ] );
$pickerUrl = KanbanRoutes::url( 'boards.index', [ 'pick' => 1 ] );
```

## Access checks every board route makes

Before anything else, every route under `boards/{board}`:

1. answers `403` when the user doesn't hold `kanbanBoard.view` on the board;
2. answers `404` when the board is switched off (`is_active` false) and the user doesn't hold `kanbanBoard.update` on it, so a switched-off board stays hidden from people who can't edit it;
3. answers `403` ("You are not allowed to do that.") when the user doesn't hold the ability the route needs.

A card the engine's `ap.ecommerce.kanban.cardQuery` filter hides is treated as not on the board. See [Hooks](hooks.md#apecommercekanbancardquery-is-a-visibility-boundary).

## Middleware

Every route runs, in order:

1. `board.middleware` (`[ 'web', 'auth' ]` by default);
2. `ThrottleKanbanMutations`;
3. `HandleKanbanInertiaRequests`.

| Middleware | Alias | What it does |
| --- | --- | --- |
| `Http\Middleware\ThrottleKanbanMutations` | `ecommerce-kanban-inertia.throttle` | Counts writes against the engine's `ecommerce.admin.mutate` limiter. See [Rate limits](#rate-limits). |
| `Http\Middleware\HandleKanbanInertiaRequests` | `ecommerce-kanban-inertia.inertia` | Renders pages into `inertia.root_view`, shares the `ecommerceKanban` prop and switches Inertia's server-side rendering off for the request. It runs last, after any Inertia middleware in your `web` group, so the board's root view wins and your own shared props are kept. |

The route file adds the middleware by class name. The aliases are registered too, for routes you register yourself. They differ from the Livewire board's `ecommerce-kanban.throttle`, so both packages can be installed together.

### Rate limits

Every request that changes data (anything but `GET`, `HEAD` and `OPTIONS`) counts toward the engine's `ecommerce.admin.mutate` limiter, the limiter the ecommerce admin's writes use, 120 a minute per user by default (`artisanpack.ecommerce.rate_limits.admin.mutate.per_user`). Reads aren't counted, and neither are `widgets.preview` and `automation-feedback`: they are `POST`s that change nothing, and opt out with the `ecommerceKanbanRead` route default (`ThrottleKanbanMutations::READ_DEFAULT`).

Over the limit, the write doesn't run:

- an Inertia visit goes back (`303`, with `Retry-After`) with an error toast: "Too many changes in a short time. Try again in :count seconds.";
- any other request gets `429` with `Retry-After` and `{ message, retry_after }`.

When the engine hasn't defined the limiter, nothing is counted.

## Board pages

| Method | Path | Name | Needs | Response |
| --- | --- | --- | --- | --- |
| GET | `/` | `boards.index` | `kanbanBoard.viewAny` | Redirects to the board the user last opened, or to the only board they may view. Otherwise, or with `?pick=1`, page `EcommerceKanban/Boards/Index` (`BoardsIndexProps`): the active boards the user may view, with card counts and the "Last opened" marker. |
| GET | `/boards/{board}` | `boards.show` | `kanbanBoard.view` | Page `EcommerceKanban/Boards/Show` (`BoardsShowProps`). Opening an active board remembers it as the user's last board, in the session. |

`boards.show` reads:

- the filter parameters: `q`, `customer`, `tags[]`, `products[]`, `from`, `to` (placed dates, `Y-m-d`), `stale`, `payment[]`, `fulfillment[]` and `f[{key}]` for [satellite filter controls](../extending/filter-controls.md). See [Filters](../usage/filters.md);
- `card`, an order id. The page then opens with that card's slide-out in its `cardDetail` prop. An order that isn't on the board, is hidden, or that the user may not view (`order.view`) gives `cardDetail: null` and an error toast. See [Card detail](../usage/card-detail.md).

## Columns and cards

These sit under `/boards/{board}`, named under `boards.`.

| Method | Path | Name | Needs | Request | Response |
| --- | --- | --- | --- | --- | --- |
| GET | `columns/{column}/cards` | `columns.cards` | `kanbanBoard.view` | Query: `limit`, and the filter parameters | JSON `ColumnCardsResponse`: `{ column }`, the column with up to `limit` cards. `limit` is at least `cards.per_column` and at most 500. `404` for a column that isn't on the board. Used by Show more. |
| GET | `filters/customers` | `filters.customers` | `kanbanBoard.view` | Query: `search` | JSON `FilterOptionsResponse`: `{ options }`, customers of the board's visible orders |
| GET | `filters/products` | `filters.products` | `kanbanBoard.view` | Query: `search` | JSON `FilterOptionsResponse`: `{ options }`, products in the board's visible orders |
| GET | `orders` | `orders.search` | `kanbanBoard.update` | Query: `q` (up to 100 characters; order number or email) | JSON `OrderSearchResponse`: `{ results, columns }`. `results` holds up to 10 orders that aren't on the board and that the user may view, newest first. `columns` starts with "Entry column (automatic)" (`id: ''`). |
| POST | `cards` | `cards.store` | `kanbanBoard.update` | `AddOrderRequest`: `order` (required), `column` (a column on this board; empty for the entry column) | Adds the order to the board. JSON `AssignmentResponse`: `added` or `unchanged` (already on the board) with `orderId`, or `422` `rejected`. An order that's gone, or that the user may not view, is a validation error on `order`. |
| GET | `cards/{order}/move` | `cards.move-options` | `kanbanCard.move` | Query: `column` (the target; the card's own column by default) | JSON `MoveOptionsResponse`: `{ number, currentColumnId, columnId, columns, cards, cardsTruncated }`. Full columns are `disabled`. `cards` lists up to 50 cards of the target column to place the card after. `404` `rejected` for a card that isn't on the board. |
| POST | `cards/{order}/move` | `cards.move` | `kanbanCard.move` | `MoveCardRequest`: `column` (required), `position` (`top`, `bottom`, `after` or `before`), `after_order` / `before_order` (required with `after` / `before`), `confirmed`, `live_feedback` | Moves the card. JSON `MoveCardResponse`: `{ status: 'moved', orderId, columnIds, toast }` (the two columns to redraw, and one toast for the automations the move ran), or `422` `{ status: 'rejected', message, code }`. An Inertia visit goes back with the toast or an error toast. |
| GET | `cards/{order}/removal` | `cards.removal` | `kanbanBoard.update` | | JSON `RemovalResponse`: `{ number, token }`, a one-time token for the removal. `404` `rejected` for a card that isn't on the board. |
| DELETE | `cards/{order}` | `cards.destroy` | `kanbanBoard.update` | `RemoveCardRequest`: `token` (required) | Removes the card from the board, once. `removed` with `orderId`; `unchanged` when the token was already spent; `422` `expired` for an invalid or expired token; `422` `rejected` when the card is no longer on the board or the engine refuses. |

A move from another column into an exit column (one whose sub-status belongs to the `cancelled`, `refunded` or `failed` order status, `Statuses::EXIT`) needs `confirmed: true`. Without it, the server refuses: an Inertia visit gets a validation error on `confirmed` ("Move order :number to :column?"), and JSON gets `409` `{ status: 'confirm', message, pending: { number, column, status, description } }`. See [Moving cards](../usage/moving-cards.md).

`live_feedback: true` tells the server the page collects the engine's automation broadcasts itself, so the move answers with `toast: null`. Without it, the server reads the automations the move ran from the order's timeline. See [Automation feedback](../realtime/automation-feedback.md).

`code` in a refusal is one of the codes listed in [Hooks](hooks.md#server-actions), and the refusal fires `ap.ecommerceKanbanInertia.cardMoveFailed`.

## Editing the board

| Method | Path | Name | Needs | Request | Response |
| --- | --- | --- | --- | --- | --- |
| POST | `columns` | `columns.store` | `kanbanBoard.update` | `AddColumnRequest`: `substatus_id` (required) | Adds a column for the sub-status. `added` with `columnId`, or `422` `rejected` with the engine's message. |
| PUT | `columns/order` | `columns.reorder` | `kanbanBoard.update` | `ReorderColumnsRequest`: `columns` (every column id, in the new order) | Reorders the columns. JSON `{ status: 'moved' }`, or `409` `rejected` when the list doesn't match the board's columns (they changed meanwhile, so reload). |
| PUT | `columns/{column}` | `columns.update` | `kanbanBoard.update` | `SaveColumnRequest`: `label_override` (up to 255), `color_override` (up to 32), `icon_override` (up to 100), `wip_limit` | Saves the column. Blank values clear the override. `saved` with `columnId`, or `422` `rejected` with the engine's message. `404` for a column that isn't on the board. |
| GET | `columns/{column}/deletion` | `columns.deletion` | `kanbanBoard.update` | | JSON `ColumnDeletionResponse`: `{ label, cards, token, columns }`. `cards` is the column's card count; `columns` are the other columns its cards can move to, each with `exit` and `status`. |
| DELETE | `columns/{column}` | `columns.destroy` | `kanbanBoard.update`, and `kanbanCard.move` with `move_to` | `DeleteColumnRequest`: `token` (required), `move_to` (a column on this board), `confirm_exit` | Removes the column, once, moving its cards to `move_to`. `removed` with `columnId`; `unchanged` for a spent token; `422` `expired` for an invalid token. A column with cards and no `move_to` is a validation error on `move_to`. Moving cards into an exit column needs `confirm_exit`, or it is a validation error on `confirm_exit` (checked before the token is spent). |

See [Editing the board](../usage/editing-the-board.md).

## Card slide-out

| Method | Path | Name | Needs | Request | Response |
| --- | --- | --- | --- | --- | --- |
| GET | `cards/{order}` | `cards.show` | `kanbanBoard.view`, `order.view` | Query: `announced` (the last `announcedState` the page read) | JSON `CardDetailResponse`: the card's order view. `announcement` reads out a change of status or column since `announced`. `404` `rejected` for an order that isn't on the board or is hidden; `403` without `order.view`. |
| GET | `cards/{order}/assignments/columns` | `cards.assignments.columns` | `kanbanBoard.view`, `order.view` | Query: `board` | JSON `AddColumnsResponse`: `{ columns }`, the columns "Add to another board" offers on `board`; empty unless the user may add the order to that board |
| POST | `cards/{order}/assignments` | `cards.assignments.store` | `kanbanBoard.view` here, `kanbanBoard.update` on the target | `AddToBoardRequest`: `board` (required, an active board), `column` (a column on that board; empty for its entry column) | Adds the order to another board. JSON `AddToBoardResponse`: `added` or `unchanged` with `orderId`, or `422` `rejected`. Errors come back on `board` ("Choose a board.") and `column` ("Choose a column on that board."). |

See [Card detail](../usage/card-detail.md).

## Automations

| Method | Path | Name | Needs | Request | Response |
| --- | --- | --- | --- | --- | --- |
| GET | `automations` | `automations.index` | `kanbanBoard.view` | Query: `column` (empty for the whole board) | JSON `AutomationsPanelResponse`: the panel for the board, or the automations into and out of `column`, with `canUpdate`. `404` for a column that isn't on the board. |
| PUT | `automations/{automation}` | `automations.update` | `kanbanBoard.update` | `SetAutomationActiveRequest`: `active` (required, boolean) | Switches the automation on or off. JSON `AutomationWriteResponse`: `saved` with `automationId` and `active`, or `unchanged` when it already was. Repeating the request changes nothing. |
| GET | `automations/{automation}/deletion` | `automations.deletion` | `kanbanBoard.update` | | JSON `AutomationDeletionResponse`: the automation's row and a one-time `token` |
| DELETE | `automations/{automation}` | `automations.destroy` | `kanbanBoard.update` | `DeleteAutomationRequest`: `token` (required) | Deletes the automation, once. `removed` with `automationId`; `unchanged` for a spent token (or when a `deleting` listener kept it); `422` `expired` for an invalid token. |

An automation that isn't on the board answers `404`. A change is broadcast as the engine's board config change, so open boards reload. See [Automations](../usage/automations.md).

## Card widgets

| Method | Path | Name | Needs | Request | Response |
| --- | --- | --- | --- | --- | --- |
| GET | `widgets` | `widgets.show` | `kanbanBoard.update` | Query: `column` (empty for the board default) | JSON `WidgetPickerResponse`: the picker for the saved list |
| POST | `widgets/preview` | `widgets.preview` | `kanbanBoard.update` | `WidgetListRequest`: `column`, `entries` (up to 50) | JSON `WidgetPickerResponse` for the unsaved list, with a `preview` card once its settings are valid. Not counted by the limiter. |
| PUT | `widgets` | `widgets.update` | `kanbanBoard.update` | `WidgetListRequest`: `column`, `entries` (up to 50) | Saves the list through the engine. JSON `WidgetSaveResponse`: `saved` with `columnId`. The engine's messages come back on `entries.{index}.config.{name}`. `404` `rejected` for a column that no longer exists. |

See [Card widget picker](../usage/card-widgets.md).

## Real-time sync

| Method | Path | Name | Needs | Request | Response |
| --- | --- | --- | --- | --- | --- |
| GET | `poll` | `poll` | `kanbanBoard.view` | | JSON `KanbanSignatures`: `{ shape, columns }`, the board's fingerprints for the polling fallback |
| GET | `cards` | `cards.index` | `kanbanBoard.view` | Query: `orders[]` (order ids), and the filter parameters | JSON `CardRefreshResponse`: `{ refresh: false, cards }`, the visible cards of `orders[]` keyed by order id; or `{ refresh: true }` when the page should reload the columns instead (a filter is active, or more than 25 orders were asked for) |
| POST | `automation-feedback` | `automation-feedback` | `kanbanBoard.view` | `order`, `fired[]`, `failed[]` | JSON `AutomationFeedbackResponse`: `{ toast }`, one toast for the automation broadcasts about a card this browser moved, or `null`. Not counted by the limiter. |

See [Real-time updates](../realtime.md).

## Registering the routes yourself

Set `board.routes_enabled` to `false` and the package loads no routes (and adds no admin menu entry). Register your own with the same names under `board.route_name_prefix`, since the board builds every link and endpoint by name with `KanbanRoutes`. Keep the middleware: add `ecommerce-kanban-inertia.throttle` and `ecommerce-kanban-inertia.inertia` after your own, and give `widgets.preview` and `automation-feedback` the `ecommerceKanbanRead` default. Copying `routes/kanban.php` is the simplest start. To keep the package's routes but serve the pages elsewhere, use the `boardUrl` and `pickerUrl` filters instead. See [Hooks](hooks.md#pages-and-layout).

## Publish tags

| Tag | Publishes to | Use it to |
| --- | --- | --- |
| `ecommerce-kanban-inertia-config` | `config/artisanpack/ecommerce-kanban-inertia.php` | Change defaults (the install command does this) |
| `ecommerce-kanban-inertia-views` | `resources/views/vendor/ecommerce-kanban-inertia` | Change the root view (the install command does this) |
| `ecommerce-kanban-inertia-lang` | `lang/vendor/ecommerce-kanban` | Override translations. The Livewire board reads the same folder. |

```bash
php artisan vendor:publish --tag=ecommerce-kanban-inertia-views
```
