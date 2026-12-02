---
title: Front End
menu_order: 40
meta_description: Stack-neutral page names, the page-resolver convention, the root view and the shared props of the Inertia kanban board.
---

# Front End

The Composer package renders Inertia pages by name, and the React and Vue packages draw them. This page describes the contract between them: what a page is called, how a front end finds it, and what every page receives.

## Page names

Every board page name is `EcommerceKanban/` followed by the screen's path. The path mirrors the ecommerce-kanban-livewire page view the screen ports:

| Livewire page view | Route | Inertia page |
|---|---|---|
| `pages/boards/index.blade.php` | `boards.index` | `EcommerceKanban/Boards/Index` |
| `pages/boards/show.blade.php` | `boards.show` | `EcommerceKanban/Boards/Show` |

The names carry no stack and no file extension, so one controller serves both front ends. In PHP they are constants on `ArtisanPackUI\EcommerceKanbanInertia\Inertia\Pages`; in TypeScript, `isEcommerceKanbanPage()` tells them apart from the host's pages.

## The resolver convention

`@artisanpack-ui/ecommerce-kanban-react` and `@artisanpack-ui/ecommerce-kanban-vue` each export `resolveEcommerceKanbanPage(name)`, built with `createPageResolver()` from `-core`:

```ts
import { createPageResolver } from '@artisanpack-ui/ecommerce-kanban-core';

export const resolveEcommerceKanbanPage = createPageResolver(
    import.meta.glob('./pages/**/*.tsx'),
    { base: './pages/' },
);
```

The rules every front-end package follows:

- **A page file sits at its name's path.** `EcommerceKanban/Boards/Show` is `pages/Boards/Show.tsx` (React) or `pages/Boards/Show.vue` (Vue). The resolver strips the `base` folder and the file extension from each key; keys may include or leave out the `EcommerceKanban/` prefix.
- **Each page module default-exports its component.** The resolver unwraps `default`.
- **An unknown name rejects with `EcommerceKanbanPageNotFoundError`**, which carries the name, instead of rendering nothing.
- **Pages set their own layout**, so a host's resolver needs no board-specific layout code.

A host that serves the board from its own entry combines the two resolvers:

```ts
resolve: (name) => isEcommerceKanbanPage(name) ? resolveEcommerceKanbanPage(name) : resolveAppPage(name),
```

## The root view

Board pages render into `ecommerce-kanban-inertia::app` (the `inertia.root_view` config key). It:

- sets `lang` and `dir` on `<html>` from the app locale, so right-to-left languages mirror;
- loads the Vite entry in `inertia.entry`, with React Refresh when `inertia.stack` is `react`;
- embeds the locale's translations as JSON in `<script type="application/json" id="ecommerce-kanban-translations">`.

The translations are sent once, with the first page. Inertia visits between board pages don't resend them. A root view of your own needs the same element:

```blade
<script type="application/json" id="ecommerce-kanban-translations">{!! \ArtisanPackUI\EcommerceKanbanInertia\Support\Translations::json() !!}</script>
```

The board's routes run their own Inertia middleware after your `web` group, so the board's root view wins and your app's shared props are kept.

## Translations

The board's strings are English keys, shared with the Livewire board. Call `loadTranslations()` once in the entry (the React and Vue packages do it for you), then use `__()` and `trans_choice()` from `-core`:

```ts
import { __, trans_choice } from '@artisanpack-ui/ecommerce-kanban-core';

__('Kanban boards');
__(':column is at its WIP limit.', { column: 'Packing' });
trans_choice(':count card|:count cards', count, { count });
```

Replacements and plural rules follow Laravel's, so a string reads the same in PHP and JavaScript.

## Shared props

Every board page receives `ecommerceKanban` (typed as `EcommerceKanbanSharedProps`) besides its own props:

