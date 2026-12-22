// The link's address and title are read on use, as Livewire may change them after Alpine has started
export default () => ({
    supported: false,

    init() {
        this.supported = typeof navigator.share === 'function'
            && (navigator.canShare?.(this.content()) ?? true);
    },

    content() {
        const title = this.$root.dataset.shareTitle ?? document.title;

        return { url: this.$root.href, ...(title && { title }) };
    },

    async share() {
        try {
            await navigator.share(this.content());
        } catch (e) {
            // The person closed the device's menu, or it is still open
            if (['AbortError', 'InvalidStateError'].includes(e.name)) {
                return;
            }
            console.error(e);
            const message = this.$root.dataset.shareError;
            if (window.Livewire) {
                window.Livewire.dispatch('ig-message', { type: 'error', message });
                return;
            }
            window.alert(message);
        }
    },
});
