---
title: TypeScript
menu_order: 60
meta_description: Every export of @artisanpack-ui/ecommerce-kanban-core, the board's prop types, translations, money, sync, hook and registry helpers.
---

# TypeScript

`@artisanpack-ui/ecommerce-kanban-core` is the npm package the React and Vue boards share. It is built from this repository (`packages/ecommerce-kanban-core`) and versioned with the Composer package. It holds the prop types of every board page and JSON route, the page-name convention, translations, money helpers, the real-time sync rules, the client hook names, the client registries and the board's stylesheet. It has no runtime dependencies and works with either stack.

```bash
npm install @artisanpack-ui/ecommerce-kanban-core
```

Every function, constant, class and type below is **Since:** 1.0.0. The PHP side of each prop type is in [PHP API](php-api.md), and the routes that answer with the JSON types are in [Routes](routes.md).

## Entry points

The package's `exports` map:

| Specifier | File | What it is |
| --- | --- | --- |
| `@artisanpack-ui/ecommerce-kanban-core` | `dist/index.mjs` (`import`), `dist/index.cjs` (`require`), with `dist/index.d.ts` and `dist/index.d.cts` types | Every function, constant, class and type on this page |
| `@artisanpack-ui/ecommerce-kanban-core/kanban.css` | `css/kanban.css` | The board's stylesheet |
| `@artisanpack-ui/ecommerce-kanban-core/package.json` | `package.json` | The package manifest |

The package is ESM (`"type": "module"`) with a CommonJS build, declares Node 20 or newer in `engines`, and marks only `*.css` as having side effects, so bundlers can tree-shake the rest.

## Stylesheet

`kanban.css` holds the board's own styles, the pieces the ArtisanPack UI design system has no component for: the page and board strip, the standalone layout, columns, cards, the compact empty state and the filter bar (`.ec-kb-*` classes). It is copied unchanged from ecommerce-kanban-livewire 2.0.0's `resources/css/kanban.css`, so the React, Vue and Livewire boards render the same classes the same way. Every color, radius and size is an `--apui-*` token, so light, dark and high-contrast themes follow the page's `data-theme`, and it uses logical properties so right-to-left layouts mirror. It isn't in a cascade layer: it sits on top of the design system's `apui` layer.

Import it once from the board's entry:

```ts
import '@artisanpack-ui/ecommerce-kanban-core/kanban.css';
```

See [React](../installation/react.md), [Vue](../installation/vue.md) and [Your Own Inertia Entry](../installation/own-inertia-entry.md).

## Pages

Stack-neutral page names and the page-resolver convention (`pages.ts`). Every board page name is `EcommerceKanban/` followed by the screen's path, the names the controllers render (`Inertia\Pages` in PHP). `@artisanpack-ui/ecommerce-kanban-react` and `@artisanpack-ui/ecommerce-kanban-vue` each build their `resolveEcommerceKanbanPage()` with `createPageResolver()`. Guide: [Pages](../frontend/pages.md).

| Page name | Props type |
| --- | --- |
| `EcommerceKanban/Boards/Index` | `BoardsIndexPageProps` |
| `EcommerceKanban/Boards/Show` | `BoardsShowPageProps` |

### `ECOMMERCE_KANBAN_PAGE_PREFIX`

```ts
const ECOMMERCE_KANBAN_PAGE_PREFIX = 'EcommerceKanban/';
```

The prefix every board page name starts with.

**Since:** 1.0.0

### `isEcommerceKanbanPage()`

```ts
function isEcommerceKanbanPage(name: string): boolean;
```

Whether an Inertia page name belongs to the board: it starts with `EcommerceKanban/` and has something after it.

| Parameter | Type | Description |
| --- | --- | --- |
| `name` | `string` | The page name Inertia asks for. |

**Returns:** `boolean`

**Since:** 1.0.0

```ts
import { isEcommerceKanbanPage } from '@artisanpack-ui/ecommerce-kanban-core';
import { resolveEcommerceKanbanPage } from '@artisanpack-ui/ecommerce-kanban-react';

const appPages = import.meta.glob('./Pages/**/*.tsx');

const resolve = (name: string) =>
  isEcommerceKanbanPage(name) ? resolveEcommerceKanbanPage(name) : appPages[`./Pages/${name}.tsx`]();
```

### `createPageResolver()`

```ts
function createPageResolver<TPage>(
  pages: Record<string, PageLoader<TPage>>,
  options?: PageResolverOptions,
): (name: string) => Promise<TPage>;
```

Builds a resolver from a map of page keys to loaders. Keys are page paths, with or without the `EcommerceKanban/` prefix and with or without a `.js`, `.jsx`, `.ts`, `.tsx` (or `.cjs`/`.mjs`/`.cts`/`.mts` variant) or `.vue` extension, so an `import.meta.glob()` result works as it is, given its folder as `base`: `./pages/Boards/Show.tsx` serves `EcommerceKanban/Boards/Show`. The resolver unwraps a module's default export.

| Parameter | Type | Description |
| --- | --- | --- |
| `pages` | `Record<string, PageLoader<TPage>>` | Page keys mapped to loaders. |
| `options` | `PageResolverOptions` | `{ base?: string }`, a prefix to strip from the keys, such as `./pages/`. |

**Returns:** `(name: string) => Promise<TPage>`, rejecting with `EcommerceKanbanPageNotFoundError` for an unknown name.

**Since:** 1.0.0

```ts
import { createPageResolver } from '@artisanpack-ui/ecommerce-kanban-core';

export const resolvePage = createPageResolver(import.meta.glob('./pages/**/*.tsx'), {
  base: './pages/',
});
```

### `EcommerceKanbanPageNotFoundError`

```ts
class EcommerceKanbanPageNotFoundError extends Error {
  readonly pageName: string;
  constructor(pageName: string);
}
```

Thrown (as a rejection) when no page is registered under a requested name. `name` is `EcommerceKanbanPageNotFoundError`, `pageName` is the name that was asked for, and the message is `No ecommerce kanban page is registered as "<name>".`

**Since:** 1.0.0

### Page types

| Type | Description |
| --- | --- |
| `PageLoader` | A page module loader, as `import.meta.glob()` returns them. |
| `PageResolverOptions` | Options for `createPageResolver`. |

```ts
type PageLoader<TPage> = () => Promise<TPage | { default: TPage }>;

interface PageResolverOptions {
  // A path prefix to strip from the keys, such as `./pages/` for the keys `import.meta.glob('./pages/**/*.tsx')` returns.
  base?: string;
}
```

## Translations

`__()` and `trans_choice()` for the board's pages (`i18n.ts`). The strings are the board's English keys, as in ecommerce-kanban-livewire. The root view embeds the current locale's translations in `<script type="application/json" id="ecommerce-kanban-translations">`, `loadTranslations()` reads them, and a key with no translation falls back to itself. Replacements and pluralization follow Laravel's rules, so a string reads the same in PHP and JavaScript. Guide: [Localization](../localization.md).

### `TRANSLATIONS_ELEMENT_ID`

```ts
const TRANSLATIONS_ELEMENT_ID = 'ecommerce-kanban-translations';
```

The id of the element the root view embeds the translations in. A root view of your own must print an element with this id. See [Root View](../frontend/root-view.md).

**Since:** 1.0.0

### `loadTranslations()`

```ts
function loadTranslations(root?: Document, locale?: string): boolean;
```

Reads the translations the root view embedded and makes them current. It keeps only string values. The locale (used for plural rules) comes from the `lang` attribute of `<html>`, with `-` turned into `_` (`pt-BR` becomes `pt_BR`), unless you pass one. It does nothing outside a browser, or when the element is missing, holds invalid JSON or isn't a JSON object.

