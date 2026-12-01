import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const NATURAL_WIDTH = 525;
const TEXT_INSET = 16;
let textRight;
let stop;

function toast(text = 'Some required fields are still empty; fill them in before you continue.') {
    document.body.insertAdjacentHTML('beforeend', `<div class="toast ig-toast show"><div class="d-flex"><div class="toast-body">${text}</div></div></div>`);
    return document.body.lastElementChild;
}

const widthOf = (element) => parseFloat(element.style.width) || NATURAL_WIDTH;

// jsdom has no layout: a toast is as wide as its inline width, its text area ends 16 px inside it, and its lines end at textRight
function stubLayout() {
    vi.spyOn(Element.prototype, 'getBoundingClientRect').mockImplementation(function () {
        const toastElement = this.closest('.ig-toast');
        const width = widthOf(toastElement);
        const right = this === toastElement ? width : width - TEXT_INSET;
        return { left: 0, right, width: right, top: 0, bottom: 24, height: 24 };
    });
    vi.spyOn(Element.prototype, 'getClientRects').mockImplementation(function () {
        return this.hidden ? [] : [{ width: 1 }];
    });
    document.createRange = () => ({
        selectNodeContents() {},
        getClientRects: () => [{ right: textRight - 40, width: 100 }, { right: textRight, width: 300 }],
    });
}

async function start() {
    vi.resetModules();
    const { default: fitToasts } = await import('../../resources/js/fit-toasts.js');
    stop = fitToasts();
}

const fitted = () => new Promise((resolve) => setTimeout(() => requestAnimationFrame(resolve)));

describe('fitToasts', () => {
    beforeEach(() => {
        document.body.innerHTML = '';
        textRight = 441;
        stubLayout();
    });

    afterEach(() => {
        stop?.();
        vi.restoreAllMocks();
    });

    it('narrows a toast on load to its longest line', async () => {
        const element = toast();
        await start();
        await fitted();

        expect(element.style.width).toBe(`${NATURAL_WIDTH - (NATURAL_WIDTH - TEXT_INSET - textRight)}px`);
    });

    it('leaves a toast its width when the text fills it', async () => {
        textRight = NATURAL_WIDTH - TEXT_INSET;
        const element = toast();
        await start();
        await fitted();

        expect(element.style.width).toBe('');
    });

    it('skips a toast that is not displayed', async () => {
        const element = toast();
        element.hidden = true;
        await start();
        await fitted();

        expect(element.style.width).toBe('');
    });

    it('fits a toast added later and fits it again when its text changes', async () => {
        await start();
        const element = toast();
        await fitted();
        expect(element.style.width).toBe('457px');

        textRight = NATURAL_WIDTH - TEXT_INSET;
        element.querySelector('.toast-body').textContent = 'A longer text that fills the whole toast.';
        await fitted();

        expect(element.style.width).toBe('');
    });

    it('fits the toasts again when the window is resized', async () => {
        const element = toast();
        await start();
        await fitted();
        expect(element.style.width).toBe('457px');

        textRight = NATURAL_WIDTH - TEXT_INSET;
        window.dispatchEvent(new Event('resize'));
        await fitted();

        expect(element.style.width).toBe('');
    });
});
