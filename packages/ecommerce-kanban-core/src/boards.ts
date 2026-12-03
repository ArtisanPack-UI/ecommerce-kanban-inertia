/**
 * Prop types of the board picker and board pages.
 *
 * The server builds them in `BoardScreenController` and
 * `Inertia\Presenters\*`, as ecommerce-kanban-livewire's `BoardPicker` and
 * `Board` components render them.
 *
 * @since 1.0.0
 */

import type { CardDetailResponse } from './panels';
import type { KanbanRealtime, KanbanSignatures } from './sync';
import type { KanbanPageProps, KanbanToast } from './types';

/**
 * One board on the picker (`BoardPickerPresenter::board()`).
 *
 * @since 1.0.0
 */
export interface BoardPickerBoard {
  id: number;
  /** The board's stable key, for `data-ec-kb-board`. */
  key: string;
  name: string;
  description: string | null;
  /** The board's URL; null when the host serves no board pages (render a plain card). */
  url: string | null;
  /** The cards on the board that the engine's card query leaves visible. */
  cardsCount: number;
  /** `cardsCount` as translated text, such as `3 cards`. */
  cardsLabel: string;
  /** Whether this is the board the user opened last ("Last opened"). */
  lastOpened: boolean;
}

/**
 * The board picker's own props (`EcommerceKanban/Boards/Index`).
 *
 * @since 1.0.0
 */
export interface BoardsIndexProps {
  /** The active boards the user may view, in position order. Empty shows the "No boards yet" state. */
  boards: BoardPickerBoard[];
  /** The board the user opened last, if any. */
  lastBoardId: number | null;
  /** Where the empty state's "Create board" button goes; null hides the button. */
  createBoardUrl: string | null;
}

/**
 * The board picker's props, with the shared ones.
 *
 * @since 1.0.0
 */
export type BoardsIndexPageProps = KanbanPageProps<BoardsIndexProps>;

/**
 * An action in a card's menu or the board header (`ActionList`).
 *
 * `open`, `move` and `remove` are the board's own; fire any other `event`
 * through `HOOKS.cardAction` / `HOOKS.toolbarAction`. With both a `url` and
 * an `event`, a plain click fires the event and a modified click follows the
 * link.
 *
 * @since 1.0.0
 */
export interface KanbanAction {
  key: string;
  label: string;
  /** A design-system icon name, such as `o-printer`. */
  icon: string | null;
  url: string | null;
  event: string | null;
}

/**
 * The tone of a card widget.
 *
 * @since 1.0.0
 */
export type KanbanWidgetTone = 'neutral' | 'success' | 'warning' | 'danger' | 'info';

/**
 * One card widget (`WidgetViews::present()`): the engine's payload plus what
 * the generic badge needs.
 *
 * @since 1.0.0
 */
export interface KanbanWidget {
  /** The widget key, such as `payment-status`. */
  key: string;
  /** The `widgetViews` registry key to draw it with; draw the generic badge when nothing is registered. */
  view: string;
  label: string;
  /** The value; the generic badge draws nothing when it is empty. */
  value: string;
  tone: KanbanWidgetTone;
  /** The tone's design-system color: `neutral`, `success`, `warning`, `error` or `info`. */
  color: string;
  /** The tone's icon, if any. */
  toneIcon: string | null;
  /** Screen-reader text for a non-neutral tone, so it isn't told by color alone. */
  toneText: string | null;
  /** The tone icon, then the payload's own icon. */
  icons: string[];
  tooltip: string | null;
  /** The tooltip's element id. */
  tooltipId: string | null;
  /** A safe link (http(s), mailto or relative), if any. */
  href: string | null;
  /** Anything else the widget's payload carries. */
  [key: string]: unknown;
}

/**
 * A card (`CardPresenter`).
 *
 * @since 1.0.0
 */