| Parameter | Type | Description |
| --- | --- | --- |
| `root` | `Document` | The document to read from. Defaults to `document`. |
| `locale` | `string` | The locale. Defaults to the document's `lang`, or the current locale when that is empty. |

**Returns:** `boolean`, true when translations were found.

**Since:** 1.0.0

```ts
import { loadTranslations } from '@artisanpack-ui/ecommerce-kanban-core';

loadTranslations();
```

### `setTranslations()`

```ts
function setTranslations(translations: Record<string, string>, locale?: string): void;
```

Replaces the translations, and the locale when given. Use it in tests, stories and server rendering, where there is no embedded element to read.

| Parameter | Type | Description |
| --- | --- | --- |
| `translations` | `Record<string, string>` | English key to translated string. |
| `locale` | `string` | The locale plural rules follow. Unchanged when omitted. |

**Returns:** `void`

**Since:** 1.0.0

```ts
import { setTranslations } from '@artisanpack-ui/ecommerce-kanban-core';

setTranslations({ 'Kanban boards': 'Quadros kanban' }, 'pt_BR');
```

### `getLocale()`

```ts
function getLocale(): string;
```

The locale plural rules follow: `en` until `loadTranslations()` or `setTranslations()` sets another.

**Returns:** `string`

**Since:** 1.0.0

### `__()`

```ts
function __(key: string, replace?: Replacements): string;
```

Translates a string and replaces its `:placeholder`s.

| Parameter | Type | Description |
| --- | --- | --- |
| `key` | `string` | The English string. |
| `replace` | `Replacements` | `:placeholder` values. |

**Returns:** `string`, the translation, or the key when it has none.

**Since:** 1.0.0

```ts
import { __ } from '@artisanpack-ui/ecommerce-kanban-core';

__('Kanban boards');
__(':column is at its WIP limit.', { column: 'Packing' });
```

### `trans_choice()`

```ts
function trans_choice(key: string, count: number, replace?: Replacements): string;
```

Translates a string with plural forms (`one|many`, or ranges such as `{0} none|[1,*] some`), picks the form for `count` and replaces its placeholders. `:count` is replaced with `count` unless `replace` sets it.

| Parameter | Type | Description |
| --- | --- | --- |
| `key` | `string` | The English string with its plural forms. |
| `count` | `number` | The number the form is chosen for. |
| `replace` | `Replacements` | `:placeholder` values. |

**Returns:** `string`

**Since:** 1.0.0

```ts
import { trans_choice } from '@artisanpack-ui/ecommerce-kanban-core';

trans_choice(':count card|:count cards', 3); // "3 cards"
```

### `choose()`

```ts
function choose(line: string, count: number, locale: string): string;
```

Picks the plural form of a line for a number, as Laravel's `MessageSelector::choose()` does. A segment with a condition (`{0}`, `{1,3}`, `[2,*]`, `[*,5]`) wins when the number meets it; otherwise the locale's plural rule picks a segment. It doesn't translate or replace placeholders.

| Parameter | Type | Description |
| --- | --- | --- |
| `line` | `string` | Forms separated by `\|`. |
| `count` | `number` | The number. |
| `locale` | `string` | The locale whose plural rule applies. |

**Returns:** `string`, the chosen form, trimmed when a condition picked it.

**Since:** 1.0.0

### `pluralIndex()`

```ts
function pluralIndex(locale: string, count: number): number;
```

The index of the plural form for a locale and a number, ported from Laravel's `MessageSelector::getPluralIndex()`. Locales match exactly (`pt_BR`, not `pt-BR`), as in Laravel; a locale with no rule uses form 0.

| Parameter | Type | Description |
| --- | --- | --- |
| `locale` | `string` | The locale, such as `pt_BR`. |
| `count` | `number` | The number. Its absolute value is used. |

**Returns:** `number`

**Since:** 1.0.0

### `makeReplacements()`

```ts
function makeReplacements(line: string, replace?: Replacements): string;
```

Replaces `:name`, `:Name` and `:NAME` placeholders, as Laravel does: `:Name` gets the value with its first letter capitalized and `:NAME` gets it in capitals. Longer names are replaced first, so `:count` never eats `:counter`.

| Parameter | Type | Description |
| --- | --- | --- |
| `line` | `string` | The string. |
| `replace` | `Replacements` | The values. |

**Returns:** `string`

**Since:** 1.0.0

### Translation types

| Type | Description |
| --- | --- |
| `Replacements` | Values for `:placeholder` replacements. |

```ts
type Replacements = Record<string, string | number>;
```

## Money

Minor-unit helpers (`money.ts`), the same as `@artisanpack-ui/ecommerce-admin-core`'s. Amounts travel as integers in the currency's minor unit (cents for USD, yen for JPY), as the engine stores them. Card totals and the slide-out's totals come formatted from the server; these helpers serve widgets and filters that format or read amounts on the client.

### `PERCENT_SCALE`

```ts
const PERCENT_SCALE = 7;
```

The scale the engine stores percentages at: 7 decimal places, so `8.25%` is `82500000`. Pass it as the `scale` of `toDecimal()` and `fromDecimal()`.

**Since:** 1.0.0

### `MINUS`

```ts
const MINUS = '−';
```

The minus sign (U+2212) negative amounts are shown with, as the Livewire board does.

**Since:** 1.0.0

### `InvalidAmountError`

```ts
class InvalidAmountError extends Error {
  constructor(message: string);
}
```

Thrown by `fromDecimal()` and `toMinor()` for text that isn't a number, has more decimals than the scale allows, or is too large (more than 15 digits). `name` is `InvalidAmountError`.

**Since:** 1.0.0

### `subunit()`

```ts
function subunit(currency: string): number;
```

The number of minor-unit digits of an ISO 4217 currency, from `Intl.NumberFormat`: 2 for `USD`, 0 for `JPY`, 3 for `KWD`. An unknown code gives 2.

| Parameter | Type | Description |
| --- | --- | --- |
| `currency` | `string` | The currency code, in any case. |

**Returns:** `number`

**Since:** 1.0.0

### `toDecimal()`

```ts
function toDecimal(value: number, scale: number, trimZeros?: boolean): string;
```

Writes an integer at a scale as a decimal string with `.` as the separator: `toDecimal(1050, 2)` is `10.50`. Fractions of `value` are truncated.

| Parameter | Type | Description |
| --- | --- | --- |
| `value` | `number` | The scaled integer. |
| `scale` | `number` | The decimal places it holds. |
| `trimZeros` | `boolean` | Drop trailing zeros from the fraction (and the `.` when none are left). Default `false`. |

**Returns:** `string`

**Since:** 1.0.0

### `fromDecimal()`

```ts
function fromDecimal(input: string, scale: number): number | null;
```

Reads typed text as an integer at a scale: `fromDecimal('10.50', 2)` is `1050`. It accepts `.` or `,` as the decimal separator, the other one, spaces or apostrophes as grouping, and a leading `-`, the way people type amounts in any locale.

| Parameter | Type | Description |
| --- | --- | --- |
| `input` | `string` | The typed text. |
| `scale` | `number` | The decimal places to store. |

**Returns:** `number | null`, null for empty text.

**Throws:** `InvalidAmountError` when the text isn't a number, has more than `scale` decimals, or is too large.

**Since:** 1.0.0

### `toMajor()`

```ts
function toMajor(minor: number, currency: string): string;
```

Writes an amount in minor units as a major-unit decimal string, at the currency's `subunit()`: `toMajor(1050, 'USD')` is `10.50`.

| Parameter | Type | Description |
| --- | --- | --- |
| `minor` | `number` | The amount in minor units. |
| `currency` | `string` | The currency code. |

