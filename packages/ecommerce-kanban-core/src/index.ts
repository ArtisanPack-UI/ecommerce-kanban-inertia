/**
 * @artisanpack-ui/ecommerce-kanban-core
 *
 * Shared code for the React and Vue ecommerce kanban boards: prop types,
 * page names and the resolver convention, translations, money helpers,
 * client hook names and the client registry contracts. The board's
 * stylesheet is
 * `@artisanpack-ui/ecommerce-kanban-core/kanban.css`.
 *
 * @since 1.0.0
 */

export {
  ECOMMERCE_KANBAN_PAGE_PREFIX,
  EcommerceKanbanPageNotFoundError,
  createPageResolver,
  isEcommerceKanbanPage,
} from './pages';
export type { PageLoader, PageResolverOptions } from './pages';

export {
  TRANSLATIONS_ELEMENT_ID,
  __,
  choose,
  getLocale,
  loadTranslations,
  makeReplacements,
  pluralIndex,
  setTranslations,
  trans_choice,
} from './i18n';
export type { Replacements } from './i18n';

export {
  InvalidAmountError,
  MINUS,
  PERCENT_SCALE,
  formatMoney,
  fromDecimal,
  subunit,
  toDecimal,
  toMajor,
  toMinor,
} from './money';

export { CLIENT_HOOK_PREFIX, HOOKS } from './hooks';
export type { EcommerceKanbanHookName } from './hooks';

export { RegistryError, createClientRegistry, createRegistries } from './registry';
export type {
  ClientRegistry,
  EcommerceKanbanRegistries,
  RegisterOptions,
  RegistryEntry,
} from './registry';

export type {
  EcommerceKanbanSharedProps,
  KanbanLayout,
  KanbanPageProps,
  KanbanToast,
} from './types';

export type {
  AddOrderPayload,
  AssignmentResponse,
  BoardEdit,
  BoardEditColumn,
  BoardPickerBoard,
  BoardSummary,
  BoardsIndexPageProps,
  BoardsIndexProps,
  BoardsShowPageProps,
  BoardsShowProps,
  ColumnCardsResponse,
  ColumnDeletionResponse,
  ColumnForm,
  ColumnWriteResponse,
  DeleteColumnPayload,
  FilterOptionsResponse,
  KanbanAction,
  KanbanCard,
  KanbanColumn,
  KanbanDragMessages,
  KanbanFilterControl,
  KanbanFilterValues,
  KanbanFilters,
  KanbanOption,
  KanbanSwitcherBoard,
  KanbanWidget,
  KanbanWidgetTone,
  MoveCardPayload,
  MoveCardResponse,
  MoveOptionsResponse,
  MovePosition,
  OrderSearchResponse,
  RemovalResponse,
  ReorderColumnsPayload,
} from './boards';
