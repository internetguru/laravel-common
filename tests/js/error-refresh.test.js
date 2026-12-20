import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const blade = readFileSync(resolve(__dirname, '../../resources/views/errors/page.blade.php'), 'utf8');
const script = blade.match(/<script data-testid="ig-error-refresh">([\s\S]*?)<\/script>/)[1];

const answer = (status) => ({ ok: status >= 200 && status < 300, status, type: 'basic' });
const redirect = () => ({ ok: false, status: 0, type: 'opaqueredirect' });
const reloadKey = 'ig-error-refresh:/page?x=1';

let location;
let fetch;

// Each check takes the next answer; an Error stands for a network failure
function start(answers) {
    const queue = [...answers];
    location = { href: 'https://example.com/page?x=1#top', pathname: '/page', search: '?x=1', replace: vi.fn() };
    fetch = vi.fn(async () => {
        const next = queue.length > 1 ? queue.shift() : queue[0];
        if (next instanceof Error) {
            throw next;
        }

        return next;
    });
    new Function('location', 'fetch', script)(location, fetch);
}

const checks = (count) => vi.advanceTimersByTimeAsync(count * 5000);

describe('the 503 page background refresh', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        sessionStorage.clear();
    });
    afterEach(() => {
        vi.useRealTimers();
        vi.restoreAllMocks();
    });

    it('checks the home page, not the address that failed, without the cache and without following redirects', async () => {
        start([answer(503)]);
        await checks(1);

        expect(fetch).toHaveBeenCalledWith('/', expect.objectContaining({ cache: 'no-store', redirect: 'manual' }));
    });

    it('gives each check 4 seconds', async () => {
        const timeout = vi.spyOn(AbortSignal, 'timeout');
        start([answer(503)]);
        await checks(1);

        expect(timeout).toHaveBeenCalledWith(4000);
        expect(fetch.mock.calls[0][1].signal).toBeInstanceOf(AbortSignal);
    });

    it('still checks and reloads in a browser without a fetch timeout', async () => {
        const timeout = AbortSignal.timeout;
        AbortSignal.timeout = undefined;
        try {
            start([answer(200)]);
            await checks(1);
        } finally {
            AbortSignal.timeout = timeout;
        }

        expect(fetch.mock.calls[0][1].signal).toBeUndefined();
        expect(location.replace).toHaveBeenCalledWith('/page?x=1');
    });

    it('waits for a check to answer before the next one', async () => {
        start([answer(503)]);
        fetch.mockImplementation(() => new Promise(() => {}));
        await checks(10);

        expect(fetch).toHaveBeenCalledOnce();
    });

    it('reloads at once when the site answers', async () => {
        start([answer(503), answer(200)]);
        await checks(1);
        expect(location.replace).not.toHaveBeenCalled();

        await checks(1);
        expect(location.replace).toHaveBeenCalledWith('/page?x=1');
    });

    it('reloads at once on a redirect', async () => {
        start([redirect()]);
        await checks(1);

        expect(location.replace).toHaveBeenCalledOnce();
    });

    it('reloads on a client error only once it has lasted 30 seconds', async () => {
        start([answer(404)]);
        await checks(6);
        expect(location.replace).not.toHaveBeenCalled();

        await checks(1);
        expect(location.replace).toHaveBeenCalledWith('/page?x=1');
    });

    it('starts the 30 seconds again when the answer changes', async () => {
        start([answer(404), answer(404), answer(404), answer(404), answer(503), answer(404)]);
        await checks(11);
        expect(location.replace).not.toHaveBeenCalled();

        await checks(1);
        expect(location.replace).toHaveBeenCalledOnce();
    });

    it('keeps waiting while the site fails or cannot be reached', async () => {
        for (const failure of [answer(503), answer(502), new Error('offline')]) {
            start([failure]);
            await checks(20);

            expect(location.replace).not.toHaveBeenCalled();
            vi.clearAllTimers();
        }
    });

    it('reloads at most once a minute when the address still fails right after its reload', async () => {
        start([answer(200)]);
        await checks(1);
        expect(sessionStorage.getItem(reloadKey)).not.toBeNull();

        start([answer(200)]);
        expect(sessionStorage.getItem(reloadKey)).toBeNull();
        await vi.advanceTimersByTimeAsync(59000);
        expect(fetch).not.toHaveBeenCalled();

        await vi.advanceTimersByTimeAsync(1000);
        expect(location.replace).toHaveBeenCalledOnce();
    });

    it('checks again when the address fails long after its last reload', async () => {
        sessionStorage.setItem(reloadKey, String(Date.now() - 120000));
        start([answer(200)]);
        await checks(1);

        expect(location.replace).toHaveBeenCalledOnce();
    });
});
