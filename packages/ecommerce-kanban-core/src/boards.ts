/**
 * Prop types of the board picker and board pages.
 *
 * The server builds them in `BoardScreenController` and
 * `Inertia\Presenters\*`, as ecommerce-kanban-livewire's `BoardPicker` and
 * `Board` components render them.
 *
 * @since 1.0.0
 */

import type { KanbanPageProps } from './types';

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
 * The board a board page shows.
 *
 * @since 1.0.0
 */
export interface BoardSummary {
  id: number;
  key: string;
  name: string;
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
}

/**
 * A board page's props, with the shared ones.
 *
 * @since 1.0.0
 */
export type BoardsShowPageProps = KanbanPageProps<BoardsShowProps>;
