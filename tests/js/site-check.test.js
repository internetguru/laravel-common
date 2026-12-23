import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const MINUTE = 60_000;
const realFetch = window.fetch;

let siteAnswers;

beforeEach(async () => {
    vi.useFakeTimers();
    window.fetch = vi.fn(async () => ({ ok: false, status: 404, type: 'basic' }));
    vi.resetModules();
    ({ siteAnswers } = await import('../../resources/js/site-check.js'));
});

afterEach(() => {
    window.fetch = realFetch;
    vi.useRealTimers();
});

describe('a client error of the home page', () => {
    it('counts as an answer once it has lasted 30 s', async () => {
        expect(await siteAnswers()).toBe(false);

        vi.advanceTimersByTime(30_000);
        expect(await siteAnswers()).toBe(true);
    });

    it('still counts between the slowest retries of a watcher', async () => {
        await siteAnswers();

        vi.advanceTimersByTime(5 * MINUTE);
        expect(await siteAnswers()).toBe(true);
    });

    it('starts the 30 s again when it was last seen in an earlier restart', async () => {
        await siteAnswers();

        vi.advanceTimersByTime(300 * MINUTE);
        expect(await siteAnswers()).toBe(false);

        vi.advanceTimersByTime(30_000);
        expect(await siteAnswers()).toBe(true);
    });
});
