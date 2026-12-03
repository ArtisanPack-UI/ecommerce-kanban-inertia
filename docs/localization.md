---
title: Localization
menu_order: 65
meta_description: The board's nine languages, how translations reach the React and Vue pages, overriding strings, plural forms and right-to-left layouts.
---

# Localization

Every staff-facing string on the board is translatable, including the drag-and-drop instructions and announcements: on the server with Laravel's `__()` and `trans_choice()`, and in the browser with the functions of the same names from `@artisanpack-ui/ecommerce-kanban-core`. The package ships JSON catalogs for nine languages.

## Shipped languages

| Language | Locale | File |
|---|---|---|
| English | `en` | `lang/en.json` |
| Spanish | `es` | `lang/es.json` |
| French | `fr` | `lang/fr.json` |
| German | `de` | `lang/de.json` |
| Brazilian Portuguese | `pt_BR` | `lang/pt_BR.json` |
| Japanese | `ja` | `lang/ja.json` |
| Simplified Chinese | `zh_CN` | `lang/zh_CN.json` |
| Italian | `it` | `lang/it.json` |
| Arabic | `ar` | `lang/ar.json` |

The strings are keyed by their English text and are the same strings as ecommerce-kanban-livewire's, plus a few for the install command, so one translation serves both boards. The board follows the application locale (`app()->getLocale()`).

The catalogs load in the service provider's `register()`, so they're read even when another package calls `__()` while booting.

## How translations reach the browser

The React and Vue pages don't call the server for strings. Instead:

1. The root view embeds the current locale's catalog as JSON in `<script type="application/json" id="ecommerce-kanban-translations">`, built by `Translations::json()`.
2. `loadTranslations()` from `-core` reads that element once, and takes the locale from `<html lang>` (`pt-BR` becomes `pt_BR`).
3. `__()` and `trans_choice()` look strings up in it. A key with no translation falls back to itself, so English needs no catalog in the browser.

```ts
import { __, loadTranslations, trans_choice } from '@artisanpack-ui/ecommerce-kanban-core';

loadTranslations();

__('Kanban boards');
__(':column is at its WIP limit.', { column: 'Packing' });
trans_choice(':count card|:count cards', count, { count });
```

Call `loadTranslations()` once in your entry, before the first page renders. Replacements (`:name`, `:Name`, `:NAME`) and plural selection follow Laravel's rules, so a string reads the same in PHP and JavaScript. `setTranslations()` sets a catalog directly, for tests and stories.

What the catalog holds:

- **Only the board's keys.** `Translations::catalogue()` takes its keys from the package's `lang/en.json` and looks each one up through Laravel's translator. A key that isn't in the package's English catalog never reaches the browser.
- **Only real translations.** A key whose value is the key itself is left out, so the English catalog is empty and the client falls back to the keys.
- **Your overrides.** Values come from the translator, so overrides in `lang/vendor/ecommerce-kanban/{locale}.json` and in your app's `lang/{locale}.json` apply.

The catalog is sent with the first page only; Inertia visits between board pages don't resend it. Each PHP process builds a locale's catalog once and keeps it, and `Translations::flush()` forgets them. A root view of your own needs the same element. See [Root View](frontend/root-view.md).

Many strings arrive already translated in the props, such as column status labels, card summaries, the connection labels (`realtime.messages`) and toasts. The server translates those in the request's locale.

## Changing the locale

The board reads the locale on each request, so set it the usual way, for example in a middleware added to `board.middleware`:

```php
// app/Http/Middleware/SetStaffLocale.php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetStaffLocale
{
	public function handle( Request $request, Closure $next ): Response
	{
		app()->setLocale( $request->user()?->locale ?? config( 'app.locale' ) );

		return $next( $request );
	}
}
```

Because the catalog only arrives with a full page load, switching the locale needs one. After a user changes their language, send them on with `Inertia::location()` (or a plain link) rather than an Inertia visit, so the root view embeds the new catalog and sets the new `lang` and `dir`.

## Overriding strings

Publish the catalogs:

```bash
php artisan vendor:publish --tag=ecommerce-kanban-inertia-lang
```

They are copied to `lang/vendor/ecommerce-kanban/`, the same folder ecommerce-kanban-livewire reads, so one set of overrides serves both boards. The package loads that folder after its own, so a string there wins. Edit only the strings you want to change.