**Returns:** `string`

**Since:** 1.0.0

### `toMinor()`

```ts
function toMinor(major: string, currency: string): number | null;
```

Reads a typed major-unit amount as minor units, at the currency's `subunit()`: `toMinor('10,50', 'EUR')` is `1050`.

| Parameter | Type | Description |
| --- | --- | --- |
| `major` | `string` | The typed amount. |
| `currency` | `string` | The currency code. |

**Returns:** `number | null`, null for empty text.

**Throws:** `InvalidAmountError` when the text isn't a valid amount.

**Since:** 1.0.0

### `formatMoney()`

```ts
function formatMoney(minor: number, currency: string, locale?: string): string;
```

Formats an amount in minor units for display with `Intl.NumberFormat`, showing exactly the currency's minor-unit digits and `MINUS` for negatives.

| Parameter | Type | Description |
| --- | --- | --- |
| `minor` | `number` | The amount in minor units. |
| `currency` | `string` | The currency code. |
| `locale` | `string` | The locale, such as `pt-BR` or `pt_BR`. Default `en`. |

**Returns:** `string`

**Since:** 1.0.0

```ts
import { formatMoney } from '@artisanpack-ui/ecommerce-kanban-core';

formatMoney(129900, 'USD'); // "$1,299.00"
formatMoney(-500, 'EUR', 'de_DE'); // "−5,00 €"
```

## Real-time sync

The rules the React and Vue boards share to keep a board current (`sync.ts`), as ecommerce-kanban-livewire's board script applies them, plus the types of the board page's `realtime` and `signatures` props and of the engine's broadcasts. With `realtime.echo` and the host's Laravel Echo, the board listens on the private `realtime.channel` for `realtime.event` and routes each broadcast with `routeBoardEvent()`. Without Echo, it polls the board's `urls.poll` every `realtime.poll` seconds and compares the answer with `diffSignatures()`. `connectionState()` says which applies, for the connection indicator. Guides: [Real-Time Updates](../realtime.md), [Broadcasting with Echo](../realtime/broadcasting.md), [Polling Fallback](../realtime/polling.md) and [Automation Feedback](../realtime/automation-feedback.md).

### `BOARD_EVENT_TYPES`

```ts
const BOARD_EVENT_TYPES = [
  'card-added',
  'card-removed',
  'card-moved',
  'card-reordered',
  'card-updated',
  'config-changed',
  'automation-fired',
  'automation-failed',
] as const;
```

The engine's broadcast event types (`KanbanBoardBroadcast::TYPES`).

**Since:** 1.0.0

### `COLUMN_EVENT_TYPES`

```ts
const COLUMN_EVENT_TYPES: readonly KanbanBoardEventType[] = [
  'card-moved',
  'card-reordered',
  'card-added',
  'card-removed',
];
```

The event types that re-read the columns they name.

**Since:** 1.0.0

### `DRAG_CANCELLING_EVENT_TYPES`

```ts
const DRAG_CANCELLING_EVENT_TYPES: readonly KanbanBoardEventType[] = [
  'card-moved',
  'card-reordered',
  'card-removed',
];
```

The event types that cancel a drag of the card they name.

**Since:** 1.0.0

### `routeBoardEvent()`

```ts
function routeBoardEvent(
  event: KanbanBoardEvent | null | undefined,
  context: {
    boardId: number;
    userId: number | null;
    inFlight: ReadonlySet<number>;
    dragging: number | null;
  },
): BoardEventRoute;
```

Decides what to do with a broadcast, as the Livewire board's `remote()` does:

1. `ignore` when there is no event, or it is for another board.
2. `ignore` when it is the echo of the viewer's own in-flight move: the order is in `inFlight` and `actor_user_id` is `userId`.
3. `card` for `card-updated` with an order (`ignore` without one): re-read that card.
4. `feedback` for `automation-fired` and `automation-failed`: collect it if this browser moved the card.
5. `columns` for a `COLUMN_EVENT_TYPES` event that names columns: re-read `columnIds`, the event's `from_column_id`, `to_column_id` and `column_id` without repeats.
6. `ignore` for a type that isn't in `BOARD_EVENT_TYPES`.
7. `reload` otherwise (`config-changed`, or a column event that names no column).

`cancelDrag` is true when the event names the card being dragged (`dragging`) and its type is in `DRAG_CANCELLING_EVENT_TYPES`.

| Parameter | Type | Description |
| --- | --- | --- |
| `event` | `KanbanBoardEvent \| null \| undefined` | The broadcast's body. |
| `context.boardId` | `number` | The board on screen. |
| `context.userId` | `number \| null` | `realtime.user`, the viewer's id. |
| `context.inFlight` | `ReadonlySet<number>` | Orders whose move this browser is still sending. |
| `context.dragging` | `number \| null` | The order of the card being dragged, if any. |

**Returns:** `BoardEventRoute`

**Since:** 1.0.0

```ts
import { routeBoardEvent, type KanbanBoardEvent } from '@artisanpack-ui/ecommerce-kanban-core';

echo.private(realtime.channel).listen(realtime.event, (event: KanbanBoardEvent) => {
  const route = routeBoardEvent(event, {
    boardId: board.id,
    userId: realtime.user,
    inFlight,
    dragging,
  });

  if ('columns' === route.action) {
    queueColumnRefresh(route.columnIds);
  }
});
```

### `diffSignatures()`

```ts
function diffSignatures(previous: KanbanSignatures, next: KanbanSignatures): SignatureDiff;
```

Compares a poll's fingerprints with the ones the page has. A different `shape` (the board's setup changed) means reload the whole board; otherwise it lists the columns whose fingerprint changed, by id.

| Parameter | Type | Description |
| --- | --- | --- |
| `previous` | `KanbanSignatures` | The fingerprints the page has. |
| `next` | `KanbanSignatures` | The poll's. |

**Returns:** `SignatureDiff`

**Since:** 1.0.0

### `connectionState()`

```ts
function connectionState(options: {
  online: boolean;
  subscribed: boolean;
  socketState?: string | null;
  pollInterval: number;
}): KanbanConnection;
```

The state the connection indicator shows: `offline` when the browser is offline; `live` when the board channel is subscribed and the Echo connector reports `connected` (or reports nothing); otherwise `polling` when `pollInterval` is above 0, or `off`. Show it with the matching `realtime.messages` label in a `role="status"` region, never by color alone.

| Parameter | Type | Description |
| --- | --- | --- |
| `options.online` | `boolean` | `navigator.onLine`. |
| `options.subscribed` | `boolean` | Whether the board channel is subscribed. |
| `options.socketState` | `string \| null` | The Echo connector's connection state, if it reports one (`connected`, …). |
| `options.pollInterval` | `number` | `realtime.poll`. |

**Returns:** `KanbanConnection`

**Since:** 1.0.0

### Sync types

| Type | Description |
| --- | --- |
| `KanbanBoardEventType` | An engine broadcast event type. |
| `KanbanBoardEvent` | The body of the engine's `kanbanBoardEvent` broadcast. |
| `KanbanRealtime` | The board page's `realtime` prop (`Support\Realtime::props()`). |
| `KanbanSignatures` | The board's fingerprints (`Support\Realtime::signatures()`): `shape` is its setup, `columns` each column's cards by column id (empty for a column without cards). |
| `KanbanConnection` | How the board keeps up: live over Echo, polling, offline, or not at all. |
| `SignatureDiff` | What a poll found: reload the whole board (its setup changed), or re-read these columns. |
| `BoardEventRoute` | What to do with a broadcast. - `ignore`: not for this board, or the echo of the viewer's own move. - `columns`: re-read `columnIds` (batch them briefly; wait while dragging). - `card`: re-read the card of `orderId` (batch them, then the board's `refreshCards`). - `feedback`: an automation result for `orderId`; collect it if this browser moved the card. - `reload`: reload the board (`config-changed`, or an event naming no column). `cancelDrag` is set when the change moved the card being dragged. |

