# ArtisanPack UI Ecommerce Kanban Board (Inertia)

The ArtisanPack UI order kanban board for Inertia apps, with React and Vue front ends. It is the Inertia port of [`ecommerce-kanban-livewire`](https://github.com/ArtisanPack-UI/ecommerce-kanban-livewire) and keeps the same screens, designs, routes and configuration.

Matches `ecommerce-kanban-livewire` 2.0.0 design.

The board ships as four packages that share one version number:

| Package | Registry | What it holds |
|---|---|---|
| `artisanpack-ui/ecommerce-kanban-inertia` | Composer (this repo) | Routes, controllers, props, JSON routes, the install command, the root view and the satellite descriptor |
| `@artisanpack-ui/ecommerce-kanban-core` | npm (this repo, `packages/ecommerce-kanban-core`) | Prop types, the board stylesheet, translations, money helpers, client hook names and registry contracts |
| `@artisanpack-ui/ecommerce-kanban-react` | npm ([ecommerce-kanban-react](https://github.com/ArtisanPack-UI/ecommerce-kanban-react)) | The React pages, built on `@artisanpack-ui/react` |
| `@artisanpack-ui/ecommerce-kanban-vue` | npm ([ecommerce-kanban-vue](https://github.com/ArtisanPack-UI/ecommerce-kanban-vue)) | The Vue pages, built on `@artisanpack-ui/vue` |

## Requirements

- PHP 8.3+, Laravel 12 or 13
- `artisanpack-ui/ecommerce` 1.2+
- `inertiajs/inertia-laravel` 2.x or 3.x

## Installation

```bash
composer require artisanpack-ui/ecommerce-kanban-inertia
php artisan ecommerce-kanban-inertia:install --stack=react
```

The install command publishes the config and the root view, prints the npm packages, the Vite entry and the page-resolver lines to add, and checks what the board needs. See the [documentation](https://docs.artisanpackui.dev/ecommerce-kanban-inertia/home) (source in [`docs/`](docs/home.md)).

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md).

## License

MIT. See [LICENSE](LICENSE).
