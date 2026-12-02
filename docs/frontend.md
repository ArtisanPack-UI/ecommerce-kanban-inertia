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
