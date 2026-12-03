<?php

/**
 * Install command.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\EcommerceKanbanInertia\Console\Commands;

use ArtisanPackUI\Ecommerce\Models\KanbanBoard;
use ArtisanPackUI\EcommerceKanbanInertia\Support\AdminLinks;
use Composer\InstalledVersions;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * Sets the board up for a React or Vue front end.
 *
 * Chooses the stack, publishes the config (with `inertia.stack` and
 * `inertia.entry` set for it) and the root view, prints the npm packages,
 * the Vite entry and the page-resolver lines to add, and checks what the
 * board needs, as ecommerce-kanban-livewire's installer does: the engine
 * version, an active board to open, and real-time sync.
 *
 * @package    ArtisanPack_UI
 * @subpackage EcommerceKanbanInertia
 *
 * @since      1.0.0
 */
class InstallCommand extends Command
{
    /**
     * The stacks the board ships pages for.
     *
     * @since 1.0.0
     *
     * @var array<int, string>
     */
    public const STACKS = [ 'react', 'vue' ];

    /**
     * Each stack's npm packages, Vite entry and Vite plugin.
     *
     * @since 1.0.0
     *
     * @var array<string, array{packages: array<int, string>, entry: string, plugin: string}>
     */
    public const STACK_SETUP = [
        'react' => [
            'packages' => [ '@artisanpack-ui/ecommerce-kanban-react', '@artisanpack-ui/ecommerce-kanban-core', '@inertiajs/react', 'react', 'react-dom' ],
            'entry'    => 'resources/js/ecommerce-kanban.tsx',
            'plugin'   => '@vitejs/plugin-react',
        ],
        'vue'   => [
            'packages' => [ '@artisanpack-ui/ecommerce-kanban-vue', '@artisanpack-ui/ecommerce-kanban-core', '@inertiajs/vue3', 'vue' ],
            'entry'    => 'resources/js/ecommerce-kanban.ts',
            'plugin'   => '@vitejs/plugin-vue',
        ],
    ];

    /**
     * The Vite entry each stack's board boots from.
     *
     * @since 1.0.0
     *
     * @var array<string, string>
     */
    public const ENTRY_FILES = [
        'react' => <<<'TSX'
            import '@artisanpack-ui/ecommerce-kanban-core/kanban.css';
            import { loadTranslations } from '@artisanpack-ui/ecommerce-kanban-core';
            import { createInertiaApp } from '@inertiajs/react';
            import { resolveEcommerceKanbanPage } from '@artisanpack-ui/ecommerce-kanban-react';
            import { createRoot } from 'react-dom/client';

            loadTranslations();

            createInertiaApp({
                resolve: (name) => resolveEcommerceKanbanPage(name),
                setup({ el, App, props }) {
                    createRoot(el).render(<App {...props} />);
                },
            });
            TSX,
        'vue'   => <<<'TS'
            import '@artisanpack-ui/ecommerce-kanban-core/kanban.css';
            import { loadTranslations } from '@artisanpack-ui/ecommerce-kanban-core';
            import { createInertiaApp } from '@inertiajs/vue3';
            import { resolveEcommerceKanbanPage } from '@artisanpack-ui/ecommerce-kanban-vue';
            import { createApp, h } from 'vue';

            loadTranslations();

            createInertiaApp({
                resolve: (name) => resolveEcommerceKanbanPage(name),
                setup({ el, App, props, plugin }) {
                    createApp({ render: () => h(App, props) }).use(plugin).mount(el);
                },
            });
            TS,
    ];

