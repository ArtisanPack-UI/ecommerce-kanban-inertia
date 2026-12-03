---
title: Authorization
menu_order: 10
meta_description: Granting the engine abilities the board checks, which ability each screen and action needs, and checking abilities in your extensions.
---

# Authorization

The board asks the engine's `EcommerceAuthorizer` for every check, with `{resource}.{action}` abilities, so the board, the ecommerce admin, the Livewire board, the REST API and GraphQL always agree.

## Granting access

The engine denies everything by default. Define the umbrella Gate ability, individual abilities, or both, in a service provider's `boot()`:

```php
use Illuminate\Support\Facades\Gate;

Gate::define( 'ecommerce.admin', fn ( $user ): bool => $user->is_admin );

Gate::define( 'ecommerce.kanbanBoard.viewAny', fn ( $user ): bool => $user->hasRole( 'packer' ) );
Gate::define( 'ecommerce.kanbanBoard.view', fn ( $user ): bool => $user->hasRole( 'packer' ) );
Gate::define( 'ecommerce.kanbanCard.move', fn ( $user ): bool => $user->hasRole( 'packer' ) );
```

Here everyone who may use the store admin may use the board, and packers may see boards and move cards but not edit them. A Gate for a specific ability decides that ability; otherwise `ecommerce.admin` decides. Satellites can also grant or revoke through the engine's `ap.ecommerce.abilities.{resource}.{action}` filter. With cms-framework installed, the engine's abilities are RBAC permissions: assign the shop-manager role, or individual ecommerce permissions, to your staff. See the engine's permissions documentation.

## Abilities the board uses

| Ability | Needed to |
|---|---|
| `kanbanBoard.viewAny` | Open the board picker, and see the "Kanban" admin menu entry |
| `kanbanBoard.view` (on the board) | Open a board and use every read on it: its cards, filters, the automations panel, polls and refreshes. Also authorizes the board's broadcast channel. |
| `kanbanCard.move` (on the board) | Drag cards, move them by keyboard, and use "Move to…" |
| `kanbanBoard.update` (on the board) | Add and remove orders, "Edit board" (columns and card widgets), switch automations on and off or delete them, and open a switched-off board |
| `kanbanBoard.update` (on another board) | Add the order to that board from the card slide-out |
| `order.view` (on the order) | Open a card's slide-out, and find the order in "Add order" |

Removing a column that still has cards also needs `kanbanCard.move`, since its cards move first.

## Where they are checked

| Screen or action | Check |
|---|---|
| Board picker (`boards.index`) | 403 without `kanbanBoard.viewAny` |
| Board page (`boards.show`) | 403 without `kanbanBoard.view` on the board, and 404 for a switched-off board without `kanbanBoard.update` |
| Every JSON route and write on a board | The same two checks again, on every request, then the action's own ability (403 without it) |
| Board lists in the picker and switcher | Only active boards the user may view |
| What the page offers | The board page's `can` prop (`move`, `edit`), each card's `urls` (null for what the user may not do), and `edit` (only with `kanbanBoard.update`) |
| Card actions and toolbar buttons | Actions naming an `ability` are left out for users without it, checked once per request against the board |
| Card slide-out | The order must be on the board and visible (404 otherwise), and the user needs `order.view` (403). "Other boards" lists only boards the user may view, and "Add to another board" only boards they may update. |
| "Add order" search | Only orders the user may view |
| Customer and product filter options | Only customers and products with orders on this board |
| Broadcast channel `private-ecommerce.kanban.board.{board}` | `kanbanBoard.view` on the board (registered by the engine) |

A guest is sent to sign in by the `auth` middleware in `board.middleware`. The board also respects the engine's `ap.ecommerce.kanban.cardQuery` filter: a card it hides is left out of every read, count, refresh and action, so the board never reveals it.

## Checking abilities in your extensions

Hooks run only after the board has been authorized. An extension's action that changes data must check its own ability when it runs: hiding a menu item from a user doesn't stop them calling the route behind it. Use `Support\Authorization`, which takes `{resource}.{action}` (an `ecommerce.` prefix is allowed) and denies a malformed ability:

```php
use ArtisanPackUI\EcommerceKanbanInertia\Support\Authorization;

if ( ! Authorization::allows( $request->user(), 'order.update', $order ) ) {
	abort( 403 );
}
```

`Authorization::canOpenBoard( $user, $board )` makes the board's own open check. See [Card and Toolbar Actions](../extending/card-actions.md).
