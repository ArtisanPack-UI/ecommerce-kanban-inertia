---
title: Requirements
menu_order: 10
meta_description: The PHP, Laravel, Inertia, engine, Node and npm packages the Inertia kanban board needs, and the optional packages it uses.
---

# Requirements

## Server requirements

- **PHP 8.3+**
- **Laravel 12 or 13**
- **`artisanpack-ui/ecommerce` 1.2 or later**, installed and migrated

Composer installs these with the package:

| Package | Version | Why |
| --- | --- | --- |
| `artisanpack-ui/ecommerce` | `^1.2` | The engine: boards, columns, cards, moves, widgets, automations and the board broadcasts. 1.2 adds manual card order, the filterable card query, board events, card refresh, widget config and the column service. |
| `inertiajs/inertia-laravel` | `^2.0` or `^3.0` | Renders the board pages |
| `artisanpack-ui/core` | `^1.0` | Shared helpers |
| `artisanpack-ui/hooks` | `^1.2` | The server filters and actions used to [extend the board](../extending.md) |

`php artisan ecommerce-kanban-inertia:install` warns when the installed engine is older than 1.2.0.

Your app doesn't need an Inertia setup of its own. The board's routes run their own Inertia middleware and render into the board's own root view, so an app with no other Inertia pages works too.

## Front-end requirements

The board pages are drawn by one of two npm packages. Pick the one that matches your app:

| Stack | Pages package | Built on |
| --- | --- | --- |
| React | `@artisanpack-ui/ecommerce-kanban-react` | `@artisanpack-ui/react` |
| Vue | `@artisanpack-ui/ecommerce-kanban-vue` | `@artisanpack-ui/vue` |

Both need:

- **Node 20+**
- **Vite** with `laravel-vite-plugin`, plus `@vitejs/plugin-react` or `@vitejs/plugin-vue`
- **`@artisanpack-ui/ecommerce-kanban-core`**, which holds the board stylesheet, translations, money and real-time helpers, hook names and prop types
- **The Inertia client for your stack** (`@inertiajs/react` or `@inertiajs/vue3`), on the same major version as `inertiajs/inertia-laravel`
- **`react` and `react-dom`**, or **`vue`**

The Composer package and the three npm packages share one version number. Keep them on the same version.

The board's own styles come from `@artisanpack-ui/ecommerce-kanban-core/kanban.css`, the same `ec-kb-*` styles as ecommerce-kanban-livewire 2.0. They use the design system's `--apui-*` tokens and need no Tailwind or daisyUI.

See [React](react.md) or [Vue](vue.md) for the install steps.

## No server-side rendering

The board renders in the browser only. It doesn't support Inertia's server-side rendering (SSR), and there is no SSR entry or `--ssr` option to set up. The board is a signed-in staff screen that search engines never see, so SSR would add a Node server and gain nothing.

Your app can still use SSR for its own pages. The board's Inertia middleware switches `inertia.ssr.enabled` off while a board request runs (and puts your value back afterwards, so long-lived Octane workers keep it), and on Inertia 3 it also excludes the board's paths from the SSR gateway, which holds even when you decide SSR with `Inertia::disableSsr()`. So board pages are never sent to your SSR server, and you don't need to add them to your SSR bundle. That holds for the board's own root view and for [your own Inertia entry](own-inertia-entry.md).

## Access

The engine denies every ability by default. Users need at least `kanbanBoard.viewAny` and `kanbanBoard.view` to see a board. See [Authorization](../advanced/authorization.md).

## Real-time updates (optional)

For live boards: a Laravel broadcaster (for example Reverb or Pusher), Laravel Echo in your front end, a queue worker, and the engine's `ECOMMERCE_KANBAN_BROADCAST=true`. Without them the board polls every `realtime.poll_interval` seconds. See [Real-Time Updates](../realtime.md).

## Optional packages

The board detects these at runtime and uses them when present:

| Package | What it adds |
| --- | --- |
| `artisanpack-ui/ecommerce-admin-inertia` | The board renders in the admin's shell (the `admin` layout) when the admin is installed and active. See [Layouts](../frontend/layouts.md). |
| `artisanpack-ui/ecommerce-admin-inertia` or `artisanpack-ui/ecommerce-admin-livewire` | "Open in admin" on the card slide-out, "Advanced settings" in edit mode, "Create board" on an empty picker, and "Add" and "Edit" in the automations panel link to the admin's screens. Both admins register the same route names, so either one works. The admin links to the board from its navigation and order screens. |
| `artisanpack-ui/cms-framework` | The "Kanban" menu entry appears in the cms-framework admin menu, and the engine's abilities become RBAC permissions. |
| `laravel/reverb` | A broadcaster for real-time sync. Any Laravel broadcaster works. |
