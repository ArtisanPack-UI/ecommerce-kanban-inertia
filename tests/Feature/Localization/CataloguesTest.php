<?php

declare( strict_types=1 );

/**
 * The locales every ArtisanPack UI package ships alongside `en`
 * (https://github.com/orgs/ArtisanPack-UI/discussions/14).
 */
const KANBAN_INERTIA_TRANSLATED_LOCALES = [ 'es', 'fr', 'de', 'pt_BR', 'ja', 'zh_CN', 'it', 'ar' ];

/**
 * The package's decoded catalogue for `$locale`.
 *
 * @return array<string, string>
 */
function kanbanInertiaCatalogue( string $locale ): array
{
    return json_decode( (string) file_get_contents( dirname( __DIR__, 3 ) . "/lang/{$locale}.json" ), true, flags: JSON_THROW_ON_ERROR );
}

/**
 * The sorted, unique `:placeholders` in `$value`.
 *
 * @return array<int, string>
 */
function kanbanInertiaPlaceholders( string $value ): array
{
    preg_match_all( '/:[A-Za-z_]+/', $value, $matches );

    return collect( $matches[0] )->unique()->sort()->values()->all();
}

/**
 * The number of `|` a translation of `$key` should have in `$locale`.
 *
 * Arabic has six plural forms (zero, one, two, few, many, other), so a plain
 * `singular|plural` key becomes six segments there. Laravel always picks the
 * first segment for Japanese and Chinese, so those locales use one segment
 * that carries `:count`. Interval keys (`{0} …|{1} …|[2,*] …`) keep their
 * segments in every locale.
 */
function kanbanInertiaExpectedPipes( string $locale, string $key ): int
{
    $pipes    = substr_count( $key, '|' );
    $interval = 1 === preg_match( '/^\s*[{\[]/', $key );

    if ( 'ar' === $locale && 1 === $pipes && ! $interval ) {
        return 5;
    }

    if ( in_array( $locale, [ 'ja', 'zh_CN' ], true ) && ! $interval ) {
        return 0;
    }

    return $pipes;
}

it( 'has a catalogue entry for every key in src/, resources/, config/, and routes/', function (): void {
    $root = dirname( __DIR__, 3 );

    $this->artisan( 'ecommerce:lint:translations', [
        '--no-engine' => true,
        '--path'      => [ $root . '/src', $root . '/resources', $root . '/config', $root . '/routes' ],
        '--lang'      => $root . '/lang',
    ] )->expectsOutputToContain( 'Translation lint passed.' )->assertExitCode( 0 );
} );

it( 'ships identical key sets in every locale', function ( string $locale ): void {
    $en = array_keys( kanbanInertiaCatalogue( 'en' ) );
    sort( $en );

    $keys = array_keys( kanbanInertiaCatalogue( $locale ) );
    sort( $keys );

    expect( array_values( array_diff( $en, $keys ) ) )->toBe( [], "{$locale} is missing keys" )
        ->and( array_values( array_diff( $keys, $en ) ) )->toBe( [], "{$locale} has keys en.json does not" );
} )->with( KANBAN_INERTIA_TRANSLATED_LOCALES );

it( 'keeps English as its own translation', function (): void {
    foreach ( kanbanInertiaCatalogue( 'en' ) as $key => $value ) {
        expect( $value )->toBe( $key );
    }
} );

it( 'preserves placeholders and plural segments in every translation', function ( string $locale ): void {
    foreach ( kanbanInertiaCatalogue( $locale ) as $key => $value ) {
        $placeholders = kanbanInertiaPlaceholders( $key );

        expect( trim( $value ) )->not->toBe( '', "{$locale}: {$key}" )
            ->and( kanbanInertiaPlaceholders( $value ) )->toBe( $placeholders, "{$locale}: {$key}" )
            ->and( substr_count( $value, '|' ) )->toBe( kanbanInertiaExpectedPipes( $locale, $key ), "{$locale}: {$key}" );

        if ( ! str_contains( $key, '|' ) ) {
            continue;
        }

        foreach ( explode( '|', $value ) as $index => $segment ) {
            $text = (string) preg_replace( '/^\s*(?:\{[^}]*\}|\[[^\]]*\])/', '', $segment );

            expect( trim( $text ) )->not->toBe( '', "{$locale}: {$key} (segment {$index})" )
                ->and( array_diff( kanbanInertiaPlaceholders( $segment ), $placeholders ) )->toBe( [], "{$locale}: {$key} (segment {$index}) has a placeholder the key does not" );
        }
    }
} )->with( KANBAN_INERTIA_TRANSLATED_LOCALES );

it( 'translates the strings this package adds on top of the Livewire board', function ( string $locale ): void {
    $catalogue = kanbanInertiaCatalogue( $locale );

    foreach ( [
        'Choose a stack: react or vue.',
        'Installing the kanban board for :stack.',
        'Which front end will the board use?',
        'Create :file:',
        'Add it to the input array of the laravel() plugin in vite.config.js:',
        'Or, to boot the board from your own Inertia entry, set inertia.root_view to your root view and resolve the board pages there:',
        'Set inertia.stack to :stack in config/artisanpack/ecommerce-kanban-inertia.php, or run again with --force.',
    ] as $key ) {
        expect( $catalogue[ $key ] )->not->toBe( $key, "{$locale}: {$key}" );
    }
} )->with( KANBAN_INERTIA_TRANSLATED_LOCALES );

it( 'pluralizes for 0, 1, and many in each locale', function ( string $locale, array $expected ): void {
    app()->setLocale( $locale );

    $line = ':count order found|:count orders found';

    expect( [
        trans_choice( $line, 0, [ 'count' => 0 ] ),
        trans_choice( $line, 1, [ 'count' => 1 ] ),
        trans_choice( $line, 5, [ 'count' => 5 ] ),
    ] )->toBe( $expected );
} )->with( [
    'en'    => [ 'en', [ '0 orders found', '1 order found', '5 orders found' ] ],
    'es'    => [ 'es', [ '0 pedidos encontrados', '1 pedido encontrado', '5 pedidos encontrados' ] ],
    'fr'    => [ 'fr', [ '0 commande trouvée', '1 commande trouvée', '5 commandes trouvées' ] ],
    'de'    => [ 'de', [ '0 Bestellungen gefunden', '1 Bestellung gefunden', '5 Bestellungen gefunden' ] ],
    'pt_BR' => [ 'pt_BR', [ '0 pedidos encontrados', '1 pedido encontrado', '5 pedidos encontrados' ] ],
    'ja'    => [ 'ja', [ '0 件の注文が見つかりました', '1 件の注文が見つかりました', '5 件の注文が見つかりました' ] ],
    'zh_CN' => [ 'zh_CN', [ '找到 0 个订单', '找到 1 个订单', '找到 5 个订单' ] ],
    'it'    => [ 'it', [ '0 ordini trovati', '1 ordine trovato', '5 ordini trovati' ] ],
] );

it( 'uses all six Arabic plural forms', function (): void {
    app()->setLocale( 'ar' );

    $line = ':count order found|:count orders found';

    expect( collect( [ 0, 1, 2, 3, 11, 100 ] )->map( fn ( int $count ): string => trans_choice( $line, $count, [ 'count' => $count ] ) )->all() )
        ->toBe( [
            'لم يُعثر على أي طلب.',
            'عُثر على طلب واحد.',
            'عُثر على طلبين.',
            'عُثر على 3 طلبات.',
            'عُثر على 11 طلبًا.',
            'عُثر على 100 طلب.',
        ] );
} );
