import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

// Aligned to every retry delay, so the expected check times are whole multiples
const START = 1_800_000;
const MESSAGES = { offline: 'Offline', online: 'Online', stale: 'Stale', updated: 'Updated', reload: 'Reload' };

let clock;
let pageWatch;
let componentWatch;
const handles = [];

const flush = () => vi.advanceTimersByTimeAsync(0);
const seconds = (ms) => (ms - START) / 1000;
const notice = () => document.querySelector('[data-testid=watch-notice]');
const restored = () => document.querySelector('[data-testid=watch-restored]');
const updated = () => document.querySelector('[data-testid=watch-updated]');
// jsdom cannot navigate, so a reload shows as the loop guard it stores right before
const reloaded = () => sessionStorage.getItem('ig-watch-reloaded') === window.location.href;

// What <livewire:ig-messages /> renders around its toasts
function renderMessages({ offline = null, online = null, everywhere = false } = {}) {
    document.body.innerHTML = `
        <div class="messages-wrapper" ${offline ? `data-ig-offline="${offline}"` : ''} ${online ? `data-ig-online="${online}"` : ''} ${everywhere ? 'data-ig-offline-everywhere' : ''}>
            <template data-ig-toast>
                <div class="toast ig-toast ig-toast-warning message-item" role="alert">
                    <div class="d-flex">
                        <div class="toast-body flex-grow-1"></div>
                        <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                    </div>
                </div>
            </template>
            <template data-ig-toast-success>
                <div class="toast ig-toast ig-toast-success message-item" role="alert">
                    <div class="d-flex">
                        <div class="toast-body flex-grow-1"></div>
                        <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                    </div>
                </div>
            </template>
            <template data-ig-toast-info>
                <div class="toast ig-toast ig-toast-info message-item" role="alert">
                    <div class="d-flex">
                        <div class="toast-body flex-grow-1"></div>
                        <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                    </div>
                </div>
            </template>
            <div class="toast-container"><div data-ig-client-toasts></div></div>
        </div>`;
}

function watch({ interval = 15, check = vi.fn(async () => {}) } = {}) {
    handles.push(clock.registerWatcher({ interval, check, messages: MESSAGES }));
    return check;
}

function checkTimes() {
    const times = [];
    const check = vi.fn(async () => {
        times.push(seconds(Date.now()));
    });
    return { check, times };
}

function setProperty(target, name, value) {
    Object.defineProperty(target, name, { value, configurable: true });
}

// Livewire's request interceptors, fired by the test in the order Livewire fires them
function fakeLivewire() {
    const interceptors = [];
    window.Livewire = { interceptRequest: (handler) => interceptors.push(handler) };
    return {
        send(method) {
            const body = JSON.stringify({ components: [{ calls: [{ method }] }] });
            const callbacks = {};
            const hooks = Object.fromEntries(['onSend', 'onResponse', 'onSuccess', 'onRedirect', 'onFailure', 'onError', 'onFinish']
                .map((name) => [name, (callback) => (callbacks[name] ??= []).push(callback)]));
            const controller = new AbortController();
            interceptors.forEach((interceptor) => interceptor({ request: { options: { body }, controller }, ...hooks }));
            const fire = (name, argument) => callbacks[name]?.forEach((callback) => callback(argument));
            fire('onSend');
            return {
                fire,
                cancel: () => controller.abort(),
                succeed(effects = {}) {
                    fire('onSuccess', { json: { components: [{ effects }] } });
                    fire('onFinish');
                },
            };
        },
    };
}

// What the home page answers when a 404 is checked against it; an Error stands for a network failure
function siteAnswer(answer) {
    window.fetch = vi.fn(async () => {
        if (answer instanceof Error) {
            throw answer;
        }
        return { ok: answer >= 200 && answer < 300, status: answer, type: 'basic' };
    });
    return window.fetch;
}

const realFetch = window.fetch;

beforeEach(async () => {
    siteAnswer(200);
    vi.useFakeTimers({ now: START });
    vi.spyOn(Math, 'random').mockReturnValue(0);
    renderMessages();
    vi.resetModules();
    clock = await import('../../resources/js/watch-clock.js');
    pageWatch = (await import('../../resources/js/page-watch.js')).default;
    componentWatch = (await import('../../resources/js/watch.js')).default;
    // jsdom reports the reload it cannot do
    vi.spyOn(console, 'error').mockImplementation(() => {});
});

afterEach(() => {
    handles.splice(0).forEach((handle) => handle.unregister());
    document.body.innerHTML = '';
    sessionStorage.clear();
    setProperty(window, 'scrollY', 0);
    delete document.readyState;
    delete window.Livewire;
    window.fetch = realFetch;
    delete document.hidden;
    delete navigator.onLine;
    vi.useRealTimers();
    vi.restoreAllMocks();
});

