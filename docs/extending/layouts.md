---
title: Custom Layouts
menu_order: 40
meta_description: Draw the kanban board pages inside a layout of your own by naming it in the layout config and registering it in the layouts client registry.
---

# Custom Layouts

The board pages render in the layout the server names: `standalone`, `admin`, or a name of your own. To put the board inside your app's own staff shell, name your layout in the config and register its component in the `layouts` client registry. How the server picks the name is described in [Layouts](../frontend/layouts.md).

## 1. Name the layout

```php
// config/artisanpack/ecommerce-kanban-inertia.php
'layout' => 'staff',
```

Every board page now receives `ecommerceKanban.layout.name` set to `staff`. Any non-empty string works; it is only a registry key.

## 2. Register the component

Register your layout under the same name in `HOOKS.register`:

```ts
// resources/js/ecommerce-kanban-extensions.ts
import { addAction } from '@artisanpack-ui/hooks-js';
import { HOOKS } from '@artisanpack-ui/ecommerce-kanban-core';
import StaffLayout from './layouts/StaffLayout';

addAction(HOOKS.register, (registries) => {
  registries.layouts.register('staff', StaffLayout);
});
```

Import the module at the top of the board's Vite entry, before `createInertiaApp()` runs. See [Client Hooks](client-hooks.md#where-to-register).

Registering a component under `standalone` or `admin` replaces that layout. A name with nothing registered draws the standalone layout, so the board still renders if your registration module isn't loaded.

## 3. Write the layout

A layout wraps the page: in React it receives the page as `children`, in Vue in its default slot. It reads the shared props like any component, with Inertia's `usePage()`:

```tsx
// resources/js/layouts/StaffLayout.tsx
import type { ReactNode } from 'react';
import { usePage } from '@inertiajs/react';
import { __, type KanbanPageProps } from '@artisanpack-ui/ecommerce-kanban-core';
import StaffHeader from '../components/StaffHeader';
import StaffToaster from '../components/StaffToaster';

export default function StaffLayout({ children }: { children: ReactNode }) {
  const { ecommerceKanban } = usePage<KanbanPageProps>().props;

  return (
    <>
      <a href="#staff-content" className="staff-skip-link">
        {__('Skip to content')}
      </a>
      <StaffHeader homeUrl={ecommerceKanban.layout.pickerUrl} />
      <main id="staff-content" tabIndex={-1}>
        {children}
      </main>
      <StaffToaster toasts={ecommerceKanban.toasts} />
    </>
  );
}
```

Your layout replaces the standalone one, so it must do what the standalone layout does:

- **Show the toasts.** Pass every toast in `ecommerceKanban.toasts` through the `HOOKS.toast` filter (dropping the ones it returns `null` for) and show it, along with the toasts the board raises in the browser (refused moves, automation results, rate-limit notices). Use the design system's toaster, so they look like the rest of the board.
- **Give a skip link** to the page's main region as the first tab stop.
- **Keep focused controls visible.** If your header is sticky or fixed, give the page enough `scroll-padding-top` that a focused card or control never sits under it (WCAG 2.2 SC 2.4.11). The root view's `ec-kb-standalone` class sets this for the standalone Navbar's height; set your own for your header.
- **Link back to the boards** with `layout.pickerUrl` when it isn't null.

The board pages draw their own header (the board switcher, filter bar and toolbar), so the layout only draws your app's chrome around them.

## Serving the layout's assets

Your layout's styles load with the board's entry. If they live in another Vite entry, add it with the `ap.ecommerceKanbanInertia.layout.viteEntries` filter; see [Root View](../frontend/root-view.md#adding-entries). To render the board inside your app's own root view and entry instead, see [Your Own Inertia Entry](../installation/own-inertia-entry.md).
