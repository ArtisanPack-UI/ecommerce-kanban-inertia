---
title: Layouts
menu_order: 50
meta_description: How the server picks the layout the board pages render in, what the standalone layout draws, and how the brand link and Vite entries are set.
---

# Layouts

The Livewire board picks a Blade layout to extend. Here the layout is drawn by the React or Vue package, so the server only names it: every page receives the name in `ecommerceKanban.layout.name`, and the front end looks it up in its `layouts` client registry.

## How the name is picked

`ArtisanPackUI\EcommerceKanbanInertia\Support\Layout::name()` returns the first of these that applies:

| Order | Layout name | When |
|---|---|---|
| 1 | The `layout` config value, trimmed | It is a non-empty string |
| 2 | `admin` (`Layout::ADMIN`) | `artisanpack-ui/ecommerce-admin-inertia` is registered with the engine's satellite registry and active |
| 3 | `standalone` (`Layout::STANDALONE`) | Always: the package's own layout |

```php
// config/artisanpack/ecommerce-kanban-inertia.php
'layout' => null,
```

Leave it `null` to let the board sit inside the Inertia ecommerce admin when the store has one, and on its own otherwise. Set it to `standalone` to always use the board's own layout, or to a name of your own to draw a layout you register. See [Custom Layouts](../extending/layouts.md).

The front end draws the layout registered under the name, and the standalone layout for a name with nothing registered. So a misspelt name, or `admin` without a layout registered under `admin`, still renders the board, in the standalone layout. Unlike the Livewire board, there is no cms-framework layout: cms-framework's admin is a Blade layout, which an Inertia page can't sit in.

## The layout prop

`Layout::props()` builds `ecommerceKanban.layout`:

| Key | Type | What it is |
|---|---|---|
| `name` | `string` | The layout name, as above |
| `pickerUrl` | `string \| null` | The board picker's URL with `?pick=1`, so it always lists the boards rather than redirecting to the last one. Null when the picker route isn't registered, which leaves the brand unlinked. |

A host that serves the board pages itself (with `board.routes_enabled` off) supplies the picker's URL with the `ap.ecommerceKanbanInertia.pickerUrl` filter:

```php
addFilter( 'ap.ecommerceKanbanInertia.pickerUrl', fn ( ?string $url ): string => route( 'staff.kanban.index', [ 'pick' => 1 ] ) );
```

## The standalone layout

The standalone layout is ecommerce-kanban-livewire's, drawn with the ArtisanPack UI design system's components and the board stylesheet's `ec-kb-*` classes. It has:

- a "Skip to content" link to `#ecommerce-kanban-content` as the first tab stop, held off-canvas until it is focused;
- a sticky Navbar (`ec-kb-standalone-nav`) with the brand tile (the kanban glyph and "Kanban", linked to `layout.pickerUrl`) and the design system's theme toggle;
- the page in `<main id="ecommerce-kanban-content" class="ec-kb-standalone-main" tabindex="-1">`;
- the toaster, which shows `ecommerceKanban.toasts` and the toasts the board raises in the browser.

The root view's `ec-kb-standalone` class on `<html>` gives the page scroll padding the height of the Navbar, so a focused card or control never sits under it (WCAG 2.2 SC 2.4.11). `<html dir>` follows the locale, so the layout mirrors for right-to-left languages. The page title is "Kanban · {app.name}", from the root view.

## The admin layout

`admin` names the [Inertia ecommerce admin](https://docs.artisanpackui.dev/ecommerce-admin-inertia/home)'s shell, so the board sits inside the admin staff already use. The front end draws it when a layout is registered under `admin`, and the standalone layout otherwise. The board registers "Kanban" in the engine's admin menu under Orders, which the admin's sidebar shows to users who hold `kanbanBoard.viewAny`.

## Loading your own entries

The layout is drawn by the entry the root view loads, `inertia.entry`. To load more entries on every board page (your app's stylesheet, a satellite's registration module), use the `ap.ecommerceKanbanInertia.layout.viteEntries` filter. See [Root View](root-view.md#adding-entries).
