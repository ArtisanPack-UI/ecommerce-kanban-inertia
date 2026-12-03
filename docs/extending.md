---
title: Extending
menu_order: 45
meta_description: How satellites and host apps add card actions, toolbar buttons, card widgets, filter controls and layouts to the Inertia kanban board.
---

# Extending

Satellites (print providers, shipping labels, chat notifications) and host applications extend the board from PHP, through filters, and from JavaScript, through client hooks and registries. Nothing here requires publishing views or forking the React or Vue pages.

## In this section

- [Card and Toolbar Actions](extending/card-actions.md): add items to a card's actions menu and buttons to the board header, and handle them in the browser.
- [Card Widgets](extending/card-widgets.md): register widgets with the engine and draw them with your own React or Vue component.
- [Filter Controls](extending/filter-controls.md): add controls to the filter bar and narrow the cards with the engine's card query.
- [Custom Layouts](extending/layouts.md): draw the board pages inside a layout of your own.
- [Client Hooks](extending/client-hooks.md): register components and filter page props and toasts from JavaScript.

Every server filter and action the board fires is listed in the [hooks reference](reference/hooks.md). Every public PHP class and method is in the [PHP API reference](reference/php-api.md), and every `-core` export in the [TypeScript reference](reference/typescript.md).

## Two kinds of extension point

**Server filters and actions** use `artisanpack-ui/hooks`. Every board hook starts with `ap.ecommerceKanbanInertia.`, and `ArtisanPackUI\EcommerceKanbanInertia\Support\Hooks` lists them as constants. Register them with `addFilter()` and `addAction()` from a service provider's `boot()`. Filters change what the server sends: a card's actions, the header's buttons, the filter bar's controls, a card's classes and the client component a widget is drawn with.

```php
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use ArtisanPackUI\Ecommerce\Models\Order;
use ArtisanPackUI\EcommerceKanbanInertia\Support\Authorization;

public function boot(): void
{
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
}
```

