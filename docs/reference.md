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
| `ap.ecommerceKanbanInertia.widgetView` | `?string $view`, `string $key`, `array $payload` | `?string` | The client `widgetViews` registry key a card widget is drawn with; null draws the widget's own key. |
| `ap.ecommerceKanbanInertia.cardActions` | `array $actions`, `Order $order`, `KanbanColumn $column`, `KanbanBoard $board` | `array` | A card's actions menu: `{ key, label, icon?, ability?, url?, event? }`. |
| `ap.ecommerceKanbanInertia.filters` | `array $controls`, `KanbanBoard $board` | `array` | Extra filter bar controls: `{ key, label, type: toggle\|select\|text, options? }`, paired with the engine's `ap.ecommerce.kanban.cardQuery`. |
| `ap.ecommerceKanbanInertia.boardToolbar` | `array $actions`, `KanbanBoard $board`, `?Authenticatable $user` | `array` | Extra board header buttons, in the card action shape. |
| `ap.ecommerceKanbanInertia.cardClasses` | `array $classes`, `Order $order`, `KanbanColumn $column`, `KanbanBoard $board` | `array` | Extra CSS classes on a card. |

Actions fired with `doAction()`:

| Hook | Arguments | When |
|---|---|---|
| `ap.ecommerceKanbanInertia.boardRendered` | `KanbanBoard $board`, `array $columns`, `?Authenticatable $user` | After a board page's props are built; `$columns` is what it shows. |
| `ap.ecommerceKanbanInertia.cardMoveFailed` | `string $code`, `?Order $order`, `?KanbanColumn $column`, `KanbanBoard $board`, `?Authenticatable $user` | When the board refuses, or the engine rejects, a move (`wip-limit-reached`, `not-on-board`, …). |

The hook names are constants on `Support\Hooks`. The card slide-out, the automations panel, the widget picker and real-time sync add none, as in the Livewire board.

The board also reads two of the engine's hooks, as the Livewire board does: `ap.ecommerce.kanban.cardQuery` decides which cards a board shows (the visible and matching counts, the filter options and every card action follow it, while a column's WIP total, `count`, still includes the cards it hides), and `ap.ecommerce.kanban.orderTags` supplies the tags the filter bar offers.

### Client hooks

Fired with `@artisanpack-ui/hooks-js` by the React and Vue boards. The names are in `HOOKS` from `@artisanpack-ui/ecommerce-kanban-core`.

| Constant | Hook | Kind | Arguments |
|---|---|---|---|
| `HOOKS.register` | `ap.ecommerceKanban.register` | Action | `registries: EcommerceKanbanRegistries` |
| `HOOKS.pageProps` | `ap.ecommerceKanban.pageProps` | Filter | `props`, `pageName` |
| `HOOKS.toast` | `ap.ecommerceKanban.toast` | Filter | `toast: KanbanToast`; return null to drop it |
| `HOOKS.cardAction` | `ap.ecommerceKanban.cardAction` | Action | `{ event, orderId, columnId, boardId }`, for a card action that isn't the board's own |
| `HOOKS.toolbarAction` | `ap.ecommerceKanban.toolbarAction` | Action | `{ event, boardId }`, for a header button from `boardToolbar` |

## Artisan commands

| Command | Options | What it does |
|---|---|---|
| `ecommerce-kanban-inertia:install` | `--stack=react\|vue`, `--force` | Publishes the config and root view for a stack, prints the front-end setup and checks the board's requirements. |

## Routes

Every route sits under `board.route_prefix`, is named under `board.route_name_prefix` and runs `board.middleware`, then `ThrottleKanbanMutations` and `HandleKanbanInertiaRequests`.

| Method | Path | Name | Page |
|---|---|---|---|
| GET | `/ecommerce-kanban` | `artisanpack.ecommerce.kanban.boards.index` | `EcommerceKanban/Boards/Index`; redirects to the last opened (or only) board unless `pick=1` |
| GET | `/ecommerce-kanban/boards/{board}` | `artisanpack.ecommerce.kanban.boards.show` | `EcommerceKanban/Boards/Show`; reads the filter parameters |

The JSON routes the board screens call sit under `boards/{board}`, named under `artisanpack.ecommerce.kanban.boards.`:

