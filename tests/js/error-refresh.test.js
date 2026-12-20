import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const blade = readFileSync(resolve(__dirname, '../../resources/views/errors/page.blade.php'), 'utf8');
const script = blade.match(/<script data-testid="ig-error-refresh">([\s\S]*?)<\/script>/)[1];

const answer = (status) => ({ ok: status >= 200 && status < 300, status, type: 'basic' });
const redirect = () => ({ ok: false, status: 0, type: 'opaqueredirect' });

let location;
let fetch;

// Each check takes the next answer; an Error stands for a network failure
function start(answers) {
    const queue = [...answers];
    location = { href: 'https://example.com/page?x=1', pathname: '/page', search: '?x=1', replace: vi.fn() };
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
    beforeEach(() => vi.useFakeTimers());
    afterEach(() => vi.useRealTimers());

    it('checks the current address without the cache and without following redirects', async () => {
        start([answer(503)]);
        await checks(1);

        expect(fetch).toHaveBeenCalledWith('https://example.com/page?x=1', expect.objectContaining({ cache: 'no-store', redirect: 'manual' }));
    });

    it('waits for a check to answer before the next one', async () => {
        start([answer(503)]);
        fetch.mockImplementation(() => new Promise(() => {}));
        await checks(10);

        expect(fetch).toHaveBeenCalledOnce();
    });

    it('reloads at once when the page answers', async () => {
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
});