```json
{
    "Kanban boards": "Order boards"
}
```

An override in `lang/vendor/ecommerce-kanban/en.json` changes the English wording too.

Every package's JSON catalog loads into one shared namespace. When you override a string the engine or another ArtisanPack UI package also uses (such as "Cancel" or "Save"), override it the same way for every package that uses it, or which one wins depends on load order.

## Drag-and-drop announcements

The keyboard instructions and move announcements are translated strings with placeholders the React and Vue boards fill in the browser. The board page receives them in `dragMessages` (and edit mode's and the widget picker's in their own `dragMessages`), built by `BoardPresenter::dragMessages()`:

| Placeholder | Filled with |
|---|---|
| `{item}` | The card ("Order 1002"), or the column or widget being moved |
| `{container}` | The column, or "the board" and "the widget list" |
| `{position}`, `{total}` | The position, and how many items the list holds |

For example, "{item} moved to {container}, position {position} of {total}." Keep every `{placeholder}` when you translate these. They use braces, not colons, because the browser fills them, not `__()`.

## Plural forms

Counts use `trans_choice()` with a singular and a plural segment:

```php
trans_choice( ':count card|:count cards', $count, [ 'count' => $count ] );
```

A segment is picked by the locale's plural rule, the same rule on the server and in the browser, so a catalog needs as many segments as its language has forms:

- **English, Spanish, French, German, Brazilian Portuguese and Italian** use two segments, like the key. In French, 0 is singular ("0 carte"); in the others it is plural.
- **Arabic** has six forms (zero, one, two, 3–10, 11–99, other). Each plain `singular|plural` key has six segments in `ar.json`, and an override must have six too.
- **Japanese and Chinese** have one form. Their catalogs give each plural key a single segment that carries `:count`.

The browser's plural rules are matched by exact locale, as Laravel's are, so a locale Laravel doesn't list always uses the first segment.

## Formats and data that follow the engine

- **Money** in the card slide-out is formatted on the server with the engine's `MoneyFormatter`, in the application locale. `formatMoney()` from `-core` formats amounts in the browser the same way.
- **Dates** on cards and in the slide-out's activity use the engine's `LocalizedDate`.
- **Order, payment and fulfillment status names** are in this package's catalogs. Widget labels and values and automation trigger labels come from the engine, so they follow the engine's translations.
- **Column labels, sub-status names, board names and descriptions** are store data. They show as the store entered them.

## Right-to-left languages

The root view sets `<html dir="rtl">` when the locale's language is written right to left (`Translations::RTL_LANGUAGES`: `ar`, `ckb`, `dv`, `fa`, `he`, `ps`, `sd`, `ug`, `ur` and `yi`). Only the language part counts, so `ar_EG` and `ar-EG` follow `ar`. Pages also get the direction in `ecommerceKanban.direction`, and `<html lang>` is the locale with a hyphen (`pt-BR`).

The board's styles use logical properties, so columns read right to left, icons mirror, and the keyboard's Left and Right, and edit mode's "Move left" and "Move right", follow the visual direction. A root view or layout of your own must set `dir` itself:

```blade
<html lang="{{ \ArtisanPackUI\EcommerceKanbanInertia\Support\Translations::htmlLang() }}" dir="{{ \ArtisanPackUI\EcommerceKanbanInertia\Support\Translations::direction() }}">
```

See [Root View](frontend/root-view.md).

## Translation lint

CI fails when a user-facing string in `src/` or `resources/` isn't wrapped in a translation function, or when a key is missing from any catalog. Run the same check locally from the package:

```bash
vendor/bin/testbench ecommerce:lint:translations --no-engine --path=src --path=resources --lang=lang
```

The test suite (`tests/Feature/Localization/CataloguesTest.php`) also checks that every locale has every English key, that translations keep their placeholders and plural segments, that English is its own translation, and that plurals read correctly for 0, 1 and many, with all six Arabic forms.

When you add a string, add it to all nine catalogs. Strings used only by the React and Vue pages must be in the package's `lang/en.json` too, or `Translations::catalogue()` won't send them.

## Adding a language

Copy `lang/en.json` to `lang/vendor/ecommerce-kanban/{locale}.json` in your application and translate the values. Keep every `:placeholder`, `{placeholder}` and `|` segment. Consider contributing it back.
