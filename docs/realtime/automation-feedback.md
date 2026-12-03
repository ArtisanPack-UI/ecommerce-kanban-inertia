---
title: Automation Feedback
menu_order: 30
meta_description: The toast that tells the person who moved a card which board automations ran or failed, with or without Echo.
---

# Automation Feedback

When a card moves into or out of a column, the engine runs the board's automations for it. The person who moved the card gets one toast naming the automations that ran or failed, however many there were. Nobody else sees it.

| Result | Toast |
|---|---|
| Automations ran | A success toast, "2 automations ran for order 1042", listing their triggers |
| Some failed | An error toast, "1 automation failed for order 1042", with "Failed: …" naming each failed trigger and how many others ran. It stays up for 10 seconds (`AutomationFeedback::FAILURE_DURATION`). |
| None ran | No toast |

The triggers are named with the engine's labels (`Automations::triggerLabel()`). The toast is plain text and has no link, since the card is already on the board. See [Automations](../usage/automations.md) for the automations themselves.

## Without Echo

The engine runs automations in the move's own request and writes an order timeline entry for each (`kanban.automation_fired` or `kanban.automation_failed`). After the move, the board reads the entries the move wrote for this board and builds the toast:

- a JSON move (drag-and-drop) gets it as the response's `toast`, or `null`;
- an Inertia visit (such as "Move to…") gets it as a queued toast on the next page. See [Toasts](../frontend/toasts.md).

## Live over Echo

While the page is live, the engine's `automation-fired` and `automation-failed` broadcasts carry the results, so the board:

1. sends `live_feedback: true` with each move, so the move skips the timeline read;
2. collects the broadcasts `routeBoardEvent()` routes to `feedback` for cards this browser moved in the last `realtime.feedbackWindow` milliseconds (15 seconds);
3. posts each card's batch to `urls.automationFeedback` and shows the `toast` it answers with.

```ts
import type { AutomationFeedbackPayload } from '@artisanpack-ui/ecommerce-kanban-core';

const payload: AutomationFeedbackPayload = {
  order: 1042,
  fired: [12, 15],
  failed: [],
};
```

`POST boards/{board}/automation-feedback` answers `{ "toast": … }`, with `null` when there is nothing to say. It reads at most 50 automation ids of each kind (`AutomationFeedback::MAX_IDS`), ignores ids of automations on other boards, and answers `null` for an order without a card on the board that the viewer can see, so an order hidden by the engine's `ap.ecommerce.kanban.cardQuery` filter can't be named through it. It changes nothing, so it doesn't count against the rate limit.
