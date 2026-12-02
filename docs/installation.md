---
title: Installation
menu_order: 20
meta_description: Install the Inertia kanban board for React or Vue, configure it, and run it beside the Livewire board.
---

# Installation

## Requirements

- PHP 8.3+
- Laravel 12 or 13
- `artisanpack-ui/ecommerce` 1.2+, installed and migrated
- `inertiajs/inertia-laravel` 2.x or 3.x (installed with the package)
- Node 20+ and Vite

## Installing the package

```bash
composer require artisanpack-ui/ecommerce-kanban-inertia
```

The service provider is discovered automatically. It registers the board with the engine's satellite registry and adds "Kanban" to the engine's admin menu, which the ecommerce admin and cms-framework read.

## Running the install command

```bash
php artisan ecommerce-kanban-inertia:install --stack=react
```

| Option | What it does |
|---|---|
| `--stack=react\|vue` | The front end the board pages use. Asked for when omitted; `react` when not interactive. |
| `--force` | Overwrites a previously published config file and root view. |

The command:

1. Publishes the config to `config/artisanpack/ecommerce-kanban-inertia.php` and sets `inertia.stack` and `inertia.entry` for the stack.
2. Publishes the root view to `resources/views/vendor/ecommerce-kanban-inertia/app.blade.php`.
3. Prints the npm packages, the Vite entry file and the resolver lines.
4. Checks the board's requirements: the engine version, whether there is an active board (and how to create one), and real-time sync.

## Setting up the front end

### React

```bash
npm install @artisanpack-ui/ecommerce-kanban-react @artisanpack-ui/ecommerce-kanban-core @inertiajs/react react react-dom
npm install --save-dev @vitejs/plugin-react
```

```tsx
// resources/js/ecommerce-kanban.tsx
import '@artisanpack-ui/ecommerce-kanban-core/kanban.css';
import { createInertiaApp } from '@inertiajs/react';
import { resolveEcommerceKanbanPage } from '@artisanpack-ui/ecommerce-kanban-react';
import { createRoot } from 'react-dom/client';

createInertiaApp({
    resolve: (name) => resolveEcommerceKanbanPage(name),
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
});
```

### Vue

```bash
npm install @artisanpack-ui/ecommerce-kanban-vue @artisanpack-ui/ecommerce-kanban-core @inertiajs/vue3 vue
npm install --save-dev @vitejs/plugin-vue
```

```ts
// resources/js/ecommerce-kanban.ts
import '@artisanpack-ui/ecommerce-kanban-core/kanban.css';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolveEcommerceKanbanPage } from '@artisanpack-ui/ecommerce-kanban-vue';
import { createApp, h } from 'vue';

createInertiaApp({
    resolve: (name) => resolveEcommerceKanbanPage(name),
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) }).use(plugin).mount(el);
    },
});
```

### Adding the entry to Vite

```js
// vite.config.js
laravel({
    input: [ 'resources/css/app.css', 'resources/js/app.js', 'resources/js/ecommerce-kanban.tsx' ],
    refresh: true,
}),
```

### Booting the board from your own Inertia entry

By default the board renders into its own root view with its own entry, so your app's Inertia setup is untouched. To serve the board from your app's entry instead, point `inertia.root_view` at your root view and resolve the board pages there. Your root view then needs the translations element described in [Front End](frontend.md#the-root-view).

```ts
import { isEcommerceKanbanPage } from '@artisanpack-ui/ecommerce-kanban-core';
import { resolveEcommerceKanbanPage } from '@artisanpack-ui/ecommerce-kanban-react';

createInertiaApp({
    resolve: (name) => isEcommerceKanbanPage(name) ? resolveEcommerceKanbanPage(name) : resolveAppPage(name),
    // ...
});
```

## Configuration

Publish the config on its own with:

```bash
php artisan vendor:publish --tag=ecommerce-kanban-inertia-config
```

The keys match the Livewire board's, plus the `inertia` block and `board.route_name_prefix`. Every key is listed in the [Reference](reference.md#configuration).

## Granting access

The board checks the engine's abilities: `kanbanBoard.viewAny` for the board picker, `kanbanBoard.view` for a board, and the `kanbanBoard.*` and `order.*` abilities for what a board lets you change. Grant them with the `ecommerce.admin` gate or the engine's ability gates:

```php
use Illuminate\Support\Facades\Gate;

Gate::define( 'ecommerce.admin', fn ( $user ) => $user->is_admin );
```

With cms-framework installed, the engine's abilities are RBAC permissions: assign the shop-manager role, or individual ecommerce permissions, to your staff.

## Running beside the Livewire board

Both boards use the route names `artisanpack.ecommerce.kanban.*` and the path `/ecommerce-kanban`. To run them in one app (while migrating, or to compare them), give this one its own path and route-name prefix:

```php
// config/artisanpack/ecommerce-kanban-inertia.php
'board' => [
    'route_prefix'      => 'ecommerce-kanban-inertia',
    'route_name_prefix' => 'artisanpack.ecommerce.kanban-inertia.',
    // ...
],
```

## Publishing the views and translations

```bash
php artisan vendor:publish --tag=ecommerce-kanban-inertia-views
php artisan vendor:publish --tag=ecommerce-kanban-inertia-lang
```

Translations publish to `lang/vendor/ecommerce-kanban`, the folder the Livewire board uses, so one set of overrides serves both.
