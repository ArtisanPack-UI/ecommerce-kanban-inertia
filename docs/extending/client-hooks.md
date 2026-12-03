---
title: Client Hooks
menu_order: 50
meta_description: The Inertia kanban board's JavaScript hooks, the widgetViews and layouts registries, and the pageProps, toast and action hooks, with React and Vue examples.
---

# Client Hooks

The React and Vue boards fire hooks with `@artisanpack-ui/hooks-js`, so satellites and hosts extend them from JavaScript the way the `ap.ecommerceKanbanInertia.*` filters extend the server. Use them to register the components that draw your widgets and layouts, to handle your card and toolbar actions, and to adjust page props and toasts before they show.

## Hook names

The names are in `HOOKS`, exported by `@artisanpack-ui/ecommerce-kanban-core`. Every client hook starts with `CLIENT_HOOK_PREFIX`, `ap.ecommerceKanban.`. The server's hooks start with `ap.ecommerceKanbanInertia.` instead, so the two never collide.

| Constant | Hook | Kind | Arguments | Returns |
| --- | --- | --- | --- | --- |
| `HOOKS.register` | `ap.ecommerceKanban.register` | Action | `registries: EcommerceKanbanRegistries<TComponent>` | Nothing |
| `HOOKS.pageProps` | `ap.ecommerceKanban.pageProps` | Filter | `props`, `pageName: string` | The props |
| `HOOKS.toast` | `ap.ecommerceKanban.toast` | Filter | `toast: KanbanToast` | The toast, or `null` to drop it |
| `HOOKS.cardAction` | `ap.ecommerceKanban.cardAction` | Action | `{ event, orderId, columnId, boardId }` | Nothing |
| `HOOKS.toolbarAction` | `ap.ecommerceKanban.toolbarAction` | Action | `{ event, boardId }` | Nothing |

`EcommerceKanbanHookName` is the type of any value in `HOOKS`.

**Since:** 1.0.0

### `HOOKS.register`

Fired once, before the first board page renders, with the client registries. Register every component here.

### `HOOKS.pageProps`

Applied to every board page's props before the page renders, with the page name (`EcommerceKanban/Boards/Show`). Return the props, changed or not. Return a new object rather than changing the one you're given.

### `HOOKS.toast`

Applied to each toast (`KanbanToast`: `title`, `description`, `color` and the optional `duration`) before it's shown, whether it came from the server in `ecommerceKanban.toasts` or was raised in the browser. Return the toast, a changed copy, or `null` to drop it. See [Toasts](../frontend/toasts.md).

### `HOOKS.cardAction`

