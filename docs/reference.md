---
title: Reference
menu_order: 85
meta_description: Configuration keys, hooks, commands, routes, middleware, PHP classes and TypeScript exports of the Inertia kanban board.
---

# Reference

## Configuration

`config/artisanpack/ecommerce-kanban-inertia.php`, read under `artisanpack.ecommerce-kanban-inertia`.

| Key | Default | What it does |
|---|---|---|
| `board.routes_enabled` | `true` | Set to false to register the routes yourself. |
| `board.route_prefix` | `ecommerce-kanban` | The path every board route sits under. |
| `board.route_name_prefix` | `artisanpack.ecommerce.kanban.` | The prefix of every route name. Change it only to run beside the Livewire board. |
| `board.middleware` | `[ 'web', 'auth' ]` | Middleware on every board route, JSON routes included. Add 2FA or `verified` here. |
| `layout` | `null` | The layout the pages render in: `standalone`, `admin`, or a name registered in the client `layouts` registry. Null picks `admin` when ecommerce-admin-inertia is active, `standalone` otherwise. |
| `inertia.stack` | `react` | The front end the pages are written in: `react` or `vue`. |
| `inertia.root_view` | `ecommerce-kanban-inertia::app` | The Blade view board pages render into. |
| `inertia.entry` | `resources/js/ecommerce-kanban.tsx` | The Vite entry the root view loads. |
| `cards.per_column` | `25` | Cards a column shows at first, and how many more each "Show more" adds. |
| `realtime.enabled` | `true` | Listens on the engine's private board channel when a broadcaster and Laravel Echo are set up. |
| `realtime.poll_interval` | `30` | Seconds between refreshes when broadcasting is unavailable; 0 turns polling off. |

## Hooks

### Server hooks

Filters and actions fired with `artisanpack-ui/hooks`. They keep the Livewire board's names, with the `ap.ecommerceKanbanInertia.` prefix.

| Hook | Arguments | Returns | When |
|---|---|---|---|
| `ap.ecommerceKanbanInertia.sharedProps` | `array $props`, `Request $request` | `array` | Builds the `ecommerceKanban` prop every page receives. |
| `ap.ecommerceKanbanInertia.boardUrl` | `?string $url`, `KanbanBoard $board`, `array $query` | `?string` | A board's URL, for a host that serves the board pages itself. |
| `ap.ecommerceKanbanInertia.pickerUrl` | `?string $url` | `?string` | The board picker's URL (the layout's brand link); null leaves the brand unlinked. |
| `ap.ecommerceKanbanInertia.layout.viteEntries` | `array $entries` | `array` | The Vite entries the root view loads; `[ inertia.entry ]` by default. Return an empty array to load nothing. |

The hook names are constants on `Support\Hooks`.

### Client hooks

Fired with `@artisanpack-ui/hooks-js` by the React and Vue boards. The names are in `HOOKS` from `@artisanpack-ui/ecommerce-kanban-core`.

| Constant | Hook | Kind | Arguments |
|---|---|---|---|
| `HOOKS.register` | `ap.ecommerceKanban.register` | Action | `registries: EcommerceKanbanRegistries` |
| `HOOKS.pageProps` | `ap.ecommerceKanban.pageProps` | Filter | `props`, `pageName` |
| `HOOKS.toast` | `ap.ecommerceKanban.toast` | Filter | `toast: KanbanToast`; return null to drop it |

## Artisan commands

| Command | Options | What it does |
|---|---|---|
| `ecommerce-kanban-inertia:install` | `--stack=react\|vue`, `--force` | Publishes the config and root view for a stack, prints the front-end setup and checks the board's requirements. |

## Routes

Every route sits under `board.route_prefix`, is named under `board.route_name_prefix` and runs `board.middleware`, then `ThrottleKanbanMutations` and `HandleKanbanInertiaRequests`.

