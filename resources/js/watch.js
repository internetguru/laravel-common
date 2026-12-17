import { holdCheck, registerWatcher, showStale, showUpdated, wouldDisturb } from './watch-clock';

// Redraws the surrounding WatchesForChanges component on a change, or only says so when that would disturb
export default ({ interval = 15, messages = {}, updated = null, stale = null } = {}) => ({
    init() {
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
        if (wouldDisturb(this.$el.closest('[wire\\:id]') ?? document.body)) {
            if (await this.$wire.watchHasChanged() && !holdCheck()) {
                this.watcher.stop();
                showStale(stale ?? undefined);
            }
            return;
        }
        const before = this.$wire.watchedFingerprint;
        await this.$wire.watchRefresh();
        if (this.$wire.watchedFingerprint !== before) {
            showUpdated(updated);
        }
    },
});
