---
title: PHP API
menu_order: 50
meta_description: Every public PHP class, method and constant of the Inertia kanban board, for host apps and satellite packages.
---

# PHP API

The PHP classes your app or satellite package can call. Everything sits under the `ArtisanPackUI\EcommerceKanbanInertia\` namespace, and the class names below are relative to it (`Support\Toasts` is `ArtisanPackUI\EcommerceKanbanInertia\Support\Toasts`). The guides in [Front End](../frontend.md), [Extending](../extending.md) and [Real-Time Updates](../realtime.md) show each one in context; this page is the lookup.

Most extensions only need the [hooks](hooks.md). The classes here are for hosts and satellites that build their own: linking to a board, queuing a toast, reading a widget tone or checking an ability the way the board does. The client half of every extension point (the React or Vue component you register) is in [TypeScript](typescript.md).

Every entry is **Since:** 1.0.0. Examples include the `use` statements they need.

- [Routes and URLs](#routes-and-urls): route names that follow `board.route_name_prefix`, board and picker URLs, and the last opened board.
- [Toasts, shared props and translations](#toasts-shared-props-and-translations): queuing toasts, the `ecommerceKanban` shared prop and the translation catalogue.
- [Layout](#layout): which layout the pages render in and the Vite entries the root view loads.
- [Hook names](#hook-names): the server hook name constants.
- [Actions and filter controls](#actions-and-filter-controls): card actions, toolbar buttons, the action list cleaner and filter controls.
- [Widgets, statuses and links](#widgets-statuses-and-links): widget tones, status labels, icon names, safe URLs and links into the ecommerce admin.
- [Authorization and tokens](#authorization-and-tokens): ability checks and the one-time tokens behind destructive actions.
- [Queries](#queries): the boards a user may open and the cards a board shows.
- [Inertia](#inertia): page names and middleware.
- [Service provider](#service-provider): public constants and the satellite descriptor.
- [Testing](#testing): the demo store seeder.
- [Screen helpers](#screen-helpers): the presenters and helpers behind the built-in screens.
- [Controllers, requests and the install command](#controllers-requests-and-the-install-command): listed for completeness; apps don't call them.

## Routes and URLs

Build links to the board with these classes rather than with `route()` and a hard-coded name. They follow `board.route_name_prefix`, so the links keep working when the board runs [beside the Livewire board](../installation/beside-livewire.md) under another prefix.

## KanbanRoutes

`Support\KanbanRoutes` builds the board's route names from the `board.route_name_prefix` config key. Every route is listed in [Routes](routes.md).

| Constant | Value | Description |
| --- | --- | --- |
| `DEFAULT_PREFIX` | `'artisanpack.ecommerce.kanban.'` | The route-name prefix used when `board.route_name_prefix` is empty. |
| `ID_PATTERN` | `'[0-9]{1,18}'` | The route pattern for an id parameter (`{board}`, `{column}`, `{order}`, `{automation}`). |

### `KanbanRoutes::prefix()`

```php
public static function prefix(): string
```

The configured route-name prefix, trimmed and always ending in one dot. An empty or non-string value gives `DEFAULT_PREFIX`.

**Returns:** `string`

**Since:** 1.0.0

### `KanbanRoutes::name()`

```php
public static function name( string $name ): string
```

The full name of a board route.

| Parameter | Type | Description |
| --- | --- | --- |
| `$name` | `string` | The route name without the prefix, such as `boards.show`. |

**Returns:** `string`, such as `artisanpack.ecommerce.kanban.boards.show`.

**Since:** 1.0.0

### `KanbanRoutes::has()`

```php
public static function has( string $name ): bool
```

Whether a board route is registered. It is false for every route when `board.routes_enabled` is off and the host hasn't registered them.

| Parameter | Type | Description |
| --- | --- | --- |
| `$name` | `string` | The route name without the prefix. |

**Returns:** `bool`

**Since:** 1.0.0

### `KanbanRoutes::url()`

```php
public static function url( string $name, array $parameters = [], bool $absolute = true ): string
```

The URL of a board route, through Laravel's `route()`. It throws for a route that isn't registered, so check `has()` first when the routes may be off.

| Parameter | Type | Description |
| --- | --- | --- |
| `$name` | `string` | The route name without the prefix. |
| `$parameters` | `array<string, mixed>` | Route parameters and query string values. |
| `$absolute` | `bool` | Whether to return an absolute URL. |

**Returns:** `string`

**Since:** 1.0.0

```php
use ArtisanPackUI\EcommerceKanbanInertia\Support\KanbanRoutes;

$pickerUrl = KanbanRoutes::has( 'boards.index' ) ? KanbanRoutes::url( 'boards.index' ) : null;
```

### `KanbanRoutes::pathPrefix()`

```php
public static function pathPrefix(): string
```

The `board.route_prefix` config key without slashes (`ecommerce-kanban` by default): the path every board route sits under.

**Returns:** `string`

**Since:** 1.0.0

## BoardUrls

`Support\BoardUrls` gives the URLs of the two board screens. Both run through a filter, so a host that serves the board pages itself can point them elsewhere. Guide: [Board picker](../usage/board-picker.md).

| Constant | Value | Description |
| --- | --- | --- |
| `INDEX_ROUTE` | `'boards.index'` | The board picker's route name, without the prefix. |
| `SHOW_ROUTE` | `'boards.show'` | A board's route name, without the prefix. |

### `BoardUrls::show()`

```php
public static function show( KanbanBoard $board, array $query = [] ): ?string
```

A board's URL with an optional query string, after the `ap.ecommerceKanbanInertia.boardUrl` filter. `null` when the route isn't registered and no filter supplies one, or when the filter returns an empty value.

| Parameter | Type | Description |
| --- | --- | --- |
| `$board` | `KanbanBoard` | The board. |
| `$query` | `array<string, mixed>` | Query string values, such as `[ 'card' => $order->id ]` to open the card slide-out or the [filter parameters](../usage/filters.md). |

**Returns:** `string|null`

**Since:** 1.0.0

```php
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\EcommerceKanbanInertia\Support\BoardUrls;

