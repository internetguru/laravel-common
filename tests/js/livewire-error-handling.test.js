import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

let failHandler;
const reload = vi.fn();
const realFetch = window.fetch;

function request(payload = JSON.stringify({ components: [{ calls: [{ method: 'save' }] }] })) {
    window.Livewire.hookCallback({ payload, fail: (handler) => (failHandler = handler) });
}

beforeEach(async () => {
    document.body.innerHTML = `
        <div class="messages-wrapper" data-ig-offline="Offline page" data-ig-online="Online page">
            <template data-ig-toast>
                <div class="toast"><div class="toast-body"></div><button class="btn-close" data-bs-dismiss="toast"></button></div>
            </template>
            <div data-ig-client-toasts></div>
        </div>`;
    window.Livewire = { hook: (name, callback) => (window.Livewire.hookCallback = callback) };
    Object.defineProperty(window, 'location', { value: { reload }, configurable: true });
    vi.spyOn(console, 'warn').mockImplementation(() => {});
    vi.spyOn(console, 'error').mockImplementation(() => {});
    vi.resetModules();
    (await import('../../resources/js/livewire-error-handling.js')).default();
});

afterEach(() => {
    delete window.Livewire;
    window.fetch = realFetch;
    document.body.innerHTML = '';
    reload.mockReset();
    vi.restoreAllMocks();
});

describe('failed Livewire request', () => {
    it('keeps the page and says the connection is lost when the request never reached the server', () => {
        request();

        failHandler({ status: 503, content: null, preventDefault: () => {} });

        expect(reload).not.toHaveBeenCalled();
        expect(document.querySelector('[data-testid=watch-notice]').textContent).toContain('Offline page');
    });

    it.each([419, 500])('ignores a %i of a request that only says a notice was closed', (status) => {
        request(JSON.stringify({ components: [{ calls: [{ method: 'removeMessageQuietly' }] }] }));

        failHandler({ status, content: '<html>CSRF token mismatch.</html>', preventDefault: () => {} });

        expect(reload).not.toHaveBeenCalled();
        expect(document.body.textContent).not.toContain('CSRF');
    });

    it('does not ignore a failed action sent together with a closed notice', () => {
        request(JSON.stringify({ components: [{ calls: [{ method: 'removeMessageQuietly' }] }, { calls: [{ method: 'save' }] }] }));

        failHandler({ status: 419, content: '{"message":"Expired"}', preventDefault: () => {} });

        expect(reload).toHaveBeenCalledTimes(1);
    });

    it('reloads the page for an error without a page to show', () => {
        request();

        failHandler({ status: 401, content: '{"message":"Unauthenticated."}', preventDefault: () => {} });

        expect(reload).toHaveBeenCalledTimes(1);
        expect(document.querySelector('[data-testid=watch-notice]')).toBeNull();
    });

    it.each([404, 502])('keeps the page on a proxy\'s %i while the site restarts', async (status) => {
        window.fetch = vi.fn(async () => ({ ok: false, status, type: 'basic' }));
        request();

        failHandler({ status, content: 'plain text of a proxy', preventDefault: () => {} });

        await vi.waitFor(() => expect(document.querySelector('[data-testid=watch-notice]').textContent).toContain('Offline page'));
        expect(reload).not.toHaveBeenCalled();
    });

    it.each([404, 500])('reloads on a %i without a page to show when the site answers', async (status) => {
        window.fetch = vi.fn(async () => ({ ok: true, status: 200, type: 'basic' }));
        request();

        failHandler({ status, content: '{"message":"Error"}', preventDefault: () => {} });

        await vi.waitFor(() => expect(reload).toHaveBeenCalledTimes(1));
        expect(document.querySelector('[data-testid=watch-notice]')).toBeNull();
    });
});
