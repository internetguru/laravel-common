import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { afterEach, beforeAll, beforeEach, describe, expect, it } from 'vitest';

const blade = readFileSync(resolve(__dirname, '../../resources/views/components/partials/modal-script.blade.php'), 'utf8');
const script = blade.match(/<script data-testid="ig-modal-script">([\s\S]*?)<\/script>/)[1];

const byId = (testid) => document.querySelector(`[data-testid="${testid}"]`);

// What <x-ig::modal> renders, reduced to what the swipe handling reads
function modal(id, body = '', { open = false } = {}) {
    return `
        <div id="${id}" class="ig-modal${open ? '' : ' d-none'}">
            <div class="modal" tabindex="-1" role="dialog" aria-modal="true" data-testid="${id}-dialog">
                <div class="modal-dialog"><div class="modal-content"><div class="modal-body">
                    <h5 class="modal-title">Title</h5>
                    <button type="button" class="btn-close" data-testid="${id}-close"></button>
                    ${body}
                </div></div></div>
            </div>
            <div class="modal-backdrop"></div>
        </div>`;
}

function render(html, ids) {
    document.body.innerHTML = `<button type="button" data-testid="trigger">Open</button>${html}`;
    ids.forEach((id) => window.igModal.register(id));
}

// jsdom lays nothing out, so the sizes are given
function overflowing(element, style) {
    Object.assign(element.style, style);
    ['scrollHeight', 'scrollWidth'].forEach((name) => Object.defineProperty(element, name, { value: 200 }));
    ['clientHeight', 'clientWidth'].forEach((name) => Object.defineProperty(element, name, { value: 100 }));
}

function swipe(element, touches = 1) {
    const event = Object.assign(new Event('touchmove', { bubbles: true, cancelable: true }), { touches: Array(touches).fill({}) });
    element.dispatchEvent(event);

    return event.defaultPrevented ? 'held' : 'free';
}

beforeAll(() => {
    new Function(script)();
});

beforeEach(() => {
    document.body.innerHTML = '';
});

afterEach(() => {
    delete window.visualViewport;
});

describe('swipe over an open modal', () => {
    it('is held when nothing in the modal scrolls, on the dialog and beside it', () => {
        render(modal('m', '<p data-testid="text">Text</p>', { open: true }), ['m']);

        expect(swipe(byId('text'))).toBe('held');
        expect(swipe(byId('m-dialog'))).toBe('held');
    });

    it('scrolls a modal taller than the screen and a list inside one', () => {
        render(modal('m', '<ul data-testid="list"><li data-testid="row"></li></ul><p data-testid="text"></p>', { open: true }), ['m']);

        overflowing(byId('list'), { overflowY: 'auto' });
        expect(swipe(byId('row'))).toBe('free');
        expect(swipe(byId('text'))).toBe('held');

        overflowing(byId('m-dialog'), { overflowY: 'auto' });
        expect(swipe(byId('text'))).toBe('free');
    });

    it('leaves zooming, a zoomed page and sliders alone', () => {
        render(modal('m', '<input type="range" data-testid="slider"><p data-testid="text"></p>', { open: true }), ['m']);

        expect(swipe(byId('text'), 2)).toBe('free');
        expect(swipe(byId('slider'))).toBe('free');

        window.visualViewport = { scale: 1.5 };
        expect(swipe(byId('text'))).toBe('free');
    });

    it('is free outside of a modal', () => {
        render(modal('m'), ['m']);

        expect(swipe(byId('trigger'))).toBe('free');
    });
});
