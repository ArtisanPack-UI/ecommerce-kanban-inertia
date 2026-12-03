---
title: Board Picker
menu_order: 10
meta_description: The board picker, where it sends you, the board switcher, and how switched-off boards behave.
---

# Board Picker

The picker is the board's front door, at `/ecommerce-kanban` (route `artisanpack.ecommerce.kanban.boards.index`, page `EcommerceKanban/Boards/Index`). It needs `kanbanBoard.viewAny`; anyone without it gets a 403.

## Where it sends you

Opening the picker takes you straight to a board when there is an obvious one:

1. the board you opened last, if you can still see it;
2. otherwise, the only board, when you can see exactly one.

Otherwise it lists the boards. `?pick=1` always shows the list. The "All boards" link in the board switcher and the brand link in the standalone layout use it (`BoardUrls::picker()`, through the `ap.ecommerceKanbanInertia.pickerUrl` filter).

The last board is remembered per user in the session (`LastBoard`), each time an active board opens.

## The list

The picker lists the active boards you may view (`kanbanBoard.view`), in their configured order. Each shows its name, its description, how many cards are on it ("12 cards") and "Last opened" on the board you opened last. Inactive boards are left out. The card count leaves out cards the engine's `ap.ecommerce.kanban.cardQuery` filter hides from you (see [Filters](filters.md#restricting-which-cards-people-see)).

With no boards, the picker says "No boards yet". When the ecommerce admin is installed, it adds a **Create board** button linking to the admin's board list (`createBoardUrl`, null without the admin).

The page's props are `boards`, `lastBoardId` and `createBoardUrl`, typed as `BoardsIndexProps` in `-core`. See [Pages](../frontend/pages.md).

## Switched-off boards

A board that is switched off (inactive) is left out of the picker and the board switcher. Its URL still opens for people who can edit it (`kanbanBoard.update`), with a notice: "This board is switched off". That lets an admin check a board before switching it on. Anyone else gets a 404, from the board route and from every JSON route under it (Show more, the card slide-out, the automations panel, the widget picker, and so on). A switched-off board is never remembered as your last board.

## Switching boards

On a board, the **Switch board** menu next to the board name lists the active boards you can view, with the current one marked, and an **All boards** link to the picker. The page gets them in its `boards` and `pickerUrl` props.

## Linking to a board

`BoardUrls::show( $board, $query )` builds a board's URL, with any filter parameters in `$query`, through the `ap.ecommerceKanbanInertia.boardUrl` filter. A host that serves the board pages itself can point the links elsewhere with that filter. See [Hooks](../reference/hooks.md).
