import fitBubble from './fit-bubble';

const COOKIE = 'ig_bubbles';
const MAX_REMEMBERED = 50;

// A cookie, so the server draws the bubble closed at once
const rememberClosed = (key) => {
    const saved = document.cookie.split('; ').find((cookie) => cookie.startsWith(`${COOKIE}=`)) ?? '';
    const others = saved.slice(COOKIE.length + 1).split('.').filter((other) => other && other !== key);
    const keys = [...others, key].slice(-MAX_REMEMBERED).join('.');
    const secure = window.location.protocol === 'https:' ? '; secure' : '';

    document.cookie = `${COOKIE}=${keys}; path=/; max-age=31536000; samesite=lax${secure}`;
};

export default () => ({
    isBubbleOpen: false,

    init() {
        // Read from the page, as Livewire resets the data of a component whose `x-data` changes
        this.isBubbleOpen = ! this.$root.querySelector('.ig-label-bubble-body').hidden;

        if (this.isBubbleOpen) {
            // Also fits it once a closed tab or section around it opens
            this.$nextTick(() => new ResizeObserver(() => this.fitBubble()).observe(this.$refs.bubble));
        }
    },

    toggleBubble() {
        this.isBubbleOpen = !this.isBubbleOpen;
        this.rememberBubble();
        this.$nextTick(() => this.fitBubble());
    },

    closeBubble() {
        if (this.isBubbleOpen) {
            this.isBubbleOpen = false;
            this.rememberBubble();
            this.$refs.bubbleToggle.focus({ preventScroll: true });
        }
    },

    // Opening it again to read it does not bring it back on other pages
    rememberBubble() {
        const key = this.$root.dataset.remember;

        if (key && !this.isBubbleOpen) {
            rememberClosed(key);
        }
    },

    fitBubble() {
        if (this.isBubbleOpen) {
            fitBubble(this.$refs.bubble);
        }
    },
});
