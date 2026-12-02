---
title: Getting Started
menu_order: 10
---

# Getting Started

This gets the board running in a Laravel app that already has the ecommerce engine installed and migrated.

## Install the packages

```bash
composer require artisanpack-ui/ecommerce-kanban-inertia
php artisan ecommerce-kanban-inertia:install --stack=react
```

The install command publishes `config/artisanpack/ecommerce-kanban-inertia.php` and the root view, then prints the npm packages, the Vite entry and the lines to add. For React:

```bash
npm install @artisanpack-ui/ecommerce-kanban-react @artisanpack-ui/ecommerce-kanban-core @inertiajs/react react react-dom
npm install --save-dev @vitejs/plugin-react
```

## Add the Vite entry

Create `resources/js/ecommerce-kanban.tsx`:

```tsx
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

Add it to the `input` array of the `laravel()` plugin in `vite.config.js`, with `@vitejs/plugin-react` in `plugins`.

## Let your staff in

The board checks the engine's `kanbanBoard.*` abilities. Define the `ecommerce.admin` gate, or grant those abilities, in a service provider:

```php
use Illuminate\Support\Facades\Gate;

Gate::define( 'ecommerce.admin', fn ( $user ) => $user->is_admin );
```

## Create a board

The install command tells you when there is no active board yet, and how to create one: in the store admin, or with `POST /api/ecommerce/v1/kanban/boards`.

## Open the board

Run `npm run dev` and visit `/ecommerce-kanban`.

## Next steps

- [Installation](installation.md) covers Vue, your own Inertia entry and every option.
- [Front End](frontend.md) explains the page names and the resolver.
