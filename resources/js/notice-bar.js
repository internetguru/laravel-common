// A script that shows or hides a notice by its `d-none` class dispatches `ig-notices-changed`
export default () => ({
    chosen: null,

    init() {
        this.refresh();
    },

    refresh() {
        const shown = [...this.$root.children].filter((notice) => !notice.classList.contains('d-none'));

        this.$root.parentElement.classList.toggle('d-none', shown.length === 0);

        if (shown.length > 0) {
            this.open(shown.includes(this.chosen) ? this.chosen : shown[0]);
        }
    },

    open(opened) {
        const bar = this.$root.parentElement;
        bar.className = bar.className.replace(/\balert-\w+/, `alert-${opened.dataset.type}`);

        [...this.$root.children].forEach((notice) => {
            const isOpen = notice === opened;

            notice.classList.toggle('ig-notice-open', isOpen);
            notice.querySelector('.ig-notice-chip').hidden = isOpen;
            notice.querySelector('.ig-notice-text').hidden = !isOpen;
        });
    },

    choose(notice) {
        this.chosen = notice;
        this.open(notice);

        const text = notice.querySelector('.ig-notice-text');

        // The clicked chip is gone, so the focus moves on to what it opened
        text.focus({ preventScroll: true });

        if (!window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) {
            text.animate?.([{ opacity: 0 }, { opacity: 1 }], 200);
        }
    },
});
