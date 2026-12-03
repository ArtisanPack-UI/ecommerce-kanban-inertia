---
title: Usage
menu_order: 30
meta_description: What staff can do on the Inertia kanban board, how to link to it, and the behavior every board shares.
---

# Usage

What staff can do on the board, and the behavior every board shares. The screens are the same as ecommerce-kanban-livewire's; here each one is a controller action that renders an Inertia page, which the React or Vue package draws, plus the JSON routes the page calls.

## In this section

- [Board Picker](usage/board-picker.md): choosing a board, switching between boards, and switched-off boards.
- [Moving Cards](usage/moving-cards.md): dragging, "Move to…", exit columns, WIP limits and refused moves.
- [Filters](usage/filters.md): the filter bar, its URL parameters, and restricting which cards people see.
- [Card Detail](usage/card-detail.md): the card slide-out, and adding and removing orders.
- [Editing the Board](usage/editing-the-board.md): reordering, adding, editing and removing columns.
- [Automations](usage/automations.md): the automations panel and the feedback after a move.
- [Card Widget Picker](usage/card-widgets.md): choosing the widgets a column's cards show, and the board default.

## The board at a glance

A board (`EcommerceKanban/Boards/Show`) shows its columns left to right. Each column is one order sub-status on that board, with:

- a colored top border and an icon, from the column or its sub-status;
- the column label;
- the card count, as `n / limit` when the column has a WIP limit, with a warning icon and text at the limit;
- how many cards the filters leave ("3 shown"), when a filter hides some;
- how many automations run when a card moves in (a lightning icon with a count, which opens the [automations panel](usage/automations.md));
- a collapse button. The page remembers collapsed columns per board in the browser, under the board's `storageKey` prop.

Each card shows the order number, the customer, the placed date and the column's [widgets](usage/card-widgets.md), with an actions menu: **Open**, **Move to…**, **Remove from board**, and anything satellites add. A card's menu only offers what the user may do.

A column shows its first `cards.per_column` cards (25 by default). **Show more** reads the column again with that many more, up to 500 cards per column (`BoardPresenter::MAX_CARDS_PER_COLUMN`); then the button goes away. Use the filters to find a card further down.

The header holds the board name and the board switcher, the connection indicator, toolbar buttons from satellites, **Automations**, and, with `kanbanBoard.update`, **Add order** and **Edit board**.

## Board settings: the board and the admin

Boards are engine data, so the admin and the board edit the same records under the same rules.

| Where | What you can change |
| --- | --- |
| The ecommerce admin, **Kanban boards** | The full forms: create, delete, reorder and set the default board; a board's details and routing rules; columns; and creating and editing automations |
| The board's **Edit board** mode | Reorder, add, edit (label, color, icon, WIP limit) and remove columns; choose card widgets for each column and the board default |
| The board's **Automations** panel | List automations, switch them on and off, and delete them |

The board's own editing works without the admin installed. What it can't do on its own is create a board, edit routing rules, or create and edit automations. With `ecommerce-admin-inertia` or `ecommerce-admin-livewire` installed, the board links to the admin's screens for those ("Create board", "Advanced settings", "Add automation", "Edit"). Without an admin, create boards and automations through the engine's REST API.

## Opening the board

The board lives at `/ecommerce-kanban` (the `board.route_prefix` config key). Link to it by route name:

```php
route( 'artisanpack.ecommerce.kanban.boards.index' );
route( 'artisanpack.ecommerce.kanban.boards.show', [ 'board' => $board->id ] );
```

If you changed `board.route_name_prefix` (for example to run [beside the Livewire board](installation/beside-livewire.md)), build the URL with `KanbanRoutes` or `BoardUrls`, so the link follows the prefix and the `boardUrl` filter:

```php
use ArtisanPackUI\EcommerceKanbanInertia\Support\BoardUrls;
use ArtisanPackUI\EcommerceKanbanInertia\Support\KanbanRoutes;

$pickerUrl = KanbanRoutes::url( 'boards.index' );
$boardUrl  = BoardUrls::show( $board, [ 'stale' => 1 ] );
```

`KanbanRoutes::has( $name )` tells you whether a route is registered, which is useful when `board.routes_enabled` may be off. "Kanban" also appears in the ecommerce admin's menu, under Orders, for users who hold `kanbanBoard.viewAny`. Every route is listed in [Routes](reference/routes.md).

## Adding middleware

Every board route runs `board.middleware` (`web` and `auth` by default), then the board's mutation limiter and its own Inertia middleware. Guests are sent to sign in by `auth`. Add your own checks, such as two-factor authentication or `verified`:

```php
// config/artisanpack/ecommerce-kanban-inertia.php
'board' => [
	'middleware' => [ 'web', 'auth', 'verified' ],
],
```

The middleware covers the JSON routes the page calls as well as the pages. See [Authorization](advanced/authorization.md) for the abilities each screen checks.

## Behavior every board shares

- **Shareable URLs.** Filters and the open card (`?card=`) live in the query string, so a link reopens the same view, and Back and Forward work.
- **Every move goes through the engine.** Dragging and "Move to…" both post to the card's move route, which calls the engine's `KanbanBoardService::move()`, so WIP limits, the order status roll-up, the engine's hooks, automations and broadcasting always apply. See [Moving Cards](usage/moving-cards.md).
- **Checked on every request.** Each page load and each JSON route checks the user's abilities again, and every route refuses a user without `kanbanBoard.view` on the board. See [Authorization](advanced/authorization.md).
- **Two kinds of answer.** A write made with an Inertia visit goes back to the page (303) with a toast, and its validation errors land in the page's `errors` prop. The same write sent as JSON (drag-and-drop, dialogs that stay open) answers `{ status, message }` instead. See [Toasts](frontend/toasts.md).
- **Destructive actions run once.** Removing a card from a board, removing a column and deleting an automation first read a one-time token when the confirmation opens, then send it with the DELETE. A second submit with the same token changes nothing ("That action was already submitted. Nothing was changed the second time."), and a token that is no longer valid is refused ("This action has expired. Reload the page and try again.").
- **Rate limits.** Board changes count against the engine's `ecommerce.admin.mutate` limiter (120 a minute per user by default). Page loads and the board's reads are not counted. Over the limit, the change doesn't run: an Inertia visit goes back with an error toast that says when to try again, and a JSON request gets a 429 with `{ message, retry_after }`. See [Advanced](advanced.md).
- **Kept current.** Changes made elsewhere arrive live over Echo or by polling. See [Real-Time Updates](realtime.md).
- **Right to left.** The board follows the app locale's text direction. See [Localization](localization.md).
