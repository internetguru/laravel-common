import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import noticeBar from '../../resources/js/notice-bar';

/** Each notice is given as its type, with a leading `-` when a script hides it; `seen` holds the indexes the server marks. */
function bar(types, seen = []) {
    document.body.innerHTML = `<div class="alert alert-info mb-0"><ul>${types.map((type, index) => `
        <li class="${type.startsWith('-') ? 'd-none' : ''}" data-type="${type.replace('-', '')}" data-key="0000000${index}" ${seen.includes(index) ? 'data-seen' : ''}><button class="ig-notice-toggle"></button><span class="ig-notice-bubble"></span></li>`).join('')}</ul></div>`;
    const instance = Object.assign(noticeBar(), { $root: document.querySelector('ul') });
    instance.init();

    return instance;
}

const notices = () => [...document.querySelectorAll('li')];
const open = () => notices().flatMap((notice, index) => (notice.querySelector('.ig-notice-bubble').hidden ? [] : [index]));
const shown = () => notices().map((notice) => !notice.hidden && !notice.classList.contains('d-none'));
const alert = () => document.querySelector('.alert').className;
const DAY = 24 * 60 * 60;
const remembered = () => Object.fromEntries(document.cookie.replace('ig_notices=', '').split('.').filter(Boolean).map((entry) => {
    const [key, forgottenAt] = entry.split('-');

    return [key, (parseInt(forgottenAt, 36) - Date.now() / 1000) / DAY];
}));

describe('notice bar', () => {
    beforeEach(() => {
        vi.useFakeTimers({ now: new Date('2027-01-02T12:00:00Z'), toFake: ['Date'] });
        document.cookie = 'ig_notices=; path=/; max-age=0';
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('opens the first shown notice and takes its color', () => {
        bar(['-danger', 'warning', 'info']);

        expect(open()).toEqual([1]);
        expect(alert()).toBe('alert alert-warning mb-0');
        expect(document.cookie).toBe('');
    });

    it('opens one notice at a time, folds it on a second click', () => {
        const instance = bar(['warning', 'info']);

        instance.toggle(notices()[1]);
        expect(open()).toEqual([1]);
        expect(notices().map((notice) => notice.querySelector('button').getAttribute('aria-expanded'))).toEqual(['false', 'true']);

        instance.toggle(notices()[1]);
        expect(open()).toEqual([]);
    });

    it('closes the open notice, remembers all that are shown and returns the focus to its chip', () => {
        const instance = bar(['warning', 'info', 'hint']);

        instance.close();
        expect(open()).toEqual([]);
        expect(remembered()).toEqual({ '00000000': 365, '00000001': 365 });
        expect(document.activeElement).toBe(notices()[0].querySelector('button'));

        instance.close();
        expect(open()).toEqual([]);
    });

    it('moves a bubble reaching over the edge back into the window', () => {
        const instance = bar(['warning', 'info']);
        const bubble = notices()[0].querySelector('.ig-notice-bubble');
        const shiftOf = (left, right) => {
            bubble.getBoundingClientRect = () => ({ left, right });
            instance.fit();

            return bubble.style.getPropertyValue('--ig-bubble-shift');
        };
        Object.defineProperty(document.documentElement, 'clientWidth', { value: 1000, configurable: true });

        expect(shiftOf(-50, 400)).toBe('58px');
        expect(shiftOf(600, 1020)).toBe('-28px');
        expect(shiftOf(300, 700)).toBe('');
    });

    it('opens the first notice not seen yet, or none', () => {
        bar(['warning', 'info'], [0]).refresh();
        expect(open()).toEqual([1]);

        bar(['warning', 'info'], [0, 1]).refresh();
        expect(open()).toEqual([]);
    });

    it('keeps what other pages remember, without what is forgotten by now or broken', () => {
        const at = (days) => Math.floor(Date.now() / 1000 + days * DAY).toString(36);
        document.cookie = `ig_notices=0a1b2c3d-${at(5)}.1a1b2c3d-${at(-1)}.00000000-${at(1)}.undefined-${at(5)}; path=/`;

        bar(['warning']).close();

        expect(remembered()).toEqual({ '0a1b2c3d': 5, '00000000': 365 });
    });

    it('ignores the cookie of an older version', () => {
        document.cookie = 'ig_notices=e96fd033.0a1b2c3d; path=/';

        bar(['warning']).close();

        expect(remembered()).toEqual({ '00000000': 365 });
    });

    it('remembers an error for a day only', () => {
        bar(['danger', 'info']).close();

        expect(remembered()).toEqual({ '00000000': 1, '00000001': 365 });
    });

    it('opens no other notice by itself once the chosen one is hidden', () => {
        const instance = bar(['warning', 'info']);
        instance.toggle(notices()[1]);
        notices()[1].classList.add('d-none');
        instance.refresh();

        expect(open()).toEqual([]);
    });

    it('shows hints only while there is nothing else', () => {
        const instance = bar(['info', 'hint']);
        expect(shown()).toEqual([true, false]);

        notices()[0].classList.add('d-none');
        instance.refresh();
        expect(shown()).toEqual([false, true]);
        expect(open()).toEqual([1]);
    });

    it('shows only with a notice to show', () => {
        const instance = bar(['-hint']);
        expect(alert()).toContain('d-none');

        notices()[0].classList.remove('d-none');
        instance.refresh();
        expect(alert()).toBe('alert alert-hint mb-0');
    });
});