```ts
type KanbanBoardEventType = (typeof BOARD_EVENT_TYPES)[number];

interface KanbanBoardEvent {
  type: KanbanBoardEventType | string;
  board_id: number;
  order_id: number | null;
  column_id: number | null;
  from_column_id: number | null;
  to_column_id: number | null;
  position: number | null;
  actor_user_id: number | null;
  // On `automation-fired` and `automation-failed`.
  automation_id?: number | null;
  occurred_at: string;
  [key: string]: unknown;
}

interface KanbanRealtime {
  // Listen with Echo: `realtime.enabled` is on and the engine broadcasts.
  echo: boolean;
  // The private channel's name, for `Echo.private()`, such as `ecommerce.kanban.board.3`.
  channel: string;
  // The event to listen for, such as `.kanbanBoardEvent`.
  event: string;
  // Seconds between polls without Echo; 0 turns polling off.
  poll: number;
  // The viewer's id, to ignore the echo of their own in-flight move.
  user: number | null;
  // How long (ms) after a move this browser turns the card's automation broadcasts into a toast.
  feedbackWindow: number;
  // The connection indicator's labels, and the announcement when a remote change cancels a drag.
  messages: {
    live: string;
    polling: string;
    offline: string;
    off: string;
    remoteMove: string;
  };
}

interface KanbanSignatures {
  shape: string;
  columns: Record<string, string>;
}

type KanbanConnection = 'live' | 'polling' | 'offline' | 'off';

interface SignatureDiff {
  reload: boolean;
  columns: number[];
}

interface BoardEventRoute {
  action: 'ignore' | 'columns' | 'card' | 'feedback' | 'reload';
  orderId: number | null;
  columnIds: number[];
  cancelDrag: boolean;
}
```

`KanbanRealtime.echo` is true when the `realtime.enabled` config key is on and the engine broadcasts (`artisanpack.ecommerce.kanban.broadcast`). `poll` is 0 when `realtime.enabled` is off. `feedbackWindow` is 15000. See [Configuration](configuration.md).

## Client hooks

Client hook names for `@artisanpack-ui/hooks-js` (`hooks.ts`). The React and Vue boards fire these with hooks-js's `doAction()` and `applyFilters()`, so satellites and hosts can extend the board from JavaScript the way the `ap.ecommerceKanbanInertia.*` server hooks extend it from PHP. Guide: [Client Hooks](../extending/client-hooks.md).

### `CLIENT_HOOK_PREFIX`

```ts
const CLIENT_HOOK_PREFIX = 'ap.ecommerceKanban.';
```

The prefix of every client hook name.

**Since:** 1.0.0

### `HOOKS`

```ts
const HOOKS = {
  register: 'ap.ecommerceKanban.register',
  pageProps: 'ap.ecommerceKanban.pageProps',
  toast: 'ap.ecommerceKanban.toast',
  cardAction: 'ap.ecommerceKanban.cardAction',
  toolbarAction: 'ap.ecommerceKanban.toolbarAction',
} as const;
```

The board's client hooks.

| Key | Name | Kind | Arguments |
| --- | --- | --- | --- |
| `register` | `ap.ecommerceKanban.register` | Action | The `EcommerceKanbanRegistries`. Fired once before the first board page renders; register card widget views and layouts here. |
| `pageProps` | `ap.ecommerceKanban.pageProps` | Filter | `(props, pageName) => props`, applied to every board page's props before it renders. |
| `toast` | `ap.ecommerceKanban.toast` | Filter | `(toast) => toast \| null`, applied to each `KanbanToast` before it is shown; return `null` to drop it. |
| `cardAction` | `ap.ecommerceKanban.cardAction` | Action | `({ event, orderId, columnId, boardId }) => void`, fired when a card action that isn't the board's own (`open`, `move`, `remove`) is chosen. |
| `toolbarAction` | `ap.ecommerceKanban.toolbarAction` | Action | `({ event, boardId }) => void`, fired when a header button from the `ap.ecommerceKanbanInertia.boardToolbar` filter is pressed. |

**Since:** 1.0.0

```ts
import { addAction } from '@artisanpack-ui/hooks-js';
import { HOOKS } from '@artisanpack-ui/ecommerce-kanban-core';

addAction(HOOKS.cardAction, ({ event, orderId }: { event: string; orderId: number }) => {
  if ('print-packing-slip' === event) {
    window.open(`/orders/${orderId}/packing-slip`, '_blank');
  }
});
```

See [Card and Toolbar Actions](../extending/card-actions.md).

### Hook types

| Type | Description |
| --- | --- |
| `EcommerceKanbanHookName` | A client hook name. |

```ts
type EcommerceKanbanHookName = (typeof HOOKS)[keyof typeof HOOKS];
```

## Client registries

Client registry contracts (`registry.ts`). The Livewire board renders a satellite's card widget from a Blade view named by the `ap.ecommerceKanbanLivewire.widgetView` filter. The React and Vue boards render components from these client-side counterparts instead: a satellite registers its React or Vue component under the same key its PHP side uses, and the server's props say which keys a card shows. The registries hold any component type, so one contract serves both stacks. Entries sort by position, then key, as the PHP registries do. Guides: [Card Widgets](../extending/card-widgets.md), [Custom Layouts](../extending/layouts.md).

### `createClientRegistry()`

```ts
function createClientRegistry<TComponent>(): ClientRegistry<TComponent>;
```

Creates an empty registry. `register()` throws `RegistryError` for a blank key or a missing (`null` or `undefined`) component; the default position is `100`.

**Returns:** `ClientRegistry<TComponent>`

**Since:** 1.0.0

### `createRegistries()`

```ts
function createRegistries<TComponent>(): EcommerceKanbanRegistries<TComponent>;
```

Creates the empty set of registries the board hands to the `ap.ecommerceKanban.register` action.

**Returns:** `EcommerceKanbanRegistries<TComponent>`

**Since:** 1.0.0

```ts
import { createRegistries } from '@artisanpack-ui/ecommerce-kanban-core';
import type { Component } from 'vue';
import PrintStatusWidget from './PrintStatusWidget.vue';

const registries = createRegistries<Component>();

registries.widgetViews.register('print-status', PrintStatusWidget);
```

### `RegistryError`

```ts
class RegistryError extends Error {
  constructor(message: string);
}
```

Thrown for a registration a registry can't accept. `name` is `RegistryError`.

**Since:** 1.0.0

### Registry types

| Type | Description |
| --- | --- |
| `RegistryEntry` | One registered entry. |
| `RegisterOptions` | The options an entry is registered with. |
| `ClientRegistry` | A keyed, ordered set of components. |
| `EcommerceKanbanRegistries` | The registries the board hands to the `ap.ecommerceKanban.register` action. |

