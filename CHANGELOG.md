# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html). The Composer package and `@artisanpack-ui/ecommerce-kanban-core` share one version and one changelog.

## [Unreleased]

### Added

- The package scaffold: service provider, config (`artisanpack.ecommerce-kanban-inertia`, with ecommerce-kanban-livewire's keys), the board route group and middleware, the Inertia root view, the install command, the satellite descriptor, the admin menu entry and the demo-store fixture seeder.
- `@artisanpack-ui/ecommerce-kanban-core`: page names and resolver, translations, money helpers, client hook names, the widget-view and layout registry contracts, prop types and the board stylesheet.
- The standalone layout and the board picker (`boards.index`): the `layout` shared prop (standalone, the ecommerce admin's shell, or a host's own), the filterable root-view Vite entries, the picker's boards, card counts and "Last opened" marker, the redirect to the last opened (or only) board, the `boards.show` route, and the `boardUrl`, `pickerUrl` and `layout.viteEntries` hooks.
