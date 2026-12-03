---
title: Editing the Board
menu_order: 50
meta_description: Board edit mode, reordering columns, editing a column's label, color, icon and WIP limit, and adding and removing columns.
---

# Editing the Board

Staff with `kanbanBoard.update` can change a board's columns and card widgets on the board itself. **Edit board** in the header turns edit mode on; **Done editing** turns it off. Changes save as you make them.

Edit mode is the page's own state. The board page offers it when its `edit` prop is set, which the server does only for users who hold `kanbanBoard.update`. The prop carries each column's current form values and endpoints, the sub-statuses "Add column" can use, the column drag announcements and the admin's "Advanced settings" link. See [Shared Props](../frontend/shared-props.md) and the `BoardEdit` type in [TypeScript](../reference/typescript.md).

Every change goes through the engine's `KanbanColumnService`, so the rules match the ecommerce admin and the REST API, the engine's validation messages show on the fields, and other open boards pick up the change as a board config change. Board-native editing works without the ecommerce admin installed. See [Usage](../usage.md#board-settings-the-board-and-the-admin) for what stays in the admin.

In edit mode cards don't drag, and each column header gets a toolbar:

| Button | Does |
| --- | --- |
| Move left / Move right | Moves the column one place. Focus stays on the button, so you can press it again. The first column's "left" and the last column's "right" are disabled. |
| Edit column | Opens the column editor |
| Card widgets | Opens the [widget picker](card-widgets.md) for this column |
| Automations | Opens the [automations panel](automations.md) for this column |
| Remove column | Asks before removing the column |

The header adds **Default card widgets** (the widget picker for the board default) and, when the ecommerce admin is installed, **Advanced settings**, which opens the admin's edit screen for the board: details, routing rules, columns and automations (`edit.advancedUrl`, null without the admin).

## Reordering columns

Drag a column by its header, or use **Move left** and **Move right**. Either way the page sends a PUT to `edit.urls.reorder` (`boards.columns.reorder`) with every column id, once, in the new order:

```json
{ "columns": [ 4, 2, 3, 5 ] }
```

When the list no longer matches the board's columns (someone added or removed one meanwhile), the server answers 409 ("The columns changed while you were editing. The board has been refreshed.") and the page reloads the board.

The column drag announcements come in `edit.dragMessages`, so a keyboard user hears "Column moved to position 2 of 5 in the board."

## Editing a column

The column editor ("Edit column: Packing") is filled from the column's `form` and saved with a PUT to its `urls.update` (`boards.columns.update`):

| Field | Leave empty to |
| --- | --- |
| `label_override` (Label) | Use the sub-status name |
| `color_override` (Color) | Use the sub-status color. Otherwise `#RRGGBB`. |
| `icon_override` (Icon) | Use the sub-status icon. Otherwise a Heroicon name: `truck` is drawn as `o-truck` (outline), a name with a style prefix (`o-`, `s-`, `m-`, `c-`) or a set (`fa.truck`) is kept. A name the React or Vue icon component doesn't know draws no icon. |
| `wip_limit` (WIP limit) | Have no limit. Otherwise the most cards the column may hold, at least 1. |

Blank values are saved as null. The engine checks the values, and its messages come back as validation errors on these fields. On success a toast says "Column \"Packing\" saved."

The color is only drawn as the column's top border. Column text never sits on it, so any color stays readable.

## Adding a column

**Add column**, at the end of the column strip, opens "Add a column". Choose a sub-status that isn't on the board yet, from `edit.substatusOptions` (grouped by system status). Adding posts `substatus_id` to `edit.urls.store` (`boards.columns.store`); the new column goes at the end of the board ("Column \"Packing\" added."). When every sub-status already has a column, the dialog says so ("Every sub-status already has a column on this board.").

## Removing a column

**Remove column** first reads the column's `urls.deletion` (`boards.columns.deletion`). That answers with the column's label, how many cards it holds, the other columns its cards can move to (each with `exit` and the `status` an exit column would give them) and a one-time `token`. The dialog asks "Remove column Packing?":

- An empty column is removed after you confirm. Automations that move cards into it are removed with it.
- A column with cards asks where to move them ("Move the cards to"). The cards move to that column first, then the column is removed. Moving the cards also needs `kanbanCard.move`. Without a target, the server answers with a validation error on `move_to` ("This column still has 3 cards. Choose a column to move them to.").
- Moving them into an exit column (cancelled, refunded or failed) changes each of those orders' status on every board it is on, just as dropping a card there does. The dialog says so ("Moving 3 orders to Cancelled changes each order's status to Cancelled on every board it is on.") and needs **I understand** checked, sent as `confirm_exit`. Without it the server answers with a validation error on `confirm_exit` and the token stays usable. Choosing another column asks again.
- When the engine won't move a card to the chosen column (for example, a pending order can't go straight to Refunded), nothing changes and the reason comes back as a validation error on `move_to`. Choose another column and confirm again.

Confirming sends a DELETE to the column's `urls.destroy` (`boards.columns.destroy`) with `token`, `move_to` and `confirm_exit`. The removal runs once per token, so a double click can't remove two columns ("That action was already submitted. Nothing was changed the second time."). On success a toast says "Column \"Packing\" removed." Cancel, Escape or a click outside the dialog closes it and puts focus back on the column's **Remove column** button.

## Answers

Each column route answers an Inertia visit by going back to the board with a toast, and a JSON request with `{ status, message }` (`added`, `saved`, `moved`, `removed`, `rejected`, `expired` or `unchanged`, plus `columnId` where it applies). An engine refusal that isn't about one field comes back as an error toast, or a 422 `rejected` answer. The `-core` types are `ColumnForm`, `ReorderColumnsPayload`, `ColumnDeletionResponse`, `DeleteColumnPayload` and `ColumnWriteResponse`. See [Routes](../reference/routes.md).

## Card widgets

Which widgets a column's cards show is chosen in the widget picker, opened from a column's **Card widgets** button or **Default card widgets** in the header. See [Card Widget Picker](card-widgets.md).