```ts
interface RegistryEntry<TComponent> {
  // The entry's key, unique within its registry.
  key: string;
  // The React or Vue component that renders it.
  component: TComponent;
  // Sort order; lower first. Built-in entries use 10, 20, 30, …; the default is 100.
  position: number;
}

interface RegisterOptions {
  // Sort order; lower first. Defaults to 100.
  position?: number;
}

interface ClientRegistry<
  TComponent,
  TEntry extends RegistryEntry<TComponent> = RegistryEntry<TComponent>,
  TOptions extends RegisterOptions = RegisterOptions,
> {
  // Adds an entry, or replaces the one with the same key.
  register(key: string, component: TComponent, options?: TOptions): void;
  // Removes an entry.
  unregister(key: string): void;
  // Whether an entry is registered.
  has(key: string): boolean;
  // One entry, or undefined.
  get(key: string): TEntry | undefined;
  // Every entry, by position then key.
  all(): TEntry[];
}

interface EcommerceKanbanRegistries<TComponent> {
  // Card widget views, keyed by the widget key the engine's `KanbanCardWidgetRegistry` uses: the client side of ecommerce-kanban-livewire's `ap.ecommerceKanbanLivewire.widgetView` filter. A widget with no registered view renders the generic one.
  widgetViews: ClientRegistry<TComponent>;
  // Page layouts, keyed by the name in the `ecommerceKanban.layout` shared prop (`standalone`, `admin`, or a host's own). A name with no registered layout renders the standalone layout.
  layouts: ClientRegistry<TComponent>;
}
```

The registries in `EcommerceKanbanRegistries`:

| Registry | Keyed by | Server side |
| --- | --- | --- |
| `widgetViews` | A card widget's `view`: the widget key the engine's `KanbanCardWidgetRegistry` uses, unless the `ap.ecommerceKanbanInertia.widgetView` filter names another. A widget with no registered view draws the generic badge. | `ap.ecommerceKanbanInertia.widgetView` |
| `layouts` | The `ecommerceKanban.layout.name` shared prop: `standalone`, `admin`, or a host's own. A name with no registered layout draws the standalone layout. | The `layout` config key |

## Prop types

Every page's props and every JSON route's answer are typed, by area, and exported from the package root as types only (`import type`). A page's props are `KanbanPageProps<TProps>`: its own props plus the shared `ecommerceKanban` prop and Inertia's `errors`. Prop shapes are what the server's presenters and controllers send; the types carry no runtime code. Each declaration below is shown with its field comments as `//` lines.

```ts
import type { BoardsShowPageProps } from '@artisanpack-ui/ecommerce-kanban-core';
```

Every type is **Since:** 1.0.0.

### Shared props

`types.ts`: the `ecommerceKanban` prop every board page receives, built by `Support\SharedProps`. Guides: [Shared Props](../frontend/shared-props.md), [Toasts](../frontend/toasts.md), [Layouts](../frontend/layouts.md).

| Type | Description |
| --- | --- |
| `KanbanToast` | A toast queued on the server (`Support\Toasts`). |
| `KanbanLayout` | The layout a board page renders in (`Support\Layout`). |
| `EcommerceKanbanSharedProps` | The `ecommerceKanban` prop shared with every board page. |
| `KanbanPageProps` | The props of a board page: its own props plus the shared ones. |

```ts
interface KanbanToast {
  title: string;
  description: string | null;
  color: 'success' | 'warning' | 'error' | 'info';
  // How long (ms) it stays up; the toaster's default when absent.
  duration?: number;
}

interface KanbanLayout {
  // The layout's name: `standalone`, `admin`, or a name a host registered in the `layouts` registry. Draw the standalone layout for a name with nothing registered.
  name: string;
  // The board picker URL the brand links to; null leaves the brand unlinked.
  pickerUrl: string | null;
}

interface EcommerceKanbanSharedProps {
  // The app locale, such as `pt_BR`.
  locale: string;
  // The locale's text direction.
  direction: 'ltr' | 'rtl';
  // The board's route naming.
  routes: {
    // The route-name prefix, such as `artisanpack.ecommerce.kanban.`.
    namePrefix: string;
    // The board picker URL.
    base: string;
  };
  // The layout the page renders in.
  layout: KanbanLayout;
  // Toasts to show once, queued by the previous request.
  toasts: KanbanToast[];
  // Keys added by the `ap.ecommerceKanbanInertia.sharedProps` filter.
  [key: string]: unknown;
}

type KanbanPageProps<TProps extends object = Record<string, never>> = TProps & {
  ecommerceKanban: EcommerceKanbanSharedProps;
  errors: Record<string, string>;
};
```

### Board picker

`boards.ts`: the props of `EcommerceKanban/Boards/Index`, built by `BoardScreenController` and `Inertia\Presenters\BoardPickerPresenter`. Guide: [Board Picker](../usage/board-picker.md).

| Type | Description |
| --- | --- |
| `BoardPickerBoard` | One board on the picker (`BoardPickerPresenter::board()`). |
| `BoardsIndexProps` | The board picker's own props (`EcommerceKanban/Boards/Index`). |
| `BoardsIndexPageProps` | The board picker's props, with the shared ones. |

```ts
interface BoardPickerBoard {
  id: number;
  // The board's stable key, for `data-ec-kb-board`.
  key: string;
  name: string;
  description: string | null;
  // The board's URL; null when the host serves no board pages (render a plain card).
  url: string | null;
  // The cards on the board that the engine's card query leaves visible.
  cardsCount: number;
  // `cardsCount` as translated text, such as `3 cards`.
  cardsLabel: string;
  // Whether this is the board the user opened last ("Last opened").
  lastOpened: boolean;
}

interface BoardsIndexProps {
  // The active boards the user may view, in position order. Empty shows the "No boards yet" state.
  boards: BoardPickerBoard[];
  // The board the user opened last, if any.
  lastBoardId: number | null;
  // Where the empty state's "Create board" button goes; null hides the button.
  createBoardUrl: string | null;
}

type BoardsIndexPageProps = KanbanPageProps<BoardsIndexProps>;
```

### Board

`boards.ts`: the props of `EcommerceKanban/Boards/Show`, built by `BoardScreenController` and `Inertia\Presenters\BoardPresenter`, and the columns, cards, widgets and actions in them. Guides: [Pages](../frontend/pages.md), [Moving Cards](../usage/moving-cards.md), [Card Widgets](../extending/card-widgets.md), [Card and Toolbar Actions](../extending/card-actions.md).

| Type | Description |
| --- | --- |
| `BoardSummary` | The board a board page shows. |
| `KanbanSwitcherBoard` | A board in the header's switcher. |
| `BoardsShowProps` | A board page's own props (`EcommerceKanban/Boards/Show`). |
| `BoardsShowPageProps` | A board page's props, with the shared ones. |
| `KanbanColumn` | A column (`BoardPresenter::presentColumns()`). |
| `KanbanCard` | A card (`CardPresenter`). |
| `KanbanWidgetTone` | The tone of a card widget. |
| `KanbanWidget` | One card widget (`WidgetViews::present()`): the engine's payload plus what the generic badge needs. |
| `KanbanAction` | An action in a card's menu or the board header (`ActionList`). `open`, `move` and `remove` are the board's own; fire any other `event` through `HOOKS.cardAction` / `HOOKS.toolbarAction`. With both a `url` and an `event`, a plain click fires the event and a modified click follows the link. |
| `KanbanOption` | An option in a select or combobox. |
| `KanbanDragMessages` | The drag-and-drop announcements. `{item}`, `{position}`, `{total}` and `{container}` are filled in on the client. |