describe('schedule', () => {
    it('checks on the interval, and watchers due together in the same tick', async () => {
        const fast = checkTimes();
        const other = checkTimes();
        const slow = checkTimes();
        watch({ check: fast.check });
        watch({ check: other.check });
        watch({ interval: 30, check: slow.check });

        await vi.advanceTimersByTimeAsync(30_000);

        expect(fast.times).toEqual([15, 30]);
        expect(other.times).toEqual([15, 30]);
        expect(slow.times).toEqual([30]);
    });

    it('waits longer after each failed check, and keeps the interval again after a success', async () => {
        const times = [];
        const check = vi.fn(async () => {
            times.push(seconds(Date.now()));
            if (times.length <= 3) {
                throw new Error('Server error');
            }
        });
        watch({ check });

        await vi.advanceTimersByTimeAsync(135_000);

        expect(times).toEqual([15, 30, 60, 120, 135]);
        expect(notice()).toBeNull();
    });

    it('counts a check that hangs for 30 s as failed', async () => {
        const check = watch({ check: vi.fn(() => new Promise(() => {})) });

        await vi.advanceTimersByTimeAsync(59_000);
        expect(check).toHaveBeenCalledTimes(1);

        await vi.advanceTimersByTimeAsync(1_000);
        expect(check).toHaveBeenCalledTimes(2);
    });

    it('checks a hidden page ten times less often', async () => {
        setProperty(document, 'hidden', true);
        const check = watch();

        await vi.advanceTimersByTimeAsync(149_000);
        expect(check).not.toHaveBeenCalled();

        await vi.advanceTimersByTimeAsync(1_000);
        expect(check).toHaveBeenCalledTimes(1);
    });

    it('checks nothing while offline', async () => {
        setProperty(navigator, 'onLine', false);
        const check = watch();

        await vi.advanceTimersByTimeAsync(60_000);

        expect(check).not.toHaveBeenCalled();
    });
});

describe('checking now', () => {
    it('makes one check of a focus and a visibility change arriving together', async () => {
        const check = watch();

        window.dispatchEvent(new Event('focus'));
        document.dispatchEvent(new Event('visibilitychange'));
        await vi.advanceTimersByTimeAsync(2_000);

        expect(check).toHaveBeenCalledTimes(1);
    });

    it('still makes an explicit check asked for right after another, a moment later', async () => {
        const check = watch();

        clock.checkAll();
        clock.checkAll();
        await flush();
        expect(check).toHaveBeenCalledTimes(1);

        await vi.advanceTimersByTimeAsync(1_000);
        expect(check).toHaveBeenCalledTimes(2);
    });

    it('makes a check asked for while one runs once that one ends', async () => {
        let finish;
        const check = watch({ check: vi.fn(() => new Promise((resolve) => (finish = resolve))) });
        clock.checkAll();
        await flush();

        await vi.advanceTimersByTimeAsync(1_000);
        window.dispatchEvent(new Event('ig-watch:check'));
        await flush();
        expect(check).toHaveBeenCalledTimes(1);

        finish();
        await flush();
        expect(check).toHaveBeenCalledTimes(2);
    });
});

