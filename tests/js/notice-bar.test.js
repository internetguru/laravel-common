import { describe, expect, it } from 'vitest';
import noticeBar from '../../resources/js/notice-bar';

function bar(...hidden) {
    document.body.innerHTML = `<div class="alert alert-info mb-0"><ul>${hidden.map((isHidden, index) => `
        <li class="${isHidden ? 'd-none' : ''}" data-type="${['warning', 'info'][index] ?? 'success'}"><button class="ig-notice-chip"></button><span class="ig-notice-text" tabindex="-1"></span></li>`).join('')}</ul></div>`;
    const instance = Object.assign(noticeBar(), { $root: document.querySelector('ul') });
    instance.init();

    return instance;
}

const notices = () => [...document.querySelectorAll('li')];
const open = () => notices().map((notice) => !notice.querySelector('.ig-notice-text').hidden);
const chips = () => notices().map((notice) => !notice.querySelector('.ig-notice-chip').hidden);

describe('notice bar', () => {
    it('opens the first shown notice', () => {
        bar(true, false, false);

        expect(open()).toEqual([false, true, false]);
    });

    it('opens the chosen notice in place of the previous one and moves the focus to it', () => {
        const instance = bar(false, false);
        expect(document.querySelector('.alert').className).toBe('alert alert-warning mb-0');
        instance.choose(notices()[1]);

        expect(open()).toEqual([false, true]);
        expect(chips()).toEqual([true, false]);
        expect(document.querySelector('.alert').className).toBe('alert alert-info mb-0');
        expect(document.activeElement).toBe(notices()[1].querySelector('.ig-notice-text'));
    });

    it('keeps the chosen notice until it is hidden', () => {
        const instance = bar(false, false);
        instance.choose(notices()[1]);
        instance.refresh();
        expect(open()).toEqual([false, true]);

        notices()[1].classList.add('d-none');
        instance.refresh();
        expect(open()).toEqual([true, false]);
    });

    it('shows only with a notice to show', () => {
        const instance = bar(true);
        const isHidden = () => document.querySelector('.alert').classList.contains('d-none');
        expect(isHidden()).toBe(true);

        notices()[0].classList.remove('d-none');
        instance.refresh();
        expect(isHidden()).toBe(false);
        expect(open()).toEqual([true]);
    });
});
