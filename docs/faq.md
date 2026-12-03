---
title: FAQ
menu_order: 95
meta_description: "Short answers about the Inertia kanban board: stacks, versions, the admin, access, boards, real-time sync, translations and the Livewire board."
---

# FAQ

## Do I need the Livewire board too?

No. This package is the board for Inertia apps, with the same screens, routes, config keys, permissions and translation strings as ecommerce-kanban-livewire. You can run both while you migrate; see [Beside the Livewire Board](installation/beside-livewire.md).

## Can I use React and Vue at the same time?

No. `inertia.stack` picks one, and you install that stack's page package: `@artisanpack-ui/ecommerce-kanban-react` or `@artisanpack-ui/ecommerce-kanban-vue`. See [React](installation/react.md) or [Vue](installation/vue.md).

## Do the four packages need the same version?

Yes. The Composer package, `-core`, `-react` and `-vue` release together and share one version number. Keep them on the same version; a mismatch usually shows up as `EcommerceKanbanPageNotFoundError` or props a page doesn't expect.

## Why are the page names not file paths?

So one controller serves both front ends. Each front-end package maps the names to its own files. See [Pages](frontend/pages.md).

## Can I serve the board from my app's own Inertia entry?

Yes. Point `inertia.root_view` at your root view, resolve board pages with `isEcommerceKanbanPage()` and `resolveEcommerceKanbanPage()`, and keep the translations element. See [Your Own Inertia Entry](installation/own-inertia-entry.md).

## Does it support server-side rendering?

No. Board pages render in the browser only, and there is no SSR setup to install. The board is a signed-in staff screen that search engines never see, so server rendering would add a Node server and gain nothing.

If your app uses SSR for its own pages, keep it: the board switches SSR off for its own requests, so it never sends a board page to your SSR server. See [No server-side rendering](installation/requirements.md#no-server-side-rendering).

## Do I need the ecommerce admin?

No. The board works on its own, in its standalone layout. On its own it can add, edit, reorder and remove columns, choose card widgets, and switch automations on and off or delete them. It can't create boards, edit routing rules, or create and edit automations: use the engine's REST API for those. With `artisanpack-ui/ecommerce-admin-inertia` installed and active, the board renders in the admin's shell, and with either ecommerce admin it links to the admin's screens for them. See [Layouts](frontend/layouts.md).

## Do I need cms-framework?

No. With it, the "Kanban" entry joins the cms-framework admin menu, and the engine's abilities become RBAC permissions you can assign to roles.

## Why does every board return 403?

The engine denies every ability by default. Define the `ecommerce.admin` gate, or the individual `ecommerce.kanbanBoard.*`, `ecommerce.kanbanCard.move` and `ecommerce.order.view` abilities. See [Authorization](advanced/authorization.md).

## Can packers move cards without editing the board?

Yes. Grant `kanbanBoard.viewAny`, `kanbanBoard.view` and `kanbanCard.move`, and leave out `kanbanBoard.update`. They can drag and move cards, but not add or remove orders, edit columns and widgets, or change automations. See [Authorization](advanced/authorization.md).

## How do I create a board?

In the ecommerce admin's **Kanban boards** screen when an admin is installed, or through the engine's REST API (`POST /api/ecommerce/v1/kanban/boards`) otherwise. The board itself can edit a board's columns and widgets and switch its automations on and off, but not create one. `php artisan ecommerce-kanban-inertia:install` tells you when there is no active board yet.

## How do I try it with data?

Run `php artisan ecommerce:seed-demo` against a development database. It adds demo products, orders and a "Fulfillment" board, so never run it on a live store. See [Getting Started](getting-started.md).

## Does the board have its own database tables?

No. Boards, columns, cards, widgets and automations are the engine's tables, read and written through the engine's services. The package ships no migrations.

## Do I need Tailwind CSS or daisyUI?

No. The board's styles come from `@artisanpack-ui/ecommerce-kanban-core/kanban.css` and the ArtisanPack UI design system, on the design system's `--apui-*` tokens.

## Do I need Reverb or Pusher?

No. Without a broadcaster the board polls every `realtime.poll_interval` seconds (30 by default). With the engine's broadcasts turned on and Laravel Echo in your front end, boards update live. See [Real-Time Updates](realtime.md).

## Can I change the URL?

Set `board.route_prefix`. Route names follow `board.route_name_prefix` (`artisanpack.ecommerce.kanban.`); keep its default unless the board runs beside the Livewire board, because the ecommerce admin links to `artisanpack.ecommerce.kanban.boards.show`. See [Configuration](reference/configuration.md).

## How do I add two-factor authentication?

Add your 2FA middleware to `board.middleware`. It runs on every board route, the JSON routes included. See [Advanced](advanced.md).

## Can my package add actions or widgets to cards?

Yes. Add card actions, toolbar buttons, filter controls and card classes with the `ap.ecommerceKanbanInertia.*` filters, and register React or Vue components for widgets and layouts with the `HOOKS.register` client hook. See [Extending](extending.md).

## Which languages does it ship?

English, Spanish, French, German, Brazilian Portuguese, Japanese, Simplified Chinese, Italian and Arabic. Right-to-left languages get a right-to-left layout. See [Localization](localization.md).

## Where do I change a translation?

Publish the catalogs with `php artisan vendor:publish --tag=ecommerce-kanban-inertia-lang` and edit `lang/vendor/ecommerce-kanban/{locale}.json`. The Livewire board reads the same folder. See [Localization](localization.md).

## Is it accessible?

It targets WCAG 2.2 AA, with the same design and behavior as the Livewire board. See [Accessibility](accessibility.md).

## Which versions are supported?

PHP 8.3+, Laravel 12 or 13, Inertia 2 or 3 (`inertiajs/inertia-laravel` `^2.0|^3.0`), the `artisanpack-ui/ecommerce` engine 1.2 or later, and Node 20+. See [Requirements](installation/requirements.md).
