<?php

/**
 * Ecommerce kanban board (Inertia) configuration.
 *
 * Read under the `artisanpack.ecommerce-kanban-inertia` key. The keys match
 * ecommerce-kanban-livewire's `artisanpack.ecommerce-kanban-livewire` config,
 * with the `inertia` block for the front end and `board.route_name_prefix`.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

return [

    /*
    |--------------------------------------------------------------------------
    | Board routes
    |--------------------------------------------------------------------------
    |
    | The board picker, the boards, and the JSON routes the board screens
    | call. `middleware` wraps every route; add the host's 2FA / `verified`
    | middleware here. Every request that changes data (anything but GET,
    | HEAD and OPTIONS) counts toward the engine's `ecommerce.admin.mutate`
    | rate limiter. Set `routes_enabled` to false to register the routes
    | yourself.
    |
    | `route_name_prefix` is the prefix of every route name. Keep the default
    | unless the board runs beside ecommerce-kanban-livewire in one app (for a
    | migration, or to compare the two), where both would otherwise register
    | the same names. Give each its own `route_prefix` too.
    |
    */

    'board' => [
        'routes_enabled'    => true,
        'route_prefix'      => 'ecommerce-kanban',
        'route_name_prefix' => 'artisanpack.ecommerce.kanban.',
        'middleware'        => [ 'web', 'auth' ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Layout
    |--------------------------------------------------------------------------
    |
    | The layout the board pages render in, sent to the front end as the
    | `layout` shared prop. Leave null to use `admin` (the ecommerce admin's
    | shell) when ecommerce-admin-inertia is installed and active, and
    | `standalone` (this package's layout) otherwise. Set it to pick one:
    | `standalone`, `admin`, or a name the host registers in the client
    | `layouts` registry. A name with no registered layout falls back to
    | the standalone layout.
    |
    */

    'layout' => null,

    /*
    |--------------------------------------------------------------------------
    | Inertia
    |--------------------------------------------------------------------------
    |
    | `stack` is the front end the board pages are written in: `react`
    | (@artisanpack-ui/ecommerce-kanban-react) or `vue`
    | (@artisanpack-ui/ecommerce-kanban-vue). `ecommerce-kanban-inertia:install`
    | sets it. `root_view` is the Blade view every board page renders into,
    | and `entry` the Vite entry that view loads (it boots Inertia with the
    | board's page resolver). Publish the view with
    | `--tag=ecommerce-kanban-inertia-views` to change it.
    |
    */

    'inertia' => [
        'stack'     => 'react',
        'root_view' => 'ecommerce-kanban-inertia::app',
        'entry'     => 'resources/js/ecommerce-kanban.tsx',
    ],

    /*
    |--------------------------------------------------------------------------
    | Cards
    |--------------------------------------------------------------------------
    |
    | `per_column` is how many cards a column shows at first and how many more
    | each "Show more" adds.
    |
    */

    'cards' => [
        'per_column' => 25,
    ],

    /*
    |--------------------------------------------------------------------------
    | Real-time updates
    |--------------------------------------------------------------------------
    |
    | When enabled and the host has a broadcaster and Laravel Echo set up,
    | boards listen on the engine's private board channel so card moves made
    | elsewhere appear without a reload. `poll_interval` (seconds, 0 to turn
    | off) is the fallback when broadcasting is unavailable.
    |
    */

    'realtime' => [
        'enabled'       => true,
        'poll_interval' => 30,
    ],
];
