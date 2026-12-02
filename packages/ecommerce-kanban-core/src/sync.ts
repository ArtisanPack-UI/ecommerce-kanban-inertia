/**
 * Real-time board sync: the types of the board page's `realtime` and
 * `signatures` props and of the engine's broadcasts, and the pure rules the
 * React and Vue `useBoardChannel` share (spec §7.7, D9), as
 * ecommerce-kanban-livewire's board script applies them.
 *
 * With `realtime.echo` and the host's Laravel Echo, the board listens on
 * the private `realtime.channel` for `realtime.event` and routes each
 * broadcast with {@link routeBoardEvent}. Without Echo it polls the board's
 * `urls.poll` every `realtime.poll` seconds (skipping while a card is
 * dragged, a move is in flight, or the tab is hidden) and compares the
 * answer with {@link diffSignatures}. {@link connectionState} says which
 * applies, for the connection indicator.
 *
 * @since 1.0.0
 */

/**
 * The engine's broadcast event types (`KanbanBoardBroadcast::TYPES`).
 *
 * @since 1.0.0
 */
export const BOARD_EVENT_TYPES = [
  'card-added',
  'card-removed',
  'card-moved',
  'card-reordered',
  'card-updated',
  'config-changed',
  'automation-fired',
  'automation-failed',
] as const;

/**
 * An engine broadcast event type.
 *
 * @since 1.0.0
 */
export type KanbanBoardEventType = (typeof BOARD_EVENT_TYPES)[number];

/**
 * The events that re-read the columns they name.
 *
 * @since 1.0.0
 */
export const COLUMN_EVENT_TYPES: readonly KanbanBoardEventType[] = [
  'card-moved',
  'card-reordered',
  'card-added',
  'card-removed',
];

/**
 * The events that cancel a drag of the card they name.
 *
 * @since 1.0.0
 */
export const DRAG_CANCELLING_EVENT_TYPES: readonly KanbanBoardEventType[] = [
  'card-moved',
  'card-reordered',
  'card-removed',
];

/**
 * The body of the engine's `kanbanBoardEvent` broadcast.
 *
 * @since 1.0.0
 */
export interface KanbanBoardEvent {
  type: KanbanBoardEventType | string;
  board_id: number;
  order_id: number | null;
  column_id: number | null;
  from_column_id: number | null;
  to_column_id: number | null;
  position: number | null;
  actor_user_id: number | null;
  /** On `automation-fired` and `automation-failed`. */
  automation_id?: number | null;
  occurred_at: string;
  [key: string]: unknown;
}

/**
 * The board page's `realtime` prop (`Support\Realtime::props()`).
 *
 * @since 1.0.0
 */
export interface KanbanRealtime {
  /** Listen with Echo: `realtime.enabled` is on and the engine broadcasts. */
  echo: boolean;
  /** The private channel's name, for `Echo.private()`, such as `ecommerce.kanban.board.3`. */
  channel: string;
  /** The event to listen for, such as `.kanbanBoardEvent`. */
  event: string;
  /** Seconds between polls without Echo; 0 turns polling off. */
  poll: number;
  /** The viewer's id, to ignore the echo of their own in-flight move. */
  user: number | null;
  /** How long (ms) after a move this browser turns the card's automation broadcasts into a toast. */
  feedbackWindow: number;
  /** The connection indicator's labels, and the announcement when a remote change cancels a drag. */
  messages: {
    live: string;
    polling: string;
    offline: string;
    off: string;
    remoteMove: string;
  };
}

/**
 * The board's fingerprints (`Support\Realtime::signatures()`): `shape` is
 * its setup, `columns` each column's cards by column id (empty for a column
 * without cards).
 *
 * @since 1.0.0
 */
export interface KanbanSignatures {
  shape: string;
  columns: Record<string, string>;
}

/**
 * How the board keeps up: live over Echo, polling, offline, or not at all.
 *
 * @since 1.0.0
 */
export type KanbanConnection = 'live' | 'polling' | 'offline' | 'off';

/**
 * What a poll found: reload the whole board (its setup changed), or re-read
 * these columns.
 *
 * @since 1.0.0
 */
export interface SignatureDiff {
  reload: boolean;
  columns: number[];
}

/**
 * Compares a poll's fingerprints with the ones the page has.
 *
 * @since 1.0.0
 *
 * @param previous - The fingerprints the page has.
 * @param next     - The poll's.
 * @returns Whether to reload the board, and which columns changed.
 */
