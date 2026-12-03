---
title: Configuration
menu_order: 10
meta_description: Every key in config/artisanpack/ecommerce-kanban-inertia.php, with its default and effect, and the engine and app keys the board reads.
---

# Configuration

`php artisan ecommerce-kanban-inertia:install` publishes the config to `config/artisanpack/ecommerce-kanban-inertia.php`. You can also publish it with `php artisan vendor:publish --tag=ecommerce-kanban-inertia-config`. It loads under the runtime key `artisanpack.ecommerce-kanban-inertia`:

```php
config( 'artisanpack.ecommerce-kanban-inertia.cards.per_column' ); // 25
```

Every key has a default, so you only need the keys you change. The keys match ecommerce-kanban-livewire's, with two differences: the `inertia` block replaces the Livewire board's Blade layout settings, and `board.route_name_prefix` is new.

## Board routes

| Key | Default | What it controls |
| --- | --- | --- |
| `board.routes_enabled` | `true` | Set to `false` to register the routes yourself. The package then also leaves "Kanban" out of the engine's admin menu, since the entry would have nowhere to go. Name your routes under `board.route_name_prefix`, or the board's links and JSON endpoints won't find them. The middleware aliases are still registered. See [Routes](routes.md#registering-the-routes-yourself). |
| `board.route_prefix` | `'ecommerce-kanban'` | URL prefix for every board route, JSON routes included. Leading and trailing slashes are trimmed. |
| `board.route_name_prefix` | `'artisanpack.ecommerce.kanban.'` | Prefix of every route name. A missing trailing dot is added, and an empty value falls back to the default. Keep the default unless the board runs [beside the Livewire board](../installation/beside-livewire.md), which registers the same names. The ecommerce admin links to `boards.show` under the default prefix. |
| `board.middleware` | `[ 'web', 'auth' ]` | Middleware on every board route. The package appends `ThrottleKanbanMutations` and `HandleKanbanInertiaRequests` after these. Add your own checks here, such as `verified` or two-factor middleware. Keep `auth`: every screen checks the signed-in user's abilities. |

Route names look like `artisanpack.ecommerce.kanban.boards.show`. See [Routes](routes.md).

## Layout

| Key | Default | What it controls |
| --- | --- | --- |
| `layout` | `null` | The layout the board pages render in, sent as `ecommerceKanban.layout.name`. `null` (or an empty string) picks `admin`, the ecommerce admin's shell, when `artisanpack-ui/ecommerce-admin-inertia` is installed and active in the engine's satellite registry, and `standalone` otherwise. Set it to `standalone`, `admin`, or a name you register in the client `layouts` registry. A name with no registered layout draws the standalone layout. See [Layouts](../frontend/layouts.md) and [Custom layouts](../extending/layouts.md). |

## Inertia

| Key | Default | What it controls |
| --- | --- | --- |
| `inertia.stack` | `'react'` | The front end the pages are written in: `react` (`@artisanpack-ui/ecommerce-kanban-react`) or `vue` (`@artisanpack-ui/ecommerce-kanban-vue`). The install command sets it. The root view adds `@viteReactRefresh` when it is `react`. |
| `inertia.root_view` | `'ecommerce-kanban-inertia::app'` | The Blade view every board page renders into. An empty value falls back to the default. Point it at your own root view to [boot the board from your own entry](../installation/own-inertia-entry.md). |
| `inertia.entry` | `'resources/js/ecommerce-kanban.tsx'` | The Vite entry the root view loads. The install command sets it to `resources/js/ecommerce-kanban.tsx` for React and `resources/js/ecommerce-kanban.ts` for Vue. An empty value falls back to the default. It must match the path in the `input` of the `laravel()` plugin in `vite.config.js`. Filter the loaded entries with `ap.ecommerceKanbanInertia.layout.viteEntries`. |

See [Root view](../frontend/root-view.md).

## Cards

| Key | Default | What it controls |
| --- | --- | --- |
| `cards.per_column` | `25` | How many cards a column shows at first, and how many more each "Show more" adds. Values below 1 mean 1. A column never loads more than 500 cards at once (`BoardPresenter::MAX_CARDS_PER_COLUMN`). |

See [Performance](../advanced/performance.md).

## Real-time updates

| Key | Default | What it controls |
| --- | --- | --- |
| `realtime.enabled` | `true` | Lets boards listen on the engine's private board channel with Laravel Echo. Echo is used only when this is on **and** the engine's `artisanpack.ecommerce.kanban.broadcast` is on, which needs a configured broadcaster. Setting it to `false` turns off both Echo and polling, so boards change only on reload or after the viewer's own changes. |
| `realtime.poll_interval` | `30` | Seconds between polls when the board can't use Echo. `0` turns polling off. Negative values mean `0`. |

Both reach the page in the `realtime` prop. See [Real-time updates](../realtime.md).

## Settings that live elsewhere

The board reads these keys from the engine and the app. Set them in their own config files.

| Key | Owner | What it changes on the board |
| --- | --- | --- |
| `artisanpack.ecommerce.kanban.broadcast` (`ECOMMERCE_KANBAN_BROADCAST`) | `artisanpack-ui/ecommerce` | Whether the engine broadcasts board events on `private-ecommerce.kanban.board.{board}`. With it off, the `realtime.echo` prop is `false` and boards poll. See [Broadcasting with Echo](../realtime/broadcasting.md). |
| `artisanpack.ecommerce.kanban.broadcast_connection`, `broadcast_queue` | `artisanpack-ui/ecommerce` | The queue the engine sends board broadcasts on. |
| `artisanpack.ecommerce.kanban.default_card_widgets` | `artisanpack-ui/ecommerce` | The widgets on cards in columns and boards that don't choose their own. See [Card widget picker](../usage/card-widgets.md). |
| `artisanpack.ecommerce.kanban.stale_after_days` | `artisanpack-ui/ecommerce` | When the `days-in-column` widget turns `warning` (and `danger` at twice as many days), and what the "Stale" filter matches. The engine's settings (`kanban.stale_after_days`) can override it. |
| `artisanpack.ecommerce.kanban.new_card_position` | `artisanpack-ui/ecommerce` | Where "Add order" and "Add to another board" put a card in its column: `bottom` or `top`. |
| `artisanpack.ecommerce.kanban.auto_route` | `artisanpack-ui/ecommerce` | Whether the engine puts new orders on their matching boards by itself. |
| `artisanpack.ecommerce.rate_limits.admin.mutate.per_user` (`ECOMMERCE_RATE_ADMIN_MUTATE_PER_USER`) | `artisanpack-ui/ecommerce` | How many board writes a user may make a minute (120 by default). See [Routes](routes.md#rate-limits). |
| `broadcasting.default` | Laravel | The broadcaster. The install command treats `null` and `log` as none. |
| `app.key` | Laravel | Signs the one-time tokens for destructive actions. Rotating it invalidates tokens already handed out, so an open confirmation dialog asks the user to reload. |
| `app.name` | Laravel | The second half of the root view's `<title>` ("Kanban · My Store"). |
