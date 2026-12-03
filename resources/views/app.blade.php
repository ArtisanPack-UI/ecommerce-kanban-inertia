{{--
    The board's Inertia root view.

    Every board page renders into this view (`inertia.root_view`). It loads
    the Vite entry in `inertia.entry`, which boots Inertia with the board's
    page resolver from @artisanpack-ui/ecommerce-kanban-react or -vue (the
    entries are filterable with `ap.ecommerceKanbanInertia.layout.viteEntries`),
    and
    embeds the current locale's translations for `__()` and
    `trans_choice()` from @artisanpack-ui/ecommerce-kanban-core. Inertia
    visits between board pages reuse both.

    `dir` follows the locale: right-to-left languages (Arabic, Hebrew,
    Persian, Urdu, ...) get `dir="rtl"`, and the board's styles mirror with
    it.

    Publish with `php artisan vendor:publish --tag=ecommerce-kanban-inertia-views`.

    @package    ArtisanPack_UI
    @subpackage EcommerceKanbanInertia

    @since      1.0.0
--}}
@php
    use ArtisanPackUI\EcommerceKanbanInertia\Support\Layout;
    use ArtisanPackUI\EcommerceKanbanInertia\Support\Translations;

    $entries = Layout::viteEntries();
    $stack   = (string) config( 'artisanpack.ecommerce-kanban-inertia.inertia.stack', 'react' );
@endphp
<!DOCTYPE html>
<html lang="{{ Translations::htmlLang() }}" dir="{{ Translations::direction() }}" class="ec-kb-standalone">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title inertia data-inertia>{{ __( 'Kanban' ) }} &middot; {{ config( 'app.name' ) }}</title>
    <script type="application/json" id="ecommerce-kanban-translations">{!! Translations::json() !!}</script>
    @if ( [] !== $entries )
        @if ( 'react' === $stack )
            @viteReactRefresh
        @endif
        @vite( $entries )
    @endif
    @inertiaHead
</head>
<body class="ec-kb-page">
    @inertia
</body>
</html>