```ts
interface BoardSummary {
  id: number;
  key: string;
  name: string;
  description: string | null;
  // False for a switched-off board, which only people who can edit it open.
  isActive: boolean;
}

interface KanbanSwitcherBoard {
  id: number;
  name: string;
  url: string | null;
  current: boolean;
}

interface BoardsShowProps {
  board: BoardSummary;
  // The active boards the user may view, for the switcher.
  boards: KanbanSwitcherBoard[];
  // The picker URL ("All boards").
  pickerUrl: string | null;
  // Extra header buttons from the `boardToolbar` hook.
  toolbar: KanbanAction[];
  // The `localStorage` key the collapsed columns are kept under.
  storageKey: string;
  can: {
    // Move cards (drag-and-drop and "Move to…").
    move: boolean;
    // Edit the board: "Add order", "Remove from board", "Edit board".
    edit: boolean;
  };
  columns: KanbanColumn[];
  // Cards matching the filters, for the live region.
  matchingCards: number;
  totalCards: number;
  // Cards a column shows at first, and how many more each "Show more" adds.
  perColumn: number;
  // The most cards a column shows.
  maxPerColumn: number;
  filters: KanbanFilters;
  dragMessages: KanbanDragMessages;
  // "Edit board" mode's data; null without `kanbanBoard.update`.
  edit: BoardEdit | null;
  // How the board keeps up with changes made elsewhere.
  realtime: KanbanRealtime;
  // The fingerprints the page was rendered with, for the polling fallback.
  signatures: KanbanSignatures;
  // The slide-out opened by `?card=` on the board URL; null when none is open (or it couldn't be).
  cardDetail: CardDetailResponse | null;
  urls: {
    // GET a `FilterOptionsResponse`: `?search=` plus the filter parameters.
    customers: string;
    products: string;
    // GET an `OrderSearchResponse` (`?q=`); null without `kanbanBoard.update`.
    orderSearch: string | null;
    // POST an `AddOrderPayload`; null without `kanbanBoard.update`.
    addOrder: string | null;
    // GET the whole board's `AutomationsPanelResponse`.
    automations: string;
    // GET the board default's `WidgetPickerResponse`; null without `kanbanBoard.update`.
    widgets: string | null;
    // GET the board's `KanbanSignatures`, for the polling fallback.
    poll: string;
    // GET a `CardRefreshResponse`: `?orders[]=` plus the filter parameters.
    refreshCards: string;
    // POST an `AutomationFeedbackPayload`; answers an `AutomationFeedbackResponse`.
    automationFeedback: string;
  };
}

type BoardsShowPageProps = KanbanPageProps<BoardsShowProps>;

interface KanbanColumn {
  id: number;
  label: string;
  // A `#rrggbb` color, or null.
  color: string | null;
  icon: string | null;
  wipLimit: number | null;
  // Every card in the column (the WIP count), hidden ones included.
  count: number;
  // The cards matching the filters; null when no filter is set.
  matching: number | null;
  // Whether moving a card in changes the order's status to cancelled, refunded or failed (ask first).
  exit: boolean;
  // The column's order status, translated, for the exit confirmation.
  status: string;
  // Active automations that run when a card moves in.
  automations: number;
  // The first page of matching cards.
  cards: KanbanCard[];
  hasMore: boolean;
  urls: {
    // GET a `ColumnCardsResponse`; add `limit` and the board's filter parameters.
    cards: string;
    // GET the column's `AutomationsPanelResponse` ("into" and "out of" this column).
    automations: string;
    // GET the column's `WidgetPickerResponse`; null without `kanbanBoard.update`.
    widgets: string | null;
  };
}

interface KanbanCard {
  orderId: number;
  columnId: number;
  // The prefix of the card's element ids, such as `ec-kb-card-12`.
  idPrefix: string;
  number: string;
  customer: string;
  // The placed date, formatted for the locale.
  placedAt: string;
  placedAtIso: string | null;
  widgets: KanbanWidget[];
  // The card's accessible name.
  label: string;
  // Extra classes from the `cardClasses` hook.
  classes: string[];
  actions: KanbanAction[];
  // The card's endpoints; null for what the user may not do.
  urls: {
    // GET the slide-out's `CardDetailResponse` (the `open` action). Null on a widget preview.
    detail: string | null;
    // POST a `MoveCardPayload`.
    move: string | null;
    // GET the "Move to…" dialog's `MoveOptionsResponse` (`?column=` picks the target).
    moveOptions: string | null;
    // GET a `RemovalResponse` when "Remove from board" opens.
    removal: string | null;
    // DELETE with the removal's `token`.
    remove: string | null;
  };
}

type KanbanWidgetTone = 'neutral' | 'success' | 'warning' | 'danger' | 'info';

interface KanbanWidget {
  // The widget key, such as `payment-status`.
  key: string;
  // The `widgetViews` registry key to draw it with; draw the generic badge when nothing is registered.
  view: string;
  label: string;
  // The value; the generic badge draws nothing when it is empty.
  value: string;
  tone: KanbanWidgetTone;
  // The tone's design-system color: `neutral`, `success`, `warning`, `error` or `info`.
  color: string;
  // The tone's icon, if any.
  toneIcon: string | null;
  // Screen-reader text for a non-neutral tone, so it isn't told by color alone.
  toneText: string | null;
  // The tone icon, then the payload's own icon.
  icons: string[];
  tooltip: string | null;
  // The tooltip's element id.
  tooltipId: string | null;
  // A safe link (http(s), mailto or relative), if any.
  href: string | null;
  // Anything else the widget's payload carries.
  [key: string]: unknown;
}

interface KanbanAction {
  key: string;
  label: string;
  // A design-system icon name, such as `o-printer`.
  icon: string | null;
  url: string | null;
  event: string | null;
}

interface KanbanOption<TId extends string | number = string | number> {
  id: TId;
  name: string;
  disabled?: boolean;
  description?: string;
}

interface KanbanDragMessages {
  instructions: string;
  grabbed: string;
  moved: string;
  movedToContainer: string;
  dropped: string;
  cancelled: string;
  rejected: string;
  reverted: string;
  noContainer: string;
  item: string;
  container: string;
}
```

### Filters

`boards.ts`: the filter bar's values, options and satellite controls, and the customer and product searches. Guides: [Filters](../usage/filters.md), [Filter Controls](../extending/filter-controls.md).

| Type | Description |
| --- | --- |
| `KanbanFilters` | The filter bar's state and options. |
| `KanbanFilterValues` | The filter bar's values, as the board's query-string parameters. |
| `KanbanFilterControl` | A satellite filter control (`FilterControls`). |
| `FilterOptionsResponse` | Customer or product options for the filter bar. |

```ts
interface KanbanFilters {
  values: KanbanFilterValues;
  // How many filters are set (the date range counts once).
  active: number;
  // How many of the filters behind "More filters" are set.
  more: number;
  payment: KanbanOption<string>[];
  fulfillment: KanbanOption<string>[];
  tags: KanbanOption<string>[];
  // The selected customer's option, so the combobox names it before a search.
  customers: KanbanOption<number>[];
  // The selected products' options.
  products: KanbanOption<number>[];
  controls: KanbanFilterControl[];
}

interface KanbanFilterValues {
  q: string;
  customer: number | null;
  tags: string[];
  products: number[];
  // `Y-m-d`, or empty.
  from: string;
  // `Y-m-d`, or empty.
  to: string;
  stale: boolean;
  payment: string[];
  fulfillment: string[];
  // Satellite controls' values, by key.
  f: Record<string, string>;
}

interface KanbanFilterControl {
  // Its key, sent as `f[key]`.
  key: string;
  label: string;
  type: 'toggle' | 'select' | 'text';
  options: KanbanOption<string>[];
}

interface FilterOptionsResponse {
  options: KanbanOption<number>[];
}
```

### Moving, adding and removing cards

`boards.ts`: card moves, the "Move to…" dialog, "Show more", "Add order" and "Remove from board". Guide: [Moving Cards](../usage/moving-cards.md).

| Type | Description |
| --- | --- |
| `MovePosition` | Where a moved card goes. |
| `MoveCardPayload` | The body of a card move. |
| `MoveCardResponse` | The JSON answer to a card move. A `confirm` answer (409) carries the move to confirm; send it again with `confirmed: true`. |
| `MoveOptionsResponse` | The "Move to…" dialog's data. |
| `ColumnCardsResponse` | A column with its cards, for "Show more" and refreshes. |
| `OrderSearchResponse` | "Add order" search results, and the columns an order can go in (the first, with an empty id, is the automatic entry column). |
| `AddOrderPayload` | The body of "Add order". |
| `RemovalResponse` | What "Remove from board" confirms, with the one-time token to send. |
| `AssignmentResponse` | The JSON answer to "Add order" or "Remove from board". |

```ts
type MovePosition = 'top' | 'bottom' | 'after' | 'before';

