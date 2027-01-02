import fitBubble from './fit-bubble';

const COOKIE = 'ig_notices';
const MAX_REMEMBERED = 50;
// What the server accepts; it ignores the cookie when any entry differs, such as one of an older version
const ENTRY = /^[0-9a-f]{8}-[0-9a-z]{1,8}$/;
const DAY = 24 * 60 * 60;
// An error may come back under the same title, so it is not hushed for long
const secondsToForget = (notice) => (notice.dataset.type === 'danger' ? DAY : 365 * DAY);

// A cookie, so the server draws the bar in this state at once
const rememberSeen = (notices) => {
    const now = Math.floor(Date.now() / 1000);
    const saved = document.cookie.split('; ').find((cookie) => cookie.startsWith(`${COOKIE}=`)) ?? '';
    const keys = notices.map((notice) => notice.dataset.key);
    const others = saved.slice(COOKIE.length + 1).split('.').filter((entry) => {
        const [key, forgottenAt] = entry.split('-');

        return ENTRY.test(entry) && parseInt(forgottenAt, 36) > now && !keys.includes(key);
    });
    const seen = notices.map((notice) => `${notice.dataset.key}-${(now + secondsToForget(notice)).toString(36)}`);
    const secure = window.location.protocol === 'https:' ? '; secure' : '';

    document.cookie = `${COOKIE}=${[...others, ...seen].slice(-MAX_REMEMBERED).join('.')}; path=/; max-age=${365 * DAY}; samesite=lax${secure}`;
};

// A script that shows or hides a notice by its `d-none` class dispatches `ig-notices-changed`
export default () => ({
    // The key of the notice opened on this page, empty when all are folded, null until the person chooses
    chosen: null,

    init() {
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
        this.open(this.chosen === '' ? undefined : chosen ?? shown.find((notice) => !('seen' in notice.dataset)));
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

    fit() {
        const bubble = this.$root.querySelector('.ig-notice-open > .ig-notice-bubble');

        if (bubble) {
            fitBubble(bubble);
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

    // All that are shown, so the next one does not open by itself once this one is closed
    remember() {
        const shown = this.shown();

        shown.forEach((notice) => {
            notice.dataset.seen = '';
        });
        rememberSeen(shown);
    },
});
