---
title: Troubleshooting
menu_order: 99
---

# Troubleshooting

## The board picker returns 403

The user doesn't hold `kanbanBoard.viewAny`. Define the `ecommerce.admin` gate or grant the engine's `kanbanBoard.*` abilities, then sign in again.

## "Unable to locate file in Vite manifest"

The root view loads `inertia.entry`, which isn't built. Add the entry to the `input` array of the `laravel()` plugin in `vite.config.js` and run `npm run build` (or `npm run dev`).

## "No ecommerce kanban page is registered as …"

The page package doesn't have that page, usually because `-react` or `-vue` is on a different version from the Composer package. Install the same version of all four packages.

## The board shows English strings in another locale

The root view embeds the translations. A custom root view (`inertia.root_view`) needs the `ecommerce-kanban-translations` element; see [Front End](frontend.md#the-root-view). Also check that the entry calls `loadTranslations()`, or uses the React or Vue package's app setup, which does.

## "Too many changes in a short time"

The user hit the engine's `ecommerce.admin.mutate` limiter (120 writes a minute by default). Raise `artisanpack.ecommerce.rate_limits.admin.mutate.per_user` in the engine's config if your staff legitimately need more.

## Board links open the Livewire board

Both boards use the same route names. Give this one its own `board.route_name_prefix` and `board.route_prefix`; see [Running beside the Livewire board](installation.md#running-beside-the-livewire-board).
