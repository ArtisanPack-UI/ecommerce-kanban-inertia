<?php

declare( strict_types=1 );

use ArtisanPackUI\EcommerceKanbanInertia\Support\Hooks;

it( 'names every hook under the ap.ecommerceKanbanInertia prefix', function (): void {
    $hooks = ( new ReflectionClass( Hooks::class ) )->getConstants();

    expect( $hooks )->toHaveCount( 11 );

    foreach ( $hooks as $hook ) {
        expect( $hook )->toStartWith( 'ap.ecommerceKanbanInertia.' );
    }
} );

it( 'keeps the Livewire board\'s hook names after the prefix', function (): void {
    $names = array_map(
        static fn ( string $hook ): string => substr( $hook, strlen( 'ap.ecommerceKanbanInertia.' ) ),
        array_values( ( new ReflectionClass( Hooks::class ) )->getConstants() ),
    );

    expect( $names )->toEqualCanonicalizing( [
        'sharedProps',
        'boardUrl',
        'pickerUrl',
        'layout.viteEntries',
        'widgetView',
        'cardActions',
        'filters',
        'boardToolbar',
        'cardClasses',
        'boardRendered',
        'cardMoveFailed',
    ] );
} );
