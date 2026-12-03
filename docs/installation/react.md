---
title: React
menu_order: 20
meta_description: Install the React pages for the Inertia kanban board, add the Vite plugin and entry, and build.
---

# React

These steps set the board up with `@artisanpack-ui/ecommerce-kanban-react`. `php artisan ecommerce-kanban-inertia:install --stack=react` prints the same packages and lines.

## 1. Run the install command

```bash
php artisan ecommerce-kanban-inertia:install --stack=react
```

It publishes the config with `inertia.stack` set to `react` and `inertia.entry` set to `resources/js/ecommerce-kanban.tsx`, and publishes the root view.

> **Note:** When the config is already published, the command writes `'stack'` and `'entry'` only while both still hold the package's defaults, and always together. A config that names another stack, or that you've customized, is left alone, and the command warns about each of `inertia.stack` and `inertia.entry` that doesn't match React. Then `inertia.stack` must be `react` and `inertia.entry` must point at your React entry, or the root view keeps loading the Vue entry. Fix them by hand, or run the command again with `--force`, which replaces the config file and the published root view, so back up your changes first. See [Artisan Commands](../reference/commands.md).

## 2. Install the npm packages

```bash
npm install @artisanpack-ui/ecommerce-kanban-react @artisanpack-ui/ecommerce-kanban-core @inertiajs/react react react-dom
npm install --save-dev @vitejs/plugin-react
```

| Package | Used for |
| --- | --- |
| `@artisanpack-ui/ecommerce-kanban-react` | The board pages and `resolveEcommerceKanbanPage()` |
| `@artisanpack-ui/ecommerce-kanban-core` | The board stylesheet, translations, money and real-time helpers, hook names and prop types |
| `@inertiajs/react` | The Inertia client |
| `react`, `react-dom` | React |
| `@vitejs/plugin-react` | Compiles JSX and enables React Refresh in development |

Skip any you already have. Keep `@inertiajs/react` on the same major version as `inertiajs/inertia-laravel`.

## 3. Create the entry file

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

The entry imports the board stylesheet once, reads the translations the root view embedded, and hands every page name to the board's resolver. The pages set their own layout (the standalone layout or the admin's shell, and the toaster), so the entry needs nothing else. See [Pages](../frontend/pages.md) for how the resolver finds a page.

Vite compiles `.tsx` without a TypeScript setup of your own. If you'd rather use `.jsx`, name the file `resources/js/ecommerce-kanban.jsx` and set `inertia.entry` to match.

## 4. Add the plugin and the entry to Vite

In `vite.config.js`, add the React plugin and list the entry in the `input` of the `laravel()` plugin:

```js
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';

export default defineConfig({
  plugins: [
    laravel({
      input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/ecommerce-kanban.tsx'],
      refresh: true,
    }),
    react(),
  ],
});
```

Keep your app's own entries in `input`. The path you add must match `inertia.entry`, because the root view loads that entry with `@vite`.

## 5. Build

```bash
npm run build
```

Or run `npm run dev` while you work. The root view adds `@viteReactRefresh` when `inertia.stack` is `react`, so React Refresh works with the dev server.

Then open `/ecommerce-kanban`.

## Loading your own stylesheet too

The root view loads only `inertia.entry`. To add another entry, such as a stylesheet that loads the design system, use the `ap.ecommerceKanbanInertia.layout.viteEntries` filter. See [Root View](../frontend/root-view.md).

## Real-time sync

For live boards, set up Laravel Echo in your app as well. See [Broadcasting with Echo](../realtime/broadcasting.md).

## Booting from your own entry

To serve the board from your app's existing Inertia entry and root view instead of a separate one, see [Your Own Inertia Entry](own-inertia-entry.md).
