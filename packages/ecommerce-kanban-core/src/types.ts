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
