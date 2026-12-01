// A toast is as wide as its unwrapped text, so once its lines are balanced it narrows to the longest of them
const TOAST = '.ig-toast';
const ATTEMPTS = 3;

function slack(body) {
    const range = document.createRange();
    range.selectNodeContents(body);
    const rects = [...range.getClientRects()].filter((rect) => rect.width > 0);
    if (!rects.length) {
        return 0;
    }
    const contentRight = body.getBoundingClientRect().right - parseFloat(getComputedStyle(body).paddingRight);
    return Math.floor(contentRight - Math.max(...rects.map((rect) => rect.right)));
}

export function fitToast(toast) {
    const body = toast.querySelector('.toast-body');
    toast.style.width = '';
    if (!body || !toast.getClientRects().length) {
        return;
    }
    // Narrower lines may balance anew, so measure again until they fill the toast
    for (let attempt = 0; attempt < ATTEMPTS; attempt++) {
        const gap = slack(body);
        const width = toast.getBoundingClientRect().width;
        if (gap < 1) {
            return;
        }
        toast.style.width = `${width - gap}px`;
        if (toast.getBoundingClientRect().width === width) {
            return;
        }
    }
}

function toastsIn(node) {
    if (node.nodeType !== Node.ELEMENT_NODE) {
        return [];
    }
    return node.matches(TOAST) ? [node] : [...node.querySelectorAll(TOAST)];
}

export default function fitToasts() {
    const pending = new Set();
    let frame = 0;
    const queue = (toast) => {
        pending.add(toast);
        frame ||= requestAnimationFrame(() => {
            frame = 0;
            pending.forEach(fitToast);
            pending.clear();
        });
    };
    const queueAll = () => toastsIn(document.documentElement).forEach(queue);

    // New toasts, changed text, and Bootstrap showing a toast by its class
    const observer = new MutationObserver((mutations) => mutations.forEach((mutation) => {
        const target = mutation.target.nodeType === Node.ELEMENT_NODE ? mutation.target : mutation.target.parentElement;
        const toast = target?.closest(TOAST);
        if (toast) {
            queue(toast);
            return;
        }
        mutation.addedNodes.forEach((node) => toastsIn(node).forEach(queue));
    }));
    observer.observe(document.documentElement, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ['class'] });

    // A new screen width or a font that loads later changes how the lines wrap
    window.addEventListener('resize', queueAll);
    document.fonts?.addEventListener?.('loadingdone', queueAll);

    queueAll();
    document.fonts?.ready.then(queueAll);
    return () => {
        observer.disconnect();
        window.removeEventListener('resize', queueAll);
        document.fonts?.removeEventListener?.('loadingdone', queueAll);
    };
}
