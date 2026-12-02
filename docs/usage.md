---
title: Usage
menu_order: 30
---

# Usage

The board lives at `/ecommerce-kanban` (the `board.route_prefix` config key). Every screen checks the engine ability it needs, so staff see only what they may use.

## Opening the board

Visit `/ecommerce-kanban`, or link to it by route name:

```php
route( 'artisanpack.ecommerce.kanban.boards.index' );
```

Behind the scenes each screen is a controller action that renders an Inertia page, such as `EcommerceKanban/Boards/Index`, which the React or Vue package draws. "Kanban" also appears in the ecommerce admin's menu, under Orders, for users who hold `kanbanBoard.viewAny`.

## Who can use it

The board picker needs `kanbanBoard.viewAny`; anyone without it gets a 403. Guests are sent to sign in by the `auth` middleware in `board.middleware`.

Add the host's own checks, such as two-factor authentication or `verified`, to `board.middleware`:

```php
// config/artisanpack/ecommerce-kanban-inertia.php
'middleware' => [ 'web', 'auth', 'verified', 'two-factor' ],
```

## Rate limits

Every board request that changes data (anything but GET, HEAD and OPTIONS) counts toward the engine's `ecommerce.admin.mutate` limiter, 120 a minute per user by default. Page loads and the board's reads are not counted. Over the limit, the user is sent back to the page with an error toast that says when to try again; requests that aren't Inertia visits get a 429 JSON response with `Retry-After`.

## Showing a toast after an action

Controller actions queue toasts for the next page with `Toasts`:

```php
use ArtisanPackUI\EcommerceKanbanInertia\Support\Toasts;

Toasts::success( __( 'Board saved' ) );

return back();
```

The next page receives them in the `ecommerceKanban.toasts` prop and shows each one once.
