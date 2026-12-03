---
title: Shared Props
menu_order: 30
meta_description: Every key of the ecommerceKanban prop shared with each board page, when it is built, and how to add your own keys from PHP.
---

# Shared Props

Every board page receives one shared prop, `ecommerceKanban`, beside its own props and Inertia's `errors`. It holds what the layout needs on every page: the locale, the route naming, the layout and the queued toasts.

`HandleKanbanInertiaRequests` shares it, and `ArtisanPackUI\EcommerceKanbanInertia\Support\SharedProps::resolve()` builds it. Its type is `EcommerceKanbanSharedProps` from `@artisanpack-ui/ecommerce-kanban-core`.

## Typing a page's props

`KanbanPageProps<TProps>` adds `ecommerceKanban` and `errors` to a page's own props:

```ts
import type { KanbanPageProps } from '@artisanpack-ui/ecommerce-kanban-core';

type Props = KanbanPageProps<{ heading: string }>;

function isRightToLeft(props: Props): boolean {
  return 'rtl' === props.ecommerceKanban.direction;
}
```

Each page also has a ready-made type: `BoardsIndexPageProps` and `BoardsShowPageProps`. See [Pages](pages.md#every-page).

## The ecommerceKanban keys

| Key | Type | What it is |
|---|---|---|
| `locale` | `string` | The app locale, such as `pt_BR`. |
| `direction` | `'ltr' \| 'rtl'` | The locale's text direction. See [Localization](../localization.md). |
| `routes.namePrefix` | `string` | The route-name prefix, `board.route_name_prefix` (`artisanpack.ecommerce.kanban.` by default). |
| `routes.base` | `string` | The board picker's URL, or the `board.route_prefix` path when the picker route isn't registered. |
| `layout.name` | `string` | The layout to draw: `standalone`, `admin`, or a name of your own. See [Layouts](layouts.md). |
| `layout.pickerUrl` | `string \| null` | Where the layout's brand links: the picker with `?pick=1`, so it always lists the boards. Null leaves the brand unlinked. |
| `toasts` | `KanbanToast[]` | Toasts queued by the previous request, each shown once. See [Toasts](toasts.md). |

Any key the `ap.ecommerceKanbanInertia.sharedProps` filter adds is typed as `unknown`.

`layout.pickerUrl` goes through the `ap.ecommerceKanbanInertia.pickerUrl` filter, for a host that serves the picker itself. Both URLs follow `board.route_name_prefix`, so a board that runs [beside the Livewire board](../installation/beside-livewire.md) links to its own picker.

## When it is built

`ecommerceKanban` is shared as a closure, so it is built only when Inertia includes it in a response: on every full page load and every ordinary visit, but not on a partial reload whose `only` list leaves it out. Because building it pulls the queued toasts, a partial reload that skips it leaves the toasts in the session until the flash expires. See [Toasts](toasts.md#partial-reloads).

## Adding your own keys

Add keys on the server with the `ap.ecommerceKanbanInertia.sharedProps` filter. It receives the props and the request, and must return the props:

```php
// app/Providers/AppServiceProvider.php
use Illuminate\Http\Request;

public function boot(): void
{
	addFilter( 'ap.ecommerceKanbanInertia.sharedProps', function ( array $props, Request $request ): array {
		$props['warehouse'] = [
			'name'  => $request->user()?->warehouse?->name,
			'label' => __( 'Warehouse' ),
		];

		return $props;
	} );
}
```

The filter runs on every board response that includes `ecommerceKanban`, so keep it cheap: cache anything that queries. Use a key of your own, prefixed with your package's name if you ship a satellite. Changing or removing the built-in keys breaks the layout. A filter that returns something other than an array is ignored, and the props it was given are shared.

Read the key on the client with a narrowing check, since it is typed as `unknown`:

```ts
import type { EcommerceKanbanSharedProps } from '@artisanpack-ui/ecommerce-kanban-core';

interface WarehouseProps {
  name: string | null;
  label: string;
}

function warehouseProps(shared: EcommerceKanbanSharedProps): WarehouseProps | null {
  const warehouse = shared.warehouse;

  return null !== warehouse && 'object' === typeof warehouse ? (warehouse as WarehouseProps) : null;
}
```

To change a page's props in the browser instead (every page, not only the shared prop), use the `HOOKS.pageProps` client filter. See [Client Hooks](../extending/client-hooks.md). Your app's own Inertia shared props are kept on board pages, beside the board's.
