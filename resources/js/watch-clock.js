// One clock for every watcher on the page; checks due in the same tick share one Livewire request
const TICK_MS = 1000;
const HIDDEN_FACTOR = 10;
const RETRY_SECONDS = [15, 30, 60, 120, 300];
const CHECK_ALL_DEBOUNCE_MS = 1000;
const CHECK_TIMEOUT_MS = 30000;
const IDLE_MS = 3000;
const OFFLINE_DELAY_MS = 2000;
const LOST_AFTER_FAILURES = 3;
const RESTORED_MS = 8000;
const STOP_REASONS = { 401: 'signedOut', 403: 'signedOut', 404: 'updated', 410: 'updated', 419: 'expired' };

const watchMethods = new Set(['watchRefresh', 'watchCheck']);

const watchers = new Set();
let messages = {};
let timer = null;
let stopped = false;
let permanentNotice = false;
let lastCheckAll = 0;
let lastActivity = 0;
let reloadAllowedUntil = 0;
let toast = null;
let restoredToast = null;
let connectionLost = false;
let offlineTimer = null;
let trailingCheck = null;

// Same intervals meet on the same seconds; the offset per page spreads browsers apart
const offset = Math.floor(Math.random() * 15000);
const alignedTime = (ms) => Math.ceil((Date.now() + 1 - offset) / ms) * ms + offset;

function delayFor(watcher) {
    if (watcher.failures > 0) {
        return RETRY_SECONDS[Math.min(watcher.failures, RETRY_SECONDS.length) - 1] * 1000;
    }
    return document.hidden ? watcher.interval * HIDDEN_FACTOR : watcher.interval;
}

function schedule(watcher) {
    watcher.nextAt = alignedTime(delayFor(watcher));
}

async function run(watcher) {
    if (stopped || !navigator.onLine || !watchers.has(watcher)) {
        return;
    }
    if (watcher.busy) {
        watcher.queued = true;
        return;
    }
    watcher.busy = true;
    const token = Symbol('check');
    watcher.token = token;
    const timeout = setTimeout(() => {
        if (watcher.token === token) {
            watcher.token = null;
            watcher.busy = false;
            countFailure(watcher);
            schedule(watcher);
        }
    }, CHECK_TIMEOUT_MS);
    try {
        await watcher.check();
        watcher.failures = 0;
        if (watcher.token === token) {
            connectionRestored();
        }
    } catch (error) {
        const reason = STOP_REASONS[error?.status];
        if (reason) {
            stop(reason);
        } else if (navigator.onLine) {
            countFailure(watcher);
        }
    } finally {
        clearTimeout(timeout);
        if (watcher.token !== token) {
            return;
        }
        watcher.busy = false;
        schedule(watcher);
        if (watcher.queued && !stopped) {
            watcher.queued = false;
            run(watcher);
        }
    }
}

// Checks failing while the browser says it is online mean the server cannot be reached
function countFailure(watcher) {
    watcher.failures++;
    if (watcher.failures >= LOST_AFTER_FAILURES) {
        showConnectionLost();
    }
}

function tick() {
    const now = Date.now();
    watchers.forEach((watcher) => {
        if (!watcher.busy && now >= watcher.nextAt) {
            run(watcher);
        }
    });
}

// Triggers arriving together (focus with visibility) make one check; an explicit request
// (a push) made right after one still gets its own, a moment later
export function checkAll({ trailing = true } = {}) {
    const wait = lastCheckAll + CHECK_ALL_DEBOUNCE_MS - Date.now();
    if (wait > 0) {
        if (trailing) {
            trailingCheck ??= setTimeout(() => {
                trailingCheck = null;
                checkAll();
            }, wait);
        }
        return;
    }
    lastCheckAll = Date.now();
    watchers.forEach(run);
}

const checkOnReturn = () => checkAll({ trailing: false });

// The watcher's message is a toast like any other, built in the browser from the template of
// <livewire:ig-messages />, since it reports the very moments a request fails; one at a time
function watchToast() {
    const container = document.querySelector('[data-ig-client-toasts]');
    const template = document.querySelector('template[data-ig-toast]');
    if (!container || !template) {
        return null;
    }
    if (!toast?.isConnected) {
        toast = container.querySelector('[data-testid=watch-notice]');
    }
    if (!toast) {
        toast = template.content.firstElementChild.cloneNode(true);
        toast.dataset.testid = 'watch-notice';
        // Not one of the server's toasts, which its own script shows and removes
        toast.dataset.igInit = '1';
        toast.classList.add('show');
        const close = toast.querySelector('[data-bs-dismiss]');
        close?.removeAttribute('data-bs-dismiss');
        close?.addEventListener('click', closeToast);
        container.append(toast);
    }
    return toast;
}

function showToast(text, onReload = null) {
    const body = watchToast()?.querySelector('.toast-body');
    if (!body) {
        return;
    }
    const label = document.createElement('span');
    label.textContent = text;
    body.replaceChildren(label);
    if (onReload) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-link ms-2 align-baseline ig-toast-action';
        button.textContent = messages.reload;
        button.addEventListener('click', onReload);
        body.append(button);
    }
}