| Prop | Type | What it is |
|---|---|---|
| `locale` | `string` | The app locale, such as `pt_BR` |
| `direction` | `'ltr' \| 'rtl'` | The locale's text direction |
| `routes.namePrefix` | `string` | The route-name prefix, such as `artisanpack.ecommerce.kanban.` |
| `routes.base` | `string` | The board picker URL |
| `layout.name` | `string` | The layout to draw: `standalone`, `admin`, or a host's own |
| `layout.pickerUrl` | `string \| null` | Where the brand links (the picker, always listing); null leaves the brand unlinked |
| `toasts` | `KanbanToast[]` | Toasts queued by the previous request, shown once |

Feature areas add their own keys as they are ported; the `ap.ecommerceKanbanInertia.sharedProps` filter adds more. Type a page's props with `KanbanPageProps<TProps>`.

## The board page

`EcommerceKanban/Boards/Show` receives the board, the switcher's boards, the header toolbar, the columns with their first page of cards, the filter bar's values and options, what the user `can` do, the drag announcements and the endpoints of the JSON routes (typed as `BoardsShowProps`). Each card carries its own endpoints (`urls.detail`, `urls.move`, `urls.moveOptions`, `urls.removal`, `urls.remove`), null for what the user may not do.

- **Filters** live in the URL, with ecommerce-kanban-livewire's parameter names (`q`, `customer`, `tags[]`, `products[]`, `from`, `to`, `stale`, `payment[]`, `fulfillment[]`, `f[key]`). Change them with an Inertia visit to the same page (`preserveState`). The customer and product comboboxes search `urls.customers` and `urls.products` as their text changes.
- **Show more** reads the column's `urls.cards` with `limit` (the cards shown plus `perColumn`, at most `maxPerColumn`) and the current filter parameters, and replaces the column.
- **Moving a card** posts a `MoveCardPayload` to the card's `urls.move`. Before a move into an `exit` column from another column, confirm with the column's `label` and `status` ("Move order :number to :column?"), then send `confirmed: true`; the server refuses an unconfirmed one (a `confirmed` validation error for an Inertia visit, a 409 `confirm` answer in JSON). Drag-and-drop posts JSON and reverts the card when the answer is `rejected`.
- **Add order** searches `urls.orderSearch` and posts to `urls.addOrder`. **Remove from board** reads the card's `urls.removal` when the confirmation opens and sends its `token` with the DELETE.
- **Card widgets** are drawn by the component registered under the widget's `view` in the `widgetViews` registry, or the generic badge (its `color`, `icons`, `toneText`, `tooltip`, `href`) when there is none.
- **Edit board** mode is the page's own state, offered when `edit` is set (the user holds `kanbanBoard.update`). It lists each column's form and endpoints, the sub-statuses "Add column" can use, the column drag announcements and the admin's "Advanced settings" link. Reordering (a header drop, or moving a column left or right) puts every column id in a `columns` list; a 409 answer means the columns changed meanwhile, so reload the board. "Remove column" reads the column's `urls.deletion` when it opens, and a column with cards needs a `move_to` column (and `confirm_exit` when that column's `exit` flag is set).
- **Card actions** other than `open`, `move` and `remove`, and header buttons from `boardToolbar`, fire `HOOKS.cardAction` and `HOOKS.toolbarAction`.
- **The card slide-out** opens on the card's `open` action: read the card's `urls.detail` (a `CardDetailResponse`). A plain click opens it in place and a modified click follows the action's `url`, the board URL with `?card={order}`, which the server answers with the slide-out in `cardDetail` (or an error toast when the order isn't on the board or the user may not view it). "Move to…" and "Remove from board" close it and hand off to the board's own dialog and confirmation; closing hands focus back to the card. When the open card changes (a `card-updated` broadcast, a poll, a board event), read it again with `?announced=` set to the last `announcedState` and put `announcement` in a polite live region: it holds only a change of status or column. "Add to another board" lists `addBoards`, reads `urls.addColumns` with `?board=` when a board is chosen, and posts an `AddToBoardPayload` to `urls.addToBoard` (validation errors on `board` and `column`).
- **The automations panel** reads `urls.automations` (the whole board) or a column's `urls.automations` ("into" and "out of" the column). Viewers read it; with `canUpdate` each row has a switch (PUT `{ active }` to its `urls.update`; it sets the state, so a repeated request changes nothing) and a delete, confirmed with the token its `urls.deletion` hands out. `addUrl` and each row's `editUrl` link to the admin's automation forms, and are null without the admin.
- **The card widget picker** reads `urls.widgets` (the board default) or a column's `urls.widgets`, both null without `kanbanBoard.update`. The page edits `entries` itself (add from `addOptions`, remove, reorder by dragging with `dragMessages` or with move up and down, and each row's supported `fields`) and posts the list to `urls.preview` after each change; the answer is the picker's data for that list, with `source` (which list applies) and a `preview` card once the settings are valid. Save with a PUT to `urls.save`; the engine's messages come back on `entries.{index}.config.{name}`.
- **Automation feedback** after a move comes back as the move's `toast` (a JSON move) or a queued toast (an Inertia visit). While the page is live over Echo, send `live_feedback: true` with moves and collect the engine's `automation-fired` and `automation-failed` broadcasts for cards this browser moved in the last `realtime.feedbackWindow` ms, then post each card's batch to `urls.automationFeedback` for its toast.
- **Real-time sync** follows `realtime` (a `KanbanRealtime`). With `realtime.echo` and the host's Laravel Echo (`@laravel/echo-react` or `@laravel/echo-vue`, optional peers of the React and Vue packages), listen on the private `realtime.channel` for `realtime.event` and route each broadcast with `routeBoardEvent()`: re-read the columns a card event names with their `urls.cards` (batched, and held while a card is dragged), re-read updated cards with `urls.refreshCards` (`?orders[]=` plus the filters; reload when it answers `refresh`), and reload the board on `config-changed`. The echo of the viewer's own in-flight move is ignored, and a remote change to the card being dragged cancels the drag and announces `realtime.messages.remoteMove`. Without Echo, poll `urls.poll` every `realtime.poll` seconds (not while a card is dragged, a move is in flight, or the tab is hidden; at once when the tab is shown again) and compare the answer with the page's `signatures` using `diffSignatures()`: reload the board when its shape changed, or re-read the changed columns. Show `connectionState()` with `realtime.messages` in a `role="status"` region, never by color alone.
- **Rate limits**: a write over the engine's `ecommerce.admin.mutate` limit gets a 429 with `{ message, retry_after }` (JSON) or goes back with an error toast (an Inertia visit). Show the JSON message in a warning toast titled "Slow down", falling back to "Too many changes in a short time. Try again shortly." when the body has none.

