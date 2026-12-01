import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

let failHandler;
const reload = vi.fn();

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

    it('reloads the page for an error without a page to show', () => {
        request();

        failHandler({ status: 401, content: '{"message":"Unauthenticated."}', preventDefault: () => {} });

        expect(reload).toHaveBeenCalledTimes(1);
        expect(document.querySelector('[data-testid=watch-notice]')).toBeNull();
    });
});