function hideToast() {
    toast?.remove();
    toast = null;
}

// A closed notice stays closed; going offline may show the toast again
function closeToast() {
    hideToast();
    permanentNotice = false;
}

// A success toast built from its own template, closing on its own like the server's success toasts
function showRestored(text) {
    hideRestored();
    const container = document.querySelector('[data-ig-client-toasts]');
    const template = document.querySelector('template[data-ig-toast-success]');
    if (!text || !container || !template) {
        return;
    }
    restoredToast = template.content.firstElementChild.cloneNode(true);
    restoredToast.dataset.testid = 'watch-restored';
    restoredToast.dataset.igInit = '1';
    restoredToast.classList.add('show');
    const label = document.createElement('span');
    label.textContent = text;
    restoredToast.querySelector('.toast-body')?.replaceChildren(label);
    const close = restoredToast.querySelector('[data-bs-dismiss]');
    close?.removeAttribute('data-bs-dismiss');
    close?.addEventListener('click', hideRestored);
    container.append(restoredToast);
    const shown = restoredToast;
    setTimeout(() => shown === restoredToast && hideRestored(), RESTORED_MS);
}

function hideRestored() {
    restoredToast?.remove();
    restoredToast = null;
}

// A notice that stays until the page reloads or it is closed; going offline never replaces it
export function showNotice(text, onReload = () => window.location.reload()) {
    permanentNotice = true;
    showToast(text, onReload);
}

function stop(reason) {
    stopped = true;
    showNotice(messages[reason]);
    window.dispatchEvent(new Event('ig-watch:stopped'));
}

// A watcher's own message, or the one the messages component offers on a page without a watcher
function connectionText(name) {
    return messages[name] ?? document.querySelector(`[data-ig-${name}]`)?.getAttribute(`data-ig-${name}`);
}

function cancelOfflineDelay() {
    clearTimeout(offlineTimer);
    offlineTimer = null;
}

// Also for a request that failed without reaching the server; going offline never replaces a notice that must stay
export function showConnectionLost() {
    cancelOfflineDelay();
    hideRestored();
    const text = connectionText('offline');
    if (!text || permanentNotice) {
        return;
    }
    connectionLost = true;
    showToast(text);
}

// Hides the lost toast unless closed already, and says so only when it was shown
function connectionRestored() {
    cancelOfflineDelay();
    if (!connectionLost) {
        return;
    }
    connectionLost = false;
    if (!permanentNotice) {
        hideToast();
    }
    showRestored(connectionText('online'));
}

// Only a page that updates itself goes stale, unless the messages component asks for every page
const announcesOffline = () => watchers.size > 0 || document.querySelector('[data-ig-offline-everywhere]') !== null;

// A short drop says nothing
function onOffline() {
    if (!announcesOffline() || offlineTimer || connectionLost) {
        return;
    }
    offlineTimer = setTimeout(showConnectionLost, OFFLINE_DELAY_MS);
}

function onOnline() {
    connectionRestored();
    checkAll();
}

function onVisibilityChange() {
    if (!document.hidden) {
        checkOnReturn();
    }
}

function onActivity() {
    lastActivity = Date.now();
}

// An HTTP redirect answering a background check (e.g. to the login page) must not take the page
// away; a component's own redirect is followed
function stopOnRedirect(Livewire) {
    Livewire.interceptRequest(({ request, onResponse, onRedirect }) => {
        let redirected = false;
        onResponse(({ response }) => {
            redirected = response.redirected;
        });
        onRedirect(({ preventDefault }) => {
            if (redirected && isWatchRequest(request.options?.body)) {
                preventDefault();
                stop('signedOut');
            }
        });
    });
}

let interceptorAdded = false;

function start() {
    if (!interceptorAdded && window.Livewire?.interceptRequest) {
        interceptorAdded = true;
        stopOnRedirect(window.Livewire);
    }
    if (timer) {
        return;
    }
    timer = setInterval(tick, TICK_MS);
    document.addEventListener('visibilitychange', onVisibilityChange);
    window.addEventListener('focus', checkOnReturn);
    window.addEventListener('pageshow', (event) => event.persisted && checkOnReturn());
    window.addEventListener('ig-watch:check', () => checkAll());
    document.addEventListener('livewire:navigated', () => {
        permanentNotice = false;
        connectionLost = false;
        hideToast();
    });
    ['mousemove', 'mousedown', 'keydown', 'wheel', 'touchstart'].forEach((type) => {
        window.addEventListener(type, onActivity, { passive: true, capture: true });
    });
}

// No watcher left (e.g. wire:navigate to another page); a notice that must stay is kept, and so is
// the connection toast on a page that announces it everywhere
function reset() {
    stopped = false;
    cancelOfflineDelay();
    if (!permanentNotice && !(connectionLost && announcesOffline())) {
        connectionLost = false;
        hideToast();
    }
}

