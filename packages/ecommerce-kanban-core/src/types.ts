/**
 * Prop types shared by every board page.
 *
 * Each feature area adds the props of its pages in its own module as it is
 * ported. The server builds `ecommerceKanban` in `Support\SharedProps`.
 *
 * @since 1.0.0
 */

/**
 * A toast queued on the server (`Support\Toasts`).
 *
 * @since 1.0.0
 */
export interface KanbanToast {
  title: string;
  description: string | null;
  color: 'success' | 'warning' | 'error' | 'info';
  /** How long (ms) it stays up; the toaster's default when absent. */
  duration?: number;
}

/**
 * The layout a board page renders in (`Support\Layout`).
 *
 * @since 1.0.0
 */
export interface KanbanLayout {
  /**
   * The layout's name: `standalone`, `admin`, or a name a host registered
   * in the `layouts` registry. Draw the standalone layout for a name with
   * nothing registered.
   */
  name: string;
  /** The board picker URL the brand links to; null leaves the brand unlinked. */
  pickerUrl: string | null;
}

/**
 * The `ecommerceKanban` prop shared with every board page.
 *
 * @since 1.0.0
 */
export interface EcommerceKanbanSharedProps {
  /** The app locale, such as `pt_BR`. */
  locale: string;
  /** The locale's text direction. */
  direction: 'ltr' | 'rtl';
  /** The board's route naming. */
  routes: {
    /** The route-name prefix, such as `artisanpack.ecommerce.kanban.`. */
    namePrefix: string;
    /** The board picker URL. */
    base: string;
  };
  /** The layout the page renders in. */
  layout: KanbanLayout;
  /** Toasts to show once, queued by the previous request. */
  toasts: KanbanToast[];
  /** Keys added by the `ap.ecommerceKanbanInertia.sharedProps` filter. */
  [key: string]: unknown;
}

/**
 * The props of a board page: its own props plus the shared ones.
 *
 * @since 1.0.0
 */
export type KanbanPageProps<TProps extends object = Record<string, never>> = TProps & {
  ecommerceKanban: EcommerceKanbanSharedProps;
  errors: Record<string, string>;
};
