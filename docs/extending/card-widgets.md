---
title: Card Widgets
menu_order: 20
meta_description: Register card widgets with the engine, draw them with the generic badge or your own React or Vue component, and add classes to whole cards.
---

# Card Widgets

Widgets are the small details on a card: the total, the payment status, the tags. The engine owns them: a widget is a class registered with the engine, which returns a framework-agnostic payload. The board presents each payload for the front end, which draws it as the generic badge, or with a React or Vue component a satellite registers.

## Registering a widget with the engine

Implement the engine's `ArtisanPackUI\Ecommerce\Contracts\KanbanCardWidget` (`key()`, `label()`, `render( Order $order, KanbanColumn $column ): array`, `refreshSubscription( Order $order ): ?string`) and register it from a service provider's `boot()`:

```php
use ArtisanPackUI\Ecommerce\Registries\KanbanCardWidgetRegistry;

app( KanbanCardWidgetRegistry::class )->register( 'print-status', PrintStatusWidget::class );
```

A widget that takes settings also implements `ConfigurableKanbanCardWidget` (`renderWithConfig( Order $order, KanbanColumn $column, array $config ): array`) and declares a `configSchema()`. The board's widget picker then shows a form for its `text`, `textarea`, `number`, `boolean` and `select` fields. See [Card Widget Picker](../usage/card-widgets.md).

Registered widgets appear in the widget picker with their label and provider, and a column shows the widgets its list (or the board default) names. The engine's kanban documentation covers the contract, the payload and its contract test. The engine's `ap.ecommerce.kanban.widgetRendered` filter changes a payload after a widget renders it.

## The payload

```json
{ "key": "print-status", "label": "Label", "value": "Printed", "tone": "success",
  "icon": "printer", "tooltip": "Printed at 10:42", "href": null, "refresh_channel": null }
```

The card already names the customer, so the engine's `customer` widget is left out when its value is the card's customer name. A widget whose renderer throws is reported, and that card shows no widgets, so one broken widget never breaks the board.

## What the front end receives

`ArtisanPackUI\EcommerceKanbanInertia\Support\WidgetViews::present()` turns each payload into a `KanbanWidget`, in the card's `widgets` list. Every key of the payload is kept, and these are set or added:

| Key | Type | What it is |
| --- | --- | --- |
| `key` | `string` | The widget key |
| `view` | `string` | The `widgetViews` registry key to draw it with: the widget key, unless the `widgetView` filter names another |
| `label` | `string` | The widget's label, for screen-reader text before the value ("Total: $124.00") |
| `value` | `string` | The value. The generic badge draws nothing when it is empty. |
| `tone` | `KanbanWidgetTone` | `neutral`, `success`, `warning`, `danger` or `info`. Anything else becomes `neutral`. |
| `color` | `string` | The tone's design-system color: `neutral`, `success`, `warning`, `error` (for `danger`) or `info` |
| `toneIcon` | `string \| null` | The tone's icon: `o-check-circle`, `o-exclamation-triangle`, `o-x-circle`, `o-information-circle`, or null for neutral |
| `toneText` | `string \| null` | Screen-reader text for the tone, so it is never told by color alone: "Good", "Needs attention", "Problem", "Note", or null for neutral |
| `icons` | `string[]` | The tone icon, then the payload's own `icon` (a bare Heroicon name gets the `o-` prefix), without duplicates |
| `tooltip` | `string \| null` | The tooltip, also read by screen readers |
| `tooltipId` | `string \| null` | The tooltip's element id, such as `ec-kb-card-12-tip-print-status` |
| `href` | `string \| null` | A link, kept only when it is `http`, `https`, `mailto` or relative |

Tag widgets (`WidgetViews::TAG_KEYS`, which is `tags`) with a neutral tone read in the info color with no tone icon and no tone text.

## The generic badge

Without a component of its own, a widget is drawn as the generic badge: a small, soft design-system Badge in the widget's `color`, with its `icons`, the `label` and `toneText` as screen-reader text, the `value`, the `tooltip` and, when there is one, a link to `href`. It is the same badge the Livewire board draws.

## Your own component

A widget needs both halves: on the server, which registry key draws it; in the browser, the component under that key.

By default `view` is the widget's own key, so registering a component under the widget key is enough:

```ts
// resources/js/print-provider.ts
import { addAction } from '@artisanpack-ui/hooks-js';
import { HOOKS } from '@artisanpack-ui/ecommerce-kanban-core';
import PrintStatusWidget from './PrintStatusWidget';

addAction(HOOKS.register, (registries) => {
  registries.widgetViews.register('print-status', PrintStatusWidget);
});
```

To draw a widget with a component under another key (to share one component between several widgets, or to namespace your keys), return the key from `ap.ecommerceKanbanInertia.widgetView`. It receives the current view (`null` by default), the widget key and the payload:

```php
addFilter( 'ap.ecommerceKanbanInertia.widgetView', function ( ?string $view, string $key, array $payload ): ?string {
	return 'print-status' === $key ? 'print-provider.status' : $view;
} );
```

Then register the component under `print-provider.status`. A value that isn't a non-empty string falls back to the widget key.

The board draws your component with the presented widget, a `KanbanWidget`, as its `widget` prop:

```tsx
// resources/js/PrintStatusWidget.tsx
import { Badge, type BadgeColor } from '@artisanpack-ui/react';
import type { KanbanWidget } from '@artisanpack-ui/ecommerce-kanban-core';

export default function PrintStatusWidget({ widget }: { widget: KanbanWidget }) {
  return (
    <Badge variant="soft" size="sm" color={widget.color as BadgeColor} leadingIcon="o-printer">
      <span className="apui-sr-only">{widget.label}:</span>
      {widget.value}
      {null !== widget.toneText && <span className="apui-sr-only"> ({widget.toneText})</span>}
    </Badge>
  );
}
```

- Return `$view` unchanged for keys that aren't yours.
- A `view` with no registered component falls back to the generic badge, so a satellite whose JavaScript isn't loaded still shows its widgets.
- Build the component from the design system's components and classes ([React](https://docs.artisanpackui.dev/react/home), [Vue](https://docs.artisanpackui.dev/vue/home)), so it follows the light and dark themes.
- Keep the tone readable without color, as the generic badge does with `toneText`.
- Only render `href` as a link, and only from the presented widget: the board has already dropped unsafe schemes.

## Styling whole cards

To style the card rather than a widget, add classes with `ap.ecommerceKanbanInertia.cardClasses`. It receives the classes (empty by default), the order, the column and the board:

```php
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\Ecommerce\Models\KanbanColumn;
use ArtisanPackUI\Ecommerce\Models\Order;

addFilter( 'ap.ecommerceKanbanInertia.cardClasses', function ( array $classes, Order $order, KanbanColumn $column, KanbanBoard $board ): array {
	if ( true === ( $order->meta['rush'] ?? false ) ) {
		$classes[] = 'rush-card';
	}

	return $classes;
} );
```

The card's `classes` prop holds the result: strings only, split on whitespace, without duplicates. Style the classes in a stylesheet you load with the `ap.ecommerceKanbanInertia.layout.viteEntries` filter. Keep the change readable without color, for example with a border style or an icon beside it.
