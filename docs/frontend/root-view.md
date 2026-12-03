---
title: Root View
menu_order: 20
meta_description: The Blade view every board page renders into, its embedded translations and Vite entries, and what a root view of your own must keep.
---

# Root View

Every board page renders into one Blade view, `ecommerce-kanban-inertia::app`. It is the board's whole HTML shell: the React or Vue page draws everything inside `<body>`, including the layout's header and the toaster.

## What it does

The view at `resources/views/app.blade.php`:

- sets `<html lang>` from the app locale (`pt_BR` becomes `pt-BR`) and `<html dir>` to `rtl` for right-to-left languages (Arabic, Hebrew, Persian, Urdu and the others in `Translations::RTL_LANGUAGES`), so the board mirrors;
- puts `class="ec-kb-standalone"` on `<html>`, which gives the page scroll padding the height of the standalone layout's sticky Navbar, so a focused control never sits under it;
- adds the `csrf-token` meta tag;
- sets `<title inertia data-inertia>` to "Kanban · {app.name}". Both attributes are there so the Inertia 2 and Inertia 3 head managers can replace it;
- embeds the locale's translations as JSON in `<script type="application/json" id="ecommerce-kanban-translations">`;
- adds `@viteReactRefresh` when `inertia.stack` is `react`;
- loads the Vite entries: `inertia.entry`, passed through the `ap.ecommerceKanbanInertia.layout.viteEntries` filter;
- renders `@inertiaHead`;
- renders `@inertia` in a `<body class="ec-kb-page">`. The board stylesheet hangs the page's background, color, font and full-height layout off that class.

The view has no server-rendered markup: the board's middleware switches Inertia's server-side rendering off for board requests, so `@inertiaHead` and `@inertia` always render for the browser to draw. See [No server-side rendering](../installation/requirements.md#no-server-side-rendering).

The translations and the entries load once, with the first page. Inertia visits between the picker and the boards reuse them.

## Which view is used

`HandleKanbanInertiaRequests` picks the root view from the `inertia.root_view` config key and falls back to `ecommerce-kanban-inertia::app` when the key is empty:

```php
// config/artisanpack/ecommerce-kanban-inertia.php
'inertia' => [
	'stack'     => 'react',
	'root_view' => 'ecommerce-kanban-inertia::app',
	'entry'     => 'resources/js/ecommerce-kanban.tsx',
],
```

The middleware is added last to the board's route group, after `board.middleware` and the mutation limiter. It runs after any Inertia middleware your app has in its `web` group, so on board routes the board's root view wins, while your app's own shared props are kept beside `ecommerceKanban`. It is also registered under the alias `ecommerce-kanban-inertia.inertia`, for a host that registers the routes itself.

## Embedded translations

The board's strings are English keys, shared with the Livewire board. The root view embeds the current locale's translations in one script element:

```blade
<script type="application/json" id="ecommerce-kanban-translations">{!! \ArtisanPackUI\EcommerceKanbanInertia\Support\Translations::json() !!}</script>
```

`loadTranslations()` from `-core` reads that element in the browser (its id is `TRANSLATIONS_ELEMENT_ID`), and `__()` and `trans_choice()` look strings up in it. The element holds only the board's own keys, with the values the translator resolves, so your overrides in `lang/vendor/ecommerce-kanban` or `lang/{locale}.json` apply. Keys whose translation is the key itself (all of English) are left out, and the client falls back to the key.

`Translations::json()` encodes `<`, `>`, `&`, `'` and `"`, so a translation can't close the script element. Output it unescaped (`{!! !!}`), as shown. The element has `type="application/json"`, so it never runs and needs no CSP nonce.

The element is sent with the first full page load only. Inertia visits don't resend it, so a locale change needs a full page load. The `Translations` class and the plural rules are described in [Localization](../localization.md).

## Adding entries

To load another stylesheet or script on every board page (your app's stylesheet, a satellite's registration module), add it with the filter rather than editing the view. Return an array of Vite entry paths. Empty and non-string values are dropped, and an empty array loads no entries at all. A single path returned as a string is loaded on its own; any other return value that isn't an array is ignored, and the root view loads `inertia.entry`:

```php
// app/Providers/AppServiceProvider.php
public function boot(): void
{
	addFilter( 'ap.ecommerceKanbanInertia.layout.viteEntries', function ( array $entries ): array {
		$entries[] = 'resources/css/staff.css';

		return $entries;
	} );
}
```

Every entry must also be in the `input` array of the `laravel()` plugin in `vite.config.js`. The filter only applies to the board's own root view. It is listed in [Hooks](../reference/hooks.md).

## Publishing the view

Publish it to change the markup:

```bash
php artisan vendor:publish --tag=ecommerce-kanban-inertia-views
```

It is copied to `resources/views/vendor/ecommerce-kanban-inertia/app.blade.php`, and Laravel then uses your copy in place of the package's. `php artisan ecommerce-kanban-inertia:install` publishes it too; pass `--force` to overwrite an earlier copy.

> **Note:** A published copy doesn't change when you upgrade. Compare it with the package's view after each upgrade.

## Using a root view of your own

Point `inertia.root_view` at your app's root view to boot the board from your own Inertia entry. [Your Own Inertia Entry](../installation/own-inertia-entry.md) walks through the setup. Whatever view you use, keep these parts, or the board breaks in the way listed:

| Keep | Without it |
|---|---|
| `lang` and `dir` on `<html>` from `Translations::htmlLang()` and `Translations::direction()` | Plural rules fall back to English and right-to-left locales don't mirror. |
| The `ecommerce-kanban-translations` script element | Every string shows in English. |
| The `csrf-token` meta tag, or your own CSRF setup | Writes fail with 419. |
| `class="ec-kb-page"` on `<body>` for board pages | The page loses its background, font and full-height layout. |
| `class="ec-kb-standalone"` on `<html>`, when the board draws the standalone layout | A focused card or control can scroll under the sticky Navbar. |
| `@viteReactRefresh` (React only) and an entry that resolves the board pages | Nothing renders, or `EcommerceKanbanPageNotFoundError` is thrown. |
| `@inertiaHead` and `@inertia` | Nothing renders. |
