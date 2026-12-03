---
title: Card Widget Picker
menu_order: 70
meta_description: Choosing the widgets a column's cards show, and the board default, with the card widget picker.
---

# Card Widget Picker

Widgets are the small details on a card: total, item count, shipping method, tags, days in column, payment and fulfillment status, and any that satellites register. Staff with `kanbanBoard.update` choose them with the card widget picker. To add a widget of your own, see [Card Widgets](../extending/card-widgets.md).

## Which widgets a card shows

A card shows, in this order of preference:

1. the column's own list, when it has one;
2. otherwise the board's default list;
3. otherwise the engine's `artisanpack.ecommerce.kanban.default_card_widgets` (`total`, `item-count`, `customer`).

The card already names the customer, so the board leaves the engine's `customer` widget off a card when it would only repeat that name.

## Opening the picker

The picker opens from a column's **Card widgets** button in [edit mode](editing-the-board.md) (that column's list) or **Default card widgets** in the header (the board default). The page reads the column's `urls.widgets` or the board's `urls.widgets` (`boards.widgets.show`, with `?column=` for a column). Both are null for a user without `kanbanBoard.update`, and the route refuses them with a 403. A column id that isn't on the board is a 404.

## What it shows

- the title ("Card widgets: Packing", or "Default card widgets");
- which list applies, in words (`source`), for example "This column has no widgets of its own, so it uses the board default.";
- the list, in the order cards show the widgets, with each widget's label (the store's own label for it, when one is set) and the package that provides it;
- **Add a widget**, to add a registered widget that isn't in the list yet (`addOptions`) to the end;
- for each widget, move up, move down and remove buttons. The list also reorders by dragging, announced with the picker's `dragMessages` ("Widget moved to position 2 of 4 in the widget list.");
- a settings form for widgets that declare settings, with text, long text, number, yes/no and choice fields (`fields`, where `supported` is true). Settings of other kinds, or that take several values, can be set in the admin and are kept exactly as stored;
- a widget that is no longer installed is marked (`missing`), and cards skip it;
- a preview of a card from the board with the list as it stands, once the settings are valid (`preview`, or `previewInvalid`). A column's preview uses the first card in that column, or on the board when the column is empty; the board default's uses the first card on the board. Cards the viewer can't see are never used.

## Editing the list

The page edits the list (`entries`) itself. After each change it posts `{ column, entries }` to `urls.preview` (`boards.widgets.preview`), and the answer is the picker's data for that list, with the new `source` and `preview`. Previews change nothing and aren't counted by the mutation limiter.

**Save widgets** sends a PUT with the same body to `urls.save` (`boards.widgets.update`). The list is saved through the engine (`KanbanColumnService` for a column, `KanbanCardWidgetService` for the board default), which validates the settings: its messages come back as validation errors on `entries.{index}.config.{name}`. On success a toast says "Card widgets saved." and other open boards pick up the change.

- Remove every widget from a column's list to make the column use the board default again.
- A list holds at most 50 widgets.
- If the column was removed while the picker was open, saving is refused with "That column no longer exists, so its widgets were not saved." (404).

The `-core` types are `WidgetPickerResponse`, `KanbanWidgetEntry`, `KanbanWidgetRow`, `KanbanWidgetField`, `KanbanWidgetCatalogEntry`, `WidgetListPayload` and `WidgetSaveResponse`. See [Routes](../reference/routes.md).
