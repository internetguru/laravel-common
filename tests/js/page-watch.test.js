import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

let pageWatch;
let ownChange;
let component;
let server;

// The server's side of watchCheck: the state the page was rendered with, and the current one
function serve(current) {
    server.current = current;
}

async function mountWatcher() {
    component = pageWatch({ interval: 15 });
    component.$wire = {
        watchCheck: vi.fn(async () => ({ changed: server.current !== server.rendered, fingerprint: server.current })),
        watchReload: vi.fn(async () => {}),
    };
    component.init();
}

const reloaded = () => component.$wire.watchReload.mock.calls.length > 0;

beforeEach(async () => {
    vi.resetModules();
    sessionStorage.clear();
    document.body.innerHTML = '<div class="messages-wrapper"><div data-ig-client-toasts></div></div>';
    ({ default: pageWatch, ownChange } = await import('../../resources/js/page-watch.js'));
    server = { rendered: 'a', current: 'a' };
    await mountWatcher();
});

afterEach(() => {
    component.destroy();
});

describe('ownChange', () => {
    it('returns what the action returns', async () => {
        expect(await ownChange(async () => 'saved')).toBe('saved');
    });

    it('takes the state the action leaves for no change', async () => {
        await ownChange(async () => serve('b'));

        await component.check();

        expect(reloaded()).toBe(false);
    });

    it('stays quiet over a second own change', async () => {
        await ownChange(async () => serve('b'));
        await ownChange(async () => serve('c'));

        await component.check();

        expect(reloaded()).toBe(false);
    });

    it('updates the page for a change made elsewhere afterwards', async () => {
        await ownChange(async () => serve('b'));
        serve('c');

        await component.check();

        expect(reloaded()).toBe(true);
    });

    it('runs the action before any request', async () => {
        const calls = [];
        component.$wire.watchCheck.mockImplementation(async () => {
            calls.push('check');
            return { changed: server.current !== server.rendered, fingerprint: server.current };
        });

        await ownChange(async () => calls.push('action'));

        expect(calls).toEqual(['action', 'check']);
    });

    it('stays quiet over overlapping own changes, the last one winning', async () => {
        let finishFirst;
        const first = ownChange(() => new Promise((resolve) => { finishFirst = resolve; }).then(() => serve('b')));
        const second = ownChange(async () => serve('c'));
        await second;
        finishFirst();
        await first;

        await component.check();

        expect(reloaded()).toBe(false);
    });

    it('lets the checks go on when the check after the action stalls', async () => {
        vi.useFakeTimers();
        try {
            const done = ownChange(async () => {
                serve('b');
                component.$wire.watchCheck.mockImplementationOnce(() => new Promise(() => {}));
            });
            await vi.advanceTimersByTimeAsync(30000);
            await done;

            await component.check();

            expect(reloaded()).toBe(true);
        } finally {
            vi.useRealTimers();
        }
    });

    it('adopts nothing when the action fails', async () => {
        await expect(ownChange(async () => {
            serve('b');
            throw new Error('offline');
        })).rejects.toThrow('offline');

        await component.check();

        expect(reloaded()).toBe(true);
    });

    it('holds a check while the action runs', async () => {
        let finish;
        const running = ownChange(() => new Promise((resolve) => { finish = resolve; }));
        await vi.waitFor(() => expect(finish).toBeTypeOf('function'));
        serve('b');

        await component.check();
        expect(reloaded()).toBe(false);

        finish();
        await running;
        await component.check();
        expect(reloaded()).toBe(false);
    });

    it('adopts nothing when the check after the action fails', async () => {
        await ownChange(async () => {
            serve('b');
            component.$wire.watchCheck.mockRejectedValueOnce(new Error('offline'));
        });

        await component.check();

        expect(reloaded()).toBe(true);
    });
});

describe('a page that is not reloaded', () => {
    it('says in the console what stopped it', async () => {
        const info = vi.spyOn(console, 'info').mockImplementation(() => {});
        document.body.append(Object.assign(document.createElement('input'), { name: 'note', value: 'secret' }));
        serve('b');

        await component.check();

        expect(reloaded()).toBe(false);
        expect(info).toHaveBeenCalledExactlyOnceWith('The changed page was not reloaded: a changed field: note');
        info.mockRestore();
    });
});