| Method | Path | Name | Page |
|---|---|---|---|
| GET | `/ecommerce-kanban` | `artisanpack.ecommerce.kanban.boards.index` | `EcommerceKanban/Boards/Index`; redirects to the last opened (or only) board unless `pick=1` |
| GET | `/ecommerce-kanban/boards/{board}` | `artisanpack.ecommerce.kanban.boards.show` | `EcommerceKanban/Boards/Show` |

## Middleware

| Class | Alias | What it does |
|---|---|---|
| `Http\Middleware\ThrottleKanbanMutations` | `ecommerce-kanban-inertia.throttle` | Counts writes against the engine's `ecommerce.admin.mutate` limiter. A route with the `ecommerceKanbanRead` default set to true is not counted. |
| `Http\Middleware\HandleKanbanInertiaRequests` | `ecommerce-kanban-inertia.inertia` | Renders into `inertia.root_view` and shares the `ecommerceKanban` prop. |

The routes name the middleware by class; the aliases are there for hosts that register the routes themselves. They differ from the Livewire board's `ecommerce-kanban.throttle`, so both packages can be installed together.

## Publish tags

| Tag | Publishes to |
|---|---|
| `ecommerce-kanban-inertia-config` | `config/artisanpack/ecommerce-kanban-inertia.php` |
| `ecommerce-kanban-inertia-views` | `resources/views/vendor/ecommerce-kanban-inertia` |
| `ecommerce-kanban-inertia-lang` | `lang/vendor/ecommerce-kanban` |

## PHP classes

All under `ArtisanPackUI\EcommerceKanbanInertia`.

| Class | Use |
|---|---|
| `EcommerceKanbanInertiaServiceProvider` | `VERSION`, `PACKAGE_NAME`, `CONFIG_KEY`, `VIEW_NAMESPACE`, `LANG_NAMESPACE`, `MENU_KEY`, `satelliteDescriptor()`, `routesEnabled()` |
| `Inertia\Pages` | Page name constants (`PREFIX`, `BOARDS_INDEX`, `BOARDS_SHOW`) and `isKanbanPage( $name )` |
| `Support\KanbanRoutes` | `prefix()`, `name( $name )`, `has( $name )`, `url( $name, $parameters, $absolute )`, `pathPrefix()` |
| `Support\BoardUrls` | `show( $board, $query )`, `picker()`: board and picker URLs, through the `boardUrl` and `pickerUrl` filters |
| `Support\LastBoard` | `remember( $user, $board )`, `id( $user )`: the board a user last opened, kept in their session |
| `Support\Layout` | `name()`, `props()`, `viteEntries()`, `adminInstalled()` |
| `Support\Hooks` | The server hook names |
| `Queries\BoardsQuery` | `visibleTo( $user, $withCounts )`: the active boards a user may view, in position order |
| `Queries\VisibleCards` | The cards the engine's `ap.ecommerce.kanban.cardQuery` filter leaves visible: `query()`, `assignment()`, `orderIds()`, `ids()`, `count()` |
| `Inertia\Presenters\BoardPickerPresenter` | `present( $boards, $lastBoardId )`, `board( $board, $lastBoardId )` |
| `Support\AdminLinks` | URLs of the ecommerce admin's screens (`createBoardUrl()`, `orderUrl()`, `boardEditUrl()`, `automationUrl()`), or null without the admin |
| `Support\Authorization` | `allows( $user, $ability, $subject )`, `canOpenBoard( $user, $board )` |
| `Support\SharedProps` | `KEY`, `FILTER`, `resolve( $request )` |
| `Support\Toasts` | `success()`, `warning()`, `error()`, `push( $color, $title, $description )`, `pull()` |
| `Support\Translations` | `catalogue( $locale )`, `json( $locale )`, `direction( $locale )`, `htmlLang( $locale )`, `flush()` |
| `Testing\DemoStore` | `OPTIONS`, `seed( $fresh )`: the fixed demo store (with its kanban board) shared by tests, stories and the parity gates |