$url = BoardUrls::show( KanbanBoard::query()->findOrFail( $boardId ), [ 'stale' => 1 ] );
```

### `BoardUrls::picker()`

```php
public static function picker(): ?string
```

The board picker's URL with `pick=1`, so it always lists the boards instead of redirecting to the last opened one, after the `ap.ecommerceKanbanInertia.pickerUrl` filter. The layout's brand links here; `null` leaves the brand unlinked.

**Returns:** `string|null`

**Since:** 1.0.0

## LastBoard

`Support\LastBoard` remembers the board a user last opened, in their session, so the board picker can send them straight back to it. Guide: [Board picker](../usage/board-picker.md).

| Constant | Value | Description |
| --- | --- | --- |
| `SESSION_KEY` | `'artisanpack.ecommerce-kanban.last_board'` | The session key prefix; the user's id is appended. |

### `LastBoard::remember()`

```php
public static function remember( ?Authenticatable $user, KanbanBoard $board ): void
```

Records `$board` as the board `$user` last opened. Does nothing for a guest or without a session.

| Parameter | Type | Description |
| --- | --- | --- |
| `$user` | `Authenticatable\|null` | The user. |
| `$board` | `KanbanBoard` | The board they opened. |

**Returns:** `void`

**Since:** 1.0.0

### `LastBoard::id()`

```php
public static function id( ?Authenticatable $user ): ?int
```

The id of the board `$user` last opened, or `null`.

| Parameter | Type | Description |
| --- | --- | --- |
| `$user` | `Authenticatable\|null` | The user. |

**Returns:** `int|null`

**Since:** 1.0.0

## Toasts, shared props and translations

## Toasts

`Support\Toasts` queues toasts for the next board page the user sees. A controller action queues a toast and redirects; the next page receives it in the `ecommerceKanban.toasts` shared prop and shows it once. Toasts are flashed to the session, and nothing is queued when there is no session. Guide: [Toasts](../frontend/toasts.md).

| Constant | Value | Description |
| --- | --- | --- |
| `SESSION_KEY` | `'ecommerce-kanban-inertia.toasts'` | The session key the toasts are flashed under. |
| `COLORS` | `[ 'success', 'warning', 'error', 'info' ]` | The colors the toaster draws. `push()` queues any other color as `info`. |

```php
use ArtisanPackUI\EcommerceKanbanInertia\Support\Toasts;

Toasts::success( __( 'Labels printed' ), __( 'Sent to the packing station printer.' ) );

return back();
```

### `Toasts::success()`

```php
public static function success( string $title, ?string $description = null ): void
```

Queues a success toast.

| Parameter | Type | Description |
| --- | --- | --- |
| `$title` | `string` | The toast's title, already translated. |
| `$description` | `string\|null` | An optional second line. |

**Returns:** `void`

**Since:** 1.0.0

### `Toasts::warning()`

```php
public static function warning( string $title, ?string $description = null ): void
```

Queues a warning toast. Parameters as `success()`.

**Returns:** `void`

**Since:** 1.0.0

### `Toasts::error()`

```php
public static function error( string $title, ?string $description = null ): void
```

Queues an error toast. Parameters as `success()`.

**Returns:** `void`

**Since:** 1.0.0

### `Toasts::push()`

```php
public static function push( string $color, string $title, ?string $description = null, ?int $duration = null ): void
```

Queues a toast.

| Parameter | Type | Description |
| --- | --- | --- |
| `$color` | `string` | `success`, `warning`, `error` or `info`. Any other value is queued as `info`. |
| `$title` | `string` | The title. |
| `$description` | `string\|null` | An optional second line. |
| `$duration` | `int\|null` | How long it stays, in milliseconds; `null` for the toaster's default. |

**Returns:** `void`

**Since:** 1.0.0

### `Toasts::pushToast()`

```php
public static function pushToast( array $toast ): void
```

Queues a toast built elsewhere, such as the one [`AutomationFeedback`](#screen-helpers) builds.

| Parameter | Type | Description |
| --- | --- | --- |
| `$toast` | `array{title: string, color: string, description?: string\|null, duration?: int}` | The toast. |

**Returns:** `void`

**Since:** 1.0.0

### `Toasts::pull()`

```php
public static function pull(): array
```

The toasts queued for this request, removed from the session. Entries without a `title` and `color` are dropped. The shared props call it; you rarely need to.

**Returns:** `list<array{title: string, description: string|null, color: string, duration?: int}>`

**Since:** 1.0.0

## SharedProps

`Support\SharedProps` builds the `ecommerceKanban` prop every board page receives (`EcommerceKanbanSharedProps` in `-core`). Guide: [Shared props](../frontend/shared-props.md).

| Constant | Value | Description |
| --- | --- | --- |
| `KEY` | `'ecommerceKanban'` | The prop's name. |
| `FILTER` | `'ap.ecommerceKanbanInertia.sharedProps'` | The filter the props run through. |

### `SharedProps::resolve()`

```php
public static function resolve( Request $request ): array
```

The shared props for a request, after the `ap.ecommerceKanbanInertia.sharedProps` filter: `locale`, `direction`, `routes` (`namePrefix`, `base`), `layout` (see [`Layout::props()`](#layoutprops)) and `toasts` (see [`Toasts::pull()`](#toastspull)).

| Parameter | Type | Description |
| --- | --- | --- |
| `$request` | `Request` | The request. |

**Returns:** `array<string, mixed>`

**Since:** 1.0.0

## Translations

`Support\Translations` builds the translation catalogue the React and Vue pages read. The root view embeds it as JSON. Guides: [Localization](../localization.md), [Root view](../frontend/root-view.md).

| Constant | Value | Description |
| --- | --- | --- |
| `RTL_LANGUAGES` | `[ 'ar', 'ckb', 'dv', 'fa', 'he', 'ps', 'sd', 'ug', 'ur', 'yi' ]` | Languages written right to left. |

### `Translations::catalogue()`

```php
public static function catalogue( ?string $locale = null ): array
```

The board's translated strings for a locale: every key in the package's `lang/en.json`, looked up through Laravel's JSON translations (so overrides in `lang/vendor/ecommerce-kanban` and the app's own `lang/{locale}.json` apply). Keys with no translation are left out, so the client falls back to the key. Cached per locale for the request.

| Parameter | Type | Description |
| --- | --- | --- |
| `$locale` | `string\|null` | The locale; the app locale when `null`. |

**Returns:** `array<string, string>`

**Since:** 1.0.0

### `Translations::json()`

```php
public static function json( ?string $locale = null ): string
```

The catalogue as JSON, safe to embed in a `<script>` element (`<`, `>`, `'`, `"` and `&` are escaped). An empty catalogue is `{}`.

| Parameter | Type | Description |
| --- | --- | --- |
| `$locale` | `string\|null` | The locale; the app locale when `null`. |

**Returns:** `string`

**Since:** 1.0.0

```blade
<script type="application/json" id="ecommerce-kanban-translations">{!! \ArtisanPackUI\EcommerceKanbanInertia\Support\Translations::json() !!}</script>
```

### `Translations::direction()`

```php
public static function direction( ?string $locale = null ): string
```

`rtl` when the locale's language is in `RTL_LANGUAGES`, `ltr` otherwise.

| Parameter | Type | Description |
| --- | --- | --- |
| `$locale` | `string\|null` | The locale; the app locale when `null`. |

**Returns:** `'ltr'|'rtl'`

**Since:** 1.0.0

### `Translations::htmlLang()`

```php
public static function htmlLang( ?string $locale = null ): string
```

The locale as an HTML `lang` value: `pt_BR` becomes `pt-BR`.

| Parameter | Type | Description |
| --- | --- | --- |
| `$locale` | `string\|null` | The locale; the app locale when `null`. |

**Returns:** `string`

**Since:** 1.0.0

### `Translations::flush()`

```php
public static function flush(): void
```

Forgets the catalogues built so far. Call it in tests, or in a long-running worker after the translation files change.

**Returns:** `void`

**Since:** 1.0.0

## Layout

`Support\Layout` picks the layout the board pages render in and the Vite entries the root view loads. Guides: [Layouts](../frontend/layouts.md), [Custom layouts](../extending/layouts.md), [Root view](../frontend/root-view.md).

