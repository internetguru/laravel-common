import closeWhenSeen from './close-when-seen';
import { forgetClientError, siteAnswers } from './site-check';

// One clock for every watcher on the page; checks due in the same tick share one Livewire request
const TICK_MS = 1000;
const HIDDEN_FACTOR = 10;
const RETRY_SECONDS = [15, 30, 60, 120, 300];
const CHECK_ALL_DEBOUNCE_MS = 1000;
const CHECK_TIMEOUT_MS = 30000;
const OFFLINE_DELAY_MS = 2000;
const LOST_AFTER_FAILURES = 3;
// How long a page being left stays quiet; a download or a failed navigation leaves the user on it
const LEAVING_MS = 30000;
// Signed out, no access, record gone, page expired: the reload lets the server show which
const REFUSED = new Set([401, 403, 404, 410, 419]);
// A proxy answers this as well while the site restarts
const NOT_FOUND = 404;
const RELOADED_KEY = 'ig-watch-reloaded';
const RESTORED = { template: 'success', testid: 'watch-restored' };
const UPDATED = { template: 'info', testid: 'watch-updated' };

const watchMethods = new Set(['watchRefresh', 'watchCheck', 'watchHasChanged']);

const watchers = new Set();
let messages = {};
let timer = null;
let stopped = false;
let permanentNotice = false;
let lastCheckAll = 0;
let runningActions = 0;
let leavingUntil = 0;
let checkHeld = false;
let toast = null;
const autoClosingToasts = {};
let connectionLost = false;
let reloadWhenOnline = false;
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

// The user's own action runs or the page is being left: what a check finds now is the user's own doing
const isUserActing = () => runningActions > 0 || Date.now() < leavingUntil;

// Puts a check off until the user's action ends; a page left by then needs none
export function holdCheck() {
    checkHeld = isUserActing();
    return checkHeld;
}

function leave() {
    leavingUntil = Date.now() + LEAVING_MS;
}

function endAction() {
    runningActions--;
    if (checkHeld && !isUserActing()) {
        checkHeld = false;
        checkAll();
    }
}

// Holds the checks while the user's own action runs outside Livewire, and runs a held one after it
export async function holdChecksDuring(action) {
    runningActions++;
    try {
        return await action();
    } finally {
        endAction();
    }
}