describe('refusing', () => {
    const refusing = (status) => vi.fn(async () => Promise.reject({ status }));

    it.each([401, 403, 404, 410, 419])('reloads at once on %i and stops watching', async (status) => {
        const stopped = vi.fn();
        window.addEventListener('ig-watch:stopped', stopped);
        const check = watch({ check: refusing(status) });

        clock.checkAll();
        await flush();

        expect(reloaded()).toBe(true);
        expect(notice()).toBeNull();
        expect(stopped).toHaveBeenCalledTimes(1);
        await vi.advanceTimersByTimeAsync(600_000);
        window.dispatchEvent(new Event('ig-watch:check'));
        await flush();
        expect(check).toHaveBeenCalledTimes(1);
        window.removeEventListener('ig-watch:stopped', stopped);
    });

    it('checks the home page on a 404 only, once for watchers sharing a request', async () => {
        const fetch = siteAnswer(200);
        watch({ check: refusing(404) });
        watch({ check: refusing(404) });

        clock.checkAll();
        await flush();

        expect(fetch).toHaveBeenCalledOnce();
        expect(fetch).toHaveBeenCalledWith('/', expect.objectContaining({ cache: 'no-store', redirect: 'manual' }));
        expect(reloaded()).toBe(true);
    });

    it('trusts a 404 when the home page redirects', async () => {
        window.fetch = vi.fn(async () => ({ ok: false, status: 0, type: 'opaqueredirect' }));
        watch({ check: refusing(404) });

        clock.checkAll();
        await flush();

        expect(reloaded()).toBe(true);
    });

    it.each([503, 502, new Error('unreachable')])('keeps the page over a 404 while the home page fails (%s), and recovers', async (answer) => {
        siteAnswer(answer);
        let restarting = true;
        watch({ check: vi.fn(async () => restarting ? Promise.reject({ status: 404 }) : undefined) });

        await vi.advanceTimersByTimeAsync(105_000);
        expect(reloaded()).toBe(false);
        expect(notice().textContent).toContain('Offline');

        restarting = false;
        await vi.advanceTimersByTimeAsync(15_000);
        expect(reloaded()).toBe(false);
        expect(notice()).toBeNull();
        expect(restored().textContent).toContain('Online');
    });

    it('reloads on a 404 once the home page has answered the same for 30 s', async () => {
        siteAnswer(404);
        watch({ check: refusing(404) });

        await vi.advanceTimersByTimeAsync(30_000);
        expect(reloaded()).toBe(false);

        await vi.advanceTimersByTimeAsync(30_000);
        expect(reloaded()).toBe(true);
    });

    it('starts the 30 s again after another failure in between', async () => {
        siteAnswer(404);
        const statuses = [404, 503, 404];
        const check = watch({ check: vi.fn(async () => Promise.reject({ status: statuses.shift() ?? 503 })) });

        await vi.advanceTimersByTimeAsync(120_000);

        expect(check.mock.calls.length).toBeGreaterThanOrEqual(3);
        expect(reloaded()).toBe(false);
    });

    it('does not reload another page the user went to while the home page was checked', async () => {
        let answer;
        window.fetch = vi.fn(() => new Promise((resolve) => (answer = resolve)));
        watch({ check: refusing(404) });
        clock.checkAll();
        await flush();

        handles.splice(0).forEach((handle) => handle.unregister());
        answer({ ok: true, status: 200, type: 'basic' });
        await flush();

        expect(reloaded()).toBe(false);
    });

    it('reloads over an edit and in a hidden tab', async () => {
        setProperty(document, 'hidden', true);
        document.body.append(Object.assign(document.createElement('input'), { defaultValue: 'a', value: 'b' }));
        watch({ check: refusing(401) });

        clock.checkAll();
        await flush();

        expect(reloaded()).toBe(true);
    });

    it('reacts once when watchers sharing a request are all refused', async () => {
        const stopped = vi.fn();
        window.addEventListener('ig-watch:stopped', stopped);
        watch({ check: refusing(403) });
        watch({ check: refusing(403) });

        clock.checkAll();
        await flush();

        expect(stopped).toHaveBeenCalledTimes(1);
        window.removeEventListener('ig-watch:stopped', stopped);
    });

    it('shows the changed notice instead of reloading again right after its own reload', async () => {
        sessionStorage.setItem('ig-watch-reloaded', window.location.href);
        watch({ check: refusing(403) });

        clock.checkAll();
        await flush();

        expect(notice().textContent).toContain('Stale');
        expect(notice().querySelector('.toast-body button').textContent).toBe('Reload');
    });

    it('shows the changed notice however late the first check after its own reload comes, as in a hidden tab', async () => {
        sessionStorage.setItem('ig-watch-reloaded', window.location.href);
        setProperty(document, 'hidden', true);
        watch({ check: refusing(419) });

        await vi.advanceTimersByTimeAsync(300_000);

        expect(notice().textContent).toContain('Stale');
    });

    it('keeps the guard until every watcher succeeded since its own reload', async () => {
        sessionStorage.setItem('ig-watch-reloaded', window.location.href);
        watch();
        watch({ interval: 30, check: refusing(403) });

        await vi.advanceTimersByTimeAsync(30_000);

        expect(notice().textContent).toContain('Stale');
    });

    it('treats a redirect answering a background check as a refusal', async () => {
        const livewire = fakeLivewire();
        watch();
        const request = livewire.send('watchCheck');

        const preventDefault = vi.fn();
        request.fire('onResponse', { response: { redirected: true } });
        request.fire('onRedirect', { preventDefault });

        expect(preventDefault).toHaveBeenCalled();
        expect(reloaded()).toBe(true);
    });

    it('reloads again once a check after its own reload succeeded', async () => {
        sessionStorage.setItem('ig-watch-reloaded', window.location.href);
        let refused = false;
        watch({ check: vi.fn(async () => refused ? Promise.reject({ status: 401 }) : undefined) });

        clock.checkAll();
        await flush();
        expect(sessionStorage.getItem('ig-watch-reloaded')).toBeNull();

        refused = true;
        await vi.advanceTimersByTimeAsync(15_000);
        expect(reloaded()).toBe(true);
        expect(notice()).toBeNull();
    });

    it('waits for the connection before reloading', async () => {
        watch({ check: vi.fn(async () => {
            setProperty(navigator, 'onLine', false);
            return Promise.reject({ status: 401 });
        }) });

        clock.checkAll();
        await flush();
        expect(reloaded()).toBe(false);

        setProperty(navigator, 'onLine', true);
        window.dispatchEvent(new Event('online'));
        expect(reloaded()).toBe(true);
    });
});