// Listening on every page lets a failed request's toast say when the connection is back; a copy
// loaded again (e.g. by a hot update) takes the listeners over
window.igWatchConnectivity?.abort();
window.igWatchConnectivity = new AbortController();
window.addEventListener('online', onOnline, { signal: window.igWatchConnectivity.signal });
window.addEventListener('offline', onOffline, { signal: window.igWatchConnectivity.signal });

// A page that announces it everywhere and loads offline says so at once
function showIfLoadedOffline() {
    if (!navigator.onLine && announcesOffline()) {
        showConnectionLost();
    }
}
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', showIfLoadedOffline, { once: true });
} else {
    showIfLoadedOffline();
}

export function registerWatcher({ interval, check, messages: watcherMessages = {} }) {
    messages = { ...messages, ...watcherMessages };
    const watcher = { interval: interval * 1000, check, busy: false, queued: false, failures: 0, nextAt: 0 };
    watchers.add(watcher);
    schedule(watcher);
    start();
    if (!navigator.onLine) {
        showConnectionLost();
    }
    return {
        stop: () => watchers.delete(watcher),
        unregister: () => {
            watchers.delete(watcher);
            if (watchers.size === 0) {
                reset();
            }
        },
    };
}

// Background calls of an application's own (e.g. a sync status) whose failures stay quiet as well
export function addWatchMethods(...methods) {
    methods.forEach((method) => watchMethods.add(method));
}

// Only background calls (typed values may ride along); the global error handlers leave its failure alone
export function isWatchRequest(payload) {
    try {
        const methods = (JSON.parse(payload)?.components ?? [])
            .flatMap((component) => (component.calls ?? []).map((call) => call.method))
            .filter((method) => method !== '$commit');
        return methods.length > 0 && methods.every((method) => watchMethods.has(method));
    } catch {
        return false;
    }
}

// A field bound with wire:model gets its value from Livewire, not from its HTML, so the value it
// starts with is recorded as its baseline; a prefilled field is not taken for one being edited
const baselines = new WeakMap();

const isBound = (field) => [...field.attributes].some((attribute) => attribute.name.startsWith('wire:model'));

const fieldState = (field) => {
    if (field.type === 'checkbox' || field.type === 'radio') {
        return String(field.checked);
    }
    if (field.type === 'file') {
        return String(field.files.length);
    }
    if (field instanceof HTMLSelectElement) {
        return [...field.selectedOptions].map((option) => option.value).join('\n');
    }
    return field.value;
};

const recordBaselines = (root) => root.querySelectorAll('input, textarea, select').forEach((field) => {
    if (!baselines.has(field) && isBound(field)) {
        baselines.set(field, fieldState(field));
    }
});

// wire:model sets the value after Livewire starts or morphs, so wait a frame
const recordBaselinesLater = (root) => requestAnimationFrame(() => recordBaselines(root));

document.addEventListener('livewire:initialized', () => recordBaselinesLater(document));
document.addEventListener('livewire:navigated', () => recordBaselinesLater(document));
document.addEventListener('livewire:init', () => {
    window.Livewire?.hook?.('morphed', ({ el }) => recordBaselinesLater(el));
});

const isFieldDirty = (field) => {
    if (baselines.has(field)) {
        return fieldState(field) !== baselines.get(field);
    }
    if (field.type === 'checkbox' || field.type === 'radio') {
        return field.checked !== field.defaultChecked;
    }
    if (field.type === 'file') {
        return field.files.length > 0;
    }
    if (field instanceof HTMLSelectElement) {
        return [...field.options].some((option) => option.selected !== option.defaultSelected);
    }
    return field.value !== field.defaultValue;
};

// Livewire's own check, without $wire.$dirty(), which adds an interceptor on every call
const hasPendingLivewireChanges = () => (window.Livewire?.all?.() ?? [])
    .some((component) => JSON.stringify(component.canonical) !== JSON.stringify(component.reactive));

export function isEditing() {
    if (document.activeElement?.isContentEditable) {
        return true;
    }
    // A closed x-ig::modal keeps .show and is hidden by its wrapper, so count only what is rendered
    if ([...document.querySelectorAll('.modal.show, .dropdown-menu.show')].some((el) => el.getClientRects().length > 0)) {
        return true;
    }
    if ((window.getSelection?.()?.toString() ?? '') !== '') {
        return true;
    }
    if (hasPendingLivewireChanges()) {
        return true;
    }
    return [...document.querySelectorAll('input, textarea, select')]
        .filter((field) => !['hidden', 'submit', 'button', 'reset'].includes(field.type))
        .some(isFieldDirty);
}

// Safe to reload on its own: nobody editing, the view at the top, nobody moving for a while
export function canReloadUnnoticed() {
    if (isEditing()) {
        return false;
    }
    return Date.now() < reloadAllowedUntil || (window.scrollY === 0 && Date.now() - lastActivity >= IDLE_MS);
}

// The user asked for fresh data (e.g. a refresh button): a change found soon after may reload even while they move
export function allowReload(seconds) {
    reloadAllowedUntil = Date.now() + seconds * 1000;
}