export interface KanbanCard {
  orderId: number;
  columnId: number;
  /** The prefix of the card's element ids, such as `ec-kb-card-12`. */
  idPrefix: string;
  number: string;
  customer: string;
  /** The placed date, formatted for the locale. */
  placedAt: string;
  placedAtIso: string | null;
  widgets: KanbanWidget[];
  /** The card's accessible name. */
  label: string;
  /** Extra classes from the `cardClasses` hook. */
  classes: string[];
  actions: KanbanAction[];
  /** The card's endpoints; null for what the user may not do. */
  urls: {
    /** GET the slide-out's {@link CardDetailResponse} (the `open` action). Null on a widget preview. */
    detail: string | null;
    /** POST a {@link MoveCardPayload}. */
    move: string | null;
    /** GET the "Move to…" dialog's {@link MoveOptionsResponse} (`?column=` picks the target). */
    moveOptions: string | null;
    /** GET a {@link RemovalResponse} when "Remove from board" opens. */
    removal: string | null;
    /** DELETE with the removal's `token`. */
    remove: string | null;
  };
}

/**
 * A column (`BoardPresenter::presentColumns()`).
 *
 * @since 1.0.0
 */
export interface KanbanColumn {
  id: number;
  label: string;
  /** A `#rrggbb` color, or null. */
  color: string | null;
  icon: string | null;
  wipLimit: number | null;
  /** Every card in the column (the WIP count), hidden ones included. */
  count: number;
  /** The cards matching the filters; null when no filter is set. */
  matching: number | null;
  /** Whether moving a card in changes the order's status to cancelled, refunded or failed (ask first). */
  exit: boolean;
  /** The column's order status, translated, for the exit confirmation. */
  status: string;
  /** Active automations that run when a card moves in. */
  automations: number;
  /** The first page of matching cards. */
  cards: KanbanCard[];
  hasMore: boolean;
  urls: {
    /** GET a {@link ColumnCardsResponse}; add `limit` and the board's filter parameters. */
    cards: string;
    /** GET the column's {@link AutomationsPanelResponse} ("into" and "out of" this column). */
    automations: string;
    /** GET the column's {@link WidgetPickerResponse}; null without `kanbanBoard.update`. */
    widgets: string | null;
  };
}

/**
 * An option in a select or combobox.
 *
 * @since 1.0.0
 */
export interface KanbanOption<TId extends string | number = string | number> {
  id: TId;
  name: string;
  disabled?: boolean;
  description?: string;
}

/**
 * A satellite filter control (`FilterControls`).
 *
 * @since 1.0.0
 */
export interface KanbanFilterControl {
  /** Its key, sent as `f[key]`. */
  key: string;
  label: string;
  type: 'toggle' | 'select' | 'text';
  options: KanbanOption<string>[];
}

/**
 * The filter bar's values, as the board's query-string parameters.
 *
 * @since 1.0.0
 */
export interface KanbanFilterValues {
  q: string;
  customer: number | null;
  tags: string[];
  products: number[];
  /** `Y-m-d`, or empty. */
  from: string;
  /** `Y-m-d`, or empty. */
  to: string;
  stale: boolean;
  payment: string[];
  fulfillment: string[];
  /** Satellite controls' values, by key. */
  f: Record<string, string>;
}

/**
 * The filter bar's state and options.
 *
 * @since 1.0.0
 */
export interface KanbanFilters {
  values: KanbanFilterValues;
  /** How many filters are set (the date range counts once). */
  active: number;
  /** How many of the filters behind "More filters" are set. */
  more: number;
  payment: KanbanOption<string>[];
  fulfillment: KanbanOption<string>[];
  tags: KanbanOption<string>[];
  /** The selected customer's option, so the combobox names it before a search. */
  customers: KanbanOption<number>[];
  /** The selected products' options. */
  products: KanbanOption<number>[];
  controls: KanbanFilterControl[];
}

/**
 * The drag-and-drop announcements. `{item}`, `{position}`, `{total}` and
 * `{container}` are filled in on the client.
 *
 * @since 1.0.0
 */
export interface KanbanDragMessages {
  instructions: string;
  grabbed: string;
  moved: string;
  movedToContainer: string;
  dropped: string;
  cancelled: string;
  rejected: string;
  reverted: string;
  noContainer: string;
  item: string;
  container: string;
}

/**
 * A board in the header's switcher.
 *
 * @since 1.0.0
 */
export interface KanbanSwitcherBoard {
  id: number;
  name: string;
  url: string | null;
  current: boolean;
}

/**
 * The board a board page shows.
 *
 * @since 1.0.0
 */
export interface BoardSummary {
  id: number;
  key: string;
  name: string;
  description: string | null;
  /** False for a switched-off board, which only people who can edit it open. */
  isActive: boolean;
}