describe('watcher toast', () => {
    it('shows after 2 s offline, then hides, says the connection is back and checks at once', async () => {
        const check = watch();

        window.dispatchEvent(new Event('offline'));
        await vi.advanceTimersByTimeAsync(1_999);
        expect(notice()).toBeNull();
        await vi.advanceTimersByTimeAsync(1);
        expect(notice().textContent).toContain('Offline');

        window.dispatchEvent(new Event('online'));
        await flush();
        expect(notice()).toBeNull();
        expect(restored().textContent).toContain('Online');
        expect(restored().classList).toContain('ig-toast-success');
        expect(check).toHaveBeenCalledTimes(1);
    });

    it('says nothing about a drop shorter than 2 s', async () => {
        watch();

        window.dispatchEvent(new Event('offline'));
        await vi.advanceTimersByTimeAsync(1_000);
        window.dispatchEvent(new Event('online'));
        await vi.advanceTimersByTimeAsync(5_000);

        expect(notice()).toBeNull();
        expect(restored()).toBeNull();
    });

    it('closes the restored toast on its own after 8 s', async () => {
        watch();
        window.dispatchEvent(new Event('offline'));
        await vi.advanceTimersByTimeAsync(2_000);
        window.dispatchEvent(new Event('online'));

        await vi.advanceTimersByTimeAsync(7_999);
        expect(restored()).not.toBeNull();
        await vi.advanceTimersByTimeAsync(1);
        expect(restored()).toBeNull();
    });

    it('says the connection is back even after the lost toast was closed', async () => {
        watch();
        window.dispatchEvent(new Event('offline'));
        await vi.advanceTimersByTimeAsync(2_000);
        notice().querySelector('.btn-close').click();

        window.dispatchEvent(new Event('online'));

        expect(notice()).toBeNull();
        expect(restored().textContent).toContain('Online');
    });

    it('shows nothing on a page without a watcher when going offline', async () => {
        renderMessages({ offline: 'Offline page', online: 'Online page' });

        window.dispatchEvent(new Event('offline'));
        await vi.advanceTimersByTimeAsync(5_000);

        expect(notice()).toBeNull();
    });

    it('shows on a page without a watcher when the messages component asks for every page', async () => {
        renderMessages({ offline: 'Offline page', online: 'Online page', everywhere: true });

        window.dispatchEvent(new Event('offline'));
        await vi.advanceTimersByTimeAsync(2_000);
        expect(notice().textContent).toContain('Offline page');

        window.dispatchEvent(new Event('online'));
        expect(notice()).toBeNull();
        expect(restored().textContent).toContain('Online page');
    });

    it('shows at once on a page asking for every page that loads offline', async () => {
        renderMessages({ offline: 'Offline page', everywhere: true });
        setProperty(navigator, 'onLine', false);

        vi.resetModules();
        await import('../../resources/js/watch-clock.js');

        expect(notice().textContent).toContain('Offline page');
    });

    it('keeps the toast once no watcher runs on a page asking for every page', () => {
        renderMessages({ offline: 'Offline page', everywhere: true });
        setProperty(navigator, 'onLine', false);
        const handle = clock.registerWatcher({ interval: 15, check: vi.fn(), messages: MESSAGES });

        handle.unregister();

        expect(notice().textContent).toContain('Offline');
    });

    it('shows at once when a watcher starts offline, and hides once none runs', () => {
        setProperty(navigator, 'onLine', false);
        const handle = clock.registerWatcher({ interval: 15, check: vi.fn(), messages: MESSAGES });
        expect(notice().textContent).toContain('Offline');

        handle.unregister();

        expect(notice()).toBeNull();
    });

    it('shows when checks fail 3 times in a row while online, and says so when one succeeds', async () => {
        let failing = true;
        watch({ check: vi.fn(async () => {
            if (failing) {
                throw new Error('Server unreachable');
            }
        }) });

        await vi.advanceTimersByTimeAsync(45_000);
        expect(notice()).toBeNull();
        await vi.advanceTimersByTimeAsync(60_000);
        expect(notice().textContent).toContain('Offline');

        failing = false;
        await vi.advanceTimersByTimeAsync(15_000);
        expect(notice()).toBeNull();
        expect(restored().textContent).toContain('Online');
    });

    it('shows for a request that failed on a page without a watcher, with the page\'s messages', () => {
        renderMessages({ offline: 'Offline page', online: 'Online page' });

        clock.showConnectionLost();
        expect(notice().textContent).toContain('Offline page');

        window.dispatchEvent(new Event('online'));
        expect(notice()).toBeNull();
        expect(restored().textContent).toContain('Online page');
    });

    it('is a toast of the page\'s own look, shown at once and never shown twice', async () => {
        watch();
        clock.showNotice('Changed');
        window.dispatchEvent(new Event('offline'));
        await vi.advanceTimersByTimeAsync(2_000);

        const toasts = document.querySelectorAll('[data-ig-client-toasts] .toast');
        expect(toasts).toHaveLength(1);
        expect(toasts[0].classList).toContain('show');
        expect(toasts[0].classList).toContain('ig-toast-warning');
        expect(toasts[0].querySelector('[data-bs-dismiss]')).toBeNull();
    });

    it('shows nothing on a page without the messages component', async () => {
        document.body.innerHTML = '';
        watch();

        window.dispatchEvent(new Event('offline'));
        await vi.advanceTimersByTimeAsync(2_000);

        expect(notice()).toBeNull();
    });

    it('stays closed once closed, while going offline shows it again', async () => {
        sessionStorage.setItem('ig-watch-reloaded', window.location.href);
        const check = watch({ check: vi.fn(async () => Promise.reject({ status: 419 })) });
        clock.checkAll();
        await flush();

        notice().querySelector('.btn-close').click();
        expect(notice()).toBeNull();
        await vi.advanceTimersByTimeAsync(60_000);
        expect(check).toHaveBeenCalledTimes(1);
        expect(notice()).toBeNull();

        window.dispatchEvent(new Event('offline'));
        await vi.advanceTimersByTimeAsync(2_000);
        expect(notice().textContent).toContain('Offline');
    });

    it('never replaces a notice that must stay', async () => {
        watch();
        clock.showNotice('Changed');

        window.dispatchEvent(new Event('offline'));
        await vi.advanceTimersByTimeAsync(2_000);
        window.dispatchEvent(new Event('online'));

        expect(notice().textContent).toContain('Changed');
    });
});

