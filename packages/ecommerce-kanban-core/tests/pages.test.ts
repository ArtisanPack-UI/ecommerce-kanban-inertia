import {
  ECOMMERCE_KANBAN_PAGE_PREFIX,
  EcommerceKanbanPageNotFoundError,
  createPageResolver,
  isEcommerceKanbanPage,
} from '../src';

describe('isEcommerceKanbanPage', () => {
  it.each([
    ['EcommerceKanban/Boards/Show', true],
    ['EcommerceKanban/Boards/Show', true],
    ['EcommerceKanban/', false],
    ['Dashboard', false],
    ['EcommerceKanbanX/Dashboard', false],
  ])('%s → %s', (name, expected) => {
    expect(isEcommerceKanbanPage(name)).toBe(expected);
  });

  it('matches the prefix the controllers use', () => {
    expect(ECOMMERCE_KANBAN_PAGE_PREFIX).toBe('EcommerceKanban/');
  });
});

describe('createPageResolver', () => {
  const BoardsShow = { name: 'BoardsShow' };
  const BoardsIndex = { name: 'BoardsIndex' };

  it('resolves short and full keys, unwrapping default exports', async () => {
    const resolve = createPageResolver<object>({
      'Boards/Show': () => Promise.resolve({ default: BoardsShow }),
      'EcommerceKanban/Boards/Index': () => Promise.resolve(BoardsIndex),
    });

    await expect(resolve('EcommerceKanban/Boards/Show')).resolves.toBe(BoardsShow);
    await expect(resolve('EcommerceKanban/Boards/Index')).resolves.toBe(BoardsIndex);
  });

  it('rejects an unknown page with its name', async () => {
    const resolve = createPageResolver<object>({});

    await expect(resolve('EcommerceKanban/Nope')).rejects.toBeInstanceOf(
      EcommerceKanbanPageNotFoundError,
    );
    await expect(resolve('EcommerceKanban/Nope')).rejects.toMatchObject({
      pageName: 'EcommerceKanban/Nope',
    });
  });

  it('maps import.meta.glob keys under a base folder to page names', async () => {
    const resolve = createPageResolver<object>(
      {
        './pages/Boards/Show.tsx': () => Promise.resolve({ default: BoardsShow }),
        './pages/Boards/Index.vue': () => Promise.resolve({ default: BoardsIndex }),
      },
      { base: './pages/' },
    );

    await expect(resolve('EcommerceKanban/Boards/Show')).resolves.toBe(BoardsShow);
    await expect(resolve('EcommerceKanban/Boards/Index')).resolves.toBe(BoardsIndex);
  });
});
