---
title: Advanced
menu_order: 80
meta_description: How a board request flows, its middleware and rate limit, one-time action tokens, registering routes yourself, CSP and testing your app.
---

# Advanced

How the board works inside, and what to know when you secure, test or tune an app that runs it. The Artisan commands are in [Artisan Commands](reference/commands.md). Running the package's own test suites is covered in `CONTRIBUTING.md`.

## In this section

- [Authorization](advanced/authorization.md): the abilities each screen and action needs, and where each is checked.
- [Performance](advanced/performance.md): what a board loads, what each change reloads, and the cost of polling.

## How a request flows

```text
GET   Route → BoardScreenController   (checks the ability)
               → presenter             (reads: engine queries, card query, counts)
               → Inertia::render( Pages::… , props )
                   → root view + ecommerceKanban shared prop
                       → React or Vue page

GET   Route → JSON controller          (column cards, filter options, card detail, panels, poll)
               → presenter             → JSON

POST, Route → ThrottleKanbanMutations  (counts the write)
PUT,        → form request              (authorizes and validates)
DELETE      → engine service            (moves, assignments, columns, widgets, automations)
               → Inertia visit: Toasts::… and back()   JSON request: { status, message }
```

- **Every route is a controller action** that renders one Inertia page by name or answers with JSON. There are no closures in the routes, so `php artisan route:cache` works.
- **Reads go through presenters.** The classes in `src/Inertia/Presenters/` build each page's and panel's props from the engine's queries. Labels, money and dates are formatted on the server, so the pages only draw.
- **Writes go through the engine.** `KanbanBoardService` moves cards, `KanbanRoutingService` adds and removes them, and the engine's column, widget and automation services do the rest. The board owns no tables.
- **Two answers for every write.** An Inertia visit goes back to the page with a toast (the filters live in the URL, so they're kept). A JSON request, such as a drag-and-drop move that reverts the card itself, gets `{ status, message }`. See [Toasts](frontend/toasts.md).
- **Checked on every request.** Each request checks again that the user may open the board, then the ability its action needs. See [Authorization](advanced/authorization.md).

Every route is listed in [Routes](reference/routes.md).

## Middleware

Every board route runs `board.middleware` (`web` and `auth` by default), then:

| Class | Alias | What it does |
|---|---|---|
| `Http\Middleware\ThrottleKanbanMutations` | `ecommerce-kanban-inertia.throttle` | Counts writes against the engine's `ecommerce.admin.mutate` limiter. See [Rate limits](#rate-limits). |
| `Http\Middleware\HandleKanbanInertiaRequests` | `ecommerce-kanban-inertia.inertia` | Renders into `inertia.root_view` and shares the `ecommerceKanban` prop |

They're added last, so they run after any Inertia middleware in your `web` group: the board's root view wins, and your own shared props are kept. The routes name the middleware by class; the aliases are there for routes you register yourself. They differ from ecommerce-kanban-livewire's `ecommerce-kanban.throttle`, so both packages can be installed together.

Add your own checks, such as two-factor authentication or `verified`, to `board.middleware`:

```php
// config/artisanpack/ecommerce-kanban-inertia.php
'board' => [
	'middleware' => [ 'web', 'auth', 'verified' ],
],
```

## Rate limits

Board changes run through the engine's `ecommerce.admin.mutate` rate limiter, 120 a minute per user by default (`ECOMMERCE_RATE_ADMIN_MUTATE_PER_USER`), the same bucket the ecommerce admin and the Livewire board use.

- **Counted:** every request that changes data (any method but GET, HEAD and OPTIONS): moves, adding and removing cards, column and widget saves, and automation changes.
- **Not counted:** page loads and the board's JSON reads (column cards, "Show more", the customer and product searches, the slide-out, the panels, polls and card refreshes), and two POSTs that change nothing: the widget picker's preview and the automation feedback. Those routes opt out with the `ecommerceKanbanRead` route default (`ThrottleKanbanMutations::READ_DEFAULT`).

Over the limit, the write doesn't run:

- an Inertia visit goes back to the page with an error toast, "Too many changes in a short time. Try again in N seconds.", and a `Retry-After` header;
- a JSON request gets a `429` with `Retry-After` and `{ "message": "…", "retry_after": 12 }`. The board shows the message in a warning toast titled "Slow down".

A route of your own can opt a write-method request out of the limiter the same way:

```php
use ArtisanPackUI\EcommerceKanbanInertia\Http\Middleware\ThrottleKanbanMutations;

Route::post( 'preview', PreviewController::class )
	->defaults( ThrottleKanbanMutations::READ_DEFAULT, true );
```

When the engine has no `ecommerce.admin.mutate` limiter defined, nothing is counted.

## One-time action tokens

Removing a card from a board, removing a column, and deleting an automation carry a one-time token:

1. Opening the confirmation reads a `GET …/removal` or `…/deletion` route, which answers with the confirmation's details and a `token`.
2. The `DELETE` sends the token back. A second click sent before the page refreshes carries the same token.
3. The first request spends the token by writing a row to the engine's `idempotency_records` table (endpoint key prefix `ecommerce-kanban-inertia.`). A reused token finds itself spent, and the request changes nothing.

Tokens are signed with the app key over the user, the action and its subject, and expire after 12 hours (`ActionTokens::TTL_SECONDS`). A write that fails releases its token, so the action can be retried. The engine's scheduled `ecommerce:prune-idempotency-records` command clears old rows. `Support\ActionTokens` is public, so a destructive action of your own can use it too: `mint()` when the confirmation opens, `isValid()` and `consume()` when it's submitted. See [PHP API](reference/php-api.md).

## Registering routes yourself

Set `board.routes_enabled` to `false` and the package registers no routes and no "Kanban" admin menu entry. Register the routes in your own route file instead, keeping the route names: the props build every URL from them with `KanbanRoutes::url()`, under `board.route_name_prefix`. The package's `routes/kanban.php` is the reference. Keep the `ecommerceKanbanRead` defaults and the two middleware classes on them.

```php
// config/artisanpack/ecommerce-kanban-inertia.php
'board' => [
	'routes_enabled' => false,
],
```

To serve the board from a different path or beside the Livewire board, change `board.route_prefix` and `board.route_name_prefix` instead. See [Beside the Livewire Board](installation/beside-livewire.md).

## Content Security Policy

The root view prints no inline script that runs: the translations are a `<script type="application/json">` data block, which `script-src` doesn't apply to. `@vite` and `@viteReactRefresh` carry the Vite CSP nonce when you set one with `Vite::useCspNonce()`, so a nonce-based `script-src` works for them. Whether the React or Vue pages need `style-src 'unsafe-inline'` depends on the design-system components they use; see the [React](https://docs.artisanpackui.dev/react/home) and [Vue](https://docs.artisanpackui.dev/vue/home) component docs.

## Uninstalling

The board registers itself with the engine's `SatelliteRegistry`. It owns no tables, columns, migrations or product types, so it ships no uninstaller. When the engine marks the satellite uninstalled, the provider wires nothing: no publish tags, views, commands, routes, navigation or hooks. Translations still load, since they're registered in `register()`.

## Testing your app

The board's screens and JSON routes are ordinary HTTP routes, so test them with Laravel's HTTP tests and Inertia's assertions. A user needs the engine's abilities (see [Authorization](advanced/authorization.md)).

```php
use App\Models\User;
use ArtisanPackUI\EcommerceKanbanInertia\Testing\DemoStore;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia;

it( 'shows the order board', function (): void {
	DemoStore::seed();

	Gate::define( 'ecommerce.admin', fn (): bool => true );

	$this->actingAs( User::factory()->create() )
		->get( route( 'artisanpack.ecommerce.kanban.boards.index', [ 'pick' => 1 ] ) )
		->assertOk()
		->assertInertia( fn ( AssertableInertia $page ) => $page->component( 'EcommerceKanban/Boards/Index' ) );
} );
```

`DemoStore::seed()` runs the engine's `ecommerce:seed-demo` with a fixed size and seed (`DemoStore::OPTIONS`), the store the board's own tests and the React and Vue stories use, so it always creates the same products, orders and kanban board. Pass `true` to empty the engine's tables first. Seed only a test or development database, never a live store.

Inertia's `assertInertia()` checks the page by its stack-neutral name, so the same test covers the React and Vue boards. The page name constants are on `Inertia\Pages` (`Pages::BOARDS_INDEX`, `Pages::BOARDS_SHOW`).