describe('reloading unnoticed', () => {
    it('reloads at the top of the page even while the user moves', () => {
        watch();
        window.dispatchEvent(new Event('mousemove'));
        window.dispatchEvent(new Event('focus'));

        expect(clock.canReloadUnnoticed()).toBe(true);
    });

    it('reloads a page being read further down', () => {
        watch();
        setProperty(window, 'scrollY', 200);

        expect(clock.canReloadUnnoticed()).toBe(true);
    });

    it.each([
        ['a typed text', () => Object.assign(document.createElement('input'), { defaultValue: 'a', value: 'b' })],
        ['a chosen file', () => {
            const input = Object.assign(document.createElement('input'), { type: 'file' });
            setProperty(input, 'files', [new File([], 'a.txt')]);
            return input;
        }],
        ['an open modal', () => {
            const modal = Object.assign(document.createElement('div'), { className: 'modal show' });
            modal.getClientRects = () => [{}];
            return modal;
        }],
    ])('never reloads over %s', (_, element) => {
        watch();
        document.body.append(element());

        expect(clock.isEditing()).toBe(true);
        expect(clock.canReloadUnnoticed()).toBe(false);
    });

    it.each([
        ['a ticked checkbox', () => Object.assign(document.createElement('input'), { type: 'checkbox', checked: true })],
        ['a chosen option', () => {
            const select = document.createElement('select');
            select.append(new Option('First', '1'), new Option('Second', '2'));
            select.value = '2';
            return select;
        }],
        ['an open menu', () => {
            const menu = Object.assign(document.createElement('div'), { className: 'dropdown-menu show' });
            menu.getClientRects = () => [{}];
            return menu;
        }],
    ])('reloads over %s', (_, element) => {
        watch();
        document.body.append(element());

        expect(clock.canReloadUnnoticed()).toBe(true);
    });

    it('reloads over selected text', () => {
        watch();
        const text = Object.assign(document.createElement('p'), { textContent: 'Order 123' });
        document.body.append(text);
        window.getSelection().selectAllChildren(text);

        expect(window.getSelection().toString()).toBe('Order 123');
        expect(clock.canReloadUnnoticed()).toBe(true);
        window.getSelection().removeAllRanges();
    });

    it('reloads over a pending Livewire change of a choice only', () => {
        watch();
        const el = document.createElement('form');
        el.setAttribute('wire:id', 'parent');
        el.innerHTML = '<input type="checkbox" wire:model="checks" value="a"><select wire:model.live="form.branch"></select><input wire:model="form.note"><div wire:id="child"><input type="checkbox" wire:model="draft"></div>';
        const component = { name: 'redeem', el, canonical: { checks: [], form: { branch: '', note: '' } } };
        window.Livewire = { all: () => [component] };

        component.reactive = { checks: ['a'], form: { branch: '2', note: '' } };
        expect(clock.unsavedWork()).toBeNull();

        component.reactive.form.note = 'secret';
        expect(clock.unsavedWork()).toBe('a change not sent yet: redeem.form');

        component.canonical = { draft: '' };
        component.reactive = { draft: 'secret' };
        expect(clock.unsavedWork()).toBe('a change not sent yet: redeem.draft');
        delete window.Livewire;
    });

    it('names what it would lose, never its content', () => {
        watch();
        document.body.append(Object.assign(document.createElement('input'), { name: 'charge-note-4', value: 'secret' }));

        expect(clock.unsavedWork()).toBe('a changed field: charge-note-4');
    });

    it('ignores the settings Laravel Debugbar fills in from its script', () => {
        watch();
        const debugbar = document.createElement('div');
        debugbar.className = 'phpdebugbar';
        const theme = document.createElement('select');
        theme.append(new Option('Auto', 'auto'), new Option('Light', 'light'));
        theme.value = 'light';
        debugbar.append(theme, Object.assign(document.createElement('input'), { type: 'checkbox', checked: true }));
        const requests = document.createElement('div');
        requests.className = 'phpdebugbar-widgets-datasets-panel';
        requests.append(Object.assign(document.createElement('input'), { type: 'checkbox', checked: true }));
        document.body.append(debugbar, requests);

        expect(clock.isEditing()).toBe(false);
        expect(clock.wouldDisturb(document.body)).toBe(false);
        expect(clock.canReloadUnnoticed()).toBe(true);
    });

    it('takes a field prefilled through wire:model for untouched until its value changes', async () => {
        watch();
        const field = document.createElement('input');
        field.type = 'datetime-local';
        field.setAttribute('wire:model', 'formData.0');
        document.body.append(field);
        field.value = '2026-11-14T09:30';

        document.dispatchEvent(new Event('livewire:initialized'));
        await vi.advanceTimersByTimeAsync(20);
        expect(clock.isEditing()).toBe(false);

        field.value = '2026-11-15T09:30';
        expect(clock.isEditing()).toBe(true);
    });
});

