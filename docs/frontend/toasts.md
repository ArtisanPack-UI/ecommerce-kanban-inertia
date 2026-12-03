---
title: Toasts
menu_order: 40
meta_description: Queue board toasts from a controller with Toasts, the toasts that come back in JSON answers, and how to change toasts in the browser.
---

# Toasts

A board write tells staff how it went with a toast. The controller queues the toast and redirects back; the page that loads next receives it in the `ecommerceKanban.toasts` shared prop, and the React or Vue layout hands it to the toaster. This is the Inertia counterpart of the Livewire board's `SendsToasts`, and the toasts look the same.

## Queuing a toast

`ArtisanPackUI\EcommerceKanbanInertia\Support\Toasts` has one method per color, each taking a title and an optional description:

```php
use ArtisanPackUI\EcommerceKanbanInertia\Support\Toasts;
use Illuminate\Http\RedirectResponse;

public function store(): RedirectResponse
{
	// ... the write ...

	Toasts::success( __( 'Label reprinted' ) );

	return back( 303 );
}
```

| Method | Color |
|---|---|
| `Toasts::success( string $title, ?string $description = null )` | `success` |
| `Toasts::warning( string $title, ?string $description = null )` | `warning` |
| `Toasts::error( string $title, ?string $description = null )` | `error` |
| `Toasts::push( string $color, string $title, ?string $description = null, ?int $duration = null )` | `success`, `warning`, `error` or `info` |
| `Toasts::pushToast( array $toast )` | A toast built elsewhere: `title`, `color`, and optional `description` and `duration` |

There is no `info()` shortcut; use `push( 'info', … )`. Any other color is queued as `info` (the colors are in `Toasts::COLORS`). `$duration` is how long the toast stays up, in milliseconds; leave it null for the toaster's default. The automation feedback toast uses it to keep a failure on screen longer.

Translate the title and description with `__()` before passing them: the toaster shows them as they are, as text, never as markup.

```php
Toasts::warning( __( 'Slow down' ), __( 'Too many changes in a short time. Try again shortly.' ) );
Toasts::push( 'info', __( 'The board was updated elsewhere.' ), null, 8000 );
```

## How toasts reach the page

- Toasts are flashed to the session under `Toasts::SESSION_KEY` (`ecommerce-kanban-inertia.toasts`), in the order they were queued. Several toasts in one request all show.
- When the next board response builds `ecommerceKanban`, `Toasts::pull()` removes them from the session and puts them in `toasts`. Each toast is shown once, on one page.
- A toast queued during a request that renders a page directly, without a redirect, shows on that same page. Opening `?card=` for an order that isn't on the board does this: the board renders with an error toast saying why the slide-out didn't open.
- Without a session (a console command, a queued job), queuing does nothing.

Malformed session entries (anything without a `title` and a `color`) are dropped when the toasts are pulled.

Each toast in the prop is a `KanbanToast`: `title`, `description` (`string | null`), `color`, and `duration` when it was set.

## Toasts in JSON answers

A write sent as JSON (one that expects JSON and isn't an Inertia visit) gets no next page to pull its toasts, so it answers with what to show instead:

| Answer | Toast |
|---|---|
| Most writes | `{ status, message }`, plus ids such as `orderId` or `columnId`. `status` is `added`, `saved` or `removed` (success), `unchanged` (nothing to do, or a repeated submit), `expired` (a one-time token that ran out) or `rejected` (refused, with a 4xx code). Show `message` in a toast of the matching color: the Inertia answer uses success, info or warning, warning and error. |
| A card move | `{ status: 'moved', message: '', orderId, columnIds, toast }`, where `toast` is the automation feedback for the move (a `KanbanToast`) or null. A refused move answers `{ status: 'rejected', message, code }`, and a move into an exit column that needs confirming answers 409 with `status: 'confirm'`. |
| `automation-feedback` | `{ toast }`: the toast for the automation broadcasts about a card this browser moved, or null |
| Over the rate limit (429) | `{ message, retry_after }`: show `message` in a warning toast titled "Slow down" |

The same writes sent as Inertia visits queue the toast and go back to the page, so it arrives in `ecommerceKanban.toasts`. Over the rate limit, an Inertia visit goes back with an error toast that says when to try again. See [Automation Feedback](../realtime/automation-feedback.md) and [Performance](../advanced/performance.md).

## Validation errors

Validation errors don't need a toast. The board's writes go through form requests, so a failed Inertia visit puts the messages in the page's `errors` prop, where the dialog shows them beside each field; a failed JSON request gets Laravel's 422 answer with the same messages. Turn your own domain errors into field errors the same way:

```php
use Illuminate\Validation\ValidationException;

throw ValidationException::withMessages( [
	'wip_limit' => __( 'The WIP limit must be at least the cards already in the column.' ),
] );
```

Keep toasts for the outcome of an action that worked, partly worked or was refused as a whole.

## Partial reloads

The toasts are pulled only when a response includes `ecommerceKanban`. A partial reload whose `only` list leaves it out doesn't read them, and the flash expires at the end of that request, so the toast is lost. Inertia carries a visit's `only` list over to the redirect that follows a write, so when you post with `only`, include `ecommerceKanban`:

```ts
import { router } from '@inertiajs/react';

router.post(url, data, { only: ['ecommerceKanban', 'columns'] });
```

Use `@inertiajs/vue3` for Vue.

## Changing toasts in the browser

The layout passes each toast through the `HOOKS.toast` client filter (`ap.ecommerceKanban.toast`) before showing it. Return the toast, a changed copy, or `null` to drop it:

```ts
import { addFilter } from '@artisanpack-ui/hooks-js';
import { HOOKS, type KanbanToast } from '@artisanpack-ui/ecommerce-kanban-core';

addFilter(HOOKS.toast, (toast: KanbanToast): KanbanToast | null => {
  if ('success' === toast.color && null === toast.description) {
    return { ...toast, duration: 3000 };
  }

  return toast;
});
```

The filter and the other client hooks are covered in [Client Hooks](../extending/client-hooks.md).