    /**
     * The resolver lines for an app that boots the board from its own entry.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const SHARED_RESOLVER = <<<'TS'
        import { isEcommerceKanbanPage } from '@artisanpack-ui/ecommerce-kanban-core';
        import { resolveEcommerceKanbanPage } from '@artisanpack-ui/ecommerce-kanban-{stack}';

        resolve: (name) => isEcommerceKanbanPage(name) ? resolveEcommerceKanbanPage(name) : resolveAppPage(name),
        TS;

    /**
     * The lowest engine version the board runs on.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const MIN_ENGINE_VERSION = '1.2.0';

    /**
     * The engine's Composer package.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const ENGINE_PACKAGE = 'artisanpack-ui/ecommerce';

    /**
     * The engine's REST route for creating a board.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const REST_BOARDS_ROUTE = 'ecommerce.api.kanban.boards.store';

    /**
     * Broadcasters that don't deliver to browsers.
     *
     * @since 1.0.0
     *
     * @var array<int, string>
     */
    public const INERT_BROADCASTERS = [ 'null', 'log' ];

    /**
     * The installation docs.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const DOCS_URL = 'https://github.com/ArtisanPack-UI/ecommerce-kanban-inertia/blob/main/docs/installation.md';

    /**
     * The console command signature.
     *
     * @since 1.0.0
     *
     * @var string
     */
    protected $signature = 'ecommerce-kanban-inertia:install
        {--stack= : The front end the board pages use: react or vue.}
        {--force : Overwrite a previously published config file and root view.}';

    /**
     * The console command description.
     *
     * @since 1.0.0
     *
     * @var string
     */
    protected $description = 'Publish the Inertia kanban board config and root view, print the front-end setup for React or Vue, and check the board\'s requirements.';

    /**
     * Runs the command.
     *
     * @since 1.0.0
     *
     * @return int
     */
    public function handle(): int
    {
        $stack = $this->stack();

        if ( null === $stack ) {
            $this->components->error( __( 'Choose a stack: react or vue.' ) );

            return self::FAILURE;
        }

        $this->components->info( __( 'Installing the kanban board for :stack.', [ 'stack' => 'react' === $stack ? 'React' : 'Vue' ] ) );

        $force = (bool) $this->option( 'force' );

        $this->call( 'vendor:publish', [ '--tag' => 'ecommerce-kanban-inertia-config', '--force' => $force ] );
        $this->writeStack( $stack );
        $this->call( 'vendor:publish', [ '--tag' => 'ecommerce-kanban-inertia-views', '--force' => $force ] );

        $setup = self::STACK_SETUP[ $stack ];

        $this->newLine();
        $this->components->info( __( 'Install the front-end dependencies:' ) );
        $this->line( '    npm install ' . implode( ' ', $setup['packages'] ) );
        $this->line( '    npm install --save-dev ' . $setup['plugin'] );

        $this->newLine();
        $this->components->info( __( 'Create :file:', [ 'file' => $setup['entry'] ] ) );

        foreach ( explode( "\n", self::ENTRY_FILES[ $stack ] ) as $line ) {
            $this->line( '    ' . $line );
        }

        $this->newLine();
        $this->components->info( __( 'Add it to the input array of the laravel() plugin in vite.config.js:' ) );
        $this->line( "    '" . $setup['entry'] . "'," );

        $this->newLine();
        $this->components->info( __( 'Or, to boot the board from your own Inertia entry, set inertia.root_view to your root view and resolve the board pages there:' ) );

        foreach ( explode( "\n", str_replace( '{stack}', $stack, self::SHARED_RESOLVER ) ) as $line ) {
            $this->line( '    ' . $line );
        }

        $this->newLine();
        $this->components->info( __( 'Full front-end setup: :url', [ 'url' => self::DOCS_URL ] ) );

        $this->newLine();
        $this->components->info( __( 'Checking the board\'s requirements:' ) );
        $this->checkEngine();
        $this->checkBoards();
        $this->checkRealtime();

        return self::SUCCESS;
    }

