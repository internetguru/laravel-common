import { canReloadUnnoticed, registerWatcher, showStale, storage } from './watch-clock';

const RELOADED_KEY = 'ig-page-watch-reloaded';

// Watches a whole page (x-ig::page-watch): reloads a change nobody would notice, otherwise only says so
export default ({ interval = 15, messages = {} } = {}) => ({
    init() {
        // A change found right after the watcher reloaded means a source never matches; don't loop
        this.justReloaded = storage.take(RELOADED_KEY) === window.location.href;
        this.watcher = registerWatcher({
            interval,
            messages,
            check: () => this.check(),
        });
    },

    destroy() {
        this.watcher?.unregister();
    },

    async check() {
        const { changed, message } = await this.$wire.watchCheck();
        const justReloaded = this.justReloaded;
        this.justReloaded = false;
        if (!changed) {
            return;
        }
        this.watcher.stop();
        // The reload ends the page's own timers; announcing the stop first would change the page twice
        if (!justReloaded && canReloadUnnoticed()) {
            storage.put(RELOADED_KEY, window.location.href);
            this.$wire.watchReload();
            return;
        }
        window.dispatchEvent(new Event('ig-watch:stopped'));
        showStale(message ?? undefined, () => this.$wire.watchReload());
    },
});