A filter receives the value first and must return it. Every extra argument is passed to the callback, so declare only the ones you need. Entries a filter returns in the wrong shape are dropped. A filter that returns something other than an array is ignored, and the board keeps the value the filter was given (the core card actions, the shared props, the root view's entry, or an empty list). Still, always return the value you received, changed or not.

**Client hooks and registries** use `@artisanpack-ui/hooks-js`. The React and Vue boards fire the hooks named in `HOOKS` from `@artisanpack-ui/ecommerce-kanban-core`. `HOOKS.register` hands you the client registries, where you register the React or Vue component for each key your server side names, and `HOOKS.cardAction` and `HOOKS.toolbarAction` tell you when staff choose one of your actions:

```ts
import { addAction } from '@artisanpack-ui/hooks-js';
import { HOOKS } from '@artisanpack-ui/ecommerce-kanban-core';
import PrintStatusWidget from './PrintStatusWidget';

addAction(HOOKS.register, (registries) => {
  registries.widgetViews.register('print-status', PrintStatusWidget);
});
```

Most extensions use both halves: the server decides whether an action, control or widget applies and sends its data, and the client says what happens or which component draws it. See [Client Hooks](extending/client-hooks.md).

## The engine's hooks

Every read and write the board makes goes through the engine, so the engine's kanban hooks apply to the board as they do to the Livewire board:

| Engine hook | What it does on the board | See |
|---|---|---|
| `ap.ecommerce.kanban.cardQuery` | Narrows the cards a board shows, for the filter bar and for who may see which cards | [Filter Controls](extending/filter-controls.md) |
| `ap.ecommerce.kanban.orderTags` | Supplies the tags the filter bar offers | [Filters](usage/filters.md) |
| `ap.ecommerce.kanban.cardMoving` | Vetoes or redirects a move; a veto comes back as a refused move | [Moving Cards](usage/moving-cards.md) |
| `ap.ecommerce.kanban.widgetRendered` | Changes a widget's payload before the board presents it | [Card Widgets](extending/card-widgets.md) |

The engine's `KanbanCardWidgetRegistry` is where card widgets are registered. The others are in the [engine's documentation](https://docs.artisanpackui.dev/ecommerce/home).

## Hooks only see what the viewer may see

The board has been authorized before any hook runs. Cards and columns passed to a hook are ones the viewer may see, and an action or toolbar button that names an `ability` is dropped for viewers who don't hold it. A hook that needs more than that should check abilities itself, with `ArtisanPackUI\EcommerceKanbanInertia\Support\Authorization::allows( $user, 'order.update', $order )` or the engine's `EcommerceAuthorizer`. See [Authorization](advanced/authorization.md).

## Coming from the Livewire board

The extension points match `ecommerce-kanban-livewire`'s, with these differences:

- **Hooks are named `ap.ecommerceKanbanInertia.*`** on the server, in place of `ap.ecommerceKanbanLivewire.*`. The arguments and value shapes are the same. Client hooks are named `ap.ecommerceKanban.*`.
- **`widgetView` returns a client registry key, not a Blade view name.** Register the React or Vue component under that key in the `widgetViews` registry. See [Card Widgets](extending/card-widgets.md).
- **An action's `event` isn't a Livewire event.** The board fires `HOOKS.cardAction` or `HOOKS.toolbarAction` with the event name, and your JavaScript handles it. See [Card and Toolbar Actions](extending/card-actions.md).
- **The `layout` config names a client layout, not a Blade view.** See [Custom Layouts](extending/layouts.md).
- **There are no Blade components or Livewire components to reuse or embed.** The React and Vue boards are built from the ArtisanPack UI design system's components ([React](https://docs.artisanpackui.dev/react/home), [Vue](https://docs.artisanpackui.dev/vue/home)) and the board stylesheet. Build your components from the same pieces and they match. `-core` also gives you the board's translations (`__()`, `trans_choice()`), money helpers (`formatMoney()`, …) and prop types.

## Other hooks

These hooks are documented with the feature they change:

| Hook | Changes | See |
|---|---|---|
| `ap.ecommerceKanbanInertia.sharedProps` | The `ecommerceKanban` prop every page receives | [Shared Props](frontend/shared-props.md) |
| `ap.ecommerceKanbanInertia.layout.viteEntries` | The Vite entries the root view loads | [Root View](frontend/root-view.md#adding-entries) |
| `ap.ecommerceKanbanInertia.boardUrl`, `.pickerUrl` | Where board and picker links point, for a host that serves the pages itself | [Hooks](reference/hooks.md) |
| `ap.ecommerceKanbanInertia.cardClasses` | Extra CSS classes on a card | [Card Widgets](extending/card-widgets.md#styling-whole-cards) |
| `ap.ecommerceKanbanInertia.boardRendered` (action) | Runs after a board page's props are built, with the columns it shows | [Hooks](reference/hooks.md) |
| `ap.ecommerceKanbanInertia.cardMoveFailed` (action) | Runs when a move is refused, with the reason's code | [Hooks](reference/hooks.md) |

## Rules every extension follows

- **Translate labels per request.** Build labels with `__()` inside the filter callback, so they follow the request's locale. On the client, translate with `__()` from `-core`.
- **Links must be safe.** Action and widget links are kept only when they are `http`, `https`, `mailto` or relative. Anything else (`javascript:`, `data:`) is dropped.
- **Use the design system's icon names**, such as `o-printer`. A bare Heroicon name (`printer`) gets the `o-` prefix, and a name with characters other than letters, digits, `.` and `-` is dropped. The React or Vue icon component draws nothing for a name it doesn't know.
- **Decide on the server.** Whether an action, control or widget shows for this viewer is decided on the server. Hiding something on the client is never a check, and every route your JavaScript calls must authorize the request again.
- **Register your client component under the key the server names.** Register in `HOOKS.register`, which fires once before the first board page renders.
