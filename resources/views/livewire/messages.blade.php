<div class="messages-wrapper" data-ig-offline="{{ __('ig-common::watch.offline') }}" data-ig-online="{{ __('ig-common::watch.online') }}" @if ($offlineEverywhere) data-ig-offline-everywhere @endif>
    {{-- The watcher's toasts (connection lost and restored, page changed or updated) are built in the browser from these templates --}}
    <template data-ig-toast>
        <x-ig::message type="warning" message="" class="message-item" />
    </template>
    <template data-ig-toast-success>
        <x-ig::message type="success" message="" class="message-item" />
    </template>
    <template data-ig-toast-info>
        <x-ig::message type="info" message="" class="message-item" />
    </template>
    <div>
        <div class="toast-wrapper">
            <div class="toast-container">
                <div wire:ignore data-ig-client-toasts></div>
                @foreach ($messages as $index => $message)
                    <div wire:key="message-{{ time() }}" data-index="{{ $index }}">
                        <x-ig::message
                            type="{{ $message['type'] }}"
                            message="{!! $message['content'] !!}"
                            class="message-item"
                            wire:click="removeMessage({{ $index }})"
                        />
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

@script
    <script>
        // Resolve the live Messages component for a given toast element.
        // Never close over @this: it goes stale across wire:navigate.
        function igMessagesComponent(toast) {
            const root = toast.closest('[wire\\:id]');
            return root ? window.Livewire.find(root.getAttribute('wire:id')) : null;
        }

        function igInitToast(toast) {
            if (toast.dataset.igInit) {
                return;
            }
            toast.dataset.igInit = '1';

            const removeFromServer = () => {
                const index = toast.parentNode.getAttribute('data-index');
                igMessagesComponent(toast)?.removeMessageQuietly(parseInt(index));
            };
            const closesItself = toast.classList.contains('ig-toast-success') || toast.classList.contains('ig-toast-info');

            // Once is enough: a request sent as the toast closes could meet a sign-in that has just replaced the session
            if (! closesItself) {
                toast.addEventListener('hidden.bs.toast', removeFromServer);
            }

            // Without ig::common-js Bootstrap closes it, even unseen
            const waitsToBeSeen = closesItself && window.igCloseWhenSeen;
            const instance = new Toast(toast, waitsToBeSeen ? { autohide: false } : {});
            instance.show();
            if (waitsToBeSeen) {
                window.igCloseWhenSeen(toast, () => instance.hide());
            }

            if (closesItself) {
                removeFromServer();
            }
        }

        function igInitToasts() {
            document.querySelectorAll('.messages-wrapper .toast').forEach(igInitToast);
        }

        // Bind global listeners only once, regardless of how many times this
        // component (re)mounts across navigations.
        if (! window.igMessagesToastsBound) {
            window.igMessagesToastsBound = true;

            document.addEventListener('livewire:navigated', igInitToasts);

            Livewire.hook('morph.updated', ({ el }) => {
                if (el.classList && el.classList.contains('messages-wrapper')) {
                    setTimeout(igInitToasts, 100);
                }
            });
        }

        igInitToasts();
    </script>
@endscript