| Constant | Value | Description |
| --- | --- | --- |
| `STANDALONE` | `'standalone'` | The board's own layout. |
| `ADMIN` | `'admin'` | The ecommerce admin's shell. |
| `ADMIN_PACKAGE` | `'artisanpack-ui/ecommerce-admin-inertia'` | The admin satellite whose presence picks `ADMIN`. |

### `Layout::name()`

```php
public static function name(): string
```

The layout name: the `layout` config key when it is a non-empty string, else `admin` when ecommerce-admin-inertia is installed and active, else `standalone`.

**Returns:** `string`

**Since:** 1.0.0

### `Layout::props()`

```php
public static function props(): array
```

The `ecommerceKanban.layout` shared prop: the layout `name` and `pickerUrl`, the board picker URL the brand links to ([`BoardUrls::picker()`](#boardurlspicker)).

**Returns:** `array{name: string, pickerUrl: string|null}`

**Since:** 1.0.0

### `Layout::viteEntries()`

```php
public static function viteEntries(): array
```

The Vite entries the root view loads: `[ inertia.entry ]` (`resources/js/ecommerce-kanban.tsx` when the key is empty), after the `ap.ecommerceKanbanInertia.layout.viteEntries` filter. Non-string and empty entries are dropped, so a filter can return `[]` to load nothing.

**Returns:** `list<string>`

**Since:** 1.0.0

### `Layout::adminInstalled()`

```php
public static function adminInstalled(): bool
```

Whether ecommerce-admin-inertia is registered and active in the engine's `SatelliteRegistry`. False when the registry can't be read.

**Returns:** `bool`

**Since:** 1.0.0

## Hook names

`Support\Hooks` holds the name of every `ap.ecommerceKanbanInertia.*` server hook as a constant. They keep ecommerce-kanban-livewire's names and arguments with this package's prefix. The arguments and return values of each are in [Hooks](hooks.md).

| Constant | Hook | Kind |
| --- | --- | --- |
| `SHARED_PROPS` | `ap.ecommerceKanbanInertia.sharedProps` | Filter |
| `BOARD_URL` | `ap.ecommerceKanbanInertia.boardUrl` | Filter |
| `PICKER_URL` | `ap.ecommerceKanbanInertia.pickerUrl` | Filter |
| `VITE_ENTRIES` | `ap.ecommerceKanbanInertia.layout.viteEntries` | Filter |
| `WIDGET_VIEW` | `ap.ecommerceKanbanInertia.widgetView` | Filter |
| `CARD_ACTIONS` | `ap.ecommerceKanbanInertia.cardActions` | Filter |
| `FILTERS` | `ap.ecommerceKanbanInertia.filters` | Filter |
| `BOARD_TOOLBAR` | `ap.ecommerceKanbanInertia.boardToolbar` | Filter |
| `CARD_CLASSES` | `ap.ecommerceKanbanInertia.cardClasses` | Filter |
| `BOARD_RENDERED` | `ap.ecommerceKanbanInertia.boardRendered` | Action |
| `CARD_MOVE_FAILED` | `ap.ecommerceKanbanInertia.cardMoveFailed` | Action |

```php
use ArtisanPackUI\EcommerceKanbanInertia\Support\Hooks;

addFilter( Hooks::CARD_CLASSES, function ( array $classes, $order ): array {
	if ( true === ( $order->meta['rush'] ?? false ) ) {
		$classes[] = 'is-rush';
	}

	return $classes;
} );
```

Check `class_exists( Hooks::class )` first when the board is an optional dependency of your package.

## Actions and filter controls

These classes build the card menus, header buttons and extra filter bar controls from their filters. Guides: [Card and toolbar actions](../extending/card-actions.md), [Filter controls](../extending/filter-controls.md).

## CardActions

`Support\CardActions` builds a card's actions menu: Open, Move to…, Remove from board, then anything from the `ap.ecommerceKanbanInertia.cardActions` filter, cleaned by [`ActionList`](#actionlist).

| Constant | Value | Description |
| --- | --- | --- |
| `FILTER` | `'ap.ecommerceKanbanInertia.cardActions'` | The filter the actions run through. |
| `OPEN_EVENT` | `'ec-kb-open-card'` | The built-in "Open" action's event. |
| `MOVE_EVENT` | `'ec-kb-move-card'` | The built-in "Move to…" action's event. |
| `REMOVE_EVENT` | `'ec-kb-remove-card'` | The built-in "Remove from board" action's event. |

### `CardActions::__construct()`

```php
public function __construct( KanbanBoard $board, ?Authenticatable $user )
```

| Parameter | Type | Description |
| --- | --- | --- |
| `$board` | `KanbanBoard` | The board the cards are on. |
| `$user` | `Authenticatable\|null` | The viewer, whose abilities decide which actions are kept. |

**Since:** 1.0.0

### `CardActions::for()`

```php
public function for( Order $order, KanbanColumn $column ): array
```

The actions the viewer may take on a card, one per key. "Open" links to the board URL with `?card=` and needs no ability; "Move to…" needs `kanbanCard.move` and "Remove from board" `kanbanBoard.update`. A satellite action that reuses a built-in key (`open`, `move`, `remove`) doesn't replace the built-in. Abilities are checked against the board and cached per instance.

| Parameter | Type | Description |
| --- | --- | --- |
| `$order` | `Order` | The card's order. |
| `$column` | `KanbanColumn` | The column the card is in. |

**Returns:** `list<array{key: string, label: string, icon: string|null, url: string|null, event: string|null}>`

**Since:** 1.0.0

## BoardToolbar

`Support\BoardToolbar` builds the extra board header buttons from the `ap.ecommerceKanbanInertia.boardToolbar` filter (none by default), in the card action shape.

| Constant | Value | Description |
| --- | --- | --- |
| `FILTER` | `'ap.ecommerceKanbanInertia.boardToolbar'` | The filter the buttons come from. |

### `BoardToolbar::__construct()`

```php
public function __construct( KanbanBoard $board, ?Authenticatable $user )
```

| Parameter | Type | Description |
| --- | --- | --- |
| `$board` | `KanbanBoard` | The board. |
| `$user` | `Authenticatable\|null` | The viewer. |

**Since:** 1.0.0

### `BoardToolbar::actions()`

```php
public function actions(): array
```

The header buttons the viewer may use, cleaned by [`ActionList::normalize()`](#actionlistnormalize), with abilities checked against the board.

**Returns:** `list<array{key: string, label: string, icon: string|null, url: string|null, event: string|null}>`

**Since:** 1.0.0

## ActionList

`Support\ActionList` cleans an action list that went through a filter.

### `ActionList::normalize()`

```php
public static function normalize( mixed $actions, callable $allows, array $preferred = [] ): array
```

The well-formed actions the viewer may take, in order, one per key. Each action needs a non-empty `key` and `label`, and a `url` (http, https, mailto or relative; see [`SafeUrl`](#safeurl)) or an `event`. `icon` goes through [`Icons::name()`](#iconsname). An action naming an `ability` the viewer doesn't hold is dropped. Of several actions with one key the first is kept, unless `$preferred` names an event for that key, in which case the first action with that event wins.

| Parameter | Type | Description |
| --- | --- | --- |
| `$actions` | `mixed` | The filtered list; anything but an array gives `[]`. |
| `$allows` | `callable(string): bool` | Whether the viewer holds an ability. |
| `$preferred` | `array<string, string>` | Key → event of the built-in actions that must win their key. |

**Returns:** `list<array{key: string, label: string, icon: string|null, url: string|null, event: string|null}>`

**Since:** 1.0.0

## FilterControls

`Support\FilterControls` reads the filter controls satellites add to the filter bar's "More filters".

| Constant | Value | Description |
| --- | --- | --- |
| `FILTER` | `'ap.ecommerceKanbanInertia.filters'` | The filter the controls come from. |
| `TYPES` | `[ 'toggle', 'select', 'text' ]` | The control types. |

### `FilterControls::for()`

```php
public static function for( KanbanBoard $board ): array
```

The valid controls for a board, one per key. A control needs a `key` matching `^[a-z][a-z0-9_]{0,39}$` that isn't one of the built-in filter keys, a `label` and a `type` from `TYPES` (`text` when missing). Options accept `id` or `value` and `name` or `label`; a `select` with no valid options is dropped.

| Parameter | Type | Description |
| --- | --- | --- |
| `$board` | `KanbanBoard` | The board. |

**Returns:** `list<array{key: string, label: string, type: string, options: list<array{id: string, name: string}>}>`

**Since:** 1.0.0

## Widgets, statuses and links

## WidgetViews

`Support\WidgetViews` presents one widget payload from the engine's `KanbanCardRenderer` for the React and Vue cards. Guide: [Card widgets](../extending/card-widgets.md).

| Constant | Value | Description |
| --- | --- | --- |
| `FILTER` | `'ap.ecommerceKanbanInertia.widgetView'` | The filter that picks a widget's client view. |
| `TONES` | `neutral`, `success`, `warning`, `danger`, `info` | Each tone's design-system Badge `color` (`neutral`, `success`, `warning`, `error`, `info`) and `icon` (none, `o-check-circle`, `o-exclamation-triangle`, `o-x-circle`, `o-information-circle`). |
| `TAG_KEYS` | `[ 'tags' ]` | Widget keys whose neutral tone reads in the `info` color. |

### `WidgetViews::present()`

```php
public static function present( array $payload, string $idPrefix = '' ): array
```

A widget payload for the front end (`KanbanWidget` in `-core`). It keeps the payload's own keys and sets `key`, `label`, `value`, `tone` (an unknown tone is `neutral`), `tooltip`, a safe `href`, `view` (the `widgetViews` client registry key, from the `ap.ecommerceKanbanInertia.widgetView` filter, else the widget's key), `color`, `toneIcon`, `toneText`, `icons` (the tone's icon, then the payload's) and `tooltipId`.

| Parameter | Type | Description |
| --- | --- | --- |
| `$payload` | `array<string, mixed>` | The engine's widget payload. |
| `$idPrefix` | `string` | The card's id prefix, for `tooltipId`; empty gives a `null` `tooltipId`. |

**Returns:** `array<string, mixed>`

**Since:** 1.0.0

### `WidgetViews::tone()`

```php
public static function tone( ?string $tone, ?string $key = null ): array
```

A tone's color, icon and screen-reader text ("Good", "Needs attention", "Problem", "Note", or `null` for neutral). Unknown tones are neutral, and a neutral widget whose key is in `TAG_KEYS` reads as `info` with no text.

| Parameter | Type | Description |
| --- | --- | --- |
| `$tone` | `string\|null` | The tone. |
| `$key` | `string\|null` | The widget's key. |

**Returns:** `array{color: string, icon: string|null, text: string|null}`

**Since:** 1.0.0

## Statuses

`Support\Statuses` holds translated labels for the engine's order (`system`), payment and fulfillment statuses, used by the filter bar and the card slide-out.

| Constant | Value | Description |
| --- | --- | --- |
| `EXIT` | `[ 'cancelled', 'refunded', 'failed' ]` | The order statuses of exit columns, which ask for confirmation before a card moves in. |

| Method | Description |
| --- | --- |
| `labels( string $type ): array` | Known values for `system`, `payment` or `fulfillment` with their translated labels; `[]` for another type. |
| `label( string $type, ?string $value ): string` | One status's label. An unknown value is shown as a headline (`on_hold` becomes "On Hold"). |
| `tone( string $type, ?string $value ): string` | The widget tone a payment or fulfillment status reads in: `success` for paid and fulfilled, `warning` for a pending payment, `info` for partly refunded and partly fulfilled, `danger` for a failed payment, `neutral` otherwise. |
| `options( string $type ): array` | The statuses as `[ 'id' => $value, 'name' => $label ]` options. |

All are static. **Since:** 1.0.0

## Icons

`Support\Icons` normalizes the icon names hooks and the engine hand the board (column icons, card actions, widget icons) to the design system's names.

### `Icons::name()`

```php
public static function name( ?string $name ): ?string
```

The design system's name for an icon. A name containing a dot, or starting with `o-`, `s-`, `m-` or `c-`, is kept; any other is given the `o-` (outline) prefix. Empty names, and names with characters other than letters, digits, dots and hyphens, give `null`.

| Parameter | Type | Description |
| --- | --- | --- |
| `$name` | `string\|null` | The icon name, such as `truck` or `s-truck`. |

**Returns:** `string|null`

**Since:** 1.0.0

## SafeUrl

`Support\SafeUrl` keeps links that come from widget payloads and satellite actions to safe schemes, so a payload can't put a `javascript:` or `data:` link on the board.

| Constant | Value | Description |
| --- | --- | --- |
| `SCHEMES` | `[ 'http', 'https', 'mailto' ]` | The schemes allowed. |

### `SafeUrl::of()`

```php
public static function of( mixed $url ): ?string
```

The trimmed URL when it is relative (`/path`, `?q`, `#x`, `//host`) or uses a scheme in `SCHEMES`, else `null`. Control characters and whitespace inside the scheme are ignored when it is checked, as browsers ignore them.

| Parameter | Type | Description |
| --- | --- | --- |
| `$url` | `mixed` | The URL; anything but a string gives `null`. |

**Returns:** `string|null`

**Since:** 1.0.0

## AdminLinks

`Support\AdminLinks` gives the URLs of the ecommerce admin's screens, or `null` when the admin isn't installed (its route isn't registered). Each method is static.

| Constant | Value | Description |
| --- | --- | --- |
| `BOARDS_ROUTE` | `'artisanpack.ecommerce.admin.kanban-boards.index'` | The admin's board list. |
| `ORDER_ROUTE` | `'artisanpack.ecommerce.admin.orders.show'` | The admin's order screen. |
| `BOARD_EDIT_ROUTE` | `'artisanpack.ecommerce.admin.kanban-boards.edit'` | The admin's board edit screen. |
| `AUTOMATIONS_ANCHOR` | `'board-automations-heading'` | The fragment of the automations section on the board edit screen. |

| Method | Description |
| --- | --- |
| `createBoardUrl(): ?string` | Where to create a board: the board picker's link when there are no boards. |
| `orderUrl( int $orderId ): ?string` | The admin screen for an order: the card slide-out's "Open in admin". |
| `boardEditUrl( int $boardId ): ?string` | The board's edit screen: "Advanced settings" in [edit mode](../usage/editing-the-board.md). |
| `automationUrl( int $boardId, ?int $automationId = null ): ?string` | The board edit screen at its automations heading, with `automation` set to the automation's id, or `new` to add one. Used by the [automations panel](../usage/automations.md). |

**Since:** 1.0.0

## Authorization and tokens

## Authorization

`Support\Authorization` checks `{resource}.{action}` abilities through the engine's `EcommerceAuthorizer`, as every board route does. Guide: [Authorization](../advanced/authorization.md).

### `Authorization::allows()`

```php
public static function allows( ?Authenticatable $user, string $ability, mixed $subject = null ): bool
```

Whether `$user` holds `$ability`. A leading `ecommerce.` is ignored, and an ability that isn't exactly `resource.action` is denied.

| Parameter | Type | Description |
| --- | --- | --- |
| `$user` | `Authenticatable\|null` | The user; guests are checked too. |
| `$ability` | `string` | Such as `kanbanBoard.update` or `order.view`. |
| `$subject` | `mixed` | The model the ability is about, such as the board. |

**Returns:** `bool`

**Since:** 1.0.0

```php
use ArtisanPackUI\EcommerceKanbanInertia\Support\Authorization;

if ( ! Authorization::allows( $request->user(), 'kanbanBoard.update', $board ) ) {
	abort( 403 );
}
```

### `Authorization::canOpenBoard()`

```php
public static function canOpenBoard( ?Authenticatable $user, KanbanBoard $board ): bool
```

Whether `$user` may open `$board`: they hold `kanbanBoard.view`, and a switched-off board opens only for people who also hold `kanbanBoard.update`.

| Parameter | Type | Description |
| --- | --- | --- |
| `$user` | `Authenticatable\|null` | The user. |
| `$board` | `KanbanBoard` | The board. |

**Returns:** `bool`

**Since:** 1.0.0

## ActionTokens

`Support\ActionTokens` mints and consumes the one-time tokens that guard the board's destructive actions (removing a card, removing a column, deleting an automation). A token is an HMAC signed with the app key, bound to the user and a scope, valid for 12 hours, and recorded as used in the engine's idempotency table, so each one works once.

| Constant | Value | Description |
| --- | --- | --- |
| `TTL_SECONDS` | `43200` | How long a token is valid. |
| `ENDPOINT_PREFIX` | `'ecommerce-kanban-inertia.'` | The prefix of the action names recorded as used. |

| Method | Description |
| --- | --- |
| `mint( ?Authenticatable $user, string $scope ): string` | A new token for a user and scope (such as the board and column it removes). |
| `isValid( ?Authenticatable $user, string $scope, string $token ): bool` | Whether the token was minted for this user and scope and hasn't expired. It says nothing about whether it has been used. |
| `consume( ?Authenticatable $user, string $action, string $scope, string $token ): bool` | Marks the token used for an action. False when it was already used. |
| `release( ?Authenticatable $user, string $action, string $token ): void` | Frees a consumed token, so the action can be retried after its write failed. |

All are static. **Since:** 1.0.0

## Queries

Read the boards and cards the way the board does. Every query respects the engine's `ap.ecommerce.kanban.cardQuery` filter, so a card that filter hides is never shown or counted as visible. Guide: [Performance](../advanced/performance.md).

## BoardsQuery

`Queries\BoardsQuery` reads the boards a user can open from the picker.

| Method | Description |
| --- | --- |
| `visibleTo( ?Authenticatable $user, bool $withCounts = true ): Collection` | The active boards `$user` may view (`kanbanBoard.view`), in `position` order. Inactive boards are left out. With `$withCounts`, each has `cards_count`, as `withCounts()` sets it. |
| `withCounts( Collection $boards ): Collection` | Sets each board's `cards_count`: its cards the `ap.ecommerce.kanban.cardQuery` filter leaves visible. One count query per board. |

Both are static and return an Eloquent `Collection` of `KanbanBoard`. **Since:** 1.0.0

## VisibleCards

`Queries\VisibleCards` gives the cards on a board that the engine's `ap.ecommerce.kanban.cardQuery` filter leaves visible, with no filter-bar filters applied.

| Method | Description |
| --- | --- |
| `query( KanbanBoard $board ): Builder` | The board's visible active cards (`OrderBoardAssignment`), without eager loads. |
| `assignment( KanbanBoard $board, int $orderId ): ?OrderBoardAssignment` | The order's visible card on the board, or `null` when it isn't on the board or is hidden. |
| `orderIds( KanbanBoard $board ): Builder` | The order ids of the visible cards, as a subquery for `whereIn()`. |
| `ids( KanbanBoard $board ): Builder` | The ids of the visible cards, as a subquery. |
| `count( KanbanBoard $board ): int` | How many visible cards the board has. |

All are static. **Since:** 1.0.0

## ColumnCardsQuery

`Queries\ColumnCardsQuery` reads the cards in a board's columns through the engine's `KanbanCardQuery`: in their manual order, narrowed by the filter bar, with what the default widgets read loaded alongside.

| Method | Description |
| --- | --- |
| `counts( KanbanBoard $board, Collection $columns, ?KanbanCardFilters $filters = null ): array` | Card counts per column, keyed by column id: `count` is what the filters leave, `total` every card (what the WIP limit is checked against). `count` never includes a card the `cardQuery` filter hides, even with no filter set. |
| `cards( KanbanColumn $column, int $limit, ?KanbanCardFilters $filters = null ): Collection` | The first `$limit` cards in the column that match the filters. |
| `signatures( KanbanBoard $board, Collection $columns ): array` | A fingerprint of each column's cards, keyed by column id, for the [polling fallback](../realtime/polling.md). It changes when a card joins, leaves or moves within the column, or one of its orders is updated. Hidden cards add only how many there are. Columns without cards get an empty string. |

All are static. **Since:** 1.0.0

## Inertia

## Pages

`Inertia\Pages` holds the stack-neutral names of the board's Inertia pages. The names carry no stack or file extension, so one controller serves both the React and Vue packages. Guide: [Pages](../frontend/pages.md).

| Constant | Value | Screen |
| --- | --- | --- |
| `PREFIX` | `'EcommerceKanban/'` | The prefix every board page name starts with |
| `BOARDS_INDEX` | `'EcommerceKanban/Boards/Index'` | The board picker |
| `BOARDS_SHOW` | `'EcommerceKanban/Boards/Show'` | A board |

### `Pages::isKanbanPage()`

```php
public static function isKanbanPage( string $name ): bool
```

Whether a page name belongs to the board.

| Parameter | Type | Description |
| --- | --- | --- |
| `$name` | `string` | The page name. |

**Returns:** `bool`

**Since:** 1.0.0

## Middleware

Every board route runs `board.middleware`, then these two. The routes name them by class; the aliases are for hosts that register the routes themselves. They differ from the Livewire board's, so both packages can be installed together. See [Routes](routes.md).

### `ThrottleKanbanMutations`

`Http\Middleware\ThrottleKanbanMutations` counts the board's writes against the engine's `ecommerce.admin.mutate` rate limiter. Guide: [Advanced](../advanced.md).

| Constant | Value | Description |
| --- | --- | --- |
| `ALIAS` | `'ecommerce-kanban-inertia.throttle'` | The middleware alias. |
| `LIMITER` | `'ecommerce.admin.mutate'` | The engine limiter writes count against. |
| `READ_DEFAULT` | `'ecommerceKanbanRead'` | A route default that marks a POST as a read, so it isn't counted (`widgets.preview`, `automation-feedback`). |

| Method | Description |
| --- | --- |
| `__construct( RateLimiter $limiter )` | Takes Laravel's rate limiter. |
| `handle( Request $request, Closure $next ): Response` | Passes reads through. For a write, refuses with `tooManyRequests()` when any of the limiter's limits is used up, else counts the write against each limit. Does nothing when the engine hasn't defined the limiter. |
| `onlyReads( Request $request ): bool` | Static. Whether the request isn't counted: a GET, HEAD or OPTIONS request, or a route with `READ_DEFAULT` set to `true`. |
| `tooManyRequests( Request $request, int $retryAfter ): Response` | Static. For an Inertia visit, queues an error toast and redirects back (303); otherwise a 429 JSON response `{ message, retry_after }`. Both carry `Retry-After` (at least 1 second). |
| `message( int $retryAfter ): string` | Static. "Too many changes in a short time. Try again in :count seconds.", translated and pluralized. |

**Since:** 1.0.0

### `HandleKanbanInertiaRequests`

`Http\Middleware\HandleKanbanInertiaRequests` extends Inertia's middleware for the board's routes. Guides: [Root view](../frontend/root-view.md), [Shared props](../frontend/shared-props.md).

| Constant | Value | Description |
| --- | --- | --- |
| `ALIAS` | `'ecommerce-kanban-inertia.inertia'` | The middleware alias. |

| Method | Description |
| --- | --- |
| `handle( Request $request, Closure $next ): Response` | Sets `inertia.ssr.enabled` to `false` while the request runs and puts the previous value back afterwards, and on Inertia 3 excludes the board's paths (`board.route_prefix`) from the SSR gateway, so board pages are never server-rendered. Then it runs Inertia's middleware. See [No server-side rendering](../installation/requirements.md#no-server-side-rendering). |
| `rootView( Request $request ): string` | The `inertia.root_view` config key, or `ecommerce-kanban-inertia::app` when it is empty. |
| `share( Request $request ): array` | Inertia's shared props plus `ecommerceKanban`, resolved lazily by [`SharedProps::resolve()`](#sharedpropsresolve). |

**Since:** 1.0.0

## Service provider

`EcommerceKanbanInertiaServiceProvider` is discovered automatically. It registers the board with the engine's `SatelliteRegistry` and, only while the satellite is active, wires the routes, views, publish tags, install command and admin menu entry.

| Constant | Value | Description |
| --- | --- | --- |
| `VERSION` | `'1.0.0'` | The package version, reported to the satellite registry. |
| `PACKAGE_NAME` | `'artisanpack-ui/ecommerce-kanban-inertia'` | The Composer package name. |
| `CONFIG_KEY` | `'artisanpack.ecommerce-kanban-inertia'` | Where the config loads. |
| `VIEW_NAMESPACE` | `'ecommerce-kanban-inertia'` | The view namespace (`ecommerce-kanban-inertia::app`). |
| `LANG_NAMESPACE` | `'ecommerce-kanban'` | The translation folder name under `lang/vendor`, shared with the Livewire board. |
| `MENU_KEY` | `'kanban'` | The key of the "Kanban" entry in the engine's admin menu. |

| Method | Description |
| --- | --- |
| `register(): void` | Merges the config and loads the translations. Called by Laravel. |
| `boot(): void` | Registers the satellite and, when it is active, wires the board. Called by Laravel. |
| `satelliteDescriptor(): array` | Static. The descriptor registered with the engine: `package_name`, `version`, `label` ("Kanban board (Inertia)"), `config_keys` (`[ CONFIG_KEY ]`), and empty `migration_paths`, `meta_namespaces`, `tables`, `columns` and `product_types`. The board owns no tables. |
| `routesEnabled(): bool` | Static. The `board.routes_enabled` config key. |

**Since:** 1.0.0

## Testing

## DemoStore

`Testing\DemoStore` seeds the same small demo store (with its kanban board) every time, for tests, stories and parity checks against the Livewire board.

| Constant | Value | Description |
| --- | --- | --- |
| `OPTIONS` | `[ '--products' => 12, '--orders' => 15, '--seed' => 46, '--force' => true ]` | The options passed to the engine's `ecommerce:seed-demo`. |

### `DemoStore::seed()`

```php
public static function seed( bool $fresh = false ): void
```

Runs `ecommerce:seed-demo` with `OPTIONS`. Throws `RuntimeException` with the command's output when it fails. Run it against a test or development database only.

| Parameter | Type | Description |
| --- | --- | --- |
| `$fresh` | `bool` | Also pass `--fresh`, which clears the store first. |

**Returns:** `void`

**Since:** 1.0.0

```php
use ArtisanPackUI\EcommerceKanbanInertia\Testing\DemoStore;

beforeEach( function (): void {
	DemoStore::seed();
} );
```

## Screen helpers

These public classes build the props of the built-in screens and hold their logic. They are public and stable, but most apps never call them; they're listed so nothing public goes undocumented. The shapes they return are typed in [TypeScript](typescript.md). Every method is static unless marked "instance", and every entry is **Since:** 1.0.0.

### Board page

| Method | Description |
| --- | --- |
| `Inertia\Presenters\BoardPresenter::__construct( KanbanBoard $board, Collection $columns, BoardFilters $filters, ?Authenticatable $user )` | Instance. A presenter for one board page. |
| `BoardPresenter::present(): array` | Instance. The board page's props (`BoardsShowProps`): `board`, `boards`, `pickerUrl`, `toolbar`, `storageKey`, `can` (`move`, `edit`), `columns`, `matchingCards`, `totalCards`, `perColumn`, `maxPerColumn`, `filters`, `dragMessages`, `edit`, `realtime`, `signatures` and `urls`. Runs the `ap.ecommerceKanbanInertia.boardRendered` action with the columns it shows. |
| `BoardPresenter::presentColumns( Collection $columns, array $counts, ?int $limit = null ): array` | Instance. Columns as the board shows them, each with up to `$limit` cards (`perColumn()` when `null`), `hasMore` and its `urls`. |
| `BoardPresenter::presentCard( OrderBoardAssignment $card, KanbanColumn $column ): array` | Instance. A card with its `actions` and the endpoints (`urls.detail`, `move`, `moveOptions`, `removal`, `remove`) the viewer may call, `null` for the others. |
| `BoardPresenter::perColumn(): int` | The `cards.per_column` config key, at least 1: the cards a column shows at first, and how many more each "Show more" adds. |
| `BoardPresenter::dragMessages( string $kind = 'cards' ): array` | The drag-and-drop announcements for `cards`, `columns` or `widgets`, translated. The client fills in `{item}`, `{position}`, `{total}` and `{container}`. |
| `BoardPresenter::MAX_CARDS_PER_COLUMN` | `500`: the most cards one column loads, however often "Show more" is used. |
| `BoardPresenter::MOVE_AFTER_LIMIT` | `50`: the most cards the "Move to…" dialog lists to place a card after. |
| `Support\BoardFilters::__construct( KanbanBoard $board, array $input = [] )` | Instance. The filter bar from query-string values. `SEARCH_LIMIT` (20) is the most options a customer or product search returns; `PARAMETERS` lists the query-string keys: `q`, `customer`, `tags`, `products`, `from`, `to`, `stale`, `payment`, `fulfillment`, `f`. See [Filters](../usage/filters.md). |
| `BoardFilters::fromRequest( KanbanBoard $board, Request $request ): BoardFilters` | The filters a request asks for. |
| `BoardFilters::cardFilters(): KanbanCardFilters` | Instance. The filters as the engine's card query takes them, with satellite controls' values from `f[key]`. |
| `BoardFilters::isFiltered(): bool` | Instance. Whether any filter is set. |
| `BoardFilters::values(): array` | Instance. The filters as the filter bar shows them, cleaned of junk. |
| `BoardFilters::activeCount(): int` | Instance. How many filters are set; the date range counts once. |
| `BoardFilters::moreCount(): int` | Instance. How many of the filters behind "More filters" are set. |
| `BoardFilters::controls(): array` | Instance. The satellite controls, from [`FilterControls::for()`](#filtercontrolsfor). |
| `BoardFilters::customerOptions( mixed $search = '' ): array` | Instance. Customers with orders on the board matching `$search` (first name, last name or email), plus the selected customer. |
| `BoardFilters::productOptions( mixed $search = '' ): array` | Instance. Products on the board's orders matching `$search` (name or SKU), plus the selected products. |
| `BoardFilters::selectedCustomerOptions(): array` | Instance. The selected customer's option, so the combobox can name it before a search. |
| `BoardFilters::selectedProductOptions(): array` | Instance. The selected products' options. |
| `BoardFilters::tagOptions(): array` | Instance. The tags on the board's most recent visible orders, through the engine's `ap.ecommerce.kanban.orderTags` filter, in natural order. |
| `Support\CardPresenter::__construct( KanbanCardRenderer $renderer )` | Instance. Takes the engine's card renderer. |
| `CardPresenter::present( OrderBoardAssignment $card, KanbanColumn $column ): array` | Instance. A card's props without its actions: `orderId`, `columnId`, `idPrefix`, `number`, `customer`, `placedAt`, `placedAtIso`, `widgets` (each through [`WidgetViews::present()`](#widgetviewspresent)), the accessible `label` and `classes` from the `ap.ecommerceKanbanInertia.cardClasses` filter (`CardPresenter::CLASSES_FILTER`). |
| `CardPresenter::customerName( Order $order ): string` | The customer's name from the billing (else shipping) address, falling back to the order email. |
| `Support\MoveErrors::code( Throwable $exception ): string` | The code for a refused move, as the engine's REST layer names it: `not-on-board`, `wip-limit-reached`, `column-not-on-board`, `no-entry-column`, `invalid-status-transition`, `incompatible-column`, `move-rejected` or `unknown`. See [Moving cards](../usage/moving-cards.md). |
| `MoveErrors::message( string $code, string $column ): string` | The translated message for a code, naming the column where it helps. |
| `Support\Automations::countsInto( KanbanBoard $board ): array` | How many active automations run when a card moves into each column, keyed by column id, for the column headers' automation badge. |
| `Automations::triggerLabel( string $key ): string` | A trigger's label from the engine's `KanbanAutomationRegistry`, or "Unavailable trigger (:key)" when it isn't installed. |
| `Automations::conditionsSummary( mixed $tree ): string` | A one-line summary of an automation's condition tree: every order, the conditions it must match, or a note for nested trees. |

### Board picker and edit mode

| Method | Description |
| --- | --- |
| `Inertia\Presenters\BoardPickerPresenter::present( Collection $boards, ?int $lastBoardId ): array` | The picker's props (`BoardsIndexProps`): `boards`, `lastBoardId` and `createBoardUrl`. See [Board picker](../usage/board-picker.md). |
| `BoardPickerPresenter::board( KanbanBoard $board, ?int $lastBoardId ): array` | One board's card: `id`, `key`, `name`, `description`, `url`, `cardsCount`, `cardsLabel` and `lastOpened`. |
| `Inertia\Presenters\BoardEditPresenter::present( KanbanBoard $board, Collection $columns ): array` | The `edit` prop for a user who may edit the board: `advancedUrl`, `substatusOptions`, `dragMessages`, each column's `form` and `urls`, and the board's `urls.store` and `urls.reorder`. See [Editing the board](../usage/editing-the-board.md). |

### Card slide-out

| Method | Description |
| --- | --- |
| `Inertia\Presenters\CardDrawerPresenter::refusal( KanbanBoard $board, ?Order $order, ?Authenticatable $user ): ?string` | Why the user can't open the order's card on the board: `not-on-board`, `forbidden`, or `null` when they can. See [Card detail](../usage/card-detail.md). |
| `CardDrawerPresenter::refusalMessage( string $refusal ): string` | The refusal's translated message. |
| `CardDrawerPresenter::present( KanbanBoard $board, Order $order, ?Authenticatable $user, ?string $announced = null ): array` | The slide-out's data (`CardDetailResponse`): `detail`, `announcement` (a change of status or column since `$announced`), `announcedState`, `can`, `addBoards` and `urls`. |
| `CardDrawerPresenter::assignableBoards( Order $order, ?Authenticatable $user ): array` | Active boards the order isn't on that the user may add it to. |
| `CardDrawerPresenter::addColumns( int $boardId ): array` | The columns "Add to board" offers on a board: the automatic entry column first (an empty id), then the board's columns in order. |
| `Support\CardDetailPresenter::present( Order $order, KanbanBoard $board, ?Authenticatable $user = null ): array` | The order view (`KanbanCardDetail`): number, status and column, customer and contact, placed date, shipping address, lines, totals, payment and fulfillment, the order's other boards (only those the user may view), the timeline and `adminUrl`. |
| `CardDetailPresenter::timeline( Order $order, ?Authenticatable $user = null ): array` | The order's latest `TIMELINE_ENTRIES` (5) timeline entries. A board the user may not view is never named. |
| `CardDetailPresenter::marker( string $type ): array` | The timeline marker (`icon`, `color`) for an event type, from `MARKERS`; an unknown type gets no icon and the `neutral` color. |
| `CardDetailPresenter::address( array $address ): array` | An address as display lines. |
| `CardDetailPresenter::describe( string $type, array $payload ): string` | A timeline entry in words. Board entries name the board by `board_name`, else read "another board". |

### Automations panel and widget picker

| Method | Description |
| --- | --- |
| `Inertia\Presenters\AutomationsPanelPresenter::present( KanbanBoard $board, ?KanbanColumn $column, bool $canUpdate ): array` | The panel's data (`AutomationsPanelResponse`): `title`, `columnId`, `groups` (the whole board, or "into" and "out of" the column), `canUpdate` and `addUrl`. See [Automations](../usage/automations.md). |
| `AutomationsPanelPresenter::row( KanbanAutomation $automation, array $labels, bool $canUpdate ): array` | An automation's row: `id`, `trigger`, `from`, `to`, `conditions`, `active`, `editUrl` and `urls` (`update`, `deletion`, `destroy`, `null` without `$canUpdate`). |
| `AutomationsPanelPresenter::labels( KanbanBoard $board ): array` | Column labels by id for the board's rows. |
| `Inertia\Presenters\WidgetPickerPresenter::__construct( KanbanBoard $board, ?KanbanColumn $column )` | Instance. The picker for a column, or the board default when `$column` is `null`. `FIELD_TYPES` lists the settings fields it renders: `text`, `textarea`, `number`, `boolean`, `select`. See [Card widget picker](../usage/card-widgets.md). |
| `WidgetPickerPresenter::storedEntries(): array` | Instance. The list stored for the column, or the board default, as `{ key, config }` entries. |
| `WidgetPickerPresenter::present( mixed $entries ): array` | Instance. The picker's data (`WidgetPickerResponse`) for a list as the page holds it: `title`, `columnId`, `entries`, `rows`, `catalog`, `addOptions`, `source`, `preview`, `previewInvalid`, `previewSource`, `dragMessages` and `urls`. |
| `WidgetPickerPresenter::storedList( array $entries ): array` | Instance. The list as it is stored: a plain key for a widget without settings, `{ key, config }` otherwise. Empty values of rendered fields are dropped and numbers and booleans cast to the schema's types; other settings are kept unchanged. |
| `WidgetPickerPresenter::normalize( mixed $entries ): array` | A client-edited list made well-formed: string keys, array config, no repeated widgets. |

### Real-time sync and feedback

| Method | Description |
| --- | --- |
| `Support\Realtime::props( KanbanBoard $board, ?Authenticatable $user ): array` | The `realtime` prop (`KanbanRealtime`): `echo` (both `realtime.enabled` and the engine's `kanban.broadcast` are on), the private `channel`, the `event` name, `poll` seconds (0 when `realtime.enabled` is off), `user`, `feedbackWindow` (`FEEDBACK_WINDOW`, 15000 ms) and the connection indicator's `messages`. See [Real-time updates](../realtime.md). |
| `Realtime::signatures( KanbanBoard $board, Collection $columns ): array` | The polling fingerprints: `shape` and `columns` (from [`ColumnCardsQuery::signatures()`](#columncardsquery)). See [Polling fallback](../realtime/polling.md). |
| `Realtime::shape( KanbanBoard $board, Collection $columns ): string` | A fingerprint of the board's setup (its stored attributes, each column's with its sub-status, and the automation badges). When it changes, the page reloads the whole board. |
| `Support\AutomationFeedback::start( bool $live ): ?int` | Where to start reading timeline entries for a move: the latest entry id, or `null` when the page collects feedback from broadcasts instead. See [Automation feedback](../realtime/automation-feedback.md). |
| `AutomationFeedback::sinceMove( Order $order, KanbanBoard $board, ?int $since ): ?array` | One toast for the automations a move ran or failed on this board, from the timeline entries after `$since`; `null` when none ran. A failure is an error toast shown for `FAILURE_DURATION` (10000 ms). |
| `AutomationFeedback::fromBroadcast( KanbanBoard $board, int $orderId, array $fired, array $failed ): ?array` | The same toast from the automation ids the engine broadcast (at most `MAX_IDS`, 50, of each). Ids of other boards' automations are ignored, and an order without a visible card on the board gets `null`. |

## Controllers, requests and the install command

Controllers (`Http\Controllers\*`), form requests (`Http\Requests\*`) and the Artisan command are not meant to be called or extended by apps. They are listed here so nothing public goes undocumented. The routes the controllers serve are listed in [Routes](routes.md), and the command in [Artisan commands](commands.md). Each action's route name is given without the `board.route_name_prefix`.

| Controller | Public actions (route) | Constants |
| --- | --- | --- |
| `BoardScreenController` | `index` (`boards.index`), `show` (`boards.show`) | |
| `ColumnCardsController` | `index` (`boards.columns.cards`) | |
| `FilterOptionsController` | `customers` (`boards.filters.customers`), `products` (`boards.filters.products`) | |
| `CardMovesController` | `options` (`boards.cards.move-options`), `move` (`boards.cards.move`) | |
| `CardAssignmentsController` | `search` (`boards.orders.search`), `store` (`boards.cards.store`), `removal` (`boards.cards.removal`), `destroy` (`boards.cards.destroy`) | `REMOVE_ACTION` (`remove-card`), `SEARCH_LIMIT` (10, the most orders "Add order" lists) |
| `ColumnsController` | `store`, `update`, `reorder`, `deletion`, `destroy` (`boards.columns.*`) | `DELETE_ACTION` (`delete-column`) |
| `CardDetailController` | `show` (`boards.cards.show`), `columns` (`boards.cards.assignments.columns`), `store` (`boards.cards.assignments.store`) | |
| `AutomationsController` | `index`, `update`, `deletion`, `destroy` (`boards.automations.*`) | `DELETE_ACTION` (`delete-automation`) |
| `WidgetsController` | `show` (`boards.widgets.show`), `preview` (`boards.widgets.preview`), `update` (`boards.widgets.update`) | |
| `BoardSyncController` | `poll` (`boards.poll`), `cards` (`boards.cards.index`), `automationFeedback` (`boards.automation-feedback`) | `MAX_CARD_REFRESH` (25: a card refresh asking for more `orders[]` answers `refresh`) |

`Http\Controllers\Concerns\HandlesBoard` is the trait the board's controllers share; it has no public methods.

The form requests all extend `Http\Requests\BoardRequest`, whose `board(): KanbanBoard` returns the route's board and whose `authorize(): bool` answers 403 without `kanbanBoard.view`, 404 for a switched-off board the user can't edit, and then checks the request's own ability. Each request has `rules()`, and some have `attributes()` or `messages()`: `AddColumnRequest`, `AddOrderRequest`, `AddToBoardRequest`, `DeleteAutomationRequest`, `DeleteColumnRequest`, `MoveCardRequest`, `RemoveCardRequest`, `ReorderColumnsRequest`, `SaveColumnRequest` (with `settings(): array`, the column's `label_override`, `color_override`, `icon_override` and `wip_limit`, blanks as `null`), `SetAutomationActiveRequest` and `WidgetListRequest` (`MAX_ENTRIES`, 50 widgets in one list).

`Console\Commands\InstallCommand` is `ecommerce-kanban-inertia:install`; its `handle()` runs the command. Its public constants hold what it prints and checks: `STACKS` (`react`, `vue`), `STACK_SETUP` (each stack's npm packages, entry path and Vite plugin), `ENTRY_FILES` (each stack's entry file), `SHARED_RESOLVER` (the lines for booting from your own entry), `MIN_ENGINE_VERSION` (`1.2.0`), `ENGINE_PACKAGE` (`artisanpack-ui/ecommerce`), `REST_BOARDS_ROUTE` (the engine's board-creation API route), `INERT_BROADCASTERS` (`null`, `log`: broadcasters that can't reach a browser) and `DOCS_URL`.
