# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html). The Composer package and `@artisanpack-ui/ecommerce-kanban-core` share one version and one changelog.

## [Unreleased]

### Added

- The package scaffold: service provider, config (`artisanpack.ecommerce-kanban-inertia`, with ecommerce-kanban-livewire's keys), the board route group and middleware, the Inertia root view, the install command, the satellite descriptor, the admin menu entry and the demo-store fixture seeder.
- `@artisanpack-ui/ecommerce-kanban-core`: page names and resolver, translations, money helpers, client hook names, the widget-view and layout registry contracts, prop types and the board stylesheet.
- The standalone layout and the board picker (`boards.index`): the `layout` shared prop (standalone, the ecommerce admin's shell, or a host's own), the filterable root-view Vite entries, the picker's boards, card counts and "Last opened" marker, the redirect to the last opened (or only) board, the `boards.show` route, and the `boardUrl`, `pickerUrl` and `layout.viteEntries` hooks.
- The board (`boards.show`): the header with the board switcher and toolbar, the filter bar read from the URL (with the customer and product searches), columns with WIP limits, counts and their first page of cards, card widgets presented for the client `widgetViews` registry, Show more, moving cards ("Move to…" and drag-and-drop, with the exit-column confirmation), "Add order" and "Remove from board" with a one-time token, and the `widgetView`, `cardActions`, `filters`, `boardToolbar`, `cardClasses`, `boardRendered` and `cardMoveFailed` hooks.
- Board edit mode and the column dialogs: the `edit` prop for users who may edit the board, adding a column for an unused sub-status, saving a column's label, color, icon and WIP limit (with the engine's validation messages), reordering columns, and removing a column with a one-time token, moving its cards and confirming a move into an exit column.
- The card slide-out: the order view (status and column, customer and contact, shipping address, lines, totals, payment and fulfillment, the order's other boards and its recent activity, naming only boards the viewer may see), opened from the card's "Open" action or `?card=` on the board URL, with "Add to another board", the hand-off to "Move to…" and "Remove from board", the "Open in admin" link, and announcements of a change of status or column.
- The automations panel, for the board or one column: each automation's trigger, columns, conditions summary and state, switching it on or off, deleting it with a one-time token, and links to the admin's automation forms when the admin is installed. Changes are broadcast as a board config change.
- The card widget picker, for a column or the board default: the registered widgets with their store labels and settings fields, previews of the unsaved list on a card from the board, saving through the engine with its validation messages, and keeping settings it has no control for.
- Automation feedback after a move: one toast naming the automations that ran or failed, from the order timeline, or from the engine's broadcasts while the page is live.
- Real-time sync: the `realtime` prop (Echo on the engine's private board channel, or polling every `realtime.poll_interval` seconds), the board's polling fingerprints, the targeted card refresh, the connection indicator's labels, and `routeBoardEvent()`, `diffSignatures()` and `connectionState()` in `-core`.
- `Support\Toasts` toasts can carry a `duration`.
