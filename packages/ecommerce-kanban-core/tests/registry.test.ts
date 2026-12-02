import { RegistryError, createClientRegistry, createRegistries } from '../src';

describe('createClientRegistry', () => {
  it('orders entries by position, then key, defaulting to 100', () => {
    const registry = createClientRegistry<string>();

    registry.register('payment', 'Payment', { position: 40 });
    registry.register('zeta', 'Zeta');
    registry.register('alpha', 'Alpha');
    registry.register('items', 'Items', { position: 10 });

    expect(registry.all().map((entry) => entry.key)).toEqual(['items', 'payment', 'alpha', 'zeta']);
    expect(registry.get('zeta')).toEqual({ key: 'zeta', component: 'Zeta', position: 100 });
  });

  it('replaces and removes entries by key', () => {
    const registry = createClientRegistry<string>();

    registry.register('print-status', 'Old');
    registry.register('print-status', 'New', { position: 5 });

    expect(registry.get('print-status')?.component).toBe('New');

    registry.unregister('print-status');

    expect(registry.has('print-status')).toBe(false);
    expect(registry.get('print-status')).toBeUndefined();
  });

  it('refuses an entry without a key or component', () => {
    const registry = createClientRegistry<string | null>();

    expect(() => registry.register(' ', 'X')).toThrow(RegistryError);
    expect(() => registry.register('x', null)).toThrow(RegistryError);
  });
});

describe('createRegistries', () => {
  it('hands out one empty registry per extension point', () => {
    const registries = createRegistries<string>();

    expect(Object.keys(registries)).toEqual(['widgetViews', 'layouts']);
    expect(registries.widgetViews.all()).toEqual([]);
    expect(registries.layouts.all()).toEqual([]);
  });
});