Fired when staff choose a card action that isn't one of the board's own (`open`, `move`, `remove`), with the action's `event`, the card's `orderId` and `columnId`, and the `boardId`. See [Card and Toolbar Actions](card-actions.md#handling-the-event-in-the-browser).

### `HOOKS.toolbarAction`

Fired when staff press a header button from the `ap.ecommerceKanbanInertia.boardToolbar` filter that has an `event`, with the `event` and the `boardId`.

## Where to register

`@artisanpack-ui/hooks-js` keeps one set of hooks per page, shared by every copy of the package, so a callback you add from any module reaches the board. It only has to be added before the board fires the hook. Put your callbacks in a module and import it at the top of the board's Vite entry, before `createInertiaApp()` runs:

```tsx
// resources/js/ecommerce-kanban.tsx
import '@artisanpack-ui/ecommerce-kanban-core/kanban.css';
import './ecommerce-kanban-extensions';
import { createInertiaApp } from '@inertiajs/react';
import { resolveEcommerceKanbanPage } from '@artisanpack-ui/ecommerce-kanban-react';
import { createRoot } from 'react-dom/client';

createInertiaApp({
  resolve: (name) => resolveEcommerceKanbanPage(name),
  setup({ el, App, props }) {
    createRoot(el).render(<App {...props} />);
  },
});
```

A satellite ships its registration module and tells the host to import it the same way, or adds it as its own entry with the `ap.ecommerceKanbanInertia.layout.viteEntries` filter, which the root view loads before the page renders. If the host boots the board from its own entry, import the module in that entry. See [Installation](../installation.md). Install `@artisanpack-ui/hooks-js` if your package doesn't have it yet:

```bash
npm install @artisanpack-ui/hooks-js
```

## The client registries

`HOOKS.register` hands you an `EcommerceKanbanRegistries<TComponent>`, where `TComponent` is your stack's component type. Each registry maps the key the server names to the component that draws it:

| Registry | Draws | The server names the key in | Built-in keys |
| --- | --- | --- | --- |
| `widgetViews` | Card widgets | The widget's `view`: its key in the engine's `KanbanCardWidgetRegistry`, or what the `widgetView` filter returns (see [Card Widgets](card-widgets.md)) | None: a widget with no registered view draws the generic badge |
| `layouts` | Page layouts | `ecommerceKanban.layout.name`, from the `layout` config (see [Custom Layouts](layouts.md)) | `standalone`, drawn for any name with nothing registered |

The server decides what a card shows and which layout a page uses, and sends the key. The client registry only says which component draws a key. A key with no registered component falls back to the board's own drawing (the generic badge, or the standalone layout), and a component registered for a key the server never sends never shows.

### Registry methods

Every registry is a `ClientRegistry<TComponent>`:

| Method | Returns | What it does |
| --- | --- | --- |
| `register( key, component, options? )` | `void` | Adds an entry, or replaces the one with the same key. `options.position` sets the sort order (default 100; built-in entries use 10, 20, 30, …). |
| `unregister( key )` | `void` | Removes an entry |
| `has( key )` | `boolean` | Whether an entry is registered |
| `get( key )` | `RegistryEntry \| undefined` | One entry: `{ key, component, position }` |
| `all()` | `RegistryEntry[]` | Every entry, by position then key, as the PHP registries sort |

`register()` throws a `RegistryError` for an empty key or a missing component. The board looks entries up by key, so `position` only orders `all()`.

### Creating registries

`createRegistries()` returns a fresh, empty `EcommerceKanbanRegistries`, built from `createClientRegistry()`. The React and Vue boards use them to build the set they hand to `HOOKS.register`. You only need them in tests of your registration module:

```ts
import { doAction } from '@artisanpack-ui/hooks-js';
import { HOOKS, createRegistries } from '@artisanpack-ui/ecommerce-kanban-core';
import './ecommerce-kanban-extensions';

const registries = createRegistries();

doAction(HOOKS.register, registries);

registries.widgetViews.has('print-status'); // true
```

## React example

```tsx
// resources/js/ecommerce-kanban-extensions.tsx
import type { ComponentType } from 'react';
import { addAction, addFilter } from '@artisanpack-ui/hooks-js';
import { HOOKS, __ } from '@artisanpack-ui/ecommerce-kanban-core';
import type { EcommerceKanbanRegistries, KanbanToast } from '@artisanpack-ui/ecommerce-kanban-core';
import PrintStatusWidget from './print-provider/PrintStatusWidget';
import StaffLayout from './layouts/StaffLayout';

addAction(HOOKS.register, (registries: EcommerceKanbanRegistries<ComponentType<any>>) => {
  registries.widgetViews.register('print-status', PrintStatusWidget);
  registries.layouts.register('staff', StaffLayout);
});

addFilter(HOOKS.toast, (toast: KanbanToast): KanbanToast | null => {
  if ('warning' !== toast.color || null !== toast.description) {
    return toast;
  }

  return { ...toast, description: __('Reload the page and try again.') };
});
```

## Vue example

```ts
// resources/js/ecommerce-kanban-extensions.ts
import type { Component } from 'vue';
import { addAction, addFilter } from '@artisanpack-ui/hooks-js';
import { HOOKS } from '@artisanpack-ui/ecommerce-kanban-core';
import type { BoardsShowProps, EcommerceKanbanRegistries } from '@artisanpack-ui/ecommerce-kanban-core';
import PrintStatusWidget from './print-provider/PrintStatusWidget.vue';

addAction(HOOKS.register, (registries: EcommerceKanbanRegistries<Component>) => {
  registries.widgetViews.register('print-status', PrintStatusWidget);
});

addFilter(HOOKS.pageProps, (props: Record<string, unknown>, pageName: string) => {
  if ('EcommerceKanban/Boards/Show' !== pageName) {
    return props;
  }

  const { toolbar } = props as unknown as BoardsShowProps;

  return {
    ...props,
    toolbar: toolbar.filter((action) => 'rush' !== action.key),
  };
});

addAction(HOOKS.cardAction, ({ event, orderId }: { event: string; orderId: number }) => {
  if ('print-labels.reprint' === event) {
    window.open(`/print-labels/orders/${orderId}`, '_blank', 'noopener');
  }
});
```

## Rules for client hooks

- **Never decide on the client what staff may see or do.** A filter can hide something, but the browser already has whatever the server sent. Decide on the server, and check every request on the server.
- **Keep filters fast and pure.** `HOOKS.pageProps` runs for every page, and both filters run before something renders.
- **Translate with `-core`.** Use `__()` and `trans_choice()` from `@artisanpack-ui/ecommerce-kanban-core`, so your strings follow the board's locale.
- **Pass a priority when order matters.** `addAction()` and `addFilter()` take a priority as their third argument; lower runs first, and the default is 10. See the [hooks-js docs](https://docs.artisanpackui.dev/hooks-js/home).