## TypeScript exports

From `@artisanpack-ui/ecommerce-kanban-core`.

### Pages

| Export | Kind | What it is |
|---|---|---|
| `ECOMMERCE_KANBAN_PAGE_PREFIX` | Constant | `'EcommerceKanban/'` |
| `isEcommerceKanbanPage(name)` | Function | Whether a page name is the board's |
| `createPageResolver(pages, options?)` | Function | Builds `(name) => Promise<page>` from loaders; `options.base` strips a folder from the keys |
| `EcommerceKanbanPageNotFoundError` | Class | Thrown for an unknown page; has `pageName` |
| `PageLoader<TPage>` | Type | A page module loader |
| `PageResolverOptions` | Type | `{ base?: string }` |

### Translations

| Export | Kind | What it is |
|---|---|---|
| `__(key, replace?)` | Function | Translates a string |
| `trans_choice(key, count, replace?)` | Function | Translates a string with plural forms |
| `loadTranslations(root?, locale?)` | Function | Reads the translations the root view embedded |
| `setTranslations(translations, locale?)` | Function | Sets the translations (tests, stories, server rendering) |
| `getLocale()` | Function | The locale plural rules follow |
| `makeReplacements(line, replace?)` | Function | Replaces `:name`, `:Name` and `:NAME` |
| `choose(line, count, locale)` | Function | Picks a plural form, as Laravel's `MessageSelector` |
| `pluralIndex(locale, count)` | Function | The plural form index for a locale |
| `TRANSLATIONS_ELEMENT_ID` | Constant | `'ecommerce-kanban-translations'` |
| `Replacements` | Type | Placeholder values |

### Money

| Export | Kind | What it is |
|---|---|---|
| `subunit(currency)` | Function | Minor-unit digits of a currency |
| `toDecimal(value, scale, trimZeros?)` | Function | Scaled integer to a decimal string |
| `fromDecimal(input, scale)` | Function | Typed text to a scaled integer |
| `toMajor(minor, currency)` | Function | Minor units to a major-unit string |
| `toMinor(major, currency)` | Function | Typed major units to minor units |
| `formatMoney(minor, currency, locale?)` | Function | Formats an amount, with U+2212 for negatives |
| `PERCENT_SCALE` | Constant | `7` |
| `MINUS` | Constant | `'−'` |
| `InvalidAmountError` | Class | Thrown for text that isn't a valid amount |

### Hooks and registries

| Export | Kind | What it is |
|---|---|---|
| `HOOKS` | Constant | The client hook names |
| `CLIENT_HOOK_PREFIX` | Constant | `'ap.ecommerceKanban.'` |
| `createRegistries()` | Function | The registries handed to `HOOKS.register` |
| `createClientRegistry()` | Function | A keyed, ordered registry |
| `RegistryError` | Class | Thrown for an invalid registration |
| `ClientRegistry`, `EcommerceKanbanRegistries`, `RegistryEntry`, `RegisterOptions` | Types | The registry contracts: `widgetViews` and `layouts` |
| `EcommerceKanbanHookName` | Type | A client hook name |

### Prop types

| Export | What it is |
|---|---|
| `EcommerceKanbanSharedProps` | The `ecommerceKanban` prop |
| `KanbanPageProps<TProps>` | A page's props plus the shared ones |
| `KanbanToast` | A queued toast |
| `KanbanLayout` | The `layout` shared prop: `name` and `pickerUrl` |
| `BoardsIndexPageProps`, `BoardsIndexProps`, `BoardPickerBoard` | The board picker's props |
| `BoardsShowPageProps`, `BoardsShowProps`, `BoardSummary` | A board page's props |

### Stylesheet

`@artisanpack-ui/ecommerce-kanban-core/kanban.css`: the board's styles, the same as ecommerce-kanban-livewire's.
