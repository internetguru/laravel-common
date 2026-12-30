import { beforeAll, describe, expect, it, vi } from 'vitest';
import registerSubmitGuard from '../../resources/js/submit-guard.js';

function form(attributes = 'method="post"') {
    document.body.insertAdjacentHTML('beforeend', `<form ${attributes}><button type="submit">Send</button></form>`);
    return document.body.lastElementChild;
}

// Returns whether the browser would send the form
function submit(target, submitter = null) {
    const event = new SubmitEvent('submit', { bubbles: true, cancelable: true, submitter });
    target.dispatchEvent(event);
    return !event.defaultPrevented;
}

describe('submit guard', () => {
    beforeAll(() => registerSubmitGuard());

    it('sends a form once and ignores a second click', () => {
        const target = form();
        expect(submit(target)).toBe(true);
        expect(submit(target)).toBe(false);
    });

    it('sends a form again once the page stayed for a while', () => {
        vi.useFakeTimers();
        const target = form();
        submit(target);
        vi.advanceTimersByTime(10001);
        expect(submit(target)).toBe(true);
        vi.useRealTimers();
    });

    it('lets two forms on one page be sent', () => {
        expect(submit(form())).toBe(true);
        expect(submit(form())).toBe(true);
    });

    it('leaves get forms and forms for another tab alone', () => {
        const search = form('method="get"');
        submit(search);
        expect(submit(search)).toBe(true);
        const print = form('method="post" target="_blank"');
        submit(print);
        expect(submit(print)).toBe(true);
    });

    it('shows the buttons as disabled until the form can be sent again, keeping their values in the sent data', () => {
        vi.useFakeTimers();
        const target = form();
        target.insertAdjacentHTML('beforeend', '<button type="submit" class="disabled">Off</button><button type="button">Other</button>');
        const [send, off, other] = target.querySelectorAll('button');
        submit(target);
        expect([send.className, send.getAttribute('aria-disabled'), send.disabled]).toEqual(['disabled', 'true', false]);
        expect([off.hasAttribute('aria-disabled'), other.className]).toEqual([false, '']);
        vi.advanceTimersByTime(10001);
        expect([send.className, send.hasAttribute('aria-disabled'), off.className]).toEqual(['', false, 'disabled']);
        vi.useRealTimers();
    });

    it('leaves a form another script already stopped alone', () => {
        const target = form();
        target.addEventListener('submit', (event) => event.preventDefault(), { once: true });
        expect(submit(target)).toBe(false);
        expect(submit(target)).toBe(true);
    });

    it('lets the forms of a page restored from memory be sent again', () => {
        const target = form();
        submit(target);
        window.dispatchEvent(new PageTransitionEvent('pageshow', { persisted: true }));
        expect(target.querySelector('button').classList.contains('disabled')).toBe(false);
        expect(submit(target)).toBe(true);
    });
});
