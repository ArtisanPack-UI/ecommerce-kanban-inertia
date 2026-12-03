---
title: Filter Controls
menu_order: 30
meta_description: Add your own controls to the kanban filter bar and narrow the cards with the engine's ap.ecommerce.kanban.cardQuery filter.
---

# Filter Controls

A satellite adds a control to the filter bar in two parts: the control, from `ap.ecommerceKanbanInertia.filters`, and what it does to the cards, from the engine's `ap.ecommerce.kanban.cardQuery`. The board draws the control; you never touch the React or Vue filter bar.

## 1. Add the control

The filter receives the controls (empty by default) and the board:

```php
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;

addFilter( 'ap.ecommerceKanbanInertia.filters', function ( array $controls, KanbanBoard $board ): array {
	$controls[] = [
		'key'   => 'gift',
		'label' => __( 'Gift orders' ),
		'type'  => 'toggle',
	];

	$controls[] = [
		'key'     => 'carrier',
		'label'   => __( 'Carrier' ),
		'type'    => 'select',
		'options' => [
			[ 'id' => 'ups', 'name' => __( 'UPS' ) ],
			[ 'id' => 'usps', 'name' => __( 'USPS' ) ],
		],
	];

	return $controls;
} );
```

| Key | Rules |
| --- | --- |
| `key` | Lowercase letters, digits and underscores, starting with a letter, up to 40 characters. It can't be one of the engine's own filter keys (`search`, `customer_id`, `tags`, `tag_match`, `product_ids`, `placed_from`, `placed_to`, `moved_before`, `stale`, `payment_status`, `fulfillment_status`). The first control with a key wins. |
| `label` | Required. Translate it with `__()`. |
| `type` | `toggle`, `select` or `text` (the default) |
| `options` | For `select`: a list of `[ 'id' => …, 'name' => … ]`, or `[ 'value' => …, 'label' => … ]` (the design system's keys), normalized to `id` and `name`. An option without a scalar id and name is skipped, and a `select` left without options is dropped. |

A control that breaks a rule is dropped. The checked controls reach the board page in `filters.controls`, each a `KanbanFilterControl` (`key`, `label`, `type` and `options`, a list of `{ id, name }`). The React and Vue boards draw them after the built-in controls. Each one that is set counts toward `filters.active` and `filters.more`, the "More filters" count.

## 2. Narrow the cards

The control's value reaches the engine in `KanbanCardFilters::$extra`, keyed by the control's key, as a string (a toggle that is on is `'1'`). Read it in an `ap.ecommerce.kanban.cardQuery` filter, which receives the card (board assignment) query builder, the filters and the board. The engine changes the builder you're given, so add your conditions to it:

```php
use ArtisanPackUI\Ecommerce\Kanban\KanbanCardFilters;
use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use Illuminate\Database\Eloquent\Builder;

addFilter( 'ap.ecommerce.kanban.cardQuery', function ( Builder $query, KanbanCardFilters $filters, KanbanBoard $board ): Builder {
	if ( ! empty( $filters->extra['gift'] ?? null ) ) {
		$query->whereHas( 'order', fn ( Builder $orders ) => $orders->where( 'meta->gift', true ) );
	}

	$carrier = $filters->extra['carrier'] ?? null;

	if ( is_string( $carrier ) && '' !== $carrier ) {
		$query->whereHas( 'order', fn ( Builder $orders ) => $orders->where( 'meta->carrier', $carrier ) );
	}

	return $query;
} );
```

Because the board reads every card through the engine's card query, the filter applies to the column counts, "Show more", polls and live card refreshes alike.

The same `cardQuery` filter also runs with the filter bar cleared to decide which cards the viewer may see at all, and the board enforces that on moves, removals, the slide-out, the filter options and the widget preview. A filter that reads only `$filters->extra` (as above) narrows nothing when the bar is cleared, so it stays a plain display filter. A filter that narrows the cards unconditionally, for example by the user's warehouse, hides those cards everywhere. A column's WIP total still counts the cards it hides. See [Authorization](../advanced/authorization.md).

## In the URL

Satellite values live in the query string under `f`, for example `?f[gift]=1&f[carrier]=ups`, so a filtered board stays a shareable link, and changing a control is an Inertia visit to the same page. Values for keys no control declares are ignored, as are empty values and anything that isn't a single value. The board page's `filters.values.f` holds the values it kept, by key. See [Filters](../usage/filters.md).