## Layouts

Board pages render in the layout named by `ecommerceKanban.layout.name`, picked on the server from the `layout` config key:

- the configured name, when one is set;
- `admin`, the ecommerce admin's shell, when ecommerce-admin-inertia is installed and active;
- `standalone` otherwise.

The front end looks the name up in its `layouts` registry and draws the standalone layout for a name with nothing registered. The standalone layout is ecommerce-kanban-livewire's: a skip link to `#ecommerce-kanban-content` as the first tab stop, a Navbar (`ec-kb-standalone-nav`) with the brand tile (the kanban glyph and "Kanban", linked to `layout.pickerUrl`) and the theme toggle, the page in `<main id="ecommerce-kanban-content" class="ec-kb-standalone-main" tabindex="-1">`, and the toaster.

The root view loads `inertia.entry`. Add your own entries (a stylesheet that loads the design system, say) with the `ap.ecommerceKanbanInertia.layout.viteEntries` filter.

## Extending the board from JavaScript

The React and Vue boards fire hooks with `@artisanpack-ui/hooks-js`. The names are in `HOOKS`:

```ts
import { addAction } from '@artisanpack-ui/hooks-js';
import { HOOKS } from '@artisanpack-ui/ecommerce-kanban-core';

addAction(HOOKS.register, (registries) => {
    registries.widgetViews.register('print-status', PrintStatusWidget);
});
```

`HOOKS.register` hands over the client registries: `widgetViews` (card widgets, keyed by the widget key your package registers in the engine's `KanbanCardWidgetRegistry`) and `layouts` (page layouts, keyed by the `layout` name the server sends). The full list is in the [Reference](reference.md#client-hooks).
