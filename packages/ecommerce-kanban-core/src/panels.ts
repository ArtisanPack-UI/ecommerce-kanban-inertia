/**
 * Types of the card slide-out, the automations panel and the card widget
 * picker, and of the board's sync answers.
 *
 * The server builds them in `Inertia\Presenters\CardDrawerPresenter`,
 * `AutomationsPanelPresenter` and `WidgetPickerPresenter`, and in
 * `Http\Controllers\BoardSyncController`, as ecommerce-kanban-livewire's
 * `CardDetail`, `AutomationsPanel`, `WidgetPicker` and `SyncsBoard` render
 * them.
 *
 * @since 1.0.0
 */

import type { KanbanCard, KanbanDragMessages, KanbanOption, KanbanWidgetTone } from './boards';
import type { KanbanToast } from './types';

/**
 * A payment or fulfillment badge in the slide-out.
 *
 * @since 1.0.0
 */
export interface KanbanOrderState {
  /** The state, translated, such as `Paid`. */
  label: string;
  tone: KanbanWidgetTone;
  /** The tone's design-system color. */
  color: string;
  /** The tone's icon, if any. */
  icon: string | null;
  /** Screen-reader text for a non-neutral tone, so it isn't told by color alone. */
  toneText: string | null;
}

/**
 * An entry in the slide-out's "Recent activity" timeline.
 *
 * @since 1.0.0
 */
export interface KanbanTimelineEntry {
  id: number;
  /** The entry in words. Boards the viewer may not see are never named. */
  text: string;
  /** The date, formatted for the locale. */
  date: string;
  dateIso: string | null;
  /** The marker's icon; null draws a plain dot. */
  icon: string | null;
  /** The marker's color role: `primary`, `info`, `success`, `warning`, `error` or `neutral`. */
  color: string;
}

/**
 * The order the slide-out shows (`CardDetailPresenter`).
 *
 * @since 1.0.0
 */
export interface KanbanCardDetail {
  orderId: number;
  number: string;
  /** The order status, translated. */
  status: string;
  /** The card's column on this board. */
  column: string | null;
  columnId: number | null;
  customer: string;
  email: string;
  /** A `mailto:` link for a valid email, encoded so it can't add mail headers; null otherwise (show the email as text). */
  emailHref: string | null;
  phone: string | null;
  /** The placed date, formatted for the locale. */
  placedAt: string;
  placedAtIso: string | null;
  /** The shipping address as display lines; empty shows "No shipping address". */
  shipping: string[];
  lines: Array<{
    name: string;
    variant: string | null;
    sku: string | null;
    quantity: number;
    total: string;
  }>;
  /** Subtotal, discount, shipping, tax, total and refunded, as present; `strong` marks the total. */
  totals: Array<{ label: string; value: string; strong: boolean }>;
  payment: KanbanOrderState;
  fulfillment: KanbanOrderState;
  /** The order's other boards the viewer may see, with its column on each. */
  boards: Array<{ board: string; column: string }>;
  /** The latest timeline entries, newest first. */
  timeline: KanbanTimelineEntry[];
  /** The ecommerce admin's order screen ("Open in admin"); null without the admin. */
  adminUrl: string | null;
}

/**
 * The card slide-out's data (`GET` a card's `urls.detail`, or the board
 * page's `cardDetail` for `?card=`).
 *
 * @since 1.0.0
 */
export interface CardDetailResponse {
  detail: KanbanCardDetail;
  /** A change of status or column since the `announced` state sent, for a polite live region; empty otherwise. */
  announcement: string;
  /** Send this back as `?announced=` when reading the card again. */
  announcedState: string;
  can: {
    /** "Move to…" (hands off to the board's dialog). */
    move: boolean;
    /** "Remove from board" (hands off to the board's removal confirmation). */
    remove: boolean;
  };
  /** The active boards the order isn't on that the viewer may add it to; empty hides "Add to another board". */
  addBoards: KanbanOption<number>[];
  urls: {
    /** GET this answer again (add `?announced=`). */
    self: string;
    /** GET a {@link AddColumnsResponse}: `?board=` the chosen board. */
    addColumns: string;
    /** POST an {@link AddToBoardPayload}; answers an {@link AddToBoardResponse}. */
    addToBoard: string;
    move: string | null;
    moveOptions: string | null;
    removal: string | null;
    remove: string | null;
  };
}

/**
 * The columns "Add to board" offers on the chosen board; the first, with an
 * empty id, is that board's automatic entry column. Empty for a board the
 * order can't be added to.
 *
 * @since 1.0.0
 */
export interface AddColumnsResponse {
  columns: KanbanOption<number | ''>[];
}

/**
 * The body of "Add to board".
 *
 * @since 1.0.0
 */
export interface AddToBoardPayload {
  board: number;
  /** A column on that board, or null for its entry column. */
  column?: number | null;
}

/**
 * The JSON answer to "Add to board". Validation errors come back on `board`
 * and `column`.
 *
 * @since 1.0.0
 */
export interface AddToBoardResponse {
  status: 'added' | 'unchanged' | 'rejected';
  message: string;
  orderId?: number;
}

/**
 * An automation's row in the panel.
 *
 * @since 1.0.0
 */