/**
 * A board page's own props (`EcommerceKanban/Boards/Show`).
 *
 * @since 1.0.0
 */
export interface BoardsShowProps {
  board: BoardSummary;
  /** The active boards the user may view, for the switcher. */
  boards: KanbanSwitcherBoard[];
  /** The picker URL ("All boards"). */
  pickerUrl: string | null;
  /** Extra header buttons from the `boardToolbar` hook. */
  toolbar: KanbanAction[];
  /** The `localStorage` key the collapsed columns are kept under. */
  storageKey: string;
  can: {
    /** Move cards (drag-and-drop and "Move to…"). */
    move: boolean;
    /** Edit the board: "Add order", "Remove from board", "Edit board". */
    edit: boolean;
  };
  columns: KanbanColumn[];
  /** Cards matching the filters, for the live region. */
  matchingCards: number;
  totalCards: number;
  /** Cards a column shows at first, and how many more each "Show more" adds. */
  perColumn: number;
  /** The most cards a column shows. */
  maxPerColumn: number;
  filters: KanbanFilters;
  dragMessages: KanbanDragMessages;
  /** "Edit board" mode's data; null without `kanbanBoard.update`. */
  edit: BoardEdit | null;
  /** How the board keeps up with changes made elsewhere. */
  realtime: KanbanRealtime;
  /** The fingerprints the page was rendered with, for the polling fallback. */
  signatures: KanbanSignatures;
  /** The slide-out opened by `?card=` on the board URL; null when none is open (or it couldn't be). */
  cardDetail: CardDetailResponse | null;
  urls: {
    /** GET a {@link FilterOptionsResponse}: `?search=` plus the filter parameters. */
    customers: string;
    products: string;
    /** GET an {@link OrderSearchResponse} (`?q=`); null without `kanbanBoard.update`. */
    orderSearch: string | null;
    /** POST an {@link AddOrderPayload}; null without `kanbanBoard.update`. */
    addOrder: string | null;
    /** GET the whole board's {@link AutomationsPanelResponse}. */
    automations: string;
    /** GET the board default's {@link WidgetPickerResponse}; null without `kanbanBoard.update`. */
    widgets: string | null;
    /** GET the board's {@link KanbanSignatures}, for the polling fallback. */
    poll: string;
    /** GET a {@link CardRefreshResponse}: `?orders[]=` plus the filter parameters. */
    refreshCards: string;
    /** POST an {@link AutomationFeedbackPayload}; answers an {@link AutomationFeedbackResponse}. */
    automationFeedback: string;
  };
}

/**
 * A column's settings form, as the column dialog edits them. Blank uses the
 * sub-status's own value (or no WIP limit).
 *
 * @since 1.0.0
 */
export interface ColumnForm {
  label_override: string;
  /** `#rrggbb`, or blank. */
  color_override: string;
  icon_override: string;
  /** A whole number, or blank. */
  wip_limit: string;
}

/**
 * A column in edit mode.
 *
 * @since 1.0.0
 */
export interface BoardEditColumn {
  id: number;
  /** The sub-status's own label, for the column dialog's title. */
  substatus: string;
  form: ColumnForm;
  urls: {
    /** PUT a {@link ColumnForm}. */
    update: string;
    /** GET a {@link ColumnDeletionResponse} when "Remove column" opens. */
    deletion: string;
    /** DELETE a {@link DeleteColumnPayload}. */
    destroy: string;
  };
}

/**
 * "Edit board" mode's data (`BoardEditPresenter`). Edit mode itself is the
 * page's own state.
 *
 * @since 1.0.0
 */
export interface BoardEdit {
  /** The ecommerce admin's board settings ("Advanced settings"); null without the admin. */
  advancedUrl: string | null;
  /** The sub-statuses no column uses, grouped under their order status, for "Add column". */
  substatusOptions: Array<{ label: string; options: KanbanOption<number>[] }>;
  /** The column drag announcements. */
  dragMessages: KanbanDragMessages;
  columns: BoardEditColumn[];
  urls: {
    /** POST `{ substatus_id }` to add a column. */
    store: string;
    /** PUT a {@link ReorderColumnsPayload}. */
    reorder: string;
  };
}

/**
 * The body of a column reorder: every column id, once, in the new order.
 *
 * @since 1.0.0
 */
