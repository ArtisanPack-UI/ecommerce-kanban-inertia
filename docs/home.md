---
title: Overview
menu_order: 0
meta_description: The ArtisanPack UI order kanban board for Inertia apps, with React and Vue front ends.
---

# Overview

The order kanban board for Laravel apps that use Inertia. It is the Inertia port of [ecommerce-kanban-livewire](https://docs.artisanpackui.dev/ecommerce-kanban-livewire/home): the same screens and designs, routes, configuration keys and permissions, with pages written in React or Vue.

## Features

- Board routes, controllers and props for every screen, rendered as stack-neutral Inertia pages
- React pages in `@artisanpack-ui/ecommerce-kanban-react` and Vue pages in `@artisanpack-ui/ecommerce-kanban-vue`, built on the ArtisanPack UI design system
- Shared prop types, translations, money helpers, client hooks and registries in `@artisanpack-ui/ecommerce-kanban-core`
- The engine's kanban boards, permissions, rate limits and satellite registration, as in the Livewire board
- Translations in nine languages, with right-to-left layouts

## The four packages

| Package | Install with | Holds |
|---|---|---|
| `artisanpack-ui/ecommerce-kanban-inertia` | Composer | Routes, controllers, props, the install command and the root view |
| `@artisanpack-ui/ecommerce-kanban-core` | npm | Prop types, the stylesheet, translations, money helpers, hook names and registry contracts |
| `@artisanpack-ui/ecommerce-kanban-react` | npm | The React pages |
| `@artisanpack-ui/ecommerce-kanban-vue` | npm | The Vue pages |

All four share one version number. Install the Composer package, `-core` and the pages for your stack.

## Requirements

- PHP 8.3+ and Laravel 12 or 13
- `artisanpack-ui/ecommerce` 1.2+
- `inertiajs/inertia-laravel` 2.x or 3.x

## Quick install

```bash
composer require artisanpack-ui/ecommerce-kanban-inertia
php artisan ecommerce-kanban-inertia:install --stack=react
```

## Where to go next

- [Getting Started](getting-started.md): the board running in a few minutes
- [Installation](installation.md): the full setup for React or Vue
- [Front End](frontend.md): page names, the resolver and the root view
- [Reference](reference.md): configuration, hooks, commands and TypeScript exports
