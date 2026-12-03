---
title: Broadcasting with Echo
menu_order: 10
meta_description: Turn on the engine's board broadcasts, set up a broadcaster and Laravel Echo, and see what the board does with each event.
---

# Broadcasting with Echo

Live boards need four things: the engine broadcasting board events, a Laravel broadcaster, a queue worker, and Laravel Echo in the browser. This package registers no channel and no event of its own. It reads the engine's.

## 1. Turn on engine broadcasting

In your `.env`:

```env
ECOMMERCE_KANBAN_BROADCAST=true
```

This sets the engine's `artisanpack.ecommerce.kanban.broadcast`. The engine reads it when it boots, so clear the config cache afterwards (`php artisan config:clear`). With it on, the engine:

- broadcasts every board change as a `kanbanBoardEvent` on the private channel `private-ecommerce.kanban.board.{board}`;
- authorizes that channel for users who hold `kanbanBoard.view` on the board. You don't register the channel yourself.

Broadcasts are queued. Set `ECOMMERCE_KANBAN_BROADCAST_CONNECTION` and `ECOMMERCE_KANBAN_BROADCAST_QUEUE` to queue them somewhere other than the defaults.

## 2. Install a broadcaster

Laravel's installer sets up broadcasting and the channel authorization route in one step:

```bash
php artisan install:broadcasting
```

It offers to install [Reverb](https://laravel.com/docs/reverb). For Pusher Channels, set `BROADCAST_CONNECTION=pusher` and your Pusher credentials instead. Any broadcaster Laravel supports works, except `null` and `log`, which deliver nothing to browsers. See Laravel's [broadcasting documentation](https://laravel.com/docs/broadcasting).

## 3. Set up Echo in the browser

The React and Vue boards use the host's Laravel Echo through `@laravel/echo-react` or `@laravel/echo-vue`, optional peer dependencies of `@artisanpack-ui/ecommerce-kanban-react` and `@artisanpack-ui/ecommerce-kanban-vue`. Install the one for your stack and configure it in the board's Vite entry, before `createInertiaApp()`:

```bash
npm install @laravel/echo-react pusher-js
```

```tsx
// resources/js/ecommerce-kanban.tsx
import { configureEcho } from '@laravel/echo-react';

configureEcho({
  broadcaster: 'reverb',
});
```

For Vue, install `@laravel/echo-vue` and import `configureEcho` from it. `configureEcho()` reads the `VITE_REVERB_*` (or `VITE_PUSHER_*`) variables `install:broadcasting` wrote to `.env`. Without a configured Echo, the board polls.

If you serve the board from your own Inertia entry, configure Echo there. See [Your Own Inertia Entry](../installation/own-inertia-entry.md).

## 4. Run the services

```bash
php artisan reverb:start
php artisan queue:work
```

The queue worker delivers the queued broadcasts.

## 5. Check it

Run `php artisan ecommerce-kanban-inertia:install` again. With broadcasting on and a broadcaster configured, it reminds you to set up Echo. Open a board in two browsers and move a card in one. The other's header should say "Live", and the card should move there without a reload.

## The event

The engine's `kanbanBoardEvent` carries ids, never rendered markup. Its body is typed as `KanbanBoardEvent` in `-core`:

| Key | What it is |
|---|---|
| `type` | `card-added`, `card-removed`, `card-moved`, `card-reordered`, `card-updated`, `config-changed`, `automation-fired` or `automation-failed` (`BOARD_EVENT_TYPES`) |
| `board_id` | The board |
| `order_id` | The order, when the event is about a card |
| `column_id`, `from_column_id`, `to_column_id` | The columns the event touches |
| `position` | The card's new position, when it has one |
| `actor_user_id` | The user who made the change |
| `automation_id` | On `automation-fired` and `automation-failed` |
| `occurred_at` | When it happened |

The board reads what it shows again through its own routes, so every read is authorized and filtered for the viewer.

## How the board listens

When `realtime.echo` is true, the board subscribes to `Echo.private( realtime.channel )`, listens for `realtime.event`, and leaves the channel when the page goes away. It hands each broadcast to `routeBoardEvent()` from `-core`, with the board on screen, the viewer, the orders whose moves are still in flight and the card being dragged:

```ts
import { routeBoardEvent } from '@artisanpack-ui/ecommerce-kanban-core';

const route = routeBoardEvent(event, {
  boardId: board.id,
  userId: realtime.user,
  inFlight,
  dragging,
});
```

`routeBoardEvent()` answers with a `BoardEventRoute`:

| `action` | When | What the board does |
|---|---|---|
| `ignore` | Another board, an unknown type, or the echo of the viewer's own in-flight move | Nothing |
| `columns` | `card-added`, `card-removed`, `card-moved`, `card-reordered` naming columns (`COLUMN_EVENT_TYPES`) | Re-reads the named columns from each column's `urls.cards`, with the current filters. Requests are batched briefly and held while a card is dragged. |
| `card` | `card-updated` | Re-reads the card from `urls.refreshCards` (`?orders[]=`, plus the current filters), batched so each card is read once. When the answer has `refresh: true`, the board reloads. |
| `feedback` | `automation-fired`, `automation-failed` | Collects the automation for a card this browser moved. See [Automation Feedback](automation-feedback.md). |
| `reload` | `config-changed`, or a column event that names no column | Reloads the board with an Inertia visit to the same page |

`cancelDrag` is true when the event moves, reorders or removes the card being dragged (`DRAG_CANCELLING_EVENT_TYPES`). The board then cancels the drag and announces `realtime.messages.remoteMove` in an assertive live region.

### The card refresh

`GET boards/{board}/cards?orders[]=…` (`urls.refreshCards`) answers with a `CardRefreshResponse`: `refresh: false` and `cards`, the cards as the board shows them (`KanbanCard`), keyed by order id. It answers `refresh: true` instead when a filter is set, since the change may show or hide the card, or when more than 25 cards are asked for (`BoardSyncController::MAX_CARD_REFRESH`). Cards that aren't on the board, or that the engine's card query hides, are left out. It's a read, so it doesn't count against the rate limit.

## When the connection drops

The board watches the Echo connection. When it drops, or the channel refuses the subscription, `connectionState()` reports `polling` and the board polls until the connection is back. See [Polling Fallback](polling.md).

## Troubleshooting

If the header says "Updates every N seconds" instead of "Live":

- Check `ECOMMERCE_KANBAN_BROADCAST=true`, and that the config cache is fresh (`php artisan config:clear`).
- Check `realtime.enabled` is `true` in `config/artisanpack/ecommerce-kanban-inertia.php`.
- Check that the board's entry configures Echo with `configureEcho()`.
- Check the user holds `kanbanBoard.view` on the board: the channel authorization uses it.
- Check the broadcaster is running and the queue worker is processing broadcast jobs.
- Check that your broadcasting setup registered the channel authorization route (`php artisan install:broadcasting` does).