| Method | Path | Name | Needs | What it does |
|---|---|---|---|---|
| GET | `columns/{column}/cards` | `columns.cards` | `kanbanBoard.view` | One column with up to `limit` cards (Show more, refreshes); takes the filter parameters |
| GET | `filters/customers` | `filters.customers` | `kanbanBoard.view` | Customer options for `search`, from the board's orders |
| GET | `filters/products` | `filters.products` | `kanbanBoard.view` | Product options for `search`, from the board's orders |
| GET | `orders` | `orders.search` | `kanbanBoard.update` | "Add order" search (`q`) and the columns an order can go in |
| POST | `cards` | `cards.store` | `kanbanBoard.update` | Adds `order` to `column` or the entry column |
| GET | `cards/{order}/move` | `cards.move-options` | `kanbanCard.move` | The "Move to…" dialog's columns and cards (`column` picks the target) |
| POST | `cards/{order}/move` | `cards.move` | `kanbanCard.move` | Moves a card: `column`, `position` (`top`, `bottom`, `after`, `before`), `after_order` / `before_order`, `confirmed`, `live_feedback`; answers with the automations it ran as one `toast` |
| GET | `cards/{order}/removal` | `cards.removal` | `kanbanBoard.update` | Opens "Remove from board": the order number and a one-time token |
| DELETE | `cards/{order}` | `cards.destroy` | `kanbanBoard.update` | Removes a card with the removal's `token`, once |
| POST | `columns` | `columns.store` | `kanbanBoard.update` | Adds a column for `substatus_id` |
| PUT | `columns/order` | `columns.reorder` | `kanbanBoard.update` | Puts the columns in the order of `columns` (409 when the list is stale) |
| PUT | `columns/{column}` | `columns.update` | `kanbanBoard.update` | Saves `label_override`, `color_override`, `icon_override`, `wip_limit` |
| GET | `columns/{column}/deletion` | `columns.deletion` | `kanbanBoard.update` | Opens "Remove column": its card count, where the cards can go and a one-time token |
| DELETE | `columns/{column}` | `columns.destroy` | `kanbanBoard.update` | Removes a column with the `token`, moving its cards to `move_to` (also needs `kanbanCard.move`; `confirm_exit` for an exit column) |
| GET | `cards/{order}` | `cards.show` | `kanbanBoard.view`, `order.view` | The card slide-out (404 for a card that isn't on the board or that the card query hides); `announced` reads out a change of status or column |
| GET | `cards/{order}/assignments/columns` | `cards.assignments.columns` | `kanbanBoard.view`, `order.view` | The columns "Add to board" offers on `board`, when the order can go on it |
| POST | `cards/{order}/assignments` | `cards.assignments.store` | `kanbanBoard.update` on the target | Adds the order to `board`, in `column` or the entry column |
| GET | `automations` | `automations.index` | `kanbanBoard.view` | The automations panel, for the board or `column` |
| PUT | `automations/{automation}` | `automations.update` | `kanbanBoard.update` | Sets whether an automation runs (`active`) |
| GET | `automations/{automation}/deletion` | `automations.deletion` | `kanbanBoard.update` | Opens an automation's delete confirmation: its row and a one-time token |
| DELETE | `automations/{automation}` | `automations.destroy` | `kanbanBoard.update` | Deletes an automation with the `token`, once |
| GET | `widgets` | `widgets.show` | `kanbanBoard.update` | Opens the card widget picker for `column`, or the board default |
| POST | `widgets/preview` | `widgets.preview` | `kanbanBoard.update` | The picker's data for an unsaved list (`column`, `entries`); not counted by the limiter |
| PUT | `widgets` | `widgets.update` | `kanbanBoard.update` | Saves the list (`column`, `entries`) through the engine; its messages come back on `entries.*` |
| GET | `poll` | `poll` | `kanbanBoard.view` | The board's fingerprints, for the polling fallback |
| GET | `cards` | `cards.index` | `kanbanBoard.view` | The cards of `orders[]` after `card-updated` broadcasts, or `refresh` when the board should reload |
| POST | `automation-feedback` | `automation-feedback` | `kanbanBoard.view` | One toast for the automation broadcasts about a card this browser moved (`order`, `fired[]`, `failed[]`); not counted by the limiter |

Writes answer an Inertia visit by going back to the page with a toast, and a JSON request with `{ status, message }`. Every route also needs `kanbanBoard.view` on the board (404 for a switched-off board the user can't edit). Reads are not counted toward the mutation limiter; writes are.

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
| `Support\KanbanRoutes` | `prefix()`, `name( $name )`, `has( $name )`, `url( $name, $parameters, $absolute )`, `pathPrefix()`; `ID_PATTERN`, the route pattern of an id (up to 18 digits) |
| `Support\BoardUrls` | `show( $board, $query )`, `picker()`: board and picker URLs, through the `boardUrl` and `pickerUrl` filters |
| `Support\LastBoard` | `remember( $user, $board )`, `id( $user )`: the board a user last opened, kept in their session |
| `Support\Layout` | `name()`, `props()`, `viteEntries()`, `adminInstalled()` |
| `Support\Hooks` | The server hook names |
| `Queries\BoardsQuery` | `visibleTo( $user, $withCounts )`: the active boards a user may view, in position order |
| `Queries\VisibleCards` | The cards the engine's `ap.ecommerce.kanban.cardQuery` filter leaves visible: `query()`, `assignment()`, `orderIds()`, `ids()`, `count()` |
| `Inertia\Presenters\BoardPickerPresenter` | `present( $boards, $lastBoardId )`, `board( $board, $lastBoardId )` |
| `Support\BoardFilters` | The filter bar from the query string: `fromRequest()`, `cardFilters()`, `values()`, `activeCount()`, `moreCount()`, `controls()`, `customerOptions()`, `productOptions()`, `tagOptions()` |
| `Support\CardPresenter` | `present( $card, $column )`, `customerName( $order )`; `CLASSES_FILTER` |
| `Support\CardActions` | `for( $order, $column )`; `OPEN_EVENT`, `MOVE_EVENT`, `REMOVE_EVENT`, `FILTER` |
| `Support\BoardToolbar` | `actions()`; `FILTER` |
| `Support\FilterControls` | `for( $board )`; `FILTER`, `TYPES` |
| `Support\WidgetViews` | `present( $payload, $idPrefix )`, `tone( $tone, $key )`; `FILTER`, `TONES` |
| `Support\ActionList` | `normalize( $actions, $allows, $preferred )` |
| `Support\ActionTokens` | One-time tokens for destructive actions: `mint()`, `isValid()`, `consume()`, `release()` |
| `Support\MoveErrors` | `code( $exception )`, `message( $code, $column )` |
| `Support\Statuses` | Status labels, tones and options; `EXIT` |
| `Support\Icons` | `name( $name )`: a design-system icon name |
| `Support\SafeUrl` | `of( $url )`: http(s), mailto or relative links only |
| `Support\Automations` | `countsInto( $board )`, `triggerLabel( $key )`, `conditionsSummary( $tree )` |
| `Support\AutomationFeedback` | One toast for a move's automations: `start( $live )`, `sinceMove( $order, $board, $since )`, `fromBroadcast( $board, $orderId, $fired, $failed )` |
| `Support\CardDetailPresenter` | The slide-out's order view: `present( $order, $board, $user )`, `timeline()`, `describe()`, `marker()`, `address()` |
| `Support\Realtime` | `props( $board, $user )`: the `realtime` prop; `signatures( $board, $columns )`, `shape()`: the polling fingerprints |
| `Queries\ColumnCardsQuery` | `counts( $board, $columns, $filters )`, `cards( $column, $limit, $filters )`, `signatures( $board, $columns )` |
| `Inertia\Presenters\CardDrawerPresenter` | `present( $board, $order, $user, $announced )`, `refusal()`, `refusalMessage()`, `assignableBoards()`, `addColumns()` |
| `Inertia\Presenters\AutomationsPanelPresenter` | `present( $board, $column, $canUpdate )`, `row()`, `labels()` |
| `Inertia\Presenters\WidgetPickerPresenter` | `present( $entries )`, `storedEntries()`, `storedList( $entries )`, `normalize()`; `FIELD_TYPES` |
| `Inertia\Presenters\BoardEditPresenter` | `present( $board, $columns )`: the `edit` prop |
| `Inertia\Presenters\BoardPresenter` | `present()`, `presentColumns()`, `presentCard()`, `perColumn()`, `dragMessages()`; `MAX_CARDS_PER_COLUMN`, `MOVE_AFTER_LIMIT` |
| `Support\AdminLinks` | URLs of the ecommerce admin's screens (`createBoardUrl()`, `orderUrl()`, `boardEditUrl()`, `automationUrl()`), or null without the admin |
| `Support\Authorization` | `allows( $user, $ability, $subject )`, `canOpenBoard( $user, $board )` |
| `Support\SharedProps` | `KEY`, `FILTER`, `resolve( $request )` |
| `Support\Toasts` | `success()`, `warning()`, `error()`, `push( $color, $title, $description, $duration )`, `pushToast( $toast )`, `pull()` |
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

### Real-time sync

| Export | Kind | What it is |
|---|---|---|
| `routeBoardEvent(event, context)` | Function | What to do with an engine broadcast: ignore it (another board, or the echo of the viewer's own move), re-read columns, re-read a card, collect automation feedback, or reload; and whether it cancels a drag |
| `diffSignatures(previous, next)` | Function | Compares a poll's fingerprints: reload the board, or the columns that changed |
| `connectionState(options)` | Function | `live`, `polling`, `offline` or `off`, for the connection indicator |
| `BOARD_EVENT_TYPES`, `COLUMN_EVENT_TYPES`, `DRAG_CANCELLING_EVENT_TYPES` | Constants | The engine's event types, and the ones that name columns or cancel a drag |
| `KanbanRealtime`, `KanbanSignatures`, `KanbanBoardEvent`, `KanbanBoardEventType`, `KanbanConnection`, `BoardEventRoute`, `SignatureDiff` | Types | The `realtime` and `signatures` props, a broadcast's body, and the helpers' answers |

### Prop types

| Export | What it is |
|---|---|
| `EcommerceKanbanSharedProps` | The `ecommerceKanban` prop |
| `KanbanPageProps<TProps>` | A page's props plus the shared ones |
| `KanbanToast` | A queued toast |
| `KanbanLayout` | The `layout` shared prop: `name` and `pickerUrl` |
| `BoardsIndexPageProps`, `BoardsIndexProps`, `BoardPickerBoard` | The board picker's props |
| `BoardsShowPageProps`, `BoardsShowProps`, `BoardSummary`, `KanbanSwitcherBoard` | A board page's props |
| `KanbanColumn`, `KanbanCard`, `KanbanWidget`, `KanbanWidgetTone`, `KanbanAction` | Columns, cards, widgets and actions |
| `KanbanFilters`, `KanbanFilterValues`, `KanbanFilterControl`, `KanbanOption` | The filter bar |
| `KanbanDragMessages` | The drag-and-drop announcements |
| `MoveCardPayload`, `MovePosition`, `MoveCardResponse`, `MoveOptionsResponse` | Card moves and the "Move to…" dialog |
| `ColumnCardsResponse`, `FilterOptionsResponse`, `OrderSearchResponse` | The JSON reads |
| `AddOrderPayload`, `RemovalResponse`, `AssignmentResponse` | "Add order" and "Remove from board" |
| `BoardEdit`, `BoardEditColumn`, `ColumnForm`, `ReorderColumnsPayload`, `ColumnDeletionResponse`, `DeleteColumnPayload`, `ColumnWriteResponse` | "Edit board" mode and the column dialogs |
| `CardDetailResponse`, `KanbanCardDetail`, `KanbanOrderState`, `KanbanTimelineEntry`, `AddColumnsResponse`, `AddToBoardPayload`, `AddToBoardResponse` | The card slide-out and "Add to board" |
| `AutomationsPanelResponse`, `KanbanAutomationGroup`, `KanbanAutomationRow`, `AutomationDeletionResponse`, `AutomationWriteResponse` | The automations panel |
| `WidgetPickerResponse`, `KanbanWidgetEntry`, `KanbanWidgetRow`, `KanbanWidgetField`, `KanbanWidgetCatalogEntry`, `WidgetListPayload`, `WidgetSaveResponse` | The card widget picker |
| `CardRefreshResponse`, `AutomationFeedbackPayload`, `AutomationFeedbackResponse` | The sync reads |

### Stylesheet

`@artisanpack-ui/ecommerce-kanban-core/kanban.css`: the board's styles, the same as ecommerce-kanban-livewire's.