export function diffSignatures(previous: KanbanSignatures, next: KanbanSignatures): SignatureDiff {
  if (previous.shape !== next.shape) {
    return { reload: true, columns: [] };
  }

  const columns = Object.keys(next.columns)
    .filter((id) => next.columns[id] !== previous.columns[id])
    .map(Number);

  return { reload: false, columns };
}

/**
 * The connection state for the indicator.
 *
 * @since 1.0.0
 *
 * @param options.online       - `navigator.onLine`.
 * @param options.subscribed   - Whether the board channel is subscribed.
 * @param options.socketState  - The Echo connector's connection state, if it reports one (`connected`, …).
 * @param options.pollInterval - `realtime.poll`.
 * @returns The state.
 */
export function connectionState(options: {
  online: boolean;
  subscribed: boolean;
  socketState?: string | null;
  pollInterval: number;
}): KanbanConnection {
  if (!options.online) {
    return 'offline';
  }

  if (
    options.subscribed &&
    (options.socketState === undefined ||
      options.socketState === null ||
      options.socketState === 'connected')
  ) {
    return 'live';
  }

  return options.pollInterval > 0 ? 'polling' : 'off';
}

/**
 * What to do with a broadcast.
 *
 * - `ignore`: not for this board, or the echo of the viewer's own move.
 * - `columns`: re-read `columnIds` (batch them briefly; wait while dragging).
 * - `card`: re-read the card of `orderId` (batch them, then the board's `refreshCards`).
 * - `feedback`: an automation result for `orderId`; collect it if this browser moved the card.
 * - `reload`: reload the board (`config-changed`, or an event naming no column).
 *
 * `cancelDrag` is set when the change moved the card being dragged.
 *
 * @since 1.0.0
 */
export interface BoardEventRoute {
  action: 'ignore' | 'columns' | 'card' | 'feedback' | 'reload';
  orderId: number | null;
  columnIds: number[];
  cancelDrag: boolean;
}

/**
 * Routes a broadcast, as the Livewire board's `remote()` does.
 *
 * @since 1.0.0
 *
 * @param event           - The broadcast's body.
 * @param context.boardId - The board on screen.
 * @param context.userId  - `realtime.user`.
 * @param context.inFlight - Orders whose move this browser is still sending.
 * @param context.dragging - The order of the card being dragged, if any.
 * @returns What to do.
 */
export function routeBoardEvent(
  event: KanbanBoardEvent | null | undefined,
  context: {
    boardId: number;
    userId: number | null;
    inFlight: ReadonlySet<number>;
    dragging: number | null;
  },
): BoardEventRoute {
  const ignore: BoardEventRoute = {
    action: 'ignore',
    orderId: null,
    columnIds: [],
    cancelDrag: false,
  };

  if (!event || Number(event.board_id) !== context.boardId) {
    return ignore;
  }

  const orderId =
    event.order_id === null || event.order_id === undefined ? null : Number(event.order_id);
  const type = event.type as KanbanBoardEventType;

  if (
    orderId !== null &&
    context.inFlight.has(orderId) &&
    context.userId !== null &&
    Number(event.actor_user_id) === context.userId
  ) {
    return { ...ignore, orderId };
  }

  const cancelDrag =
    orderId !== null && context.dragging === orderId && DRAG_CANCELLING_EVENT_TYPES.includes(type);

  if (type === 'card-updated') {
    return { action: orderId === null ? 'ignore' : 'card', orderId, columnIds: [], cancelDrag };
  }

  if (type === 'automation-fired' || type === 'automation-failed') {
    return { action: 'feedback', orderId, columnIds: [], cancelDrag };
  }

  const columnIds = [event.from_column_id, event.to_column_id, event.column_id]
    .filter((id): id is number => id !== null && id !== undefined)
    .map(Number)
    .filter((id, index, ids) => ids.indexOf(id) === index);

  if (COLUMN_EVENT_TYPES.includes(type) && columnIds.length > 0) {
    return { action: 'columns', orderId, columnIds, cancelDrag };
  }

  if (!(BOARD_EVENT_TYPES as readonly string[]).includes(type)) {
    return { ...ignore, orderId };
  }

  return { action: 'reload', orderId, columnIds: [], cancelDrag };
}
