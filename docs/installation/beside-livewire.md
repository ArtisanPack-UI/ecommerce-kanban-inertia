---
title: Beside the Livewire Board
menu_order: 50
meta_description: Run the Inertia kanban board next to ecommerce-kanban-livewire in one app, and move from the Livewire board to the Inertia one.
---

# Beside the Livewire Board

The Inertia board is a port of [ecommerce-kanban-livewire](https://docs.artisanpackui.dev/ecommerce-kanban-livewire/home) 2.0. Both boards work on the same engine boards, use the same permissions and the same translation strings, so you can run them side by side while you migrate, or to compare them.

## What the two boards share

| | Shared? | Notes |
| --- | --- | --- |
| Boards, columns, cards, widgets and automations | Yes | Both are engine data. Neither board has tables of its own |
| Permissions | Yes | Both check the engine's `kanbanBoard.*`, `kanbanCard.move` and `order.*` abilities |
| Rate limits | Yes | Writes from either board count toward the engine's `ecommerce.admin.mutate` limiter |
| Real-time broadcasts | Yes | Both listen on the engine's private board channel, so a move in one shows up in the other |
| Translation overrides | Yes | Both read `lang/vendor/ecommerce-kanban` |
| The last opened board, and collapsed columns | Yes | The same session key and the same browser storage key, per board |
| The "Kanban" admin menu entry | One wins | Both use the key `kanban`. The first provider to boot registers it, pointing at its own board |
| Config | No | `config/artisanpack/ecommerce-kanban-livewire.php` and `config/artisanpack/ecommerce-kanban-inertia.php` |
| URL paths | Clash by default | Both use `/ecommerce-kanban` |
| Route names | Clash by default | Both use `artisanpack.ecommerce.kanban.*` |
| Middleware aliases | No | `ecommerce-kanban.throttle` and `ecommerce-kanban-inertia.throttle` |
| Server hooks | No | `ap.ecommerceKanbanLivewire.*` and `ap.ecommerceKanbanInertia.*` |

## Running both in one app

### 1. Give the Inertia board its own path and route names

The Livewire board has no setting for its route-name prefix, so change the Inertia board's:

```php
// config/artisanpack/ecommerce-kanban-inertia.php
'board' => [
	'routes_enabled'    => true,
	'route_prefix'      => 'ecommerce-kanban-inertia',
	'route_name_prefix' => 'artisanpack.ecommerce.kanban-inertia.',
	'middleware'        => [ 'web', 'auth' ],
],
```

The Inertia board now answers at `/ecommerce-kanban-inertia`, with route names such as `artisanpack.ecommerce.kanban-inertia.boards.show`. Its links, writes, JSON routes and the `ecommerceKanban.routes` shared prop all follow the prefix, so nothing else needs changing. A missing trailing dot on `route_name_prefix` is added for you, and an empty one falls back to the default.

Keep the two `board.middleware` lists the same, so both boards ask for the same sign-in and verification.

### 2. Know where the admin's links go

The ecommerce admin links to the board by its route name, `artisanpack.ecommerce.kanban.boards.show`, and the "Kanban" menu entry belongs to whichever board registered it first. With the Inertia board on its own prefix, those links open the Livewire board. Open the Inertia board by its own URL while you compare them.

## Moving from the Livewire board

### Copy your configuration

The Inertia config has every key the Livewire config has, with the same meaning, except `layout`: there it names a Blade layout, here a client layout (`standalone`, `admin` or one you register). The Inertia config adds `board.route_name_prefix` and the `inertia` block. Copy your changed values across from `config/artisanpack/ecommerce-kanban-livewire.php`. See [Configuration](../reference/configuration.md).

### Port your extensions

Engine-level extensions (the engine's `ap.ecommerce.kanban.*` hooks, card widgets registered in `KanbanCardWidgetRegistry`, automations) need no changes. Board-level extensions do:

| Livewire board | Inertia board |
| --- | --- |
| Filters and actions named `ap.ecommerceKanbanLivewire.*` | The same hook under `ap.ecommerceKanbanInertia.*`, with the same arguments. See [Hooks](../reference/hooks.md) |
| `widgetView` returning a Blade view name | `widgetView` returns a client `widgetViews` registry key. Register a React or Vue component under it. See [Card Widgets](../extending/card-widgets.md) |
| Card actions and toolbar buttons with an `event`, dispatched as Livewire browser events | The same `event` fires the `HOOKS.cardAction` or `HOOKS.toolbarAction` client hook. See [Card and Toolbar Actions](../extending/card-actions.md) |
| `cardClasses` styled with your stylesheet | Unchanged: the classes land on the card, and your stylesheet styles them |
| Embedding the Livewire components on your own pages | Serve the board from your own Inertia entry, or point links at your routes with `boardUrl` and `pickerUrl`. See [Your Own Inertia Entry](own-inertia-entry.md) |
| `layout` naming your own Blade layout | Register a layout component in the client `layouts` registry and name it in `layout`. See [Custom Layouts](../extending/layouts.md) |
| `ap.ecommerceKanbanLivewire.layout.viteEntries` | `ap.ecommerceKanbanInertia.layout.viteEntries`, which filters the entries the Inertia root view loads. See [Root View](../frontend/root-view.md) |
| Published Blade views | The pages live in the React and Vue packages. Change them through the extension points instead |

Translation overrides in `lang/vendor/ecommerce-kanban` keep working unchanged.

### Switch over

1. Run both boards as above, and check each screen and extension in the Inertia board.
2. Remove the Livewire board: `composer remove artisanpack-ui/ecommerce-kanban-livewire`, then delete its config, any views you published to `resources/views/vendor/ecommerce-kanban`, and the front-end lines its installer added that nothing else uses (such as the `@artisanpack-ui/livewire-drag-and-drop` import).
3. Put the Inertia board's `board.route_prefix` and `board.route_name_prefix` back to their defaults (`ecommerce-kanban` and `artisanpack.ecommerce.kanban.`), or delete them. Bookmarks to `/ecommerce-kanban`, the admin's links and the "Kanban" menu entry then reach the Inertia board.
4. Run `php artisan route:cache` again if you cache routes.

Leave `lang/vendor/ecommerce-kanban` in place: the Inertia board reads it.
