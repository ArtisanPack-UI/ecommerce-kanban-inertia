/**
 * Client registry contracts.
 *
 * The Livewire board lets satellites render their own card widgets by
 * pointing a widget key at a Blade view. The React and Vue boards render
 * components from these client-side counterparts instead: a satellite (such
 * as a print provider) registers its React or Vue component under the same
 * key its PHP side uses, and the server's props say which keys a card shows.
 *
 * The registries hold any component type, so one contract serves both stacks.
 *
 * @since 1.0.0
 */

/**
 * One registered entry.
 *
 * @since 1.0.0
 */
export interface RegistryEntry<TComponent> {
  /** The entry's key, unique within its registry. */
  key: string;
  /** The React or Vue component that renders it. */
  component: TComponent;
  /** Sort order; lower first. Built-in entries use 10, 20, 30, …; the default is 100. */
  position: number;
}

/**
 * The options an entry is registered with.
 *
 * @since 1.0.0
 */
export interface RegisterOptions {
  /** Sort order; lower first. Defaults to 100. */
  position?: number;
}

/**
 * A keyed, ordered set of components.
 *
 * @since 1.0.0
 */
export interface ClientRegistry<
  TComponent,
  TEntry extends RegistryEntry<TComponent> = RegistryEntry<TComponent>,
  TOptions extends RegisterOptions = RegisterOptions,
> {
  /** Adds an entry, or replaces the one with the same key. */
  register(key: string, component: TComponent, options?: TOptions): void;
  /** Removes an entry. */
  unregister(key: string): void;
  /** Whether an entry is registered. */
  has(key: string): boolean;
  /** One entry, or undefined. */
  get(key: string): TEntry | undefined;
  /** Every entry, by position then key. */
  all(): TEntry[];
}

/**
 * The registries the board hands to the `ap.ecommerceKanban.register` action.
 *
 * @since 1.0.0
 */
export interface EcommerceKanbanRegistries<TComponent> {
  /**
   * Card widget views, keyed by the widget key the engine's
   * `KanbanCardWidgetRegistry` uses: the client side of
   * ecommerce-kanban-livewire's `ap.ecommerceKanbanLivewire.widgetView`
   * filter. A widget with no registered view renders the generic one.
   */
  widgetViews: ClientRegistry<TComponent>;
  /**
   * Page layouts, keyed by the name in the `ecommerceKanban.layout` shared
   * prop (`standalone`, `admin`, or a host's own). A name with no
   * registered layout renders the standalone layout.
   */
  layouts: ClientRegistry<TComponent>;
}

/**
 * Thrown for a registration the registry cannot accept.
 *
 * @since 1.0.0
 */
export class RegistryError extends Error {
  constructor(message: string) {
    super(message);
    this.name = 'RegistryError';
  }
}

const DEFAULT_POSITION = 100;

/**
 * Sorts entries by position, then key, as the PHP registries do.
 *
 * @param a - One entry.
 * @param b - Another entry.
 * @returns The comparison.
 */
function byPosition(a: RegistryEntry<unknown>, b: RegistryEntry<unknown>): number {
  if (a.position !== b.position) {
    return a.position - b.position;
  }

  return a.key < b.key ? -1 : a.key > b.key ? 1 : 0;
}

/**
 * Creates an empty registry.
 *
 * @since 1.0.0
 *
 * @returns The registry.
 */
export function createClientRegistry<TComponent>(): ClientRegistry<TComponent> {
  const entries = new Map<string, RegistryEntry<TComponent>>();

  return {
    register(key, component, options = {}) {
      if ('' === key.trim() || null === component || undefined === component) {
        throw new RegistryError('A registry entry needs a key and a component.');
      }

      entries.set(key, { key, component, position: options.position ?? DEFAULT_POSITION });
    },
    unregister(key) {
      entries.delete(key);
    },
    has(key) {
      return entries.has(key);
    },
    get(key) {
      return entries.get(key);
    },
    all() {
      return [...entries.values()].sort(byPosition);
    },
  };
}

/**
 * Creates the set of registries the board hands to `ap.ecommerceKanban.register`.
 *
 * @since 1.0.0
 *
 * @returns Empty registries.
 */
export function createRegistries<TComponent>(): EcommerceKanbanRegistries<TComponent> {
  return {
    widgetViews: createClientRegistry<TComponent>(),
    layouts: createClientRegistry<TComponent>(),
  };
}