    /**
     * The stack from `--stack`, or asked for when the option is missing.
     *
     * @since 1.0.0
     *
     * @return string|null The stack, or null when it is not one of {@see self::STACKS}.
     */
    protected function stack(): ?string
    {
        $stack = $this->option( 'stack' );

        if ( ! is_string( $stack ) || '' === $stack ) {
            $stack = $this->input->isInteractive()
                ? $this->choice( __( 'Which front end will the board use?' ), self::STACKS, 0 )
                : self::STACKS[0];
        }

        $stack = strtolower( trim( (string) $stack ) );

        return in_array( $stack, self::STACKS, true ) ? $stack : null;
    }

    /**
     * Sets `inertia.stack` and `inertia.entry` in the published config.
     *
     * Both keys are written together, and only while both still hold the
     * package defaults, so a config the host already changed is left alone
     * (unless `--force` re-published it). When the host already set `stack`
     * to the chosen stack but left the default entry, the entry is updated
     * too. A plain `stack` or `entry` value that doesn't match the chosen
     * stack then gets its own warning; one set with `env()` isn't checked.
     *
     * @since 1.0.0
     *
     * @param  string  $stack  The stack.
     *
     * @return void
     */
    protected function writeStack( string $stack ): void
    {
        $path = config_path( 'artisanpack/ecommerce-kanban-inertia.php' );

        if ( ! is_file( $path ) ) {
            return;
        }

        $contents = (string) file_get_contents( $path );
        $entry    = self::STACK_SETUP[ $stack ]['entry'];
        $defaults = [ "'stack'     => 'react',", "'entry'     => '" . self::STACK_SETUP['react']['entry'] . "'," ];
        $updated  = $contents;

        if ( str_contains( $contents, $defaults[0] ) && str_contains( $contents, $defaults[1] ) ) {
            $updated = str_replace( $defaults, [ "'stack'     => '" . $stack . "',", "'entry'     => '" . $entry . "'," ], $contents );
        } elseif ( 'react' !== $stack && self::literal( $contents, 'stack' ) === $stack && str_contains( $contents, $defaults[1] ) ) {
            $updated = str_replace( $defaults[1], "'entry'     => '" . $entry . "',", $contents );
        }

        if ( $updated !== $contents ) {
            file_put_contents( $path, $updated );
        }

        $configuredStack = self::literal( $updated, 'stack' );
        $configuredEntry = self::literal( $updated, 'entry' );

        if ( null !== $configuredStack && $configuredStack !== $stack ) {
            $this->components->warn( __( 'Set inertia.stack to :stack in config/artisanpack/ecommerce-kanban-inertia.php, or run again with --force.', [ 'stack' => $stack ] ) );
        }

        if ( null !== $configuredEntry && $configuredEntry !== $entry ) {
            $this->components->warn( __( 'Check that inertia.entry in config/artisanpack/ecommerce-kanban-inertia.php points at your :stack entry (:entry by default), or run again with --force.', [ 'stack' => $stack, 'entry' => $entry ] ) );
        }
    }

    /**
     * The literal string a published config file gives a key, or null when
     * the value isn't a plain string (an `env()` call or a constant, say).
     *
     * @since 1.0.0
     *
     * @param  string  $contents  The config file's contents.
     * @param  string  $key       The key, such as `stack`.
     *
     * @return string|null
     */
    protected static function literal( string $contents, string $key ): ?string
    {
        if ( 1 !== preg_match( "/'" . preg_quote( $key, '/' ) . "'\s*=>\s*'([^']*)'\s*,/", $contents, $match ) ) {
            return null;
        }

        return $match[1];
    }

    /**
     * Reports the installed engine version.
     *
     * @since 1.0.0
     *
     * @return void
     */
    protected function checkEngine(): void
    {
        $version = self::engineVersion();

        if ( null === $version ) {
            $this->components->warn( __( 'Could not read the installed artisanpack-ui/ecommerce version.' ) );

            return;
        }

        $numeric = ltrim( $version, 'v' );

        // A branch install (`dev-main`) has no number to compare.
        if ( 1 === preg_match( '/^\d/', $numeric ) && version_compare( $numeric, self::MIN_ENGINE_VERSION, '<' ) ) {
            $this->components->warn( __( 'artisanpack-ui/ecommerce :version is installed; the board needs :minimum or later.', [
                'version' => $version,
                'minimum' => self::MIN_ENGINE_VERSION,
            ] ) );

            return;
        }

        $this->components->twoColumnDetail( __( 'Engine version' ), $version );
    }

