---
title: Accessibility
menu_order: 70
meta_description: The board's WCAG 2.2 AA target, what the server and -core provide for it, what custom layouts and widgets must keep, and how to report a problem.
---

# Accessibility

The board targets **WCAG 2.2 AA**, the same target and the same design as ecommerce-kanban-livewire 2.0. Everything staff do on it (choosing a board, moving cards, filtering, opening a card, editing columns and widgets, and managing automations) is meant to work by keyboard and with a screen reader. The work is split between the packages: this Composer package and `-core` supply the text, labels, state and helpers, and the React and Vue packages render the markup. This page says what each part provides, what a layout or widget of your own must keep, what is known not to be covered, and how to report a problem.

## What the board provides

The pages port the Livewire board's behavior.

### Structure and names

- **Skip link.** The standalone layout's first tab stop is "Skip to content", which moves focus to `<main id="ecommerce-kanban-content">`.
- **Columns are labeled regions.** Each column is named by its heading, and its card list is a group named "Orders in {column}".
- **Cards are focusable groups** named by a summary such as "Order 1042, Jane Doe, 3 items, $124.00". Each card's actions button is named "Actions for order 1042".
- **The filter bar is a search landmark** named "Filter orders".
- **Icon-only buttons say what they act on**, such as "Move Packing left" or "Card widgets for Packing".

### Never color alone

- **WIP state.** At the limit, the count adds a warning icon, and screen readers hear "1 of 1 cards, WIP limit reached".
- **Widget tones.** A success, warning, danger or info tone adds an icon and screen-reader text: "Good", "Needs attention", "Problem" or "Note".
- **Move state.** A card in flight says "Moving…", and a refused move says "Move undone", in visible text.
- **Connection.** The connection indicator says "Live", "Updates every N seconds", "Offline" or "Not updating automatically" in text, in a `role="status"` region. See [Real-Time Updates](realtime.md#the-connection-indicator).
- **Automation switches.** Each automation's switch is labeled, and its row says "On" or "Off" in text.
- **Column color is decoration.** The store-chosen column color is drawn only as an accent, never behind text, so no color a store picks can fail contrast.

### Moving cards

- **Keyboard drag.** Focus a card, press Space or Enter to pick it up, the arrow keys to move it within a column or between columns, Home and End to jump to the top or bottom, Space or Enter to drop, and Escape to cancel. The instructions and every step are announced in the user's language, naming the order, the column and the position: "Order 1002 moved to Packing, position 1 of 2." Left and Right follow the reading direction in right-to-left locales.
- **A single-pointer alternative (SC 2.5.7).** Every card's menu has **Move to…**, a dialog with a column and a position, which makes the same move as a drop.
- **Exit columns confirm first.** A move into a cancelled, refunded or failed column asks before it changes the order's status.
- **Remote changes are announced.** When someone else moves the card you are dragging, the drag is canceled and an assertive live region says "This card was moved by someone else, so your move was canceled."
- **A failed move goes back.** When a move is refused (a WIP limit, the rate limit, a server error), the card returns to where it was and says "Move undone".

Edit mode's columns and the widget picker's list move by keyboard the same way, with their own instructions.

### Focus

- **The card slide-out traps focus** while open, closes with Escape, and returns focus to the card it opened from. "Move to…" and "Remove from board" in the slide-out hand off to the board's own dialog for that card.
- **Dialogs give focus back** to what opened them, however they close: "Move to…", the exit-column confirmation and "Remove from board" return to the card, "Add order" to its header button, and the column dialogs to the column's button.
- **"Show more" moves focus** to the first card it loaded, so focus isn't lost when the button goes away.
- **Column move buttons keep focus** in edit mode, so you can press "Move left" or "Move right" again.
- **Nothing hides under the sticky header (SC 2.4.11).** The standalone layout sets `scroll-padding-block-start` to clear its sticky Navbar.

### Motion, messages and language

- **Reduced motion.** Under `prefers-reduced-motion: reduce`, the board's animations and transitions are turned off.
- **Short status messages.** The card slide-out announces only a change to the open order's status or column ("Order 1042 is now Complete in Shipped."), not its whole contents. After a filter change, one status message says how many orders match ("12 orders match the filters."). The "Add order" search announces how many orders it found.
- **Toasts** for refused moves, automation failures and rate limits are announced as alerts.
- **Language and direction.** `<html lang>` follows the application locale, and `dir` is `rtl` for right-to-left languages. See [Localization](localization.md#right-to-left-languages).

## What the server sends for it

Much of the above depends on data the Composer package puts in the props, so a page, layout or widget of your own can use the same pieces:

| Piece | Where |
|---|---|
| A card's spoken summary | `label` on every `KanbanCard` |
| A column's status and WIP state | `status`, `count` (every card, which the WIP limit is checked against) and `wipLimit` on every `KanbanColumn`; the "WIP limit reached" text is in the catalog |
| How many orders match the filters, for one status message | `matchingCards` on the board page, `matching` on each column |
| Screen-reader text for a widget's tone | `toneText` and `toneIcon` on every `KanbanWidget` |
| The keyboard instructions and drag announcements | `dragMessages` on the board page, edit mode (`edit.dragMessages`) and the widget picker |
| The slide-out's change announcement | `announcement` and `announcedState` on the card detail response |
| The connection labels and the remote-move announcement | `realtime.messages` |
| The page's language and direction | `<html lang>` and `<html dir>` from the root view, and `ecommerceKanban.locale` and `direction` |
| Every visible string and announcement, translated | The embedded catalog, read with `__()` and `trans_choice()` |

The props are described in [Shared Props](frontend/shared-props.md) and the [TypeScript reference](reference/typescript.md).

## What a custom layout or widget must keep

- **A layout of your own** (see [Custom Layouts](extending/layouts.md)) owns the skip link, the page header and scroll padding. Provide a skip link to the board's content, and if your header is sticky or fixed, give the page enough `scroll-padding-block-start` that a focused card never sits under it.
- **A root view of your own** must set `lang` and `dir` on `<html>` and embed the translations element. Without them, screen readers announce the wrong language and right-to-left boards don't mirror. See [Root View](frontend/root-view.md).
- **A card widget component** (see [Card Widgets](extending/card-widgets.md)) renders inside a focusable card. Keep it to text and icons, show its tone in text (`toneText`) as well as color, and don't put interactive controls in it other than a link from its `href`: the card's own actions are the way to act on it.
- **Card actions and toolbar buttons** you add need a `label` that says what they do; an icon alone isn't enough.
- **Theme tokens.** The board draws every color from the design system's tokens (`--apui-*`), in its light and dark themes. If you change the tokens or add a theme, keep text at 4.5:1 against the surfaces it sits on, including muted text and the tone badges' text.

## Known limitations

- **Tests in this repository are server-side.** The Composer package's test suite checks the props, translations, labels and direction the pages receive, not the rendered markup. Rendering, focus handling and automated axe checks belong to the React and Vue packages.
- **Automated checks see the initial state.** An axe run checks a screen as it renders. Content that appears after an action (an open dialog, the slide-out, a confirmation) needs its own checks.
- **Not a screen-reader test.** Automated checks catch missing names, roles and contrast. They don't prove the reading order, the wording of announcements, or that a flow makes sense by ear. Those are checked by hand.

## Reporting an issue

Open an issue on the [GitHub repository](https://github.com/ArtisanPack-UI/ecommerce-kanban-inertia/issues) with:

- the screen and what you were doing;
- whether you use the React or the Vue board, and the package versions;
- the assistive technology, browser and operating system;
- what you expected and what happened.
