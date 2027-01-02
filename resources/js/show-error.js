// Without Livewire there is no <livewire:ig-messages /> to take the message
export default (message) => {
    if (window.Livewire) {
        window.Livewire.dispatch('ig-message', { type: 'error', message });

        return;
    }
    window.alert(message);
};
