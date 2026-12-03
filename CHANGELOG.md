# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html). The Composer package and `@artisanpack-ui/ecommerce-kanban-core` share one version and one changelog.

## [Unreleased]

## [1.0.0] - 2026-12-02

The first stable release of the Inertia port of the ecommerce kanban board: the Composer package and `@artisanpack-ui/ecommerce-kanban-core`. Matches `ecommerce-kanban-livewire` 2.0.0 design. Board pages render in the browser only. They are never server-rendered.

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
- The documentation (#8), written to the org docs standard: installation for React and Vue, usage, the front end, extending, real-time sync, localization, accessibility, and a full reference of configuration, hooks, commands, routes, the PHP API and the `-core` exports. Matches `ecommerce-kanban-livewire` 2.0.0 design.
- Board pages are never server-rendered: the board's Inertia middleware turns `inertia.ssr.enabled` off while a board request runs (restoring it afterwards) and, on Inertia 3, excludes the board's paths from the SSR gateway, so a host that uses SSR for its own pages doesn't send board pages to its SSR server.

### Fixed

- The install command writes `inertia.stack` and `inertia.entry` together, only while both hold the defaults, updates the entry when the stack was already set by hand, and warns about each plain value that doesn't match the stack (not values set with `env()`). Its real-time check honors `realtime.enabled`, and the entry files it prints call `loadTranslations()`.
- The root view's `<title>` carries `data-inertia` as well as `inertia`, so Inertia 3's head manager replaces it.
- `Toasts::push()` queues an unknown color as `info` (`Toasts::COLORS`).
- A `cardActions`, `sharedProps` or `layout.viteEntries` filter that returns something other than an array is ignored, rather than removing the core card actions, the shared props or the root view's entry.
- Class docblocks no longer cite internal planning notes.

[Unreleased]: https://github.com/ArtisanPack-UI/ecommerce-kanban-inertia/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/ArtisanPack-UI/ecommerce-kanban-inertia/releases/tag/v1.0.0
