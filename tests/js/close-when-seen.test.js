import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import closeWhenSeen from '../../resources/js/close-when-seen';

let hidden;
let focused;
let toast;
let close;

function bringToFront() {
    hidden = false;
    document.dispatchEvent(new Event('visibilitychange'));
    focused = true;
    window.dispatchEvent(new Event('focus'));
}

beforeEach(() => {
    vi.useFakeTimers();
    hidden = false;
    focused = true;
    vi.spyOn(document, 'hidden', 'get').mockImplementation(() => hidden);
    vi.spyOn(document, 'hasFocus').mockImplementation(() => focused);
    document.body.innerHTML = '<div class="toast"><button></button></div>';
    toast = document.querySelector('.toast');
    close = vi.fn();
});

afterEach(() => {
    vi.restoreAllMocks();
    vi.useRealTimers();
});

describe('closeWhenSeen', () => {
    it('closes a message 8 s after it shows on a page in front', () => {
        closeWhenSeen(toast, close);

        vi.advanceTimersByTime(7999);
        expect(close).not.toHaveBeenCalled();
        vi.advanceTimersByTime(1);
        expect(close).toHaveBeenCalledTimes(1);
    });

    it.each([
        ['a background tab', () => { hidden = true; focused = false; }],
        ['a window behind another', () => { focused = false; }],
    ])('keeps a message in %s until 8 s after the return', (_, leave) => {
        leave();
        closeWhenSeen(toast, close);

        vi.advanceTimersByTime(3_600_000);
        expect(close).not.toHaveBeenCalled();

        bringToFront();
        vi.advanceTimersByTime(7999);
        expect(close).not.toHaveBeenCalled();
        vi.advanceTimersByTime(1);
        expect(close).toHaveBeenCalledTimes(1);
    });

    it('leaves a message removed meanwhile alone', () => {
        closeWhenSeen(toast, close);
        toast.remove();
        vi.advanceTimersByTime(8000);

        expect(close).not.toHaveBeenCalled();
    });

    it('does not start again on a later return', () => {
        closeWhenSeen(toast, close);
        vi.advanceTimersByTime(5000);
        bringToFront();
        vi.advanceTimersByTime(3000);

        expect(close).toHaveBeenCalledTimes(1);
    });

    it('keeps a message in use until 8 s after it is left', () => {
        closeWhenSeen(toast, close);
        const button = toast.querySelector('button');
        button.focus();
        vi.advanceTimersByTime(20_000);
        expect(close).not.toHaveBeenCalled();

        button.blur();
        vi.advanceTimersByTime(8000);
        expect(close).toHaveBeenCalledTimes(1);
    });
});
