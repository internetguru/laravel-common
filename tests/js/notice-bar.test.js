import { beforeEach, describe, expect, it } from 'vitest';
import noticeBar from '../../resources/js/notice-bar';

/** Each notice is given as its type, with a leading `-` when a script hides it. */
function bar(types, remembered) {
    document.body.innerHTML = `<div class="alert alert-info mb-0"><ul data-set="set" ${remembered === undefined ? '' : `data-remembered="${remembered}"`}>${types.map((type, index) => `
        <li class="${type.startsWith('-') ? 'd-none' : ''}" data-type="${type.replace('-', '')}" data-key="key${index}"><button class="ig-notice-toggle"></button><span class="ig-notice-description"></span></li>`).join('')}</ul></div>`;
    const instance = Object.assign(noticeBar(), { $root: document.querySelector('ul') });
    instance.init();

    return instance;
}

const notices = () => [...document.querySelectorAll('li')];
const open = () => notices().flatMap((notice, index) => (notice.querySelector('.ig-notice-description').hidden ? [] : [index]));
const shown = () => notices().map((notice) => !notice.hidden && !notice.classList.contains('d-none'));
const alert = () => document.querySelector('.alert').className;

describe('notice bar', () => {
    beforeEach(() => {
        document.cookie = 'ig_notices=; path=/; max-age=0';
    });

    it('opens the first shown notice and takes its color', () => {
        bar(['-danger', 'warning', 'info']);

        expect(open()).toEqual([1]);
        expect(alert()).toBe('alert alert-warning mb-0');
        expect(document.cookie).toBe('');
    });

    it('opens one notice at a time, folds it on a second click and remembers both', () => {
        const instance = bar(['warning', 'info']);

        instance.toggle(notices()[1]);
        expect(open()).toEqual([1]);
        expect(notices().map((notice) => notice.querySelector('button').getAttribute('aria-expanded'))).toEqual(['false', 'true']);
        expect(document.cookie).toBe('ig_notices=set.key1');

        instance.toggle(notices()[1]);
        expect(open()).toEqual([]);
        expect(document.cookie).toBe('ig_notices=set.');
    });

    it('starts in the remembered state and keeps it on a refresh', () => {
        bar(['warning', 'info'], 'key1').refresh();
        expect(open()).toEqual([1]);

        bar(['warning', 'info'], '').refresh();
        expect(open()).toEqual([]);
    });

    it('opens the first notice again once the chosen one is hidden', () => {
        const instance = bar(['warning', 'info'], 'key1');
        notices()[1].classList.add('d-none');
        instance.refresh();

        expect(open()).toEqual([0]);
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
