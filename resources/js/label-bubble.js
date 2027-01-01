import fitBubble from './fit-bubble';

export default () => ({
    isBubbleOpen: false,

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
