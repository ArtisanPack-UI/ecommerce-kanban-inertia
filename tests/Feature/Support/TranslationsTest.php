<?php

declare( strict_types=1 );

use ArtisanPackUI\EcommerceKanbanInertia\Support\Translations;

/**
 * A string from a locale's catalogue.
 *
 * @param  string  $locale  The locale.
 * @param  string  $key     The key.
 *
 * @return string
 */
function catalogueLine( string $locale, string $key ): string
{
    return json_decode( (string) file_get_contents( dirname( __DIR__, 3 ) . '/lang/' . $locale . '.json' ), true )[ $key ];
}

it( 'builds the locale\'s catalogue from the board\'s keys', function (): void {
    $catalogue = Translations::catalogue( 'de' );

    expect( $catalogue['Kanban boards'] )->toBe( catalogueLine( 'de', 'Kanban boards' ) )
        ->and( count( $catalogue ) )->toBeGreaterThan( 200 );
} );

it( 'leaves English out: every value is its key', function (): void {
    expect( Translations::catalogue( 'en' ) )->toBe( [] )
        ->and( Translations::json( 'en' ) )->toBe( '{}' );
} );

it( 'applies a host override from lang/vendor/ecommerce-kanban', function (): void {
    $directory = $this->app->langPath( 'vendor/ecommerce-kanban' );
    @mkdir( $directory, 0777, true );
    file_put_contents( $directory . '/fr.json', json_encode( [ 'Kanban boards' => 'Les tableaux' ] ) );

    app( 'translator' )->setLoaded( [] );
    $this->app['translator']->getLoader()->addJsonPath( $directory );

    try {
        expect( Translations::catalogue( 'fr' )['Kanban boards'] )->toBe( 'Les tableaux' );
    } finally {
        @unlink( $directory . '/fr.json' );
    }
} );

it( 'keeps out strings that are not the board\'s', function (): void {
    expect( Translations::catalogue( 'es' ) )->not->toHaveKey( 'validation.required' );
} );

it( 'encodes the catalogue so it cannot close its script element', function (): void {
    $directory = $this->app->langPath( 'vendor/ecommerce-kanban' );
    @mkdir( $directory, 0777, true );
    file_put_contents( $directory . '/it.json', json_encode( [ 'Kanban boards' => '</script><script>alert(1)</script>' ] ) );
    $this->app['translator']->getLoader()->addJsonPath( $directory );

    try {
        $json = Translations::json( 'it' );

        expect( $json )->not->toContain( '</script>' )
            ->and( json_decode( $json, true )['Kanban boards'] )->toBe( '</script><script>alert(1)</script>' );
    } finally {
        @unlink( $directory . '/it.json' );
    }
} );

it( 'reports the text direction and HTML lang of a locale', function ( string $locale, string $direction, string $lang ): void {
    expect( Translations::direction( $locale ) )->toBe( $direction )
        ->and( Translations::htmlLang( $locale ) )->toBe( $lang );
} )->with( [
    'English'              => [ 'en', 'ltr', 'en' ],
    'Arabic'               => [ 'ar', 'rtl', 'ar' ],
    'Hebrew with a region' => [ 'he_IL', 'rtl', 'he-IL' ],
    'Brazilian Portuguese' => [ 'pt_BR', 'ltr', 'pt-BR' ],
    'Simplified Chinese'   => [ 'zh_CN', 'ltr', 'zh-CN' ],
] );
