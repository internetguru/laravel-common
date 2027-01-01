// A script that shows or hides a notice by its `d-none` class dispatches `ig-notices-changed`
export default () => ({
    // The key of the open notice, empty when all are folded, null until the person chooses
    chosen: null,

    init() {
        this.chosen = this.$root.dataset.remembered ?? null;
        this.refresh();
    },

    notices() {
        return [...this.$root.children];
    },

    // Hints wait until there is nothing else to show
    shown() {
        const available = this.notices().filter((notice) => !notice.classList.contains('d-none'));
        const others = available.filter((notice) => notice.dataset.type !== 'hint');

        return others.length > 0 ? others : available;
    },

    refresh() {
        const shown = this.shown();
        const bar = this.$root.parentElement;
        const chosen = shown.find((notice) => notice.dataset.key === this.chosen);

        bar.classList.toggle('d-none', shown.length === 0);

        if (shown.length > 0) {
            bar.className = bar.className.replace(/\balert-\w+/, `alert-${shown[0].dataset.type}`);
        }

        this.notices().forEach((notice) => {
            notice.hidden = !shown.includes(notice);
        });
        this.open(this.chosen === '' ? undefined : chosen ?? shown[0]);
    },

    open(opened) {
        this.notices().forEach((notice) => {
            const isOpen = notice === opened;

            notice.classList.toggle('ig-notice-open', isOpen);
            notice.querySelector('.ig-notice-toggle').setAttribute('aria-expanded', String(isOpen));
            notice.querySelector('.ig-notice-bubble').hidden = !isOpen;
        });
        this.fit();
    },

    // The bubble of a chip near the edge is moved back into the window
    fit() {
        const bubble = this.$root.querySelector('.ig-notice-open > .ig-notice-bubble');

        if (!bubble) {
            return;
        }

        bubble.style.removeProperty('--ig-notice-shift');

        const { left, right } = bubble.getBoundingClientRect();
        const width = document.documentElement.clientWidth;
        const margin = 8;
        const shift = Math.max(margin - left, 0) || Math.min(width - margin - right, 0);

        if (shift !== 0) {
            bubble.style.setProperty('--ig-notice-shift', `${shift}px`);
        }
    },

    toggle(notice) {
        const isOpen = notice.classList.contains('ig-notice-open');

        this.chosen = isOpen ? '' : notice.dataset.key;
        this.open(isOpen ? undefined : notice);
        this.remember();
    },

    close() {
        const opened = this.notices().find((notice) => notice.classList.contains('ig-notice-open'));

        if (opened) {
            this.toggle(opened);
            opened.querySelector('.ig-notice-toggle').focus({ preventScroll: true });
        }
    },

    // A cookie, so the server draws the bar in this state at once
    remember() {
        const secure = window.location.protocol === 'https:' ? '; secure' : '';

        document.cookie = `ig_notices=${this.$root.dataset.set}.${this.chosen}; path=/; max-age=31536000; samesite=lax${secure}`;
    },
});
