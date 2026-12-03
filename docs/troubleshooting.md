---
title: Troubleshooting
menu_order: 99
meta_description: Symptoms, causes and fixes for common problems with the Inertia kanban board, from blank pages and 403s to translations and real-time sync.
---

# Troubleshooting

## "Unable to locate file in Vite manifest"

**Cause:** The root view loads `inertia.entry` (and anything added with `ap.ecommerceKanbanInertia.layout.viteEntries`), but that entry isn't in your Vite build.

**Fix:** Add the entry to the `input` array of the `laravel()` plugin in `vite.config.js`, then run `npm run build`, or keep `npm run dev` running. In tests, call `$this->withoutVite()`.

## The board page is blank

**Cause:** One of these:

- The entry doesn't boot Inertia with the board's resolver, or isn't the file `inertia.entry` names.
- `inertia.stack` doesn't match the entry: with `react`, the root view adds `@viteReactRefresh`, which a Vue build can't serve.
- A root view of your own (`inertia.root_view`) is missing `@inertia` or `@inertiaHead`.

**Fix:** Run `php artisan ecommerce-kanban-inertia:install --stack=react` (or `vue`) and compare your entry and config with what it prints. Check the browser console for the error. See [React](installation/react.md), [Vue](installation/vue.md) or [Your Own Inertia Entry](installation/own-inertia-entry.md).

## "No ecommerce kanban page is registered as …"

**Cause:** The resolver has no page under that name, so it threw `EcommerceKanbanPageNotFoundError`. Usually `-react` or `-vue` is on a different version from the Composer package, which renders a page the front end doesn't have yet. It also happens when a host resolver sends a name that isn't the board's to `resolveEcommerceKanbanPage()`.

**Fix:** Install the same version of all four packages. In a combined resolver, send only names for which `isEcommerceKanbanPage()` is true to the board's resolver. See [Pages](frontend/pages.md).

## The board is unstyled

**Cause:** The board stylesheet or the design system's styles aren't loaded. The entry must import `@artisanpack-ui/ecommerce-kanban-core/kanban.css`, which uses the design system's `--apui-*` tokens. With a root view of your own, `<body>` may also be missing the `ec-kb-page` class.

**Fix:** Import the stylesheet at the top of the entry, make sure the design system's styles are loaded (add their entry with `ap.ecommerceKanbanInertia.layout.viteEntries` if the board's root view doesn't load them), and rebuild:

```ts
import '@artisanpack-ui/ecommerce-kanban-core/kanban.css';
```

With your own root view, add `ec-kb-page` to `<body>` on board pages. See [Your Own Inertia Entry](installation/own-inertia-entry.md) and [Root View](frontend/root-view.md).

## Every board returns 403

**Cause:** Nothing grants access yet. The engine denies every ability by default.

**Fix:** Define the umbrella gate in a service provider's `boot()`, or grant the individual abilities, then sign in again:

```php
use Illuminate\Support\Facades\Gate;

Gate::define( 'ecommerce.admin', fn ( $user ): bool => $user->is_admin );
```

See [Authorization](advanced/authorization.md).

## A board returns 404

**Cause:** The board is switched off and the user doesn't hold `kanbanBoard.update`, or the board doesn't exist.

**Fix:** Switch the board back on in the ecommerce admin or through the engine's REST API, or grant `kanbanBoard.update` to the staff who manage it. See [Board Picker](usage/board-picker.md).

## The picker says there are no boards

**Cause:** The picker lists only active boards the user holds `kanbanBoard.view` on. Either no active board exists yet, or the user may not view the ones that do.

**Fix:**

1. If boards exist, check that they are active and that the user holds `kanbanBoard.view` on them. See [Authorization](advanced/authorization.md).
2. Otherwise, create one in the ecommerce admin's **Kanban boards** screen, or with `POST /api/ecommerce/v1/kanban/boards`. The board can't create one on its own. On a development database, `php artisan ecommerce:seed-demo` seeds a "Fulfillment" board.

## Board routes return 404

**Cause:** The routes are turned off, the prefix is different, or the engine has the satellite marked uninstalled, in which case the package registers nothing.

**Fix:** Check `board.routes_enabled` and `board.route_prefix` in the config, run `php artisan route:list --name=artisanpack.ecommerce.kanban` to see what is registered, and clear a cached route list with `php artisan route:clear`.

## Board links open the Livewire board

**Cause:** Both boards are installed and use the same route names, `artisanpack.ecommerce.kanban.*`. Whichever registers last wins.

**Fix:** Give this board its own `board.route_name_prefix` and `board.route_prefix`. See [Beside the Livewire Board](installation/beside-livewire.md).

