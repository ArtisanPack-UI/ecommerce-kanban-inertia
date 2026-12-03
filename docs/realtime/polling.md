---
title: Polling Fallback
menu_order: 20
meta_description: How a board polls for changes without Echo, how it compares fingerprints, when it pauses, and how to tune or turn polling off.
---

# Polling Fallback

Without engine broadcasts or Echo, a board polls. No setup is needed: it is on by default, so every open board catches up with the latest state within `realtime.poll_interval` seconds.

## How a poll works

The board page is rendered with `signatures`, the board's fingerprints (typed as `KanbanSignatures`):

| Key | What it fingerprints |
|---|---|
| `shape` | The board's setup: the board's stored settings, each column with its sub-status, in order, and the automation badges |
| `columns` | Each column's cards, by column id: their order, position, when they moved and when their order was last updated. An empty string for a column with no cards. |

Each poll is a `GET` to the board's `urls.poll` (`boards/{board}/poll`), which answers with the current fingerprints in one query. The page compares them with the ones it has, using `diffSignatures()` from `-core`:

```ts
import { diffSignatures } from '@artisanpack-ui/ecommerce-kanban-core';

const diff = diffSignatures(signatures, next);
```

- **`reload: true`** when `shape` changed (a column added, removed, reordered or edited, or an automation badge changed): the board reloads.
- **Otherwise `columns`** lists the columns whose cards changed (a card joined, left, moved within the column, or its order was updated). The board re-reads just those, from each column's `urls.cards`. An empty list means nothing changed, so an idle board costs one small request per interval.

Cards the engine's `ap.ecommerce.kanban.cardQuery` filter hides add only their count to a column's fingerprint, so a change to a hidden card refreshes the column's total and WIP state without revealing the card.

Polls only read, so they don't count against the board's [rate limit](../advanced.md#rate-limits), however short the interval.

## When it pauses

A board skips a poll while:

- a card is being dragged;
- a move is still in flight;
- the browser tab is hidden;
- the browser is offline.

It polls at once when the tab is shown again.

## Tuning

```php
// config/artisanpack/ecommerce-kanban-inertia.php
'realtime' => [
	'enabled'       => true,
	'poll_interval' => 15,
],
```

A shorter interval shows other people's changes sooner, at the cost of one request per open board per interval. With `poll_interval` at `0` and no Echo, the header says "Not updating automatically" and the board changes only on reload. `realtime.enabled` at `false` turns off both polling and Echo.

Polling is also the fallback for live boards: when the Echo connection drops, the board polls until it reconnects. See [Broadcasting with Echo](broadcasting.md).
