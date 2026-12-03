---
title: Performance
menu_order: 20
meta_description: What a board page loads, what each change reloads, the limits on cards and refreshes, and the cost of polling.
---

# Performance

The board is built to stay fast with thousands of cards. Card queries are fixed per column, so a column costs the same however many cards it holds, and a change reloads only what it touched.

## Loading a board

- **One page load.** The board page arrives with every column and its first `cards.per_column` cards (25 by default), the counts, the filter bar's values and options, and the board's fingerprints, in one Inertia response.
- **A fixed number of queries per column.** A column of 25 cards takes the same number of queries as a column of 5. The package's tests hold it to that.
- **Counts in one query.** Each column's card count and visible count come from one grouped query for the whole board.
- **Paging.** "Show more" reads the column again from `urls.cards`, with `limit` set to the cards shown plus `perColumn`, up to `maxPerColumn` (500, `BoardPresenter::MAX_CARDS_PER_COLUMN`).
- **Searches on demand.** The customer and product filter options are searched as the user types (`urls.customers`, `urls.products`), not sent with the page.
- **Panels on demand.** The card slide-out, the "Move to…" options, the automations panel and the widget picker are JSON routes, read when they open.

## Reloading only what changed

| Change | What reloads |
|---|---|
| A drop or keyboard move (JSON) | The two columns it touched (the answer's `columnIds`) |
| A move sent as an Inertia visit | The page's props, with the filters kept |
| A live card move, reorder, addition or removal | The columns the event names |
| A live `card-updated` event | Just those cards, batched, up to 25 at a time (`BoardSyncController::MAX_CARD_REFRESH`); more, or any filter set, reload the board |
| A poll | Only the columns whose cards changed; nothing when nothing changed |
| A column, widget or automation change, or `config-changed` | The board |
| A filter change | The board, with an Inertia visit to the same page (`preserveState`) |

Column reads and card refreshes wait while a card is being dragged.

## Polling cost

A poll answers with the board's fingerprints from one query of a few narrow columns per card, and the page re-reads nothing when nothing changed. Polls aren't counted by the rate limiter. Lengthen `realtime.poll_interval` on stores with many open boards, or turn on broadcasting so boards don't poll at all. See [Real-Time Updates](../realtime.md).

## Long-running workers

Each PHP process builds a locale's translation catalog once and keeps it. Under Octane or a queue worker, call `Translations::flush()` after you change translation files, or restart the workers.

## Writing extensions

- Keep `ap.ecommerceKanbanInertia.boardRendered` cheap: it runs on every board page load.
- Card action and toolbar abilities are checked once per request, not per card. Do the same in your own filters: don't query per card in `cardActions` or `cardClasses` when you can work from the order you are given.
- An `ap.ecommerce.kanban.cardQuery` filter runs on every card read, including counts, polls and card refreshes. Keep it to indexed columns.
- A card widget's payload is built by the engine for every card shown. Keep its data loading in the engine's widget registry eager-loadable.