export interface KanbanAutomationRow {
  id: number;
  /** The trigger's label, or "Unavailable trigger (key)". */
  trigger: string;
  /** The column it moves from, or "Any column". */
  from: string;
  to: string;
  /** A one-line conditions summary. */
  conditions: string;
  active: boolean;
  /** The admin's edit form; null without the admin or `kanbanBoard.update`. */
  editUrl: string | null;
  /** Null without `kanbanBoard.update`. */
  urls: {
    /** PUT `{ active }`; answers an {@link AutomationWriteResponse}. */
    update: string | null;
    /** GET an {@link AutomationDeletionResponse} when "Delete" is chosen. */
    deletion: string | null;
    /** DELETE `{ token }`; answers an {@link AutomationWriteResponse}. */
    destroy: string | null;
  };
}

/**
 * A group of rows: the whole board (`board`), or "Into this column" (`into`)
 * and "Out of this column" (`out`).
 *
 * @since 1.0.0
 */
export interface KanbanAutomationGroup {
  key: 'board' | 'into' | 'out';
  heading: string | null;
  /** The empty state's text. */
  empty: string;
  rows: KanbanAutomationRow[];
}

/**
 * The automations panel's data (`GET` the board's or a column's
 * `urls.automations`).
 *
 * @since 1.0.0
 */
export interface AutomationsPanelResponse {
  title: string;
  columnId: number | null;
  groups: KanbanAutomationGroup[];
  /** Whether the viewer may switch and delete automations. */
  canUpdate: boolean;
  /** The admin's "Add automation" form; null without the admin or `kanbanBoard.update`. */
  addUrl: string | null;
}

/**
 * What an automation's delete confirmation shows, with the one-time token
 * to send.
 *
 * @since 1.0.0
 */
export interface AutomationDeletionResponse extends KanbanAutomationRow {
  token: string;
}

/**
 * The JSON answer to switching or deleting an automation.
 *
 * @since 1.0.0
 */
export interface AutomationWriteResponse {
  status: 'saved' | 'removed' | 'unchanged' | 'expired';
  message: string;
  automationId?: number;
  active?: boolean;
}

/**
 * A widget in the picker's list, as the page edits it.
 *
 * @since 1.0.0
 */
export interface KanbanWidgetEntry {
  key: string;
  config: Record<string, unknown>;
}

/**
 * A widget setting's field.
 *
 * @since 1.0.0
 */
export interface KanbanWidgetField {
  name: string;
  /** `text`, `textarea`, `number`, `boolean` or `select` when `supported`. */
  type: string;
  label: string;
  help: string | null;
  required: boolean;
  options: KanbanOption<string>[];
  /** False for a setting the picker has no control for: it is kept as stored. */
  supported: boolean;
}

/**
 * A registered card widget.
 *
 * @since 1.0.0
 */
export interface KanbanWidgetCatalogEntry {
  key: string;
  /** The store's label for it first, else its own. */
  label: string;
  /** The package that provides it, such as `ecommerce`. */
  provider: string;
  fields: KanbanWidgetField[];
}

/**
 * A row of the picker's list.
 *
 * @since 1.0.0
 */
export interface KanbanWidgetRow {
  key: string;
  label: string;
  provider: string | null;
  /** The widget is no longer installed and will be skipped. */
  missing: boolean;
  fields: KanbanWidgetField[];
}

/**
 * The card widget picker's data (`GET` the board's or a column's
 * `urls.widgets`, and every preview).
 *
 * @since 1.0.0
 */
export interface WidgetPickerResponse {
  title: string;
  /** The column being edited; null for the board default. */
  columnId: number | null;
  /** The list, cleaned: string keys, object config, no repeats. */
  entries: KanbanWidgetEntry[];
  rows: KanbanWidgetRow[];
  catalog: KanbanWidgetCatalogEntry[];
  /** The widgets not in the list yet, for "Add a widget". */
  addOptions: KanbanOption<string>[];
  /** Which list applies, in words. */
  source: string;
  /** A card from the board drawn with the list; null when the board has no card, or the settings aren't valid yet. */
  preview: KanbanCard | null;
  /** The preview is skipped until the settings are valid. */
  previewInvalid: boolean;
  /** Which card the preview uses. */
  previewSource: string;
  /** The widget drag announcements. */
  dragMessages: KanbanDragMessages;
  urls: {
    /** POST a {@link WidgetListPayload} after each change; answers this again. */
    preview: string;
    /** PUT a {@link WidgetListPayload}; validation errors come back on `entries.{index}.config.{name}`. */
    save: string;
  };
}

/**
 * The body of a widget preview or save.
 *
 * @since 1.0.0
 */
export interface WidgetListPayload {
  /** The column, or null for the board default. */
  column: number | null;
  entries: KanbanWidgetEntry[];
}

/**
 * The JSON answer to saving the widget list.
 *
 * @since 1.0.0
 */
export interface WidgetSaveResponse {
  status: 'saved' | 'rejected';
  message: string;
  columnId?: number | null;
}

/**
 * Cards re-read after `card-updated` broadcasts, keyed by order id. With
 * `refresh: true`, reload the board instead.
 *
 * @since 1.0.0
 */
export interface CardRefreshResponse {
  refresh: boolean;
  cards: Record<string, KanbanCard>;
}

/**
 * The body of an automation feedback request: the automation ids the
 * engine broadcast for a card this browser moved.
 *
 * @since 1.0.0
 */
export interface AutomationFeedbackPayload {
  order: number;
  fired: number[];
  failed: number[];
}

/**
 * The answer to an automation feedback request.
 *
 * @since 1.0.0
 */
export interface AutomationFeedbackResponse {
  toast: KanbanToast | null;
}
