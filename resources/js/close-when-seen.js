export const AUTO_CLOSE_MS = 8000;

const isSeen = () => !document.hidden && document.hasFocus();

// The time runs from when the page is first in front; a message pointed at or focused stays until it is left
export default function closeWhenSeen(toast, close, delay = AUTO_CLOSE_MS) {
    const events = new AbortController();
    const { signal } = events;
    let timer = null;

    const isHeld = () => toast.matches(':hover') || toast.contains(document.activeElement);
    const restart = () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            if (!toast.isConnected) {
                events.abort();
            } else if (!isHeld()) {
                events.abort();
                close();
            }
        }, delay);
    };
    const start = () => {
        if (!isSeen()) {
            return;
        }
        document.removeEventListener('visibilitychange', start);
        window.removeEventListener('focus', start);
        toast.addEventListener('mouseleave', restart, { signal });
        toast.addEventListener('focusout', restart, { signal });
        restart();
    };

    document.addEventListener('visibilitychange', start, { signal });
    window.addEventListener('focus', start, { signal });
    start();
}