describe('watch requests', () => {
    const payload = (...methods) => JSON.stringify({ components: [{ calls: methods.map((method) => ({ method })) }] });

    it('are requests made of background calls only', () => {
        expect(clock.isWatchRequest(payload('watchRefresh'))).toBe(true);
        expect(clock.isWatchRequest(payload('$commit', 'watchCheck'))).toBe(true);
        expect(clock.isWatchRequest(payload('watchCheck', 'save'))).toBe(false);
        expect(clock.isWatchRequest(payload())).toBe(false);
        expect(clock.isWatchRequest('not json')).toBe(false);
    });

    it('include an application\'s own background calls once added', () => {
        clock.addWatchMethods('syncStatus');

        expect(clock.isWatchRequest(payload('syncStatus', 'watchCheck'))).toBe(true);
    });
});

describe('page watch', () => {
    const RELOADED_KEY = 'ig-page-watch-reloaded';
    const record = () => JSON.parse(sessionStorage.getItem(RELOADED_KEY));

    beforeEach(() => {
        window.scrollTo = vi.fn();
    });

    function watchPage({ changed = true, fingerprint = 'f1' } = {}) {
        const component = pageWatch({ interval: 15, messages: MESSAGES });
        component.$wire = {
            watchCheck: vi.fn(async () => ({ changed, fingerprint })),
            watchReload: vi.fn(),
        };
        component.init();
        handles.push(component.watcher);
        return component.$wire;
    }

    async function checkNow() {
        clock.checkAll();
        await flush();
    }

    function type() {
        const field = Object.assign(document.createElement('input'), { defaultValue: 'a', value: 'b' });
        document.body.append(field);
        return field;
    }

    function storeReload(values = {}) {
        sessionStorage.setItem(RELOADED_KEY, JSON.stringify({
            path: window.location.pathname, at: Date.now(), fingerprint: 'f1', count: 1, view: { scrollY: 0, sections: [] }, ...values,
        }));
    }

    it('leaves an unchanged page alone and keeps watching', async () => {
        const wire = watchPage({ changed: false });

        await checkNow();
        await vi.advanceTimersByTimeAsync(15_000);

        expect(wire.watchCheck).toHaveBeenCalledTimes(2);
        expect(wire.watchReload).not.toHaveBeenCalled();
        expect(notice()).toBeNull();
    });

    it.each([0, 200])('reloads a changed page scrolled to %i and stops watching, without announcing the stop', async (scrollY) => {
        const stopped = vi.fn();
        window.addEventListener('ig-watch:stopped', stopped);
        const wire = watchPage();
        setProperty(window, 'scrollY', scrollY);

        await checkNow();
        await vi.advanceTimersByTimeAsync(60_000);

        expect(wire.watchReload).toHaveBeenCalledTimes(1);
        expect(wire.watchCheck).toHaveBeenCalledTimes(1);
        expect(stopped).not.toHaveBeenCalled();
        expect(notice()).toBeNull();
        expect(record().view.scrollY).toBe(scrollY);
        window.removeEventListener('ig-watch:stopped', stopped);
    });

    it('shows a notice with Reload instead over an edit, and announces the stop', async () => {
        const stopped = vi.fn();
        window.addEventListener('ig-watch:stopped', stopped);
        const wire = watchPage();
        type();

        await checkNow();

        expect(stopped).toHaveBeenCalledTimes(1);
        window.removeEventListener('ig-watch:stopped', stopped);
        expect(wire.watchReload).not.toHaveBeenCalled();
        expect(notice().textContent).toContain('Stale');
        notice().querySelector('.toast-body button').click();
        expect(wire.watchReload).toHaveBeenCalledTimes(1);
    });

    it('offers the reload again when it fails', async () => {
        const wire = watchPage();
        wire.watchReload.mockRejectedValueOnce({ status: 500 });

        await checkNow();

        expect(record()).toBeNull();
        expect(notice().textContent).toContain('Stale');
        notice().querySelector('.toast-body button').click();
        expect(wire.watchReload).toHaveBeenCalledTimes(2);
    });

    it('returns to the same place with the same sections open, also when the change added one', () => {
        const section = (summary, open) => `<details ${open ? 'open' : ''}><summary>${summary}</summary></details>`;
        storeReload({ view: { scrollY: 340, sections: [['Order', true], ['History', false]] } });
        document.body.insertAdjacentHTML('beforeend', section('New', false) + section('Order', false) + section('History', true));

        watchPage();

        expect([...document.querySelectorAll('details')].map((details) => details.open)).toEqual([false, true, false]);
        expect(window.scrollTo).toHaveBeenCalledWith({ top: 340, behavior: 'instant' });
    });

    it('scrolls again once the page has loaded, unless the user scrolled meanwhile', () => {
        setProperty(document, 'readyState', 'interactive');
        storeReload({ view: { scrollY: 340, sections: [] } });
        watchPage();
        window.dispatchEvent(new Event('load'));
        expect(window.scrollTo).toHaveBeenCalledTimes(2);

        storeReload({ view: { scrollY: 340, sections: [] } });
        watchPage();
        setProperty(window, 'scrollY', 50);
        window.dispatchEvent(new Event('load'));
        expect(window.scrollTo).toHaveBeenCalledTimes(3);
    });

    it.each([
        ['of another page', { path: '/elsewhere' }],
        ['of a reload that never happened', { at: START - 60_000 }],
    ])('ignores a record %s', async (_, values) => {
        storeReload(values);
        const wire = watchPage();

        await checkNow();

        expect(window.scrollTo).not.toHaveBeenCalled();
        expect(wire.watchReload).toHaveBeenCalledTimes(1);
    });

    it('reloads again for another change right after its own reload', async () => {
        storeReload();
        const wire = watchPage({ fingerprint: 'f2' });

        await checkNow();

        expect(wire.watchReload).toHaveBeenCalledTimes(1);
        expect(record()).toMatchObject({ fingerprint: 'f2', count: 2 });
    });

    it.each([
        ['finds the same change', { fingerprint: 'f1' }],
        ['was the third in a row', { fingerprint: 'f0', count: 3 }],
    ])('shows a notice rather than reload again when its own reload %s', async (_, values) => {
        storeReload(values);
        const wire = watchPage();

        await checkNow();

        expect(wire.watchReload).not.toHaveBeenCalled();
        expect(notice().textContent).toContain('Stale');
    });

    describe('while the user acts', () => {
        it('says nothing about a change found during an action that leads to another page', async () => {
            const livewire = fakeLivewire();
            const wire = watchPage();
            const action = livewire.send('processCheckout');

            await checkNow();
            action.succeed({ redirect: '/' });
            await checkNow();
            await vi.advanceTimersByTimeAsync(20_000);

            expect(wire.watchReload).not.toHaveBeenCalled();
            expect(notice()).toBeNull();
        });

        it('drops a change whose check was already under way', async () => {
            const livewire = fakeLivewire();
            const wire = watchPage();
            let answer;
            wire.watchCheck.mockImplementation(() => new Promise((resolve) => (answer = resolve)));

            await checkNow();
            livewire.send('processCheckout').succeed({ redirect: '/' });
            answer({ changed: true, fingerprint: 'f1' });
            await flush();

            expect(wire.watchReload).not.toHaveBeenCalled();
            expect(notice()).toBeNull();
        });

        it.each([
            ['finishes', (action) => action.succeed()],
            ['is cancelled', (action) => action.cancel()],
            ['fails', (action) => {
                action.fire('onFailure', {});
                action.fire('onFinish');
            }],
        ])('checks once the action %s and the user stays', async (_, end) => {
            const livewire = fakeLivewire();
            const wire = watchPage();
            const action = livewire.send('save');
            await checkNow();
            expect(wire.watchCheck).not.toHaveBeenCalled();

            end(action);
            await vi.advanceTimersByTimeAsync(1_000);

            expect(wire.watchReload).toHaveBeenCalledTimes(1);
        });

        it('does not take background calls for an action', async () => {
            const livewire = fakeLivewire();
            const wire = watchPage();
            livewire.send('watchCheck');

            await checkNow();

            expect(wire.watchReload).toHaveBeenCalledTimes(1);
        });

        it('stays quiet while a plain form is sent, and watches again if the user is still there', async () => {
            const wire = watchPage();
            const form = document.createElement('form');
            document.body.append(form);
            form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));

            await checkNow();
            expect(wire.watchCheck).not.toHaveBeenCalled();

            await vi.advanceTimersByTimeAsync(45_000);
            expect(wire.watchReload).toHaveBeenCalledTimes(1);
        });

        it.each([
            ['a script handles', (form) => form.addEventListener('submit', (event) => event.preventDefault())],
            ['opens another tab', (form) => form.setAttribute('target', '_blank')],
            ['closes a dialog', (form) => form.setAttribute('method', 'dialog')],
        ])('keeps watching after a form %s', async (_, prepare) => {
            const wire = watchPage();
            const form = document.createElement('form');
            prepare(form);
            document.body.append(form);
            form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));

            await checkNow();

            expect(wire.watchReload).toHaveBeenCalledTimes(1);
        });
    });
});