export interface ReorderColumnsPayload {
  columns: number[];
}

/**
 * What "Remove column" confirms, with the one-time token to send.
 *
 * @since 1.0.0
 */
export interface ColumnDeletionResponse {
  label: string;
  /** The cards in the column; they need a column to move to. */
  cards: number;
  token: string;
  /** The columns the cards can move to; `exit` ones change the orders' status (confirm with `status`). */
  columns: Array<{ id: number; name: string; exit: boolean; status: string }>;
}

/**
 * The body of "Remove column".
 *
 * @since 1.0.0
 */
export interface DeleteColumnPayload {
  token: string;
  /** Where the column's cards go. */
  move_to?: number | null;
  /** Acknowledges that moving into an exit column changes the orders' status. */
  confirm_exit?: boolean;
}

/**
 * The JSON answer to an edit-mode write.
 *
 * @since 1.0.0
 */
export interface ColumnWriteResponse {
  status: 'added' | 'saved' | 'moved' | 'removed' | 'unchanged' | 'rejected' | 'expired';
  message: string;
  columnId?: number;
}

/**
 * A board page's props, with the shared ones.
 *
 * @since 1.0.0
 */
export type BoardsShowPageProps = KanbanPageProps<BoardsShowProps>;

/**
 * Where a moved card goes.
 *
 * @since 1.0.0
 */
export type MovePosition = 'top' | 'bottom' | 'after' | 'before';

/**
 * The body of a card move.
 *
 * @since 1.0.0
 */
export interface MoveCardPayload {
  column: number;
  position: MovePosition;
  /** The card to place it after, with `position: 'after'`. */
  after_order?: number | null;
  /** The card to place it before, with `position: 'before'`. */
  before_order?: number | null;
  /** Acknowledges a move into an exit column. */
  confirmed?: boolean;
  /** The page is live over Echo and gets automation feedback from the broadcasts; the move skips it. */
  live_feedback?: boolean;
}

/**
 * The JSON answer to a card move. A `confirm` answer (409) carries the move
 * to confirm; send it again with `confirmed: true`.
 *
 * @since 1.0.0
 */
export type MoveCardResponse =
  | {
      status: 'moved';
      message: string;
      orderId: number;
      columnIds: number[];
      /** The automations the move ran, as one toast; null when none ran or with `live_feedback`. */
      toast: KanbanToast | null;
    }
  | { status: 'rejected'; message: string; code: string }
  | {
      status: 'confirm';
      message: string;
      pending: { number: string; column: string; status: string; description: string };
    };

/**
 * The "Move to…" dialog's data.
 *
 * @since 1.0.0
 */
export interface MoveOptionsResponse {
  number: string;
  currentColumnId: number;
  /** The column whose cards are listed. */
  columnId: number;
  /** Every column; the card's own is marked, full ones disabled. */
  columns: KanbanOption<number>[];
  /** The cards it can be placed after. */
  cards: KanbanOption<number>[];
  /** Whether `cards` was cut short. */
  cardsTruncated: boolean;
}

/**
 * A column with its cards, for "Show more" and refreshes.
 *
 * @since 1.0.0
 */
export interface ColumnCardsResponse {
  column: KanbanColumn;
}

/**
 * Customer or product options for the filter bar.
 *
 * @since 1.0.0
 */
export interface FilterOptionsResponse {
  options: KanbanOption<number>[];
}

/**
 * "Add order" search results, and the columns an order can go in (the
 * first, with an empty id, is the automatic entry column).
 *
 * @since 1.0.0
 */
export interface OrderSearchResponse {
  results: Array<{ id: number; name: string; description: string }>;
  columns: KanbanOption<number | ''>[];
}

/**
 * The body of "Add order".
 *
 * @since 1.0.0
 */
export interface AddOrderPayload {
  order: number;
  /** A column id, or null for the entry column. */
  column?: number | null;
}

/**
 * What "Remove from board" confirms, with the one-time token to send.
 *
 * @since 1.0.0
 */
export interface RemovalResponse {
  number: string;
  token: string;
}

/**
 * The JSON answer to "Add order" or "Remove from board".
 *
 * @since 1.0.0
 */
export interface AssignmentResponse {
  status: 'added' | 'removed' | 'unchanged' | 'rejected' | 'expired';
  message: string;
  orderId?: number;
}
