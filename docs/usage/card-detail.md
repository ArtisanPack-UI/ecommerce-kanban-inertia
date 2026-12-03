---
title: Card Detail
menu_order: 40
meta_description: The card slide-out with its mini order view, adding an order to another board, and adding and removing orders by hand.
---

# Card Detail

**Open** in a card's actions menu opens the card slide-out: a drawer on the right with a mini view of the order. A plain click opens it in place, reading the card's `urls.detail` (`boards.cards.show`). A modified click (Ctrl, Cmd, Shift or Alt) follows the action's `url`, the board URL with `?card={order}`, so it opens in a new tab.

The open card is in the URL as `?card={order id}`, so a link to it reopens it, for example `/ecommerce-kanban/boards/3?card=1004`. The board page answers such a link with the slide-out already in its `cardDetail` prop.

Opening a card needs `order.view`, and the order must be on the board and not hidden from the viewer by an `ap.ecommerce.kanban.cardQuery` filter (see [Filters](filters.md#restricting-which-cards-people-see)). Otherwise nothing opens and the user is told why: "You are not allowed to view this order." (403) or "This order is not on this board." (404). A `?card=` link the user can't open loads the board with that message as an error toast and `cardDetail` null.

## What it shows

- the order's status and the column it is in on this board;
- the customer, email (as a `mailto:` link when it is a valid address), phone, and when the order was placed;
- the shipping address;
- the items, with variant, SKU, quantity and line total, and the order totals (subtotal, discount, shipping, tax, total and refunded, as they apply);
- payment and fulfillment status;
- the other boards the order is on that you can view, and the column on each;
- the five latest timeline entries ("Recent activity"). Board events name the board when you can view it; a board you can't view, or one that was deleted, shows as "Added to another board" or "Removed from another board", and a move on it shows the sub-status instead of that board's column.

The slide-out's data is a `CardDetailResponse` in `-core`: the order view in `detail`, what the user `can` do, the boards they could add the order to (`addBoards`) and the endpoints the actions use (`urls`).

## Actions

| Action | Needs | Does |
| --- | --- | --- |
| **Move to…** | `kanbanCard.move` | Closes the drawer and opens the board's [Move to… dialog](moving-cards.md#move-to) for the card |
| **Remove from board** | `kanbanBoard.update` | Closes the drawer and asks before taking the order off this board |
| **Open in admin** | The ecommerce admin installed | Opens the order's admin screen (`detail.adminUrl`, null without the admin) |
| **Add to another board** | `kanbanBoard.update` on the other board | Puts the order on another active board, in a chosen column or the board's entry column ("Entry column (automatic)") |

The drawer closes with Escape, its close button or a click outside it. Focus then returns to the card.

### Adding to another board

"Add to another board" lists `addBoards`: the active boards the order isn't on yet and that the user may edit. Choosing a board reads `urls.addColumns` (`boards.cards.assignments.columns`) with `?board=` for that board's columns. Adding posts `board` and `column` (empty for the entry column) to `urls.addToBoard` (`boards.cards.assignments.store`):

- A board that isn't active, or that doesn't exist, is a validation error on `board` ("Choose a board.").
- A column that isn't on the chosen board is a validation error on `column` ("Choose a column on that board.").
- If the order is already on that board, an info toast says so ("Order 1004 is already on Fulfillment.") and nothing changes.
- Otherwise the order is added through the engine's `KanbanRoutingService` ("Order 1004 added to Fulfillment."). The engine refuses an order no column can hold ("This board has no column that can hold this order.").

## Adding and removing orders

Orders usually reach a board through the engine's routing rules. Staff with `kanbanBoard.update` can also do it by hand.

### Add order

**Add order** in the board header opens "Add an order to this board". Typing searches `urls.orderSearch` (`boards.orders.search`) with `?q=`, by order number or email. The results are up to ten orders that aren't on the board yet and that the user may view (`order.view`), newest first, each with its total and placed date. The same answer lists the board's columns, starting with "Entry column (automatic)": the first column that fits the order's status.

Adding posts `order` and `column` to `urls.addOrder` (`boards.cards.store`). An order that no longer exists, or that the user may not view, is a validation error on `order` ("That order no longer exists."). If someone else added the order in the meantime, an info toast says "Order N is already on" the board instead of reporting it as added.

### Remove from board

**Remove from board**, in a card's menu or the slide-out, first reads the card's `urls.removal` (`boards.cards.removal`). That answers with the order number and a one-time `token`, and the page asks "Remove order N from this board?". Confirming sends a DELETE to the card's `urls.remove` (`boards.cards.destroy`) with the `token`. The order stays on any other boards it is on, and its status doesn't change.

The removal runs once per token: a second submit gets "That action was already submitted. Nothing was changed the second time." A card that left the board (or was hidden) since the confirmation opened is refused with "This order is no longer on this board."

Both adding and removing go through the engine's `KanbanRoutingService`, so its hooks fire and other viewers see the change.

## Staying current

An open slide-out is read again when its order changes elsewhere: a `card-updated` broadcast, a poll, or a board event. The page sends `?announced=` with the last `announcedState` it got. When the order's status or column changed since then, the answer's `announcement` holds just that ("Order 1042 is now Complete in Shipped."), for a polite live region, not the whole drawer. See [Real-Time Updates](../realtime.md).
