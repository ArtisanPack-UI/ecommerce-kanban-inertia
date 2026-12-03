---
title: Pages
menu_order: 10
meta_description: The Inertia page names the kanban board renders, the routes and controllers behind them, how their props are built, and the resolver convention.
---

# Pages

The board has two pages: the board picker and a board. Each is a controller action that renders one Inertia page by name. The names are stack-neutral: they carry no file extension and no framework, so the same controller serves the React and the Vue board. Everything else on a board (the card slide-out, the "Move to…" dialog, edit mode, the automations panel, the widget picker) is part of the board page, and reads its data from the board's JSON routes.

## Naming

Every page name is `EcommerceKanban/` followed by the screen's path. The path mirrors the ecommerce-kanban-livewire page view the screen ports, so `pages/boards/index.blade.php` becomes `EcommerceKanban/Boards/Index`.

In PHP the names are constants on `ArtisanPackUI\EcommerceKanbanInertia\Inertia\Pages`, and `Pages::isKanbanPage()` tells them apart from your own pages. In TypeScript, `ECOMMERCE_KANBAN_PAGE_PREFIX` and `isEcommerceKanbanPage()` from `@artisanpack-ui/ecommerce-kanban-core` do the same:

```ts
import { isEcommerceKanbanPage } from '@artisanpack-ui/ecommerce-kanban-core';

isEcommerceKanbanPage('EcommerceKanban/Boards/Show'); // true
isEcommerceKanbanPage('EcommerceKanban/'); // false: the prefix alone is not a page
isEcommerceKanbanPage('Dashboard'); // false
```

## Every page

Route names are shown without the `board.route_name_prefix` (`artisanpack.ecommerce.kanban.` by default). Every route is listed in [Routes](../reference/routes.md), and what each screen does in [Usage](../usage.md).

| Page name | `Pages` constant | Controller action | Route name | Props type |
|---|---|---|---|---|
| `EcommerceKanban/Boards/Index` | `BOARDS_INDEX` | `BoardScreenController@index` | `boards.index` | `BoardsIndexPageProps` |
| `EcommerceKanban/Boards/Show` | `BOARDS_SHOW` | `BoardScreenController@show` | `boards.show` | `BoardsShowPageProps` |

