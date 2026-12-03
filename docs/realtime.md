---
title: Real-Time Updates
menu_order: 55
meta_description: How an open board keeps up with changes made elsewhere, live over Laravel Echo or by polling, and the connection indicator.
---

# Real-Time Updates

An open board keeps up with changes made elsewhere: another person's move, an order added to the board, a column edited, an order paid or shipped. It does this one of two ways:

- **Live**, over Laravel Echo on the engine's private board channel, when the engine broadcasts and the host has set up Echo.
- **Polling**, every `realtime.poll_interval` seconds (30 by default), otherwise.

Both reload only what changed: the columns a move touched, or the cards an order update touched. The rest of the board stays as it is, so a person in the middle of something keeps their place. The server side lives in this package, and the React and Vue boards act on it with three helpers from `-core`.

## In this section

- [Broadcasting with Echo](realtime/broadcasting.md): turning on the engine's broadcasts, a broadcaster, Echo in the browser, and what the board does with each event.
- [Polling Fallback](realtime/polling.md): how polling works, when it pauses, and how to tune or turn it off.
- [Automation Feedback](realtime/automation-feedback.md): the toast that tells the person who moved a card which automations ran or failed.

## The `realtime` prop

Every board page (`EcommerceKanban/Boards/Show`) receives a `realtime` prop, built by `Support\Realtime::props()` and typed as `KanbanRealtime`:

| Key | Type | What it is |
|---|---|---|
| `echo` | `boolean` | Listen with Echo: `realtime.enabled` is on and the engine broadcasts (`artisanpack.ecommerce.kanban.broadcast`) |
| `channel` | `string` | The private channel's name, for `Echo.private()`, such as `ecommerce.kanban.board.3` |
| `event` | `string` | The event to listen for: `.kanbanBoardEvent` |
| `poll` | `number` | Seconds between polls; `0` when polling is off or `realtime.enabled` is off |
| `user` | `number \| null` | The viewer's id, to ignore the echo of their own move |
| `feedbackWindow` | `number` | How long (ms) after a move this browser turns the card's automation broadcasts into a toast: 15000 |
| `messages` | `object` | The translated connection labels (`live`, `polling`, `offline`, `off`) and `remoteMove`, the announcement when someone else moves the card being dragged |

The page also receives `signatures`, the board's fingerprints for polling, and the endpoints it needs in `urls`: `poll`, `refreshCards` and `automationFeedback`. See [Polling Fallback](realtime/polling.md).

## Which mode a board uses

| `realtime.enabled` | Engine `kanban.broadcast` | Echo on the page | Mode |
|---|---|---|---|
| `true` | `true` | Set up and connected | Live |
| `true` | `true` | Missing, not connected, or the channel refused | Polling |
| `true` | `false` | Any | Polling |
| `false` | Any | Any | Off: the board changes only on reload |

A `realtime.poll_interval` of `0` turns polling off, so the board is either live or off.

```php
// config/artisanpack/ecommerce-kanban-inertia.php
'realtime' => [
	'enabled'       => true,
	'poll_interval' => 30,
],
```

## The connection indicator

The board header says which mode applies, in text, from `connectionState()` in `-core` and the labels in `realtime.messages`:

| State | Label | Meaning |
|---|---|---|
| `live` | Live | Subscribed to the board channel over a connected Echo socket |
| `polling` | Updates every N seconds (the poll interval) | Polling |
| `offline` | Offline | The browser has no network |
| `off` | Not updating automatically | Neither Echo nor polling: changes show on reload |

```ts
import { connectionState } from '@artisanpack-ui/ecommerce-kanban-core';

const state = connectionState({
  online: navigator.onLine,
  subscribed: true,
  socketState: 'connected',
  pollInterval: realtime.poll,
});
```

The board drops to polling by itself when the Echo connection goes down, and goes back to live when it reconnects. The indicator is a `role="status"` region, so each change is announced, and it is never shown by color alone.

## What every mode does

- **Your own moves don't bounce.** The board ignores the broadcast of a move this browser is still sending.
- **A drag in progress is protected.** When someone else moves or removes the card you are dragging, your drag is canceled and the board announces `realtime.messages.remoteMove`: "This card was moved by someone else, so your move was canceled."
- **The card slide-out stays current.** An open slide-out reads its card again when the order changes, and announces only a change of status or column. See [Card Detail](usage/card-detail.md).
- **Automation results reach the mover.** The person who moved a card gets one toast naming the automations that ran or failed. See [Automation Feedback](realtime/automation-feedback.md).
- **Hidden cards stay hidden.** Every read goes through the board's own authorization and the engine's `ap.ecommerce.kanban.cardQuery` filter, so a broadcast never reveals a card the viewer can't see.

`php artisan ecommerce-kanban-inertia:install` reports whether the engine broadcasts, which broadcaster is configured, and what is missing for live updates. See [Artisan Commands](reference/commands.md).
