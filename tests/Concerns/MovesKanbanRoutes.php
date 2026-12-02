<?php

declare( strict_types=1 );

namespace Tests\Concerns;

/**
 * Boots the package beside a Livewire board: its own path and route names.
 *
 * @since 1.0.0
 */
trait MovesKanbanRoutes
{
    /**
     * Configures the environment.
     *
     * @since 1.0.0
     *
     * @param  mixed  $app  The application.
     *
     * @return void
     */
    protected function defineEnvironment( $app ): void
    {
        parent::defineEnvironment( $app );

        $app['config']->set( 'artisanpack.ecommerce-kanban-inertia.board.route_prefix', '/store-inertia/' );
        $app['config']->set( 'artisanpack.ecommerce-kanban-inertia.board.route_name_prefix', 'store.inertia' );
    }
}
