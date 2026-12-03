---
title: Vue
menu_order: 30
meta_description: Install the Vue pages for the Inertia kanban board, add the Vite plugin and entry, and build.
---

# Vue

These steps set the board up with `@artisanpack-ui/ecommerce-kanban-vue`. `php artisan ecommerce-kanban-inertia:install --stack=vue` prints the same packages and lines.

## 1. Run the install command

```bash
php artisan ecommerce-kanban-inertia:install --stack=vue
```

It publishes the config with `inertia.stack` set to `vue` and `inertia.entry` set to `resources/js/ecommerce-kanban.ts`, and publishes the root view.

> **Note:** When the config is already published, the command writes `'stack'` and `'entry'` only while both still hold the package's defaults, and always together. A config that names another stack, or that you've customized, is left alone, and the command warns about each of `inertia.stack` and `inertia.entry` that doesn't match Vue. Then `inertia.stack` must be `vue` and `inertia.entry` must point at your Vue entry. Otherwise the root view adds React Refresh, which a Vue build can't serve, or loads the React entry. Fix them by hand, or run the command again with `--force`, which replaces the config file and the published root view, so back up your changes first. See [Artisan Commands](../reference/commands.md).

## 2. Install the npm packages

```bash
npm install @artisanpack-ui/ecommerce-kanban-vue @artisanpack-ui/ecommerce-kanban-core @inertiajs/vue3 vue
npm install --save-dev @vitejs/plugin-vue
```

| Package | Used for |
| --- | --- |
| `@artisanpack-ui/ecommerce-kanban-vue` | The board pages and `resolveEcommerceKanbanPage()` |
| `@artisanpack-ui/ecommerce-kanban-core` | The board stylesheet, translations, money and real-time helpers, hook names and prop types |
| `@inertiajs/vue3` | The Inertia client |
| `vue` | Vue 3 |
| `@vitejs/plugin-vue` | Compiles single-file components |

Skip any you already have. Keep `@inertiajs/vue3` on the same major version as `inertiajs/inertia-laravel`.

## 3. Create the entry file

Create `resources/js/ecommerce-kanban.ts`:

```ts
import '@artisanpack-ui/ecommerce-kanban-core/kanban.css';
import { loadTranslations } from '@artisanpack-ui/ecommerce-kanban-core';
import { resolveEcommerceKanbanPage } from '@artisanpack-ui/ecommerce-kanban-vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { createApp, h } from 'vue';

loadTranslations();

createInertiaApp({
  resolve: (name) => resolveEcommerceKanbanPage(name),
  setup({ el, App, props, plugin }) {
    createApp({ render: () => h(App, props) })
      .use(plugin)
      .mount(el);
  },
});
```

The entry imports the board stylesheet once, reads the translations the root view embedded, and hands every page name to the board's resolver. The pages set their own layout, so the entry needs nothing else. See [Pages](../frontend/pages.md) for how the resolver finds a page.

If you'd rather use plain JavaScript, name the file `resources/js/ecommerce-kanban.js` and set `inertia.entry` to match.

## 4. Add the plugin and the entry to Vite

In `vite.config.js`, add the Vue plugin and list the entry in the `input` of the `laravel()` plugin:

```js
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
  plugins: [
    laravel({
      input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/ecommerce-kanban.ts'],
      refresh: true,
    }),
    vue(),
  ],
});
```

Keep your app's own entries in `input`. The path you add must match `inertia.entry`, because the root view loads that entry with `@vite`.

## 5. Build

```bash
npm run build
```

Or run `npm run dev` while you work. Then open `/ecommerce-kanban`.

## Loading your own stylesheet too

The root view loads only `inertia.entry`. To add another entry, such as a stylesheet that loads the design system, use the `ap.ecommerceKanbanInertia.layout.viteEntries` filter. See [Root View](../frontend/root-view.md).

## Real-time sync

For live boards, set up Laravel Echo in your app as well. See [Broadcasting with Echo](../realtime/broadcasting.md).

## Booting from your own entry

To serve the board from your app's existing Inertia entry and root view instead of a separate one, see [Your Own Inertia Entry](own-inertia-entry.md).
