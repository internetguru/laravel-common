import fitBubble from './fit-bubble';

export default (startsOpen = false) => ({
    isBubbleOpen: startsOpen,

    init() {
        if (startsOpen) {
            // Also fits it once a closed tab or section around it opens
            this.$nextTick(() => new ResizeObserver(() => this.fitBubble()).observe(this.$refs.bubble));
        }
    },

    toggleBubble() {
        this.isBubbleOpen = !this.isBubbleOpen;
        this.$nextTick(() => this.fitBubble());
    },

    closeBubble() {
        if (this.isBubbleOpen) {
            this.isBubbleOpen = false;
            this.$refs.bubbleToggle.focus({ preventScroll: true });
        }
    },

    fitBubble() {
        if (this.isBubbleOpen) {
            fitBubble(this.$refs.bubble);
        }
    },
});
