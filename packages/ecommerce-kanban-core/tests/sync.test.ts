import { connectionState, diffSignatures, routeBoardEvent } from '../src';
import type { KanbanBoardEvent } from '../src';

const event = (fields: Partial<KanbanBoardEvent>): KanbanBoardEvent => ({
  type: 'card-moved',
  board_id: 3,
  order_id: 12,
  column_id: null,
  from_column_id: 1,
  to_column_id: 2,
  position: 0,
  actor_user_id: 9,
  occurred_at: '2026-12-01T10:00:00+00:00',
  ...fields,
});

const context = { boardId: 3, userId: 7, inFlight: new Set<number>(), dragging: null };

describe('diffSignatures', () => {
  it('reloads the board when its setup changed', () => {
    expect(
      diffSignatures({ shape: 'a', columns: { 1: 'x' } }, { shape: 'b', columns: { 1: 'x' } }),
    ).toEqual({ reload: true, columns: [] });
  });

  it('lists the columns whose cards changed, including new ones', () => {
    expect(
      diffSignatures(
        { shape: 'a', columns: { 1: 'x', 2: '' } },
        { shape: 'a', columns: { 1: 'y', 2: '', 3: '' } },
      ),
    ).toEqual({
      reload: false,
      columns: [1, 3],
    });
  });

  it('finds nothing when nothing changed', () => {
    expect(
      diffSignatures({ shape: 'a', columns: { 1: 'x' } }, { shape: 'a', columns: { 1: 'x' } }),
    ).toEqual({ reload: false, columns: [] });
  });
});

describe('connectionState', () => {
  it('is offline without a network, whatever else', () => {
    expect(
      connectionState({
        online: false,
        subscribed: true,
        socketState: 'connected',
        pollInterval: 30,
      }),
    ).toBe('offline');
  });

  it('is live on a connected channel, or one whose connector reports no state', () => {
    expect(
      connectionState({
        online: true,
        subscribed: true,
        socketState: 'connected',
        pollInterval: 30,
      }),
    ).toBe('live');
    expect(connectionState({ online: true, subscribed: true, pollInterval: 0 })).toBe('live');
  });

  it('polls when the socket is down or there is no channel, and is off without polling', () => {
    expect(
      connectionState({
        online: true,
        subscribed: true,
        socketState: 'unavailable',
        pollInterval: 30,
      }),
    ).toBe('polling');
    expect(connectionState({ online: true, subscribed: false, pollInterval: 30 })).toBe('polling');
    expect(connectionState({ online: true, subscribed: false, pollInterval: 0 })).toBe('off');
  });
});

describe('routeBoardEvent', () => {
  it('ignores other boards and missing events', () => {
    expect(routeBoardEvent(event({ board_id: 4 }), context).action).toBe('ignore');
    expect(routeBoardEvent(null, context).action).toBe('ignore');
  });

  it("ignores the echo of the viewer's own in-flight move, but not someone else's", () => {
    const inFlight = new Set([12]);

    expect(routeBoardEvent(event({ actor_user_id: 7 }), { ...context, inFlight }).action).toBe(
      'ignore',
    );
    expect(routeBoardEvent(event({ actor_user_id: 8 }), { ...context, inFlight }).action).toBe(
      'columns',
    );
  });

  it('re-reads the columns a card event names, once each', () => {
    expect(
      routeBoardEvent(event({ from_column_id: 1, to_column_id: 1, column_id: 2 }), context),
    ).toEqual({
      action: 'columns',
      orderId: 12,
      columnIds: [1, 2],
      cancelDrag: false,
    });
  });

  it('cancels a drag of the card a remote change moved', () => {
    expect(routeBoardEvent(event({}), { ...context, dragging: 12 }).cancelDrag).toBe(true);
    expect(
      routeBoardEvent(event({ type: 'card-added', column_id: 2 }), { ...context, dragging: 12 })
        .cancelDrag,
    ).toBe(false);
  });

  it('re-reads an updated card, and collects automation results', () => {
    expect(routeBoardEvent(event({ type: 'card-updated' }), context).action).toBe('card');
    expect(routeBoardEvent(event({ type: 'card-updated', order_id: null }), context).action).toBe(
      'ignore',
    );
    expect(
      routeBoardEvent(event({ type: 'automation-failed', automation_id: 5 }), context).action,
    ).toBe('feedback');
  });

  it('reloads on a config change or a card event without columns, and ignores unknown types', () => {
    expect(routeBoardEvent(event({ type: 'config-changed', order_id: null }), context).action).toBe(
      'reload',
    );
    expect(
      routeBoardEvent(event({ from_column_id: null, to_column_id: null }), context).action,
    ).toBe('reload');
    expect(routeBoardEvent(event({ type: 'bogus' }), context).action).toBe('ignore');
  });
});
