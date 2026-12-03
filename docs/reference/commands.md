---
title: Artisan Commands
menu_order: 30
meta_description: The Artisan command the Inertia kanban board ships, its options and output, and the engine commands a store uses with the board.
---

# Artisan Commands

The board ships one command, `ecommerce-kanban-inertia:install`. It is registered only when the app runs in the console, and not at all while the engine marks the satellite uninstalled.

## `ecommerce-kanban-inertia:install`

```bash
php artisan ecommerce-kanban-inertia:install [--stack=react|vue] [--force]
```

Sets the board up in a host application for a React or Vue front end.

| Option | What it does |
| --- | --- |
| `--stack=` | The front end the board pages use: `react` or `vue` (case and surrounding spaces don't matter). When it's missing, the command asks ("Which front end will the board use?"), defaulting to `react`, or uses `react` when it can't ask (`--no-interaction`). Any other value prints "Choose a stack: react or vue." and the command fails. |
| `--force` | Overwrite a config file and root view you published before. |

It:

1. prints "Installing the kanban board for React." (or Vue);
2. publishes `config/artisanpack/ecommerce-kanban-inertia.php` (tag `ecommerce-kanban-inertia-config`), then sets `inertia.stack` and `inertia.entry` for the stack. It writes both together, and only while both still hold the package defaults (`react` and `resources/js/ecommerce-kanban.tsx`), so a config you've customized is left alone. One exception: when you already set `inertia.stack` to the chosen stack by hand but left the default entry, it updates the entry too. Then it warns about each key whose plain string value doesn't match the stack (a value set with `env()` or a constant isn't checked): "Set inertia.stack to vue in config/artisanpack/ecommerce-kanban-inertia.php, or run again with --force." and "Check that inertia.entry in config/artisanpack/ecommerce-kanban-inertia.php points at your vue entry (resources/js/ecommerce-kanban.ts by default), or run again with --force.";
3. publishes the root view to `resources/views/vendor/ecommerce-kanban-inertia/app.blade.php` (tag `ecommerce-kanban-inertia-views`);
4. prints the front-end steps for the stack:
   - the `npm install` line for the packages and the `npm install --save-dev` line for the Vite plugin;
   - the entry file to create, with its contents;
   - the line to add to the `input` array of the `laravel()` plugin in `vite.config.js`;
   - the resolver lines for [booting the board from your own Inertia entry](../installation/own-inertia-entry.md) instead, after setting `inertia.root_view` to your root view;
   - a link to the installation docs;
5. checks the board's requirements, under "Checking the board's requirements:":
   - **Engine version.** It prints the installed `artisanpack-ui/ecommerce` version, or warns when it is older than 1.2.0. A branch install such as `dev-main` isn't compared. When Composer can't report a version it warns "Could not read the installed artisanpack-ui/ecommerce version."
   - **Boards.** It prints how many boards are active. With none, it warns "There are no active kanban boards yet." and says where to create one: the ecommerce admin's board list, when the admin is installed, and the engine's REST route (`POST` to `ecommerce.api.kanban.boards.store`, `/api/ecommerce/v1/kanban/boards`). When the boards table can't be read, it warns you to run your migrations and run the command again.
   - **Real-time sync.** It prints the engine's `artisanpack.ecommerce.kanban.broadcast` (on or off) and the default broadcaster. With `realtime.enabled` on and both set up, it reminds you to set up Laravel Echo on `window.Echo`. Otherwise it warns that boards will refresh every `realtime.poll_interval` seconds, or only change on reload when polling is off or `realtime.enabled` is `false`. While `realtime.enabled` is on, it also says what to turn on: `ECOMMERCE_KANBAN_BROADCAST=true`, and a broadcaster (for example `php artisan install:broadcasting` for Reverb). The `null` and `log` broadcasters count as none.

The checks only warn: the command still succeeds. It never runs npm or writes a front-end file, and it is safe to run again.

The packages, entries and plugin it prints for each stack:

| Stack | npm packages | Vite plugin | Entry |
| --- | --- | --- | --- |
| `react` | `@artisanpack-ui/ecommerce-kanban-react`, `@artisanpack-ui/ecommerce-kanban-core`, `@inertiajs/react`, `react`, `react-dom` | `@vitejs/plugin-react` | `resources/js/ecommerce-kanban.tsx` |
| `vue` | `@artisanpack-ui/ecommerce-kanban-vue`, `@artisanpack-ui/ecommerce-kanban-core`, `@inertiajs/vue3`, `vue` | `@vitejs/plugin-vue` | `resources/js/ecommerce-kanban.ts` |

The entry files are the ones in [React](../installation/react.md) and [Vue](../installation/vue.md).

## Publish tags

The command publishes the config and the root view for you. To publish one of them, or the translations, yourself:

```bash
php artisan vendor:publish --tag=ecommerce-kanban-inertia-lang
```

Every tag is listed in [Routes](routes.md#publish-tags).

## Engine commands a store uses with the board

These belong to `artisanpack-ui/ecommerce`. See the [ecommerce engine docs](https://docs.artisanpackui.dev/ecommerce/home) for their options.

| Command | Use |
| --- | --- |
| `php artisan migrate` | Create the engine's tables, the kanban tables included. The board has no migrations of its own. |
| `php artisan ecommerce:seed-demo` | Seed a demo store, with a kanban board full of orders, to try the board. It refuses to run on a store that already has data unless you pass `--fresh`. Not for a live store. |
| `php artisan ecommerce:sync-permissions` | Register the engine's abilities, `kanbanBoard.*` and `kanbanCard.*` included, as cms-framework permissions, with the shop-manager role. See [Authorization](../advanced/authorization.md). |
| `php artisan ecommerce:audit-order-status` | Report cards whose sub-status is outside the order's status chain. Scheduled daily by the engine. |
| `php artisan ecommerce:prune-idempotency-records` | Delete expired idempotency rows, including the board's spent and expired one-time action tokens. Scheduled hourly by the engine. |
| `php artisan ecommerce:verify-satellite` | Run the engine's contract suites against a satellite (such as this package) and write a verification report. This repo's `verify-satellite` workflow runs it. |
| `vendor/bin/testbench ecommerce:lint:translations --no-engine --path=src --path=resources --lang=lang` | Check this package's translations, as its CI does. See [Localization](../localization.md). |

The engine's scheduled commands need Laravel's scheduler running (`php artisan schedule:run` every minute).