interface MoveCardPayload {
  column: number;
  position: MovePosition;
  // The card to place it after, with `position: 'after'`.
  after_order?: number | null;
  // The card to place it before, with `position: 'before'`.
  before_order?: number | null;
  // Acknowledges a move into an exit column.
  confirmed?: boolean;
  // The page is live over Echo and gets automation feedback from the broadcasts; the move skips it.
  live_feedback?: boolean;
}

type MoveCardResponse =
  | {
      status: 'moved';
      message: string;
      orderId: number;
      columnIds: number[];
      // The automations the move ran, as one toast; null when none ran or with `live_feedback`.
      toast: KanbanToast | null;
    }
  | { status: 'rejected'; message: string; code: string }
  | {
      status: 'confirm';
      message: string;
      pending: { number: string; column: string; status: string; description: string };
    };

interface MoveOptionsResponse {
  number: string;
  currentColumnId: number;
  // The column whose cards are listed.
  columnId: number;
  // Every column; the card's own is marked, full ones disabled.
  columns: KanbanOption<number>[];
  // The cards it can be placed after.
  cards: KanbanOption<number>[];
  // Whether `cards` was cut short.
  cardsTruncated: boolean;
}

interface ColumnCardsResponse {
  column: KanbanColumn;
}

interface OrderSearchResponse {
  results: Array<{ id: number; name: string; description: string }>;
  columns: KanbanOption<number | ''>[];
}

interface AddOrderPayload {
  order: number;
  // A column id, or null for the entry column.
  column?: number | null;
}

interface RemovalResponse {
  number: string;
  token: string;
}

interface AssignmentResponse {
  status: 'added' | 'removed' | 'unchanged' | 'rejected' | 'expired';
  message: string;
  orderId?: number;
}
```

### Editing the board

`boards.ts`: "Edit board" mode and the column dialogs, built by `Inertia\Presenters\BoardEditPresenter`. Guide: [Editing the Board](../usage/editing-the-board.md).

| Type | Description |
| --- | --- |
| `BoardEdit` | "Edit board" mode's data (`BoardEditPresenter`). Edit mode itself is the page's own state. |
| `BoardEditColumn` | A column in edit mode. |
| `ColumnForm` | A column's settings form, as the column dialog edits them. Blank uses the sub-status's own value (or no WIP limit). |
| `ReorderColumnsPayload` | The body of a column reorder: every column id, once, in the new order. |
| `ColumnDeletionResponse` | What "Remove column" confirms, with the one-time token to send. |
| `DeleteColumnPayload` | The body of "Remove column". |
| `ColumnWriteResponse` | The JSON answer to an edit-mode write. |

```ts
interface BoardEdit {
  // The ecommerce admin's board settings ("Advanced settings"); null without the admin.
  advancedUrl: string | null;
  // The sub-statuses no column uses, grouped under their order status, for "Add column".
  substatusOptions: Array<{ label: string; options: KanbanOption<number>[] }>;
  // The column drag announcements.
  dragMessages: KanbanDragMessages;
  columns: BoardEditColumn[];
  urls: {
    // POST `{ substatus_id }` to add a column.
    store: string;
    // PUT a `ReorderColumnsPayload`.
    reorder: string;
  };
}

interface BoardEditColumn {
  id: number;
  // The sub-status's own label, for the column dialog's title.
  substatus: string;
  form: ColumnForm;
  urls: {
    // PUT a `ColumnForm`.
    update: string;
    // GET a `ColumnDeletionResponse` when "Remove column" opens.
    deletion: string;
    // DELETE a `DeleteColumnPayload`.
    destroy: string;
  };
}

interface ColumnForm {
  label_override: string;
  // `#rrggbb`, or blank.
  color_override: string;
  icon_override: string;
  // A whole number, or blank.
  wip_limit: string;
}

interface ReorderColumnsPayload {
  columns: number[];
}

interface ColumnDeletionResponse {
  label: string;
  // The cards in the column; they need a column to move to.
  cards: number;
  token: string;
  // The columns the cards can move to; `exit` ones change the orders' status (confirm with `status`).
  columns: Array<{ id: number; name: string; exit: boolean; status: string }>;
}

interface DeleteColumnPayload {
  token: string;
  // Where the column's cards go.
  move_to?: number | null;
  // Acknowledges that moving into an exit column changes the orders' status.
  confirm_exit?: boolean;
}

interface ColumnWriteResponse {
  status: 'added' | 'saved' | 'moved' | 'removed' | 'unchanged' | 'rejected' | 'expired';
  message: string;
  columnId?: number;
}
```

### Card slide-out

`panels.ts`: the card slide-out and "Add to another board", built by `Inertia\Presenters\CardDrawerPresenter` and `Support\CardDetailPresenter`. Guide: [Card Detail](../usage/card-detail.md).

| Type | Description |
| --- | --- |
| `CardDetailResponse` | The card slide-out's data (`GET` a card's `urls.detail`, or the board page's `cardDetail` for `?card=`). |
| `KanbanCardDetail` | The order the slide-out shows (`CardDetailPresenter`). |
| `KanbanOrderState` | A payment or fulfillment badge in the slide-out. |
| `KanbanTimelineEntry` | An entry in the slide-out's "Recent activity" timeline. |
| `AddColumnsResponse` | The columns "Add to board" offers on the chosen board; the first, with an empty id, is that board's automatic entry column. Empty for a board the order can't be added to. |
| `AddToBoardPayload` | The body of "Add to board". |
| `AddToBoardResponse` | The JSON answer to "Add to board". Validation errors come back on `board` and `column`. |

```ts
interface CardDetailResponse {
  detail: KanbanCardDetail;
  // A change of status or column since the `announced` state sent, for a polite live region; empty otherwise.
  announcement: string;
  // Send this back as `?announced=` when reading the card again.
  announcedState: string;
  can: {
    // "Move to…" (hands off to the board's dialog).
    move: boolean;
    // "Remove from board" (hands off to the board's removal confirmation).
    remove: boolean;
  };
  // The active boards the order isn't on that the viewer may add it to; empty hides "Add to another board".
  addBoards: KanbanOption<number>[];
  urls: {
    // GET this answer again (add `?announced=`).
    self: string;
    // GET a `AddColumnsResponse`: `?board=` the chosen board.
    addColumns: string;
    // POST an `AddToBoardPayload`; answers an `AddToBoardResponse`.
    addToBoard: string;
    move: string | null;
    moveOptions: string | null;
    removal: string | null;
    remove: string | null;
  };
}

interface KanbanCardDetail {
  orderId: number;
  number: string;
  // The order status, translated.
  status: string;
  // The card's column on this board.
  column: string | null;
  columnId: number | null;
  customer: string;
  email: string;
  // A `mailto:` link for a valid email, encoded so it can't add mail headers; null otherwise (show the email as text).
  emailHref: string | null;
  phone: string | null;
  // The placed date, formatted for the locale.
  placedAt: string;
  placedAtIso: string | null;
  // The shipping address as display lines; empty shows "No shipping address".
  shipping: string[];
  lines: Array<{
    name: string;
    variant: string | null;
    sku: string | null;
    quantity: number;
    total: string;
  }>;
  // Subtotal, discount, shipping, tax, total and refunded, as present; `strong` marks the total.
  totals: Array<{ label: string; value: string; strong: boolean }>;
  payment: KanbanOrderState;
  fulfillment: KanbanOrderState;
  // The order's other boards the viewer may see, with its column on each.
  boards: Array<{ board: string; column: string }>;
  // The latest timeline entries, newest first.
  timeline: KanbanTimelineEntry[];
  // The ecommerce admin's order screen ("Open in admin"); null without the admin.
  adminUrl: string | null;
}

