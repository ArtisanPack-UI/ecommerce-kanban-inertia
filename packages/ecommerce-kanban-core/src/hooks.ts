/**
 * Client hook names for `@artisanpack-ui/hooks-js`.
 *
 * The React and Vue boards fire these with hooks-js's `doAction()` and
 * `applyFilters()`, so satellites and hosts can extend the board from
 * JavaScript the way the `ap.ecommerceKanbanInertia.*` server hooks extend it
 * from PHP. Feature areas add their names here as they are ported.
 *
 * @since 1.0.0
 */

/**
 * The prefix of every client hook name.
 *
 * @since 1.0.0
 */
export const CLIENT_HOOK_PREFIX = 'ap.ecommerceKanban.';

/**
 * The board's client hooks.
 *
 * @since 1.0.0
 */
export const HOOKS = {
  /**
   * Action, fired once before the first board page renders, with the
   * {@link EcommerceKanbanRegistries}. Register card widget views and layouts here.
   */
  register: `${CLIENT_HOOK_PREFIX}register`,

  /**
   * Filter, applied to every board page's props before it renders: `(props, pageName) => props`.
   */
  pageProps: `${CLIENT_HOOK_PREFIX}pageProps`,

  /**
   * Filter, applied to each toast before it is shown: `(toast) => toast | null`.
   */
  toast: `${CLIENT_HOOK_PREFIX}toast`,

  /**
   * Action, fired when a card action that isn't the board's own (`open`,
   * `move`, `remove`) is chosen: `({ event, orderId, columnId, boardId }) => void`.
   */
  cardAction: `${CLIENT_HOOK_PREFIX}cardAction`,

  /**
   * Action, fired when a header button from the `boardToolbar` hook is
   * pressed: `({ event, boardId }) => void`.
   */
  toolbarAction: `${CLIENT_HOOK_PREFIX}toolbarAction`,
} as const;

/**
 * A client hook name.
 *
 * @since 1.0.0
 */
export type EcommerceKanbanHookName = (typeof HOOKS)[keyof typeof HOOKS];
