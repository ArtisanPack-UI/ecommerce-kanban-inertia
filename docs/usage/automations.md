---
title: Automations
menu_order: 60
meta_description: The automations panel for a board or column, switching automations on and off, deleting them, and the toast after a move.
---

# Automations

Automations are engine rules that run when a card moves between columns, like emailing the customer when an order reaches Shipped or creating a shipment when it reaches Packed. The engine runs them as part of the move; the board shows what is set up and tells the mover what ran. The engine's kanban documentation lists the core triggers.

## The automations panel

The panel is a drawer on the right. Anyone who can view the board can open it:

- **Automations** in the board header lists every automation on the board ("Automations on Fulfillment"). The page reads the board's `urls.automations` (`boards.automations.index`).
- The lightning count in a column header ("2 automations run when a card moves into Packing"), or **Automations** in the column's edit toolbar, lists that column's automations ("Automations for Packing"), from the column's `urls.automations` (the same route with `?column=`). They come in two groups: **Into this column** (automations whose target is the column) and **Out of this column** (automations that start from it).

Each row shows the trigger ("Unavailable trigger (key)" when its satellite is gone), from → to ("Any column" when the automation doesn't care where the card came from), a one-line summary of its conditions ("Runs for every order." when it has none), and whether it is on. An empty group says so ("This board has no automations.", "Nothing runs when a card moves into this column.").

The answer is an `AutomationsPanelResponse` in `-core`: the `title`, the `groups` with their rows, `canUpdate`, and `addUrl`. A column id that isn't on the board is a 404.

## Changing automations

With `kanbanBoard.update` (`canUpdate`), each row has its own endpoints in `urls`:

| Action | Request | Does |
| --- | --- | --- |
| Active | PUT `urls.update` (`boards.automations.update`) with `{ active }` | A switch that turns the automation on or off. Its screen-reader name is "Active: " plus the trigger and columns, and the row also says **On** or **Off** in text. The request sets the state rather than flipping it, so a repeated or late request changes nothing (`unchanged`). Otherwise a toast says "Automation switched on." or "Automation switched off." |
| Delete | GET `urls.deletion`, then DELETE `urls.destroy` with its `token` | Opening the confirmation reads the row again with a one-time `token`. The confirmation ("Delete automation", "It stops running right away. This cannot be undone.") takes focus. Confirming deletes it, once per token ("Automation deleted."). Cancel or Escape closes the confirmation (not the panel) and puts focus back on the row's **Delete** button. |
| Add automation | `addUrl` | Opens the admin's automation form for the board (admin installed only) |
| Edit | The row's `editUrl` | Opens the admin's form for that automation (admin installed only) |

Without `kanbanBoard.update`, every row's `urls` and `editUrl` are null and `addUrl` is null, so the panel is read-only. Without the ecommerce admin, `addUrl` and `editUrl` are null too: the panel is list, switch on or off, and delete. Create and edit automations through the engine's REST API.

A trigger's settings are never sent to the page: they are encrypted and can hold webhook signing secrets.

Switching an automation on or off, and deleting one, dispatch the engine's `KanbanBoardConfigChanged` event, so other open boards reload and pick up the new column badges. See [Real-Time Updates](../realtime.md).

## Feedback after a move

The person who moved a card gets one toast for that move, however many automations ran:

- When every automation succeeded, a success toast ("2 automations ran for order 1003") names those that ran.
- When any failed, an error toast ("1 automation failed for order 1003") names each failed trigger ("Failed: Email the customer.") and says how many others ran. It stays up for ten seconds. Toasts are plain text, so it has no link: open the card to see the failure in "Recent activity".

Only the mover sees the toast. Other viewers see the move itself.

By default the move reads the results from the order timeline entries it wrote (`kanban.automation_fired` and `kanban.automation_failed`) and returns the toast: as the JSON move's `toast`, or as a queued toast after an Inertia visit. While the page is live over Echo, it sends `live_feedback: true` with its moves and builds the toast from the engine's `automation-fired` and `automation-failed` broadcasts instead. See [Automation Feedback](../realtime/automation-feedback.md).