describe('component watch', () => {
    function watchComponent({ fingerprints = ['a', 'b'], changed = true, updatedText = 'Updated', staleText = null } = {}) {
        document.body.insertAdjacentHTML('beforeend', '<div wire:id="c1" data-testid="component"><span hidden></span></div>');
        const root = document.querySelector('[data-testid=component]');
        const component = componentWatch({ interval: 15, messages: MESSAGES, updated: updatedText, stale: staleText });
        let rendered = 0;
        component.$el = root.querySelector('span');
        component.$wire = {
            watchedFingerprint: fingerprints[0],
            watchRefresh: vi.fn(async () => {
                rendered++;
                component.$wire.watchedFingerprint = fingerprints[Math.min(rendered, fingerprints.length - 1)];
            }),
            watchHasChanged: vi.fn(async () => changed),
        };
        component.init();
        handles.push(component.watcher);
        return { root, wire: component.$wire };
    }

    async function checkNow() {
        clock.checkAll();
        await flush();
    }

    it('updates in place and says so, every time it changes', async () => {
        const { wire } = watchComponent({ fingerprints: ['a', 'b', 'c'] });

        await checkNow();
        expect(updated().textContent).toContain('Updated');
        expect(updated().classList).toContain('ig-toast-info');

        await vi.advanceTimersByTimeAsync(15_000);
        expect(wire.watchRefresh).toHaveBeenCalledTimes(2);
        expect(document.querySelectorAll('[data-testid=watch-updated]')).toHaveLength(1);
        expect(notice()).toBeNull();
    });

    it('says nothing when nothing changed', async () => {
        watchComponent({ fingerprints: ['a'] });

        await checkNow();

        expect(updated()).toBeNull();
    });

    it('says nothing when only the action sent along with the check changed the component', async () => {
        const { wire } = watchComponent();
        const { watchRefresh } = wire;
        wire.watchRefresh = vi.fn(async () => {
            await watchRefresh();
            return false;
        });

        await checkNow();

        expect(wire.watchedFingerprint).toBe('b');
        expect(updated()).toBeNull();
    });

    it('says nothing after an update of a component that announces changes itself', async () => {
        watchComponent({ updatedText: null });

        await checkNow();

        expect(updated()).toBeNull();
    });

    it('updates while the user types into a wire:model field, which rides along', async () => {
        const { root, wire } = watchComponent();
        const field = document.createElement('input');
        field.setAttribute('wire:model', 'note');
        root.append(field);
        document.dispatchEvent(new Event('livewire:initialized'));
        await vi.advanceTimersByTimeAsync(20);
        field.value = 'typing';

        await checkNow();

        expect(wire.watchRefresh).toHaveBeenCalled();
        expect(updated()).not.toBeNull();
    });

    it.each([
        ['typing Livewire does not hold', (root) => root.append(Object.assign(document.createElement('input'), { defaultValue: 'a', value: 'b' }))],
        ['an open dropdown the redraw would close', (root) => {
            const menu = document.createElement('ul');
            menu.className = 'dropdown-menu show';
            menu.getClientRects = () => [{}];
            root.append(menu);
        }],
    ])('only says the page changed when redrawing would disturb %s, and stops', async (_, disturb) => {
        const { root, wire } = watchComponent();
        disturb(root);

        await checkNow();
        await vi.advanceTimersByTimeAsync(60_000);

        expect(wire.watchRefresh).not.toHaveBeenCalled();
        expect(wire.watchHasChanged).toHaveBeenCalledTimes(1);
        expect(notice().textContent).toContain('Stale');
        expect(updated()).toBeNull();
    });

    it('keeps watching quietly while disturbing and unchanged', async () => {
        const { root, wire } = watchComponent({ changed: false });
        root.append(Object.assign(document.createElement('input'), { defaultValue: 'a', value: 'b' }));

        await checkNow();
        await vi.advanceTimersByTimeAsync(15_000);

        expect(wire.watchHasChanged).toHaveBeenCalledTimes(2);
        expect(notice()).toBeNull();
    });

    it('leaves alone a menu the morph keeps open', async () => {
        const { root, wire } = watchComponent();
        const menu = document.createElement('ul');
        menu.className = 'dropdown-menu show';
        menu.setAttribute('wire:ignore.self', '');
        menu.getClientRects = () => [{}];
        root.append(menu);

        await checkNow();

        expect(wire.watchRefresh).toHaveBeenCalled();
    });

    it('only says the page changed when redrawing would lose a selection inside it', async () => {
        const { root, wire } = watchComponent();
        root.append(Object.assign(document.createElement('p'), { textContent: 'Selected text' }));
        const range = document.createRange();
        range.selectNodeContents(root.querySelector('p'));
        window.getSelection().addRange(range);

        await checkNow();

        expect(wire.watchRefresh).not.toHaveBeenCalled();
        expect(notice().textContent).toContain('Stale');
        window.getSelection().removeAllRanges();
    });

    it('updates over typing the morph leaves alone under wire:ignore', async () => {
        const { root, wire } = watchComponent();
        const ignored = document.createElement('div');
        ignored.setAttribute('wire:ignore', '');
        ignored.append(Object.assign(document.createElement('input'), { defaultValue: 'a', value: 'b' }));
        root.append(ignored);

        await checkNow();

        expect(wire.watchRefresh).toHaveBeenCalled();
    });

    it('still says the page changed, in the default text, for a component without a toast after updates', async () => {
        const { root } = watchComponent({ updatedText: null });
        root.append(Object.assign(document.createElement('input'), { defaultValue: 'a', value: 'b' }));

        await checkNow();

        expect(notice().textContent).toContain('Stale');
        expect(notice().querySelector('.toast-body button').textContent).toBe('Reload');
    });

    it('uses its own text for the changed notice', async () => {
        const { root } = watchComponent({ staleText: 'Order changed' });
        root.append(Object.assign(document.createElement('input'), { defaultValue: 'a', value: 'b' }));

        await checkNow();

        expect(notice().textContent).toContain('Order changed');
    });
});