## The board shows English strings in another locale

**Cause:** One of these:

- A root view of your own is missing the `ecommerce-kanban-translations` script element, or `lang` on `<html>`.
- The entry doesn't call `loadTranslations()` before the first page renders.
- The locale changed during an Inertia visit. The catalog only arrives with a full page load.
- An override uses a key that isn't in the package's `lang/en.json`, so it never reaches the browser.

**Fix:** Add the element and `lang` (see [Root View](frontend/root-view.md)), call `loadTranslations()` in the entry, send the user on with a full page load after changing their language, and override only existing keys. See [Localization](localization.md).

## Translation overrides don't show up

**Cause:** The override is in the wrong folder or locale file, or a long-running worker still holds the old catalog.

**Fix:** Put overrides in `lang/vendor/ecommerce-kanban/{locale}.json` (not `ecommerce-kanban-inertia`), keyed by the exact English string. Under Octane or another long-running worker, call `Translations::flush()` or restart the workers.

## An Arabic or Hebrew board reads left to right

**Cause:** A root view of your own doesn't set `dir` on `<html>`.

**Fix:** Set `dir="{{ Translations::direction() }}"` on `<html>`. Only the language part of the locale counts, so `ar_EG` follows `ar`. See [Localization](localization.md).

## The header says "Updates every 30 seconds" instead of "Live"

**Cause:** The board can't listen over Echo, so it polls. The engine's broadcasts are off, Laravel Echo isn't set up in the front end, the channel refused the subscription, or the broadcaster or queue worker isn't running.

**Fix:** Set `ECOMMERCE_KANBAN_BROADCAST=true`, clear the config cache, set up Laravel Echo, and run the broadcaster and a queue worker. `php artisan ecommerce-kanban-inertia:install` reports what is missing. See [Broadcasting with Echo](realtime/broadcasting.md).

## Other people's moves only show up on reload

**Cause:** `realtime.enabled` is `false`, or `realtime.poll_interval` is `0` and the board can't listen over Echo.

**Fix:** Turn `realtime.enabled` on, and set a `realtime.poll_interval` above 0 or set up broadcasting. See [Real-Time Updates](realtime.md).

## A toast says "Too many changes in a short time"

**Cause:** The user went over the engine's `ecommerce.admin.mutate` rate limit (120 changes a minute by default). The change didn't run.

**Fix:** Wait the number of seconds the toast gives, then try again. Raise the limit with `ECOMMERCE_RATE_ADMIN_MUTATE_PER_USER` if your staff hit it in normal work. See [Advanced](advanced.md).

## A move is refused and the card jumps back

**Cause:** The board or the engine refused the move: the column is at its WIP limit, the order's status can't make that transition, the order is no longer on the board, or a satellite's `ap.ecommerce.kanban.cardMoving` hook vetoed it.

**Fix:** Read the toast. It names the reason. See [Moving Cards](usage/moving-cards.md).

## Form posts or moves fail with 419

**Cause:** The CSRF token is missing or the session expired. A root view of your own may be missing the `csrf-token` meta tag.

**Fix:** Keep `<meta name="csrf-token" content="{{ csrf_token() }}">` in the root view, and reload the page after a long idle. Make sure `board.middleware` includes `web`, which starts the session.

## Board links and the switcher are missing

**Cause:** The package's routes are off (`board.routes_enabled` is `false`) and nothing supplies a board URL.

**Fix:** Return your own URLs from the `ap.ecommerceKanbanInertia.boardUrl` and `ap.ecommerceKanbanInertia.pickerUrl` filters. See [Hooks](reference/hooks.md).

## Classes from `cardClasses` have no effect

**Cause:** Nothing styles the classes. The board only styles its own `ec-kb-*` classes.

**Fix:** Add a rule for your class to a stylesheet the board's pages load, built on the design tokens, for example `.ec-kb-card.shop-card-large { border-inline-start: 4px solid var(--apui-color-warning); }`. See [Card and Toolbar Actions](extending/card-actions.md).

## A card widget shows as a plain badge

**Cause:** No component is registered in the client `widgetViews` registry under the widget's view key, so the board draws the generic badge.

**Fix:** Register your component in `HOOKS.register`, under the key `widgetView` returns (or the widget's own key). See [Card Widgets](extending/card-widgets.md).

## Nothing from the board is registered

**Cause:** The satellite was uninstalled through the engine's `SatelliteRegistry`, so the service provider wires no routes, views, commands, menu entry or hooks. Only the config and the translations are still registered.

**Fix:** Reinstall the satellite through the engine. See [ecommerce](https://docs.artisanpackui.dev/ecommerce/home).