async function run(watcher) {
    if (stopped || !navigator.onLine || !watchers.has(watcher) || holdCheck()) {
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
        forgetClientError();
        watcher.failures = 0;
        watcher.succeeded = true;
        clearReloadGuardOnceAllSucceeded();
        if (watcher.token === token) {
            connectionRestored();
        }
    } catch (error) {
        if (await isRefusal(error?.status)) {
            // The page may have been left for another while the site was checked
            if (watchers.has(watcher)) {
                refuse();
            }
        } else if (navigator.onLine && watcher.token === token) {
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

async function isRefusal(status) {
    if (status === NOT_FOUND) {
        return siteAnswers();
    }
    forgetClientError();
    return REFUSED.has(status);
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

// Closes on its own like the server's success toasts; a newer one of the same kind replaces it
function showAutoClosing(kind, text) {
    hideAutoClosing(kind);
    const container = document.querySelector('[data-ig-client-toasts]');
    const template = document.querySelector(`template[data-ig-toast-${kind.template}]`);
    if (!text || !container || !template) {
        return;
    }
    const shown = template.content.firstElementChild.cloneNode(true);
    shown.dataset.testid = kind.testid;
    shown.dataset.igInit = '1';
    shown.classList.add('show');
    const label = document.createElement('span');
    label.textContent = text;
    shown.querySelector('.toast-body')?.replaceChildren(label);
    const close = shown.querySelector('[data-bs-dismiss]');
    close?.removeAttribute('data-bs-dismiss');
    close?.addEventListener('click', () => hideAutoClosing(kind));
    container.append(shown);
    autoClosingToasts[kind.testid] = shown;
    closeWhenSeen(shown, () => autoClosingToasts[kind.testid] === shown && hideAutoClosing(kind));
}

function hideAutoClosing(kind) {
    autoClosingToasts[kind.testid]?.remove();
    delete autoClosingToasts[kind.testid];
}

const showRestored = (text) => showAutoClosing(RESTORED, text);
const hideRestored = () => hideAutoClosing(RESTORED);

// A change shown in place: the watcher's own text, or none when it announces changes itself
export function showUpdated(text) {
    showAutoClosing(UPDATED, text);
}

// A notice that stays until the page reloads or it is closed; going offline never replaces it
export function showNotice(text, onReload = () => window.location.reload()) {
    permanentNotice = true;
    showToast(text, onReload);
}

// The page changed and was not updated: only Reload updates it
export function showStale(text = messages.stale, onReload) {
    showNotice(text, onReload);
}

export const storage = {
    get(key) {
        try {
            return sessionStorage.getItem(key);
        } catch {
            return null;
        }
    },
    take(key) {
        const value = storage.get(key);
        storage.remove(key);
        return value;
    },
    put(key, value) {
        try {
            sessionStorage.setItem(key, value);
        } catch {
            // without storage the loop guard is off, nothing else changes
        }
    },
    remove(key) {
        try {
            sessionStorage.removeItem(key);
        } catch {
            // nothing stored to remove
        }
    },
};

// Refused again before every watcher succeeded since the reload it caused: reloading would loop
const justReloaded = () => storage.get(RELOADED_KEY) === window.location.href;

function clearReloadGuardOnceAllSucceeded() {
    if (!stopped && [...watchers].every((watcher) => watcher.succeeded)) {
        storage.remove(RELOADED_KEY);
    }
}

function reload() {
    if (!navigator.onLine) {
        reloadWhenOnline = true;
        return;
    }
    reloadWhenOnline = false;
    storage.put(RELOADED_KEY, window.location.href);
    window.location.reload();
}

// Reloads at once, even over an edit: the server then shows the login page, the error page or the fresh page
function refuse() {
    if (stopped) {
        return;
    }
    stopped = true;
    window.dispatchEvent(new Event('ig-watch:stopped'));
    if (justReloaded()) {
        showStale();
        return;
    }
    reload();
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
    if (reloadWhenOnline) {
        reload();
        return;
    }
    checkAll();
}

function onVisibilityChange() {
    if (!document.hidden) {
        checkOnReturn();
    }
}

// Counts the user's Livewire requests, and notices one that leads to another page
function followActions(Livewire) {
    Livewire.interceptRequest(({ request, onSend, onSuccess, onRedirect, onFailure, onError, onFinish }) => {
        let running = false;
        const end = () => {
            if (running) {
                running = false;
                endAction();
            }
        };
        onSend(() => {
            running = !isWatchRequest(request.options?.body);
            runningActions += running ? 1 : 0;
            // Livewire fires no hook for a cancelled request
            request.controller?.signal.addEventListener('abort', end, { once: true });
        });
        onRedirect(() => running && leave());
        // Livewire finishes the request before it follows a component's redirect, so look ahead
        onSuccess(({ json }) => {
            if (running && json?.components?.some(({ effects }) => effects?.redirect)) {
                leave();
            }
        });
        [onFailure, onError, onFinish].forEach((on) => on(end));
    });
}

// A plain form leaves the page without Livewire; by the time it bubbles here, a script has stopped it or not
function onSubmit(event) {
    const form = event.target;
    const target = event.submitter?.getAttribute('formtarget') ?? form.getAttribute('target');
    if (!event.defaultPrevented && target !== '_blank' && form.getAttribute('method') !== 'dialog') {
        leave();
    }
}

// An HTTP redirect answering a background check is a refusal; a component's own redirect is followed
function refuseOnRedirect(Livewire) {
    Livewire.interceptRequest(({ request, onResponse, onRedirect }) => {
        let redirected = false;
        onResponse(({ response }) => {
            redirected = response.redirected;
        });
        onRedirect(({ preventDefault }) => {
            if (redirected && isWatchRequest(request.options?.body)) {
                preventDefault();
                refuse();
            }
        });
    });
}

let interceptorAdded = false;

function start() {
    if (!interceptorAdded && window.Livewire?.interceptRequest) {
        interceptorAdded = true;
        refuseOnRedirect(window.Livewire);
        followActions(window.Livewire);
    }
    if (timer) {
        return;
    }
    timer = setInterval(tick, TICK_MS);
    document.addEventListener('visibilitychange', onVisibilityChange);
    window.addEventListener('focus', checkOnReturn);
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            leavingUntil = 0;
            checkOnReturn();
        }
    });
    window.addEventListener('ig-watch:check', () => checkAll());
    document.addEventListener('livewire:navigated', () => {
        permanentNotice = false;
        connectionLost = false;
        reloadWhenOnline = false;
        leavingUntil = 0;
        hideToast();
    });
}

// No watcher left (e.g. wire:navigate to another page); a notice that must stay is kept, and so is
// the connection toast on a page that announces it everywhere
function reset() {
    stopped = false;
    reloadWhenOnline = false;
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
window.addEventListener('submit', onSubmit, { signal: window.igWatchConnectivity.signal });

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
    const watcher = { interval: interval * 1000, check, busy: false, queued: false, failures: 0, nextAt: 0, succeeded: false };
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

function callsOnly(payload, isExpected) {
    try {
        const methods = (JSON.parse(payload)?.components ?? [])
            .flatMap((component) => (component.calls ?? []).map((call) => call.method))
            .filter((method) => method !== '$commit');
        return methods.length > 0 && methods.every(isExpected);
    } catch {
        return false;
    }
}

// Only background calls (typed values may ride along); the global error handlers leave its failure alone
export const isWatchRequest = (payload) => callsOnly(payload, (method) => watchMethods.has(method));

// The browser has already closed the notice, so nobody waits for the server to hear of it
const NOTICE_CLOSED = 'removeMessageQuietly';

export const failsQuietly = (payload) => callsOnly(payload, (method) => method === NOTICE_CLOSED || watchMethods.has(method));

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

// Fields a user could have typed into; Laravel Debugbar fills its own settings from a script
const userFields = (root) => [...root.querySelectorAll('input, textarea, select')]
    .filter((field) => !['hidden', 'submit', 'button', 'reset'].includes(field.type))
    .filter((field) => field.closest('.phpdebugbar, .phpdebugbar-openhandler, .phpdebugbar-widgets-datasets-panel') === null);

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

// What a reload loses for one click to redo: ticks and choices, but never typed text or a chosen file
const isChoice = (field) => ['checkbox', 'radio'].includes(field.type) || field instanceof HTMLSelectElement;

function changedPaths(before, after, path = '') {
    if (JSON.stringify(before) === JSON.stringify(after)) {
        return [];
    }
    const isBranch = (value) => value !== null && typeof value === 'object';
    if (!isBranch(before) || !isBranch(after)) {
        return [path];
    }
    return [...new Set([...Object.keys(before), ...Object.keys(after)])]
        .flatMap((key) => changedPaths(before[key], after[key], path === '' ? key : `${path}.${key}`));
}

const modelsOf = (field) => [...field.attributes]
    .filter((attribute) => attribute.name.startsWith('wire:model'))
    .map((attribute) => attribute.value);

// Livewire's own check, without $wire.$dirty(), which adds an interceptor on every call
function pendingLivewireChange() {
    for (const { canonical, reactive, el, name } of window.Livewire?.all?.() ?? []) {
        const choices = [...el?.querySelectorAll('input, select') ?? []]
            .filter((field) => isChoice(field) && field.closest('[wire\\:id]') === el)
            .flatMap(modelsOf);
        const path = changedPaths(canonical, reactive)
            .find((changed) => !choices.some((model) => changed === model || changed.startsWith(`${model}.`)));
        if (path !== undefined) {
            // A deeper key may be typed by a person
            return `${name}.${path.split('.')[0]}`;
        }
    }
    return null;
}

// What a reload would lose, named without its content, or null
export function unsavedWork() {
    if (document.activeElement?.isContentEditable) {
        return 'an edited text block';
    }
    // A closed x-ig::modal keeps .show and is hidden by its wrapper, so count only what is rendered
    const dialog = [...document.querySelectorAll('.modal.show')].find((el) => el.getClientRects().length > 0);
    if (dialog) {
        return `an open dialog: ${dialog.id || 'without an id'}`;
    }
    const field = userFields(document).find((candidate) => !isChoice(candidate) && isFieldDirty(candidate));
    if (field) {
        return `a changed field: ${field.name || field.id || field.type}`;
    }
    const pending = pendingLivewireChange();
    return pending === null ? null : `a change not sent yet: ${pending}`;
}

export const isEditing = () => unsavedWork() !== null;

// The morph skips what wire:ignore covers, and the attributes (an open menu's .show) of wire:ignore.self
const keptByMorph = (el) => el.closest('[wire\\:ignore]') !== null || el.hasAttribute('wire:ignore.self');

// Typing Livewire does not hold (a wire:model value rides along), a menu the morph would close, or a selection
export function wouldDisturb(root) {
    if (root.contains(document.activeElement) && document.activeElement.isContentEditable) {
        return true;
    }
    const openMenus = [...root.querySelectorAll('.modal.show, .dropdown-menu.show')]
        .filter((el) => el.getClientRects().length > 0 && !keptByMorph(el));
    if (openMenus.length > 0) {
        return true;
    }
    const selection = window.getSelection?.();
    if ((selection?.toString() ?? '') !== '' && selection.rangeCount > 0 && selection.getRangeAt(0).intersectsNode(root)) {
        return true;
    }
    return userFields(root)
        .filter((field) => !isBound(field) && !keptByMorph(field))
        .some(isFieldDirty);
}

// Safe to reload on its own: nothing the user typed, chose to upload or has open in a dialog would be lost
export const canReloadUnnoticed = () => !isEditing();

// Deprecated: a page being read further down reloads as well, so there is nothing left to allow
export function allowReload() {}
