---
title: FAQ
menu_order: 95
---

# FAQ

## Do I need the Livewire board too?

No. This package replaces it for Inertia apps. You can run both while migrating; see [Running beside the Livewire board](installation.md#running-beside-the-livewire-board).

## Can I use React and Vue at the same time?

No. `inertia.stack` picks one, and you install that stack's page package.

## Why are the page names not file paths?

So one controller serves both front ends. Each front-end package maps the names to its own files; see [Front End](frontend.md#page-names).

## Do the four packages need the same version?

Yes. The Composer package, `-core`, `-react` and `-vue` release together and share one version number. Keep them on the same version.

## Where do I change a translation?

Publish the translations with `--tag=ecommerce-kanban-inertia-lang` and edit `lang/vendor/ecommerce-kanban/{locale}.json`. The Livewire board reads the same folder.
