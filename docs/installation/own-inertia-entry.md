---
title: Your Own Inertia Entry
menu_order: 40
meta_description: Serve the Inertia kanban board from your app's own root view and Vite entry instead of the board's separate ones.
---

# Your Own Inertia Entry

By default the board renders into its own root view (`ecommerce-kanban-inertia::app`) and boots from its own Vite entry, so your app's Inertia setup is untouched. If your app already runs Inertia on the same stack, you can serve the board from your app's root view and entry instead: one bundle, and Inertia visits between your pages and the board without a full page load.

## How the two setups differ

| | Separate entry (default) | Your own entry |
| --- | --- | --- |
| Root view | `ecommerce-kanban-inertia::app` | Your root view, such as `app` |
| Vite entry | `inertia.entry`, loaded by the board's root view | Your app's entry |
| Resolver | `resolveEcommerceKanbanPage()` alone | Your resolver, handing board pages to `resolveEcommerceKanbanPage()` |
| `ap.ecommerceKanbanInertia.layout.viteEntries` | Applies | Not used: your root view decides what it loads |
| Links from your Inertia pages to the board | Plain links (a full page load) | Inertia links work |
| Server-side rendering | Never: the board switches it off | Never, even when your app's other pages use it. Don't add the board pages to your SSR entry |

## 1. Install the pages package

Install the npm packages for your stack as in [React](react.md) or [Vue](vue.md), but skip the separate entry file and its `vite.config.js` input.

## 2. Point the board at your root view

```php
// config/artisanpack/ecommerce-kanban-inertia.php
'inertia' => [
	'stack'     => 'react',
	'root_view' => 'app',
	'entry'     => 'resources/js/app.tsx',
],
```

`root_view` is any Blade view name. The board's routes run their own Inertia middleware after `board.middleware`, so board pages render into this view and your app's shared props are kept alongside the board's `ecommerceKanban` prop. With your own root view, `entry` is only read if your view reads it.

## 3. Add the board's pieces to your root view

Your root view needs these things the board's own root view provides:

- **The translations element.** The board reads its strings from it. It's sent with the first full page load only, and Inertia visits don't resend it, so include it on every page, not only board ones. Otherwise a user who lands on one of your pages and then follows an Inertia link into the board sees English strings.
- **`lang` and `dir` on `<html>`** from the app locale. The board's plural rules follow `lang`, and right-to-left locales need `dir="rtl"`.
- **`class="ec-kb-page"` on `<body>`** for board pages. The board stylesheet gives the page its background, color, font and full height through that class. The standalone layout also expects `class="ec-kb-standalone"` on `<html>`, which keeps a focused control from scrolling under its sticky header.
- **The `csrf-token` meta tag**, or your own CSRF setup, for the board's writes.
- **`@viteReactRefresh`** before `@vite`, for React. It's what lets React Refresh work with the dev server.

```blade
{{-- resources/views/app.blade.php --}}
@php
	use ArtisanPackUI\EcommerceKanbanInertia\Inertia\Pages;
	use ArtisanPackUI\EcommerceKanbanInertia\Support\Translations;

	$isKanbanPage = Pages::isKanbanPage( $page['component'] );
@endphp
<!DOCTYPE html>
<html lang="{{ Translations::htmlLang() }}" dir="{{ Translations::direction() }}" @class( [ 'ec-kb-standalone' => $isKanbanPage ] )>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="csrf-token" content="{{ csrf_token() }}">
	<script type="application/json" id="ecommerce-kanban-translations">{!! Translations::json() !!}</script>
	@viteReactRefresh
	@vite( [ 'resources/js/app.tsx' ] )
	@inertiaHead
</head>
<body @class( [ 'ec-kb-page' => $isKanbanPage ] )>
	@inertia
</body>
</html>
```

`Translations::json()` escapes its output for a `<script>` element, so `{!! !!}` is safe here. The element has `type="application/json"`, so it never runs and needs no CSP nonce. What each part does is in [Root View](../frontend/root-view.md).

> **Note:** The `<html>` and `<body>` classes only change when the browser loads a page in full. After an Inertia visit between your pages and the board, they keep the classes they had. If your own pages and the board need different page backgrounds, link between them with a plain `<a href>` in both directions.

## 4. Resolve the board pages in your entry

Hand names that start with `EcommerceKanban/` to the board's resolver, and everything else to yours. Import the board stylesheet once, and call `loadTranslations()` before the first page renders so the board reads its strings.

### React

```tsx
// resources/js/app.tsx
import '@artisanpack-ui/ecommerce-kanban-core/kanban.css';
import { isEcommerceKanbanPage, loadTranslations } from '@artisanpack-ui/ecommerce-kanban-core';
import { resolveEcommerceKanbanPage } from '@artisanpack-ui/ecommerce-kanban-react';
import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';

loadTranslations();

const resolveAppPage = (name: string) =>
  resolvePageComponent(`./Pages/${name}.tsx`, import.meta.glob('./Pages/**/*.tsx'));

createInertiaApp({
  resolve: (name) =>
    isEcommerceKanbanPage(name) ? resolveEcommerceKanbanPage(name) : resolveAppPage(name),
  setup({ el, App, props }) {
    createRoot(el).render(<App {...props} />);
  },
});
```

### Vue

```ts
// resources/js/app.ts
import '@artisanpack-ui/ecommerce-kanban-core/kanban.css';
import { isEcommerceKanbanPage, loadTranslations } from '@artisanpack-ui/ecommerce-kanban-core';
import { resolveEcommerceKanbanPage } from '@artisanpack-ui/ecommerce-kanban-vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h, type DefineComponent } from 'vue';

loadTranslations();

const resolveAppPage = (name: string) =>
  resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob<DefineComponent>('./Pages/**/*.vue'));

createInertiaApp({
  resolve: (name) =>
    isEcommerceKanbanPage(name) ? resolveEcommerceKanbanPage(name) : resolveAppPage(name),
  setup({ el, App, props, plugin }) {
    createApp({ render: () => h(App, props) })
      .use(plugin)
      .mount(el);
  },
});
```

`resolveAppPage` stands for whatever your app resolves pages with today. Board pages set their own layout, so your resolver shouldn't wrap them in your app's layout. To draw the board inside your own app shell instead, register a layout of your own. See [Custom Layouts](../extending/layouts.md).

The board's page names, and the resolver convention behind `resolveEcommerceKanbanPage()`, are in [Pages](../frontend/pages.md).

## 5. Build

```bash
npm run build
```

Your entry already sits in the `input` of the `laravel()` plugin, so `vite.config.js` needs only the React or Vue plugin.
