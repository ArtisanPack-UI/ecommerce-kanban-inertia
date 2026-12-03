---
title: Installation
menu_order: 20
meta_description: Install the Inertia kanban board, publish its config and root view, set up React or Vue, and grant access.
---

# Installation

Everything you need to install the Inertia kanban board and wire it into your application.

- [Requirements](installation/requirements.md): PHP, Laravel, Inertia, the engine, Node, the npm packages and the optional packages the board uses
- [React](installation/react.md): the npm packages, Vite plugin and entry file for the React pages
- [Vue](installation/vue.md): the npm packages, Vite plugin and entry file for the Vue pages
- [Your Own Inertia Entry](installation/own-inertia-entry.md): serve the board from your app's root view and Vite entry
- [Beside the Livewire Board](installation/beside-livewire.md): run both boards in one app, and move from the Livewire board

## Install via Composer

```bash
composer require artisanpack-ui/ecommerce-kanban-inertia
```

The service provider is discovered automatically and registers the board with the engine's satellite registry. The package has no migrations: boards, columns, cards, widgets and automations are the engine's tables, read and written through the engine's services. The engine must be installed and migrated first.

## Run the install command

```bash
php artisan ecommerce-kanban-inertia:install --stack=react
```

| Option | What it does |
|---|---|
| `--stack=react` or `--stack=vue` | The front end the board pages use. Without it, the command asks, or picks `react` when it can't ask. Any other value fails. |
| `--force` | Overwrites a config file and root view you published before. |

The command:

1. publishes `config/artisanpack/ecommerce-kanban-inertia.php`, with `inertia.stack` and `inertia.entry` set for the stack;
2. publishes the root view to `resources/views/vendor/ecommerce-kanban-inertia/app.blade.php`;
3. prints the npm packages, the Vite entry file, the `vite.config.js` line, and the resolver lines for booting from your own entry;
4. reports the installed `artisanpack-ui/ecommerce` version, and warns when it is older than 1.2.0;
5. counts the active boards. With none, it says where to create one: the ecommerce admin's board list (when an admin is installed) and the engine's REST route (`POST /api/ecommerce/v1/kanban/boards`);
6. reports whether real-time sync can work: the engine's `artisanpack.ecommerce.kanban.broadcast` flag and the default broadcaster. When either is missing, it says that boards will poll instead and what to turn on. See [Real-Time Updates](realtime.md).

The checks only warn. Nothing fails the install, and the command is safe to run again. See [Artisan Commands](reference/commands.md).

Then follow [React](installation/react.md) or [Vue](installation/vue.md) to install the npm packages and add the Vite entry.

## Publishing

| Tag | Publishes to | Use it to |
| --- | --- | --- |
| `ecommerce-kanban-inertia-config` | `config/artisanpack/ecommerce-kanban-inertia.php` | Change defaults (the install command does this) |
| `ecommerce-kanban-inertia-views` | `resources/views/vendor/ecommerce-kanban-inertia` | Change the root view (the install command does this) |
| `ecommerce-kanban-inertia-lang` | `lang/vendor/ecommerce-kanban` | Override translations |

```bash
php artisan vendor:publish --tag=ecommerce-kanban-inertia-lang
```

The config loads under `artisanpack.ecommerce-kanban-inertia`:

```php
config( 'artisanpack.ecommerce-kanban-inertia.board.route_prefix' ); // 'ecommerce-kanban'
```

The keys match the Livewire board's, except that `layout` names a client layout instead of a Blade view, and the config adds the `inertia` block and `board.route_name_prefix`. Every key is in [Configuration](reference/configuration.md).

The root view loads as `ecommerce-kanban-inertia::app`. The pages themselves live in the React and Vue packages, so there are no page views to publish. Prefer the [extension points](extending.md) to changing the published root view, which won't pick up fixes in later releases. See [Root View](frontend/root-view.md).

Translations publish to `lang/vendor/ecommerce-kanban`, the folder ecommerce-kanban-livewire uses, so one set of overrides serves both boards. See [Localization](localization.md).

## Routes

| Path | Route name | Shows | Ability |
| --- | --- | --- | --- |
| `/{route_prefix}` | `artisanpack.ecommerce.kanban.boards.index` | The board picker. Sends the user to their last board, or to the only board. `?pick=1` always shows the list. | `kanbanBoard.viewAny` |
| `/{route_prefix}/boards/{board}` | `artisanpack.ecommerce.kanban.boards.show` | A board. `?card={order}` opens that card's slide-out. | `kanbanBoard.view` on the board |

The board screens also call JSON routes under `boards/{board}`. Every route runs `board.middleware` (`[ 'web', 'auth' ]` by default), then the board's mutation limiter and its own Inertia middleware. Every route is a controller action, so `php artisan route:cache` works. Set `board.routes_enabled` to `false` to register your own routes. Every route is listed in [Routes](reference/routes.md).

## Granting access

The engine denies every ability by default. The board checks `kanbanBoard.viewAny` for the picker, `kanbanBoard.view` for a board, and the `kanbanBoard.*`, `kanbanCard.move` and `order.*` abilities for what a board lets you change. Grant them with the `ecommerce.admin` gate or the engine's individual abilities:

```php
use Illuminate\Support\Facades\Gate;

Gate::define( 'ecommerce.admin', fn ( $user ): bool => $user->is_admin );
```

With cms-framework installed, the engine's abilities are RBAC permissions: assign the shop-manager role, or individual ecommerce permissions, to your staff. See [Authorization](advanced/authorization.md).

## Admin menu entry

When the routes are on, the board adds a "Kanban" entry (key `kanban`, icon `o-view-columns`) to the engine's `AdminMenuRegistry`, in the `orders` section at position 15, shown to users with `kanbanBoard.viewAny`. The ecommerce admin and the cms-framework admin menus read that registry. A `kanban` entry registered first, such as the Livewire board's, is left alone.

## Uninstalling

The board registers itself with the engine's `SatelliteRegistry`. It owns no tables, columns, migrations or product types, so it ships no uninstaller. When the engine marks the satellite uninstalled, the provider wires nothing: no publish tags, views, commands, routes, menu entry or hooks. Only the config and the translations are still registered.

## Next steps

- [React](installation/react.md) or [Vue](installation/vue.md): required before the board renders
- [Configuration](reference/configuration.md): every key you can tune
- [Real-Time Updates](realtime.md): live boards with Echo
- [Getting Started](getting-started.md): the shortest path to a working board
