---
title: Front End
menu_order: 40
meta_description: The contract between the Composer package and the React or Vue board pages: page names, the root view, shared props, toasts and layouts.
---

# Front End

The Composer package renders Inertia pages by name, and `@artisanpack-ui/ecommerce-kanban-react` or `@artisanpack-ui/ecommerce-kanban-vue` draws them. This section describes the contract between the two halves: what a page is called and where its props come from, where it renders, what every page receives, how a controller sends a message to the next page, and which layout a page sits in.

- [Pages](frontend/pages.md): the two page names, the routes and controllers behind them, how pages get their props, and the resolver convention the front-end packages follow.
- [Root View](frontend/root-view.md): the Blade view every board page renders into, its embedded translations, and what a root view of your own must keep.
- [Shared Props](frontend/shared-props.md): the `ecommerceKanban` prop every page receives, key by key, and how to add your own.
- [Toasts](frontend/toasts.md): queuing toasts from a controller, the toasts that come back in JSON answers, and how to change them in the browser.
- [Layouts](frontend/layouts.md): how the server picks the layout a page renders in, and what the standalone layout draws.

Extending the board from PHP and JavaScript (card actions, widgets, filter controls, client registries and hooks) is covered in [Extending](extending.md), the board's strings in [Localization](localization.md), and what each screen does for staff in [Usage](usage.md).