    /**
     * Reports whether there is an active board to open, and how to create one.
     *
     * @since 1.0.0
     *
     * @return void
     */
    protected function checkBoards(): void
    {
        try {
            $active = KanbanBoard::query()->where( 'is_active', true )->count();
        } catch ( Throwable $exception ) {
            report( $exception );
            $this->components->warn( __( 'Could not count the kanban boards. Run your migrations, then run this command again.' ) );

            return;
        }

        if ( $active > 0 ) {
            $this->components->twoColumnDetail( __( 'Active boards' ), (string) $active );

            return;
        }

        $this->components->warn( __( 'There are no active kanban boards yet.' ) );

        $adminUrl = AdminLinks::createBoardUrl();

        if ( null !== $adminUrl ) {
            $this->line( '    ' . __( 'Create one in the store admin: :url', [ 'url' => $adminUrl ] ) );
        }

        $restUrl = Route::has( self::REST_BOARDS_ROUTE ) ? route( self::REST_BOARDS_ROUTE ) : '/api/ecommerce/v1/kanban/boards';
        $this->line( '    ' . __( 'Or create one through the REST API: POST :url', [ 'url' => $restUrl ] ) );
    }

    /**
     * Reports what real-time sync needs.
     *
     * @since 1.0.0
     *
     * @return void
     */
    protected function checkRealtime(): void
    {
        $engineBroadcasts = (bool) config( 'artisanpack.ecommerce.kanban.broadcast', false );
        $broadcaster      = (string) config( 'broadcasting.default', 'null' );
        $hasBroadcaster   = '' !== $broadcaster && ! in_array( $broadcaster, self::INERT_BROADCASTERS, true );
        $enabled          = (bool) config( 'artisanpack.ecommerce-kanban-inertia.realtime.enabled', true );
        $pollInterval     = $enabled ? max( 0, (int) config( 'artisanpack.ecommerce-kanban-inertia.realtime.poll_interval', 30 ) ) : 0;

        $this->components->twoColumnDetail(
            'artisanpack.ecommerce.kanban.broadcast',
            $engineBroadcasts ? __( 'on' ) : __( 'off' ),
        );
        $this->components->twoColumnDetail( __( 'Broadcaster' ), $broadcaster );

        if ( $enabled && $engineBroadcasts && $hasBroadcaster ) {
            $this->line( '    ' . __( 'Make sure your main script sets up Laravel Echo (window.Echo); the board subscribes to the engine\'s private board channel.' ) );

            return;
        }

        $this->components->warn( $pollInterval > 0
            ? __( 'Real-time sync is off, so boards refresh every :seconds seconds instead.', [ 'seconds' => $pollInterval ] )
            : __( 'Real-time sync and polling are both off, so boards only change on reload.' ) );

        if ( ! $enabled ) {
            return;
        }

        if ( ! $engineBroadcasts ) {
            $this->line( '    ' . __( 'Turn on broadcasting with ECOMMERCE_KANBAN_BROADCAST=true.' ) );
        }

        if ( ! $hasBroadcaster ) {
            $this->line( '    ' . __( 'Configure a broadcaster (for example run php artisan install:broadcasting for Reverb), then set up Laravel Echo in your main script.' ) );
        }
    }

    /**
     * The installed engine version, if Composer knows it.
     *
     * @since 1.0.0
     *
     * @return string|null
     */
    protected static function engineVersion(): ?string
    {
        try {
            return InstalledVersions::isInstalled( self::ENGINE_PACKAGE )
                ? InstalledVersions::getPrettyVersion( self::ENGINE_PACKAGE )
                : null;
        } catch ( Throwable ) {
            return null;
        }
    }
}
