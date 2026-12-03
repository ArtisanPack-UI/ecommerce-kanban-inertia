---
title: Getting Started
menu_order: 10
meta_description: Get the Inertia kanban board running with React in a few minutes, from composer require to a working board.
---

# Getting Started

This gets the board running in a Laravel app that already has the `artisanpack-ui/ecommerce` engine (1.2 or later) installed and migrated. It uses React; the [Vue](installation/vue.md) steps are the same with the Vue packages.

## 1. Install the packages

```bash
composer require artisanpack-ui/ecommerce-kanban-inertia
php artisan ecommerce-kanban-inertia:install --stack=react
```

The install command publishes `config/artisanpack/ecommerce-kanban-inertia.php` and the root view, prints the npm packages, the Vite entry and the lines to add, and reports the engine version, how many active boards there are and whether real-time sync is set up. Install the npm packages it prints:

```bash
npm install @artisanpack-ui/ecommerce-kanban-react @artisanpack-ui/ecommerce-kanban-core @inertiajs/react react react-dom
npm install --save-dev @vitejs/plugin-react
```

## 2. Add the Vite entry

Create `resources/js/ecommerce-kanban.tsx`:

```tsx
import '@artisanpack-ui/ecommerce-kanban-core/kanban.css';
import { loadTranslations } from '@artisanpack-ui/ecommerce-kanban-core';
import { resolveEcommerceKanbanPage } from '@artisanpack-ui/ecommerce-kanban-react';
import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';

loadTranslations();

createInertiaApp({
  resolve: (name) => resolveEcommerceKanbanPage(name),
  setup({ el, App, props }) {
    createRoot(el).render(<App {...props} />);
  },
});
```

Add it to the `input` array of the `laravel()` plugin in `vite.config.js`, with `@vitejs/plugin-react` in `plugins`. See [React](installation/react.md).

## 3. Grant access

The engine denies every ability by default, so the board returns 403 until you grant access. The smallest setup is the engine's umbrella ability, in a service provider's `boot()`:

```php
use Illuminate\Support\Facades\Gate;

Gate::define( 'ecommerce.admin', fn ( $user ): bool => $user->is_admin );
```

Or grant only what the board needs: `ecommerce.kanbanBoard.viewAny` and `ecommerce.kanbanBoard.view` to see boards, `ecommerce.kanbanCard.move` to move cards, `ecommerce.kanbanBoard.update` to edit, and `ecommerce.order.view` for the card slide-out. See [Authorization](advanced/authorization.md).

## 4. Create a board (or seed a demo store)

Boards are engine data. Create one in the ecommerce admin or through the engine's REST API (`POST /api/ecommerce/v1/kanban/boards`). On a development database, the engine's demo seeder creates products, orders and a pre-populated "Fulfillment" board:

```bash
php artisan ecommerce:seed-demo
```

Never run it against a live store.

## 5. Open the board

Run `npm run dev` and visit `/ecommerce-kanban` (the `board.route_prefix` config key). The picker sends you straight to your last board, or to the only board when there is one. From there you can drag cards, filter, open a card and, with `kanbanBoard.update`, edit the board.

The board stays in step with other people's changes by polling every 30 seconds. To make it live, turn on the engine's broadcasting and set up Laravel Echo. See [Real-Time Updates](realtime.md).

## Next steps

- [Installation](installation.md) covers [Vue](installation/vue.md), [your own Inertia entry](installation/own-inertia-entry.md) and running [beside the Livewire board](installation/beside-livewire.md).
- [Usage](usage.md) describes what staff can do on the board.
- [Front End](frontend.md) explains the page names, the resolver and the props every page receives.
- [Extending](extending.md) shows how to add card actions, widgets and filter controls.