interface KanbanOrderState {
  // The state, translated, such as `Paid`.
  label: string;
  tone: KanbanWidgetTone;
  // The tone's design-system color.
  color: string;
  // The tone's icon, if any.
  icon: string | null;
  // Screen-reader text for a non-neutral tone, so it isn't told by color alone.
  toneText: string | null;
}

interface KanbanTimelineEntry {
  id: number;
  // The entry in words. Boards the viewer may not see are never named.
  text: string;
  // The date, formatted for the locale.
  date: string;
  dateIso: string | null;
  // The marker's icon; null draws a plain dot.
  icon: string | null;
  // The marker's color role: `primary`, `info`, `success`, `warning`, `error` or `neutral`.
  color: string;
}

interface AddColumnsResponse {
  columns: KanbanOption<number | ''>[];
}

interface AddToBoardPayload {
  board: number;
  // A column on that board, or null for its entry column.
  column?: number | null;
}

interface AddToBoardResponse {
  status: 'added' | 'unchanged' | 'rejected';
  message: string;
  orderId?: number;
}
```

### Automations panel

`panels.ts`: the automations panel, built by `Inertia\Presenters\AutomationsPanelPresenter`. Guide: [Automations](../usage/automations.md).

| Type | Description |
| --- | --- |
| `AutomationsPanelResponse` | The automations panel's data (`GET` the board's or a column's `urls.automations`). |
| `KanbanAutomationGroup` | A group of rows: the whole board (`board`), or "Into this column" (`into`) and "Out of this column" (`out`). |
| `KanbanAutomationRow` | An automation's row in the panel. |
| `AutomationDeletionResponse` | What an automation's delete confirmation shows, with the one-time token to send. |
| `AutomationWriteResponse` | The JSON answer to switching or deleting an automation. |

```ts
interface AutomationsPanelResponse {
  title: string;
  columnId: number | null;
  groups: KanbanAutomationGroup[];
  // Whether the viewer may switch and delete automations.
  canUpdate: boolean;
  // The admin's "Add automation" form; null without the admin or `kanbanBoard.update`.
  addUrl: string | null;
}

interface KanbanAutomationGroup {
  key: 'board' | 'into' | 'out';
  heading: string | null;
  // The empty state's text.
  empty: string;
  rows: KanbanAutomationRow[];
}

interface KanbanAutomationRow {
  id: number;
  // The trigger's label, or "Unavailable trigger (key)".
  trigger: string;
  // The column it moves from, or "Any column".
  from: string;
  to: string;
  // A one-line conditions summary.
  conditions: string;
  active: boolean;
  // The admin's edit form; null without the admin or `kanbanBoard.update`.
  editUrl: string | null;
  // Null without `kanbanBoard.update`.
  urls: {
    // PUT `{ active }`; answers an `AutomationWriteResponse`.
    update: string | null;
    // GET an `AutomationDeletionResponse` when "Delete" is chosen.
    deletion: string | null;
    // DELETE `{ token }`; answers an `AutomationWriteResponse`.
    destroy: string | null;
  };
}

interface AutomationDeletionResponse extends KanbanAutomationRow {
  token: string;
}

interface AutomationWriteResponse {
  status: 'saved' | 'removed' | 'unchanged' | 'expired';
  message: string;
  automationId?: number;
  active?: boolean;
}
```

### Card widget picker

`panels.ts`: the card widget picker, built by `Inertia\Presenters\WidgetPickerPresenter`. Guide: [Card Widget Picker](../usage/card-widgets.md).

| Type | Description |
| --- | --- |
| `WidgetPickerResponse` | The card widget picker's data (`GET` the board's or a column's `urls.widgets`, and every preview). |
| `KanbanWidgetEntry` | A widget in the picker's list, as the page edits it. |
| `KanbanWidgetRow` | A row of the picker's list. |
| `KanbanWidgetField` | A widget setting's field. |
| `KanbanWidgetCatalogEntry` | A registered card widget. |
| `WidgetListPayload` | The body of a widget preview or save. |
| `WidgetSaveResponse` | The JSON answer to saving the widget list. |

```ts
interface WidgetPickerResponse {
  title: string;
  // The column being edited; null for the board default.
  columnId: number | null;
  // The list, cleaned: string keys, object config, no repeats.
  entries: KanbanWidgetEntry[];
  rows: KanbanWidgetRow[];
  catalog: KanbanWidgetCatalogEntry[];
  // The widgets not in the list yet, for "Add a widget".
  addOptions: KanbanOption<string>[];
  // Which list applies, in words.
  source: string;
  // A card from the board drawn with the list; null when the board has no card, or the settings aren't valid yet.
  preview: KanbanCard | null;
  // The preview is skipped until the settings are valid.
  previewInvalid: boolean;
  // Which card the preview uses.
  previewSource: string;
  // The widget drag announcements.
  dragMessages: KanbanDragMessages;
  urls: {
    // POST a `WidgetListPayload` after each change; answers this again.
    preview: string;
    // PUT a `WidgetListPayload`; validation errors come back on `entries.{index}.config.{name}`.
    save: string;
  };
}

interface KanbanWidgetEntry {
  key: string;
  config: Record<string, unknown>;
}

interface KanbanWidgetRow {
  key: string;
  label: string;
  provider: string | null;
  // The widget is no longer installed and will be skipped.
  missing: boolean;
  fields: KanbanWidgetField[];
}

interface KanbanWidgetField {
  name: string;
  // `text`, `textarea`, `number`, `boolean` or `select` when `supported`.
  type: string;
  label: string;
  help: string | null;
  required: boolean;
  options: KanbanOption<string>[];
  // False for a setting the picker has no control for: it is kept as stored.
  supported: boolean;
}

interface KanbanWidgetCatalogEntry {
  key: string;
  // The store's label for it first, else its own.
  label: string;
  // The package that provides it, such as `ecommerce`.
  provider: string;
  fields: KanbanWidgetField[];
}

interface WidgetListPayload {
  // The column, or null for the board default.
  column: number | null;
  entries: KanbanWidgetEntry[];
}

interface WidgetSaveResponse {
  status: 'saved' | 'rejected';
  message: string;
  columnId?: number | null;
}
```

### Sync answers

`panels.ts`: the targeted card refresh and automation feedback, answered by `Http\Controllers\BoardSyncController`. Guides: [Broadcasting with Echo](../realtime/broadcasting.md), [Automation Feedback](../realtime/automation-feedback.md).

| Type | Description |
| --- | --- |
| `CardRefreshResponse` | Cards re-read after `card-updated` broadcasts, keyed by order id. With `refresh: true`, reload the board instead. |
| `AutomationFeedbackPayload` | The body of an automation feedback request: the automation ids the engine broadcast for a card this browser moved. |
| `AutomationFeedbackResponse` | The answer to an automation feedback request. |

```ts
interface CardRefreshResponse {
  refresh: boolean;
  cards: Record<string, KanbanCard>;
}

interface AutomationFeedbackPayload {
  order: number;
  fired: number[];
  failed: number[];
}

interface AutomationFeedbackResponse {
  toast: KanbanToast | null;
}
```
