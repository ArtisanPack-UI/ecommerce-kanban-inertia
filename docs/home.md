---
title: Overview
menu_order: 0
meta_description: The ArtisanPack UI order kanban board for Inertia apps, with React and Vue front ends.
---

# Overview

The order kanban board for Laravel apps that use Inertia: orders shown as cards in columns by sub-status, moved by drag-and-drop, keyboard or a "Move to…" dialog. It is the Inertia port of [ecommerce-kanban-livewire](https://docs.artisanpackui.dev/ecommerce-kanban-livewire/home): the same screens and designs, routes, configuration keys, permissions and translation strings, with pages written in React or Vue.

Matches `ecommerce-kanban-livewire` 2.0.0 design.

It registers board routes that work right after install. It calls the engine's services in-process and owns no tables of its own: boards, columns, cards, widgets and automations all live in the `artisanpack-ui/ecommerce` engine.

## Features

- Board routes, controllers and props for every screen, rendered as stack-neutral Inertia pages
- React pages in `@artisanpack-ui/ecommerce-kanban-react` and Vue pages in `@artisanpack-ui/ecommerce-kanban-vue`, built on the ArtisanPack UI design system
- Shared prop types, the board stylesheet, translations, money helpers, real-time helpers, client hooks and registries in `@artisanpack-ui/ecommerce-kanban-core`
- A board picker that returns each user to the board they opened last
- Columns with card counts, WIP limits and "Show more" paging, and three ways to move a card: drag it, move it with the keyboard, or use "Move to…". Every move goes through the engine, so WIP limits, the status roll-up, hooks and automations always apply
- A filter bar (search, customer, tags, products, placed dates, stale cards, payment and fulfillment status) that lives in the URL, so a filtered board is a shareable link
- A card slide-out with the order's customer, items, totals, other boards and recent activity
- Board-native editing: add, edit, reorder and remove columns, pick card widgets, and switch automations on and off, with or without the ecommerce admin
- Real-time sync over Laravel Echo on the engine's private board channel, with a polling fallback
- The same extension points as the Livewire board, as `ap.ecommerceKanbanInertia.*` server hooks, plus client hooks and registries for the React and Vue pages
- Translations in nine languages, with right-to-left layouts

## The four packages

| Package | Install with | Holds |
|---|---|---|
| `artisanpack-ui/ecommerce-kanban-inertia` | Composer | Routes, controllers, props, JSON routes, the install command and the root view |
| `@artisanpack-ui/ecommerce-kanban-core` | npm | Prop types, the stylesheet, translations, money and real-time helpers, hook names and registry contracts |
| `@artisanpack-ui/ecommerce-kanban-react` | npm | The React pages |
| `@artisanpack-ui/ecommerce-kanban-vue` | npm | The Vue pages |

All four share one version number. Install the Composer package, `-core` and the pages for your stack.

## Requirements

- PHP 8.3+ and Laravel 12 or 13
- `artisanpack-ui/ecommerce` 1.2 or later
- `inertiajs/inertia-laravel` 2.x or 3.x
- Node 20+ and Vite

The board renders in the browser only. It doesn't support server-side rendering (SSR), and it switches SSR off for its own pages. The full list is in [Requirements](installation/requirements.md).

## Quick install

```bash
composer require artisanpack-ui/ecommerce-kanban-inertia
php artisan ecommerce-kanban-inertia:install --stack=react
```

## Next steps

- [Getting Started](getting-started.md): the board running in a few minutes.
- [Installation](installation.md): the full setup for [React](installation/react.md) or [Vue](installation/vue.md).
- [Usage](usage.md): the board picker, moving cards, filters, the card slide-out, editing the board, automations and card widgets.
- [Front End](frontend.md): page names, the root view, shared props, toasts and layouts.
- [Extending](extending.md): card actions, toolbar buttons, card widgets, filter controls, layouts and client hooks.
- [Real-Time Updates](realtime.md): live boards over Laravel Echo, and the polling fallback.
- [Reference](reference.md): configuration, hooks, routes, commands, the PHP API and the TypeScript exports.
- [FAQ](faq.md) and [Troubleshooting](troubleshooting.md).
