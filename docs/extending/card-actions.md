---
title: Card and Toolbar Actions
menu_order: 10
meta_description: Add items to every card's actions menu and buttons to the board header, and handle them with the cardAction and toolbarAction client hooks.
---

# Card and Toolbar Actions

Add items to every card's actions menu with `ap.ecommerceKanbanInertia.cardActions`, and buttons to the board header with `ap.ecommerceKanbanInertia.boardToolbar`. Both use the same action shape. On the server you say what the action is and who may see it; in the browser you handle it with the `HOOKS.cardAction` or `HOOKS.toolbarAction` client hook, or let it follow a link.

## The action shape

| Key | Required | Meaning |
| --- | --- | --- |
| `key` | Yes | A unique key. See [Unique keys](#unique-keys). |
| `label` | Yes | The visible text. Translate it with `__()`. |
| `icon` | No | A design-system icon name, such as `o-printer`. A bare Heroicon name gets the `o-` prefix; a name with other characters than letters, digits, `.` and `-` is dropped. |
| `ability` | No | `{resource}.{action}`, such as `kanbanBoard.update`. The action is left out for viewers who don't hold it with the board as the subject. For an order-level ability such as `order.update`, check it in your filter callback with the order instead (see the example below). |
| `url` | One of `url` and `event` | A link. Only `http`, `https`, `mailto` and relative URLs are kept. |
| `event` | One of `url` and `event` | A name the board hands to the client hook when the action is chosen |

Strings are trimmed, and an empty one counts as missing. An action with neither a usable `url` nor an `event`, or without a `key` or `label`, is dropped. Each action reaches the page as a `KanbanAction`: `key`, `label`, `icon`, `url` and `event`, the last three `null` when unset. `ability` isn't sent.

With both a `url` and an `event`, a plain click fires the event and a modified click (Ctrl, Cmd, Shift or Alt) opens the link in a new tab, as the core "Open" action does. On macOS, Ctrl-click opens the context menu, so use Cmd-click there. With only a `url`, the action is a link.

Abilities are checked once per board render, not per card. The action itself must check again when it runs.

## Unique keys

The menu keeps one action per key. When two actions share a key, the first one wins and the rest are dropped; the kept action stays where the first action with that key was. The core card actions are protected: a satellite action keyed `open`, `move` or `remove` can't replace the built-in one, even if it comes first in the list. To change what a core action does, give your action its own key, and remove the built-in from the list if you don't want both.

## Card actions

The menu starts with three core actions:

| Key | Label | Ability | Event | Does |
| --- | --- | --- | --- | --- |
| `open` | Open | — | `ec-kb-open-card` | Opens the card slide-out. Its `url` is the board with `?card={order}`, so a modified click opens the card in a new tab. |
| `move` | Move to… | `kanbanCard.move` | `ec-kb-move-card` | Opens "Move to…" |
| `remove` | Remove from board | `kanbanBoard.update` | `ec-kb-remove-card` | Asks before removing the card |

The event names are constants on `ArtisanPackUI\EcommerceKanbanInertia\Support\CardActions` (`OPEN_EVENT`, `MOVE_EVENT`, `REMOVE_EVENT`). The React and Vue boards handle these three themselves.

Add, reorder or remove entries from the filter. It receives the actions, the order, the column the card is in and the board:

```php
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use ArtisanPackUI\Ecommerce\Models\Order;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Authorization;

addFilter( 'ap.ecommerceKanbanInertia.cardActions', function ( array $actions, Order $order, KanbanColumn $column, KanbanBoard $board ): array {
	// `ability` is checked against the board, so check order-level abilities here, with the order.
	if ( Authorization::allows( auth()->user(), 'order.update', $order ) ) {
		$actions[] = [
			'key'   => 'reprint',
			'label' => __( 'Reprint label' ),
			'icon'  => 'o-printer',
			'event' => 'print-labels.reprint',
		];
	}

	return $actions;
} );
```

The filter runs for every card the board shows, including the cards "Show more", the polling fallback and live refreshes load, so keep it cheap.

Return an array. A return value that isn't one is ignored, and the card keeps its core actions. To take a core action away, return the list without it.

## Toolbar actions

`ap.ecommerceKanbanInertia.boardToolbar` starts empty. Its buttons appear in the board header, in the board page's `toolbar` prop. The filter receives the actions, the board and the viewer (`?Authenticatable $user`):

```php
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;

addFilter( 'ap.ecommerceKanbanInertia.boardToolbar', function ( array $actions, KanbanBoard $board ): array {
	$actions[] = [
		'key'     => 'pick-list',
		'label'   => __( 'Pick list' ),
		'icon'    => 'o-printer',
		'ability' => 'order.viewAny',
		'url'     => route( 'pick-lists.show', [ 'board' => $board->id ] ),
	];

	$actions[] = [
		'key'     => 'rush',
		'label'   => __( 'Rush mode' ),
		'icon'    => 'o-bolt',
		'ability' => 'kanbanBoard.update',
		'event'   => 'rush.toggle',
	];

	return $actions;
} );
```

Toolbar actions have no built-in keys, so the first action with a key always wins.

## Handling the event in the browser

When staff choose a card action that isn't one of the core three, the board fires `HOOKS.cardAction` (`ap.ecommerceKanban.cardAction`) with `{ event, orderId, columnId, boardId }`. A toolbar button fires `HOOKS.toolbarAction` (`ap.ecommerceKanban.toolbarAction`) with `{ event, boardId }`. Check `event` and do your work: call your own route, open your own dialog, or reload the board.

```ts
// resources/js/print-labels.ts
import { addAction } from '@artisanpack-ui/hooks-js';
import { HOOKS } from '@artisanpack-ui/ecommerce-kanban-core';
import { router } from '@inertiajs/react';

interface CardActionPayload {
  event: string;
  orderId: number;
  columnId: number;
  boardId: number;
}

addAction(HOOKS.cardAction, ({ event, orderId }: CardActionPayload) => {
  if ('print-labels.reprint' !== event) {
    return;
  }

  router.post(`/print-labels/orders/${orderId}/reprint`, {}, { preserveScroll: true });
});

addAction(HOOKS.toolbarAction, ({ event, boardId }: { event: string; boardId: number }) => {
  if ('rush.toggle' === event) {
    router.post(`/rush/boards/${boardId}/toggle`, {}, { preserveScroll: true });
  }
});
```

Use `@inertiajs/vue3`'s `router` for Vue. Import the module from the board's Vite entry, or add it with the `ap.ecommerceKanbanInertia.layout.viteEntries` filter, so it registers before the board renders. See [Client Hooks](client-hooks.md#where-to-register).

Authorize again in the route the action calls: the menu only hides what a viewer may not use, it doesn't authorize the action.

```php
use ArtisanPackUI\Ecommerce\Models\Order;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Authorization;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Toasts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

public function reprint( Request $request, Order $order ): RedirectResponse
{
	abort_unless( Authorization::allows( $request->user(), 'order.update', $order ), 403 );

	// Queue the reprint.

	Toasts::success( __( 'Label reprint queued.' ) );

	return back( 303 );
}
```

A route that redirects back to a board page with a toast from `Toasts` shows it there, as the board's own writes do. See [Toasts](../frontend/toasts.md).
