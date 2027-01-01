import { holdCheck, holdChecksDuring, registerWatcher, showStale, storage, unsavedWork } from './watch-clock';

const RELOADED_KEY = 'ig-page-watch-reloaded';
// Reloads in a row, each finding another change in its first check; more look like a source that never settles
const MAX_RELOADS = 3;
// An older record is of a reload that never happened
const RECORD_MS = 30000;
// A stalled check after the page's own change adopts nothing, so the held checks resume
const ADOPT_MS = 30000;

const summaryOf = (details) => details.querySelector('summary')?.textContent.trim() ?? '';

const currentView = () => ({
    scrollY: window.scrollY,
    sections: [...document.querySelectorAll('details')].map((details) => [summaryOf(details), details.open]),
});

// Sections go first, since they change the height; they match by heading, as the change may add or remove some
function restoreView({ scrollY, sections }) {
    const unmatched = [...document.querySelectorAll('details')];
    sections.forEach(([summary, open]) => {
        const index = unmatched.findIndex((details) => summaryOf(details) === summary);
        if (index !== -1) {
            unmatched.splice(index, 1)[0].open = open;
        }
    });
    const scroll = () => window.scrollTo({ top: scrollY, behavior: 'instant' });
    scroll();
    const reached = window.scrollY;
    // Images and styles still loading may have left the page too short
    if (document.readyState !== 'complete') {
        window.addEventListener('load', () => window.scrollY === reached && scroll(), { once: true });
    }
}

const pageWatchers = new Set();

// A change the page makes itself outside Livewire, such as a fetch saving a field: the state it leaves is no news to it
export function ownChange(action) {
    return holdChecksDuring(async () => {
        const result = await action();
        await Promise.all([...pageWatchers].map((watcher) => watcher.adoptCurrent()));
        return result;
    });
}

function takeReload() {
    try {
        const record = JSON.parse(storage.take(RELOADED_KEY));
        return record?.path === window.location.pathname && Date.now() - record.at < RECORD_MS ? record : null;
    } catch {
        return null;
    }
}

// Watches a whole page (x-ig::page-watch): reloads a change unless that would lose an edit, which only gets a notice
export default ({ interval = 15, messages = {} } = {}) => ({
    init() {
        this.lastReload = takeReload();
        if (this.lastReload) {
            restoreView(this.lastReload.view);
        }
        this.ownFingerprint = null;
        pageWatchers.add(this);
        this.watcher = registerWatcher({
            interval,
            messages,
            check: () => this.check(),
        });
    },

    destroy() {
        pageWatchers.delete(this);
        this.watcher?.unregister();
    },

    isNews({ changed, fingerprint }) {
        return changed && fingerprint !== this.ownFingerprint;
    },

    async adoptCurrent() {
        const timeout = new Promise((resolve) => setTimeout(resolve, ADOPT_MS, null));
        try {
            const result = await Promise.race([this.$wire.watchCheck(), timeout]);
            if (result) {
                this.ownFingerprint = result.fingerprint;
            }
        } catch {
            // The next check finds the change and treats it as news
        }
    },

    async check() {
        const result = await this.$wire.watchCheck();
        if (holdCheck()) {
            return;
        }
        const last = this.lastReload;
        this.lastReload = null;
        if (!this.isNews(result)) {
            return;
        }
        const { fingerprint } = result;
        this.watcher.stop();
        // The reload showed this very state already, so a source never matches; don't loop
        const loops = last !== null && (last.fingerprint === fingerprint || last.count >= MAX_RELOADS);
        // The reload ends the page's own timers; announcing the stop first would change the page twice
        const obstacle = loops ? 'it changes again after every reload' : unsavedWork();
        if (obstacle === null) {
            this.reload(fingerprint, (last?.count ?? 0) + 1);
            return;
        }
        this.offerReload(fingerprint, obstacle);
    },

    // The reason is for support: a person sees only the notice
    offerReload(fingerprint, reason) {
        console.info(`The changed page was not reloaded: ${reason}`);
        window.dispatchEvent(new Event('ig-watch:stopped'));
        showStale(undefined, () => this.reload(fingerprint, 1));
    },

    async reload(fingerprint, count) {
        storage.put(RELOADED_KEY, JSON.stringify({
            path: window.location.pathname, at: Date.now(), fingerprint, count, view: currentView(),
        }));
        try {
            await this.$wire.watchReload();
        } catch {
            storage.remove(RELOADED_KEY);
            this.offerReload(fingerprint, 'the request to reload it failed');
        }
    },
});
