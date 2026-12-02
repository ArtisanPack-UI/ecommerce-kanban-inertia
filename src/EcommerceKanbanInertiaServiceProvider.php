<?php

/**
 * Ecommerce kanban board (Inertia) service provider.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @author     Jacob Martella <me@jacobmartella.com>
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia;

use ArtisanPackUI\Ecommerce\Registries\AdminMenuRegistry;
use ArtisanPackUI\Ecommerce\Registries\SatelliteRegistry;
use ArtisanPackUI\EcommerceKanbanInertia\Console\Commands\InstallCommand;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Middleware\HandleKanbanInertiaRequests;
use ArtisanPackUI\EcommerceKanbanInertia\Http\Middleware\ThrottleKanbanMutations;
use ArtisanPackUI\EcommerceKanbanInertia\Support\KanbanRoutes;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Bootstraps the Inertia kanban board satellite.
 *
 * Registers the package with the engine's `SatelliteRegistry` first. When the
 * satellite has been uninstalled (`register()` returns false) nothing else is
 * wired: no views, routes, commands, navigation or hooks.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
class EcommerceKanbanInertiaServiceProvider extends ServiceProvider
{
    /**
     * The package version reported to the engine's `SatelliteRegistry`.
     *
     * The Composer package and the `@artisanpack-ui/ecommerce-kanban-core`,
     * `-react` and `-vue` npm packages share this version.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const VERSION = '1.0.0';

    /**
     * The Composer package name.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const PACKAGE_NAME = 'artisanpack-ui/ecommerce-kanban-inertia';

    /**
     * The config key.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const CONFIG_KEY = 'artisanpack.ecommerce-kanban-inertia';

    /**
     * The view namespace.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const VIEW_NAMESPACE = 'ecommerce-kanban-inertia';

    /**
     * The folder under `lang/vendor` a host's translation overrides live in.
     *
     * Shared with ecommerce-kanban-livewire, whose strings these are, so one
     * set of overrides serves both boards.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const LANG_NAMESPACE = 'ecommerce-kanban';

    /**
     * The admin menu entry key, shared with ecommerce-kanban-livewire.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const MENU_KEY = 'kanban';

    /**
     * Registers the package configuration and the translations.
     *
     * @since 1.0.0
     *
     * @return void
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/artisanpack/ecommerce-kanban-inertia.php',
            self::CONFIG_KEY,
        );

        $this->registerTranslations();
    }

    /**
     * Registers the satellite and, when it is active, wires the board.
     *
     * @since 1.0.0
     *
     * @return void
     */
    public function boot(): void
    {
        if ( ! $this->registerSatellite() ) {
            return;
        }

        $this->registerPublishing();
        $this->registerViews();
        $this->registerCommands();
        $this->registerRoutes();
        $this->registerNavigation();
    }

    /**
     * The descriptor this package registers with the engine (spec §14).
     *
     * The board stores its boards, columns, automations, and assignments in
     * the engine's kanban tables, so it owns no tables, columns, migrations,
     * meta namespaces, or product types, and ships no uninstaller.
     *
     * @since 1.0.0
     *
     * @return array<string, mixed>
     */
    public static function satelliteDescriptor(): array
    {
        return [
            'package_name'    => self::PACKAGE_NAME,
            'version'         => self::VERSION,
            'label'           => __( 'Kanban board (Inertia)' ),
            'migration_paths' => [],
            'config_keys'     => [ self::CONFIG_KEY ],
            'meta_namespaces' => [],
            'tables'          => [],
            'columns'         => [],
            'product_types'   => [],
        ];
    }

    /**
     * Whether the package registers its board routes.
     *
     * @since 1.0.0
     *
     * @return bool
     */
    public static function routesEnabled(): bool
    {
        return (bool) config( self::CONFIG_KEY . '.board.routes_enabled', true );
    }

    /**
     * Registers the package with the engine's `SatelliteRegistry`.
     *
     * @since 1.0.0
     *
     * @return bool True when the satellite is active.
     */
    protected function registerSatellite(): bool
    {
        return $this->app->make( SatelliteRegistry::class )->register( self::satelliteDescriptor() );
    }

    /**
     * Registers the config, views, and translations publish tags.
     *
     * @since 1.0.0
     *
     * @return void
     */
    protected function registerPublishing(): void
    {
        $this->publishes(
            [
                __DIR__ . '/../config/artisanpack/ecommerce-kanban-inertia.php' => config_path( 'artisanpack/ecommerce-kanban-inertia.php' ),
            ],
            'ecommerce-kanban-inertia-config',
        );

        $this->publishes(
            [
                __DIR__ . '/../resources/views' => resource_path( 'views/vendor/' . self::VIEW_NAMESPACE ),
            ],
            'ecommerce-kanban-inertia-views',
        );

        $this->publishes(
            [
                __DIR__ . '/../lang' => $this->app->langPath( 'vendor/' . self::LANG_NAMESPACE ),
            ],
            'ecommerce-kanban-inertia-lang',
        );
    }

    /**
     * Loads the package views (the root view) under `ecommerce-kanban-inertia`.
     *
     * @since 1.0.0
     *
     * @return void
     */
    protected function registerViews(): void
    {
        $this->loadViewsFrom( __DIR__ . '/../resources/views', self::VIEW_NAMESPACE );
    }

    /**
     * Loads the JSON translation catalogues.
     *
     * Published catalogues in `lang/vendor/ecommerce-kanban` are loaded too so
     * a host can override individual strings.
     *
     * Runs from register(), not boot(): the translator loads a locale's JSON
     * lines once and caches them, so a provider that calls `__()` while it
     * boots ahead of this one would otherwise cache the locale without the
     * board's catalogue, and every board string would stay in English.
     *
     * @since 1.0.0
     *
     * @return void
     */
    protected function registerTranslations(): void
    {
        $this->loadJsonTranslationsFrom( __DIR__ . '/../lang' );
        $this->loadJsonTranslationsFrom( $this->app->langPath( 'vendor/' . self::LANG_NAMESPACE ) );
    }

    /**
     * Registers the Artisan commands.
     *
     * @since 1.0.0
     *
     * @return void
     */
    protected function registerCommands(): void
    {
        if ( ! $this->app->runningInConsole() ) {
            return;
        }

        $this->commands( [
            InstallCommand::class,
        ] );
    }

    /**
     * Registers the board routes and the middleware aliases.
     *
     * Skipped when the routes are cached (the cache already holds them) or
     * when `board.routes_enabled` is false.
     *
     * @since 1.0.0
     *
     * @return void
     */
    protected function registerRoutes(): void
    {
        Route::aliasMiddleware( ThrottleKanbanMutations::ALIAS, ThrottleKanbanMutations::class );
        Route::aliasMiddleware( HandleKanbanInertiaRequests::ALIAS, HandleKanbanInertiaRequests::class );

        if ( $this->app->routesAreCached() || ! self::routesEnabled() ) {
            return;
        }

        $this->loadRoutesFrom( __DIR__ . '/../routes/kanban.php' );
    }

    /**
     * Adds "Kanban" to the engine's admin menu (spec §5.4), which the admin
     * and cms-framework menus read. Left out when the routes are off, since
     * the entry would have nowhere to go, and when ecommerce-kanban-livewire
     * already added it.
     *
     * @since 1.0.0
     *
     * @return void
     */
    protected function registerNavigation(): void
    {
        if ( ! self::routesEnabled() || ! $this->app->bound( AdminMenuRegistry::class ) ) {
            return;
        }

        $menu = $this->app->make( AdminMenuRegistry::class );

        if ( $menu->has( self::MENU_KEY ) ) {
            return;
        }

        $menu->register( self::MENU_KEY, [
            'label'      => static fn (): string => __( 'Kanban' ),
            'icon'       => 'o-view-columns',
            'route'      => KanbanRoutes::name( 'boards.index' ),
            'section'    => 'orders',
            'position'   => 15,
            'permission' => 'kanbanBoard.viewAny',
            'satellite'  => self::PACKAGE_NAME,
        ] );
    }
}
