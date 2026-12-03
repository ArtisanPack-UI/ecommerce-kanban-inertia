---
title: Moving Cards
menu_order: 20
meta_description: Dragging cards, the keyboard, the Move to dialog, exit columns, WIP limits and why a move is refused.
---

# Moving Cards

Moving a card changes the order's sub-status on that board. Dragging, the keyboard and "Move to…" all post to the same route, `boards.cards.move`, which calls the engine's `KanbanBoardService::move()`. So WIP limits, the order status roll-up, the engine's hooks, automations and broadcasting apply to every move.

Moving needs `kanbanCard.move` on the board. Without it, the card's `urls.move` and `urls.moveOptions` are null, cards don't drag and "Move to…" isn't offered. Cards don't drag in [Edit board](editing-the-board.md) mode either, where the column headers drag instead.

## Dragging

Drag a card to another column, or up and down within its column. Cards keep the position you drop them at: the board stores a manual order, so "next up" stays at the top. A drop between two cards sends `position: 'after'` with `after_order` (or `'before'` with `before_order`); a drop at either end sends `top` or `bottom`.

A drop is optimistic. The card stays where you dropped it and shows "Moving…" while the request runs. Drag-and-drop posts JSON, and the answer says what happened:

| `status` | HTTP | Means |
| --- | --- | --- |
| `moved` | 200 | The move went through. `columnIds` names the columns it touched, so the page re-reads only those, and `toast` carries the [automation feedback](automations.md#feedback-after-a-move), or null. |
| `rejected` | 422 | The board or the engine refused it. `code` and `message` say why (see [below](#why-a-move-is-refused)); the card goes back where it came from, is marked "Move undone" for a moment, and a toast shows the message. |
| `confirm` | 409 | The target is an exit column and the move wasn't confirmed. See [Exit columns ask first](#exit-columns-ask-first). |

A request over the [rate limit](../advanced.md) gets a 429 and is put back the same way, with a toast saying how long to wait.

## Keyboard

Every card is focusable and can be moved without a pointer. With a card focused, Space or Enter picks it up; the arrow keys move it within its column or to the previous or next column; Home or End jump to the top or bottom; Space or Enter drops it; and Escape cancels and puts it back.

Each step is announced to screen readers with the card, the column and the position ("Card moved to Packing, position 1 of 2."). The instructions and the announcement templates come from the server, translated, in the page's `dragMessages` prop. See [Accessibility](../accessibility.md).

## "Move to…"

Every card's actions menu has **Move to…**, and so does the [card slide-out](card-detail.md). It opens a dialog titled "Move order N", whose data comes from `boards.cards.move-options` (the card's `urls.moveOptions`), read when it opens and again with `?column=` when the column changes:

- **Column**: every column on the board. The card's own column is marked "(current column)". A column at its WIP limit is marked "(at its WIP limit)" and can't be chosen.
- **Position**: **Top of the column**, **Bottom of the column**, or **After a card** (when the column has other cards), which adds an **After** list of that column's cards. The list holds the column's first 50 cards (`BoardPresenter::MOVE_AFTER_LIMIT`); when the column has more, `cardsTruncated` is true and a hint says so. **Top**, **Bottom** or dragging reach the rest.

**Move** runs the move. When it is refused, the dialog stays open and a toast says why. When it goes through, focus returns to the moved card.

"Move to…" is the single-pointer alternative to dragging (WCAG 2.2 SC 2.5.7), and works the same as a drop. When the card is no longer on the board, the options route answers 404 with "This order is no longer on this board."

## Exit columns ask first

A column whose sub-status belongs to the `cancelled`, `refunded` or `failed` system status is an exit column (its `exit` flag is true). Moving a card into one changes the whole order's status, on every board the order is on, so the board asks first:

> **Move order 1003 to Cancelled?**
> This changes the whole order's status to Cancelled, on every board it is on.

The server refuses a move into an exit column from another column unless the request sends `confirmed: true`:

- A JSON move gets a 409 with `status: 'confirm'`, the title as `message`, and `pending` (`number`, `column`, `status` and `description`) to build the confirmation from.
- An Inertia visit goes back with the title as a validation error on `confirmed`.

**Move** in the confirmation sends the move again with `confirmed: true`; **Cancel** leaves the card where it was. Moves within an exit column don't ask. A move of an order that isn't on the board (or that a `cardQuery` filter hides from you) is refused straight away with "This order is no longer on this board.", without asking first.

## WIP limits

A column with a WIP limit shows its count as `n / limit`. At the limit, the count turns to the warning color, adds a warning icon, and reads "n of limit cards, WIP limit reached" to screen readers. Moves into a full column are refused: the "Move to…" dialog won't offer it, and the engine refuses it in every case (`wip-limit-reached`).

The limit counts every card in the column, whatever the filters show. Set a column's limit in [Edit board](editing-the-board.md) mode or in the admin.

## Why a move is refused

| Code | Message |
| --- | --- |
| `wip-limit-reached` | ":column is at its WIP limit." |
| `invalid-status-transition` | "The order cannot move to :column from its current status." |
| `incompatible-column` | ":column cannot hold this order at its current status." |
| `move-rejected` | "This move was blocked." (an `ap.ecommerce.kanban.cardMoving` filter vetoed it) |
| `not-on-board` | "This order is no longer on this board." (also when an `ap.ecommerce.kanban.cardQuery` filter hides the card from the viewer; see [Filters](filters.md#restricting-which-cards-people-see)) |
| `column-not-on-board` | "That column is not on this board." |
| `no-entry-column` | "This board has no column that can hold this order." |
| anything else | "The card could not be moved." |

The engine's status machine decides which moves are valid. For example, a single-board order can't go from `pending` straight to `complete`. See the engine's kanban documentation ("Moving cards" and "Status roll-up").

An Inertia visit gets the message as an error toast; a JSON move gets it in a 422 with `status: 'rejected'` and the `code`. Every refusal also runs the `ap.ecommerceKanbanInertia.cardMoveFailed` action with the code. See [Hooks](../reference/hooks.md).

## The request

`POST boards/{board}/cards/{order}/move` takes:

| Field | Rules |
| --- | --- |
| `column` | Required. The target column's id. |
| `position` | Required. `top`, `bottom`, `after` or `before`. |
| `after_order` | Required with `position: 'after'`. The order whose card the moved card goes after. |
| `before_order` | Required with `position: 'before'`. The order whose card the moved card goes before. |
| `confirmed` | Optional boolean. Confirms a move into an exit column. |
| `live_feedback` | Optional boolean. The page collects automation feedback from broadcasts, so the move doesn't read it from the order timeline. See [Automation Feedback](../realtime/automation-feedback.md). |

The `-core` types are `MoveCardPayload`, `MovePosition`, `MoveCardResponse` and `MoveOptionsResponse`. See [Routes](../reference/routes.md).

## After a move

- The board's automations for the move run in the engine, and the person who moved the card gets one toast naming those that ran or failed. See [Automations](automations.md#feedback-after-a-move).
- Other people's boards pick the move up live or on their next poll. See [Real-Time Updates](../realtime.md).
