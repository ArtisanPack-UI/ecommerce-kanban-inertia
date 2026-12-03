# @artisanpack-ui/ecommerce-kanban-core

Shared code for the ArtisanPack UI ecommerce kanban board's React and Vue front ends:

- **Page names and the resolver convention:** `isEcommerceKanbanPage()`, `createPageResolver()`
- **Translations:** `__()`, `trans_choice()` and `loadTranslations()`, using the board's own strings
- **Money helpers:** `formatMoney()`, `toMinor()`, `toMajor()` and friends, working in minor units as the engine does
- **Client hook names** for `@artisanpack-ui/hooks-js`
- **Client registry contracts** for card widget views and layouts
- **Prop types** for every board page
- **The board stylesheet:** `@artisanpack-ui/ecommerce-kanban-core/kanban.css`

It is published from the [`artisanpack-ui/ecommerce-kanban-inertia`](https://github.com/ArtisanPack-UI/ecommerce-kanban-inertia) repo and shares its version number with the Composer package and with `@artisanpack-ui/ecommerce-kanban-react` and `@artisanpack-ui/ecommerce-kanban-vue`. You normally install it alongside one of those.

Matches `ecommerce-kanban-livewire` 2.0.0 design.

## Installation

```bash
npm install @artisanpack-ui/ecommerce-kanban-core
```

## Usage

```ts
import '@artisanpack-ui/ecommerce-kanban-core/kanban.css';
import { __, loadTranslations, trans_choice } from '@artisanpack-ui/ecommerce-kanban-core';

loadTranslations();

__('Kanban boards');
trans_choice(':count card|:count cards', 3, { count: 3 });
```

See the [documentation](https://github.com/ArtisanPack-UI/ecommerce-kanban-inertia/tree/main/docs) for the page names, the resolver convention and the full reference.