Controllers are under `ArtisanPackUI\EcommerceKanbanInertia\Http\Controllers\`. The props types come from `@artisanpack-ui/ecommerce-kanban-core`; see [TypeScript](../reference/typescript.md).

- **`Boards/Index`** needs `kanbanBoard.viewAny`. Unless the URL has `?pick=1`, it doesn't render at all: it redirects to the board the user opened last, or to the only board when there is just one. Its props are the active boards the user may view (with their card counts), `lastBoardId` for the "Last opened" marker, and `createBoardUrl` for the empty state's button (null without the ecommerce admin). See [Board Picker](../usage/board-picker.md).
- **`Boards/Show`** needs `kanbanBoard.view` on the board. A switched-off board is a 404 for anyone who can't edit it. It reads the filter bar from the query string and `?card={order}` to open a card's slide-out. See [Filters](../usage/filters.md) and [Card Detail](../usage/card-detail.md).

## How pages get their props

Each page's props are built by a presenter in `ArtisanPackUI\EcommerceKanbanInertia\Inertia\Presenters\`: `BoardPickerPresenter` for the picker, and `BoardPresenter` for a board, with `BoardEditPresenter` (the `edit` prop) and `CardDrawerPresenter` (the `cardDetail` prop) beside it. A presenter turns the engine's models into plain arrays: labels already translated, dates already formatted for the locale, amounts already formatted for the order's currency, and every URL the page needs, so the front end never builds a route itself. Each card carries its own endpoints (`urls.detail`, `urls.move`, `urls.moveOptions`, `urls.removal`, `urls.remove`), null for what the user may not do.

The presenters pass their data through the `ap.ecommerceKanbanInertia.*` filters, so a satellite changes the props on the server and both front ends see the change: the card actions, the toolbar, the filter controls, the card classes and the widget views. See [Extending](../extending.md).

The board page's top-level props are:

| Prop | What it is |
|---|---|
| `board` | The board's `id`, `key`, `name`, `description` and `isActive` |
| `boards` | The active boards the user may view, for the switcher |
| `pickerUrl` | The picker's URL ("All boards") |
| `toolbar` | Extra header buttons from the `boardToolbar` filter. See [Card and Toolbar Actions](../extending/card-actions.md). |
| `storageKey` | The `localStorage` key the collapsed columns are kept under |
| `can` | `move` (move cards) and `edit` (add and remove cards, edit the board) |
| `columns` | The columns, each with its first page of cards |
| `matchingCards`, `totalCards` | Cards matching the filters, and all cards, for the live region |
| `perColumn`, `maxPerColumn` | Cards a column shows at first (and how many more "Show more" adds), and the most it shows |
| `filters` | The filter bar's values, counts and options, with the satellite `controls` |
| `dragMessages` | The drag-and-drop announcements |
| `edit` | Edit mode's data, or null without `kanbanBoard.update`. See [Editing the Board](../usage/editing-the-board.md). |
| `realtime`, `signatures` | How the board keeps up with changes made elsewhere. See [Real-Time Updates](../realtime.md). |
| `cardDetail` | The slide-out opened by `?card=`, or null |
| `urls` | The board's JSON endpoints: `customers`, `products`, `orderSearch`, `addOrder`, `automations`, `widgets`, `poll`, `refreshCards` and `automationFeedback` |

Every page also receives the `ecommerceKanban` [shared prop](shared-props.md) and Inertia's `errors`. Validation errors from an Inertia visit come back in `errors`, keyed by field, as in any Inertia form.

## Writes and JSON routes

The board's other routes are writes and JSON reads under `boards/{board}`. A write answers an Inertia visit by going back to the page with a [toast](toasts.md), and a JSON request (one that expects JSON and isn't an Inertia visit) with `{ status, message }` plus any data of its own, so a front end can call a write either way. The reads ("Show more", the filter searches, the slide-out, the panels, the poll) always answer JSON. Every route is in [Routes](../reference/routes.md).

## The resolver convention

`@artisanpack-ui/ecommerce-kanban-react` and `@artisanpack-ui/ecommerce-kanban-vue` each export `resolveEcommerceKanbanPage(name)`, built with `createPageResolver()` from `-core`:

```ts
import { createPageResolver } from '@artisanpack-ui/ecommerce-kanban-core';

export const resolveEcommerceKanbanPage = createPageResolver(import.meta.glob('./pages/**/*.tsx'), {
  base: './pages/',
});
```

The rules every front-end package follows:

- **A page file sits at its name's path.** `EcommerceKanban/Boards/Show` is `pages/Boards/Show.tsx` (React) or `pages/Boards/Show.vue` (Vue). The resolver strips the `base` folder and the file extension (`.js`, `.jsx`, `.ts`, `.tsx`, their `.c`/`.m` forms, or `.vue`) from each key. Keys may include or leave out the `EcommerceKanban/` prefix.
- **Each page module default-exports its component.** The resolver unwraps `default`. A module with no default export is returned as it is.
- **An unknown name rejects with `EcommerceKanbanPageNotFoundError`**, whose `pageName` property holds the name and whose message is `No ecommerce kanban page is registered as "…".`, instead of rendering nothing.
- **Pages set their own layout** (see [Layouts](layouts.md)), so a host's resolver needs no board-specific layout code.

## Combining it with your own pages

When the board boots from the entry the install command prints, `resolveEcommerceKanbanPage` is the whole resolver. When it boots from your app's own Inertia entry, send board names to it and everything else to your resolver:

```ts
import { isEcommerceKanbanPage } from '@artisanpack-ui/ecommerce-kanban-core';
import { resolveEcommerceKanbanPage } from '@artisanpack-ui/ecommerce-kanban-react';

createInertiaApp({
  resolve: (name) =>
    isEcommerceKanbanPage(name) ? resolveEcommerceKanbanPage(name) : resolveAppPage(name),
  // ...
});
```

Import from `@artisanpack-ui/ecommerce-kanban-vue` instead for Vue. The full setup, including the root view, is in [Your Own Inertia Entry](../installation/own-inertia-entry.md).
