import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import labelBubble from '../../resources/js/label-bubble';

let instance;
let bubble;
let toggle;

describe('label bubble', () => {
    beforeEach(() => {
        document.body.innerHTML = '<button></button><span></span>';
        toggle = document.querySelector('button');
        bubble = document.querySelector('span');
        instance = Object.assign(labelBubble(), {
            $root: document.body,
            $refs: { bubble, bubbleToggle: toggle },
            $nextTick: (callback) => callback(),
        });
    });

    afterEach(() => {
        vi.unstubAllGlobals();
        delete document.body.dataset.remember;
        document.cookie = 'ig_bubbles=; path=/; max-age=0';
    });

    it('remembers a closed bubble next to the others, also after it is opened again', () => {
        document.cookie = 'ig_bubbles=aaaaaaaa; path=/';
        document.body.dataset.remember = 'bbbbbbbb';

        instance.toggleBubble();
        expect(document.cookie).toBe('ig_bubbles=aaaaaaaa');
        instance.closeBubble();
        expect(document.cookie).toBe('ig_bubbles=aaaaaaaa.bbbbbbbb');
        instance.toggleBubble();
        instance.toggleBubble();
        expect(document.cookie).toBe('ig_bubbles=aaaaaaaa.bbbbbbbb');
    });

    it('remembers only the last 50', () => {
        document.cookie = `ig_bubbles=${Array(50).fill().map((_, index) => `key${index}`).join('.')}; path=/`;
        document.body.dataset.remember = 'bbbbbbbb';

        instance.toggleBubble();
        instance.toggleBubble();

        const keys = document.cookie.split('=')[1].split('.');
        expect(keys).toHaveLength(50);
        expect(keys[0]).toBe('key1');
        expect(keys[49]).toBe('bbbbbbbb');
    });

    it('remembers nothing without a key', () => {
        instance.toggleBubble();
        instance.toggleBubble();
        expect(document.cookie).toBe('');
    });

    it('starts open when asked to, fitted whenever it comes into view', () => {
        let onResize;
        const observe = vi.fn();
        vi.stubGlobal('ResizeObserver', class {
            constructor(callback) {
                onResize = callback;
                this.observe = observe;
            }
        });
        Object.defineProperty(document.documentElement, 'clientWidth', { value: 1000, configurable: true });
        bubble.getBoundingClientRect = () => ({ left: -50, right: 400 });
        const open = Object.assign(labelBubble(true), { $refs: instance.$refs, $nextTick: instance.$nextTick });

        open.init();
        onResize();

        expect(open.isBubbleOpen).toBe(true);
        expect(observe).toHaveBeenCalledWith(bubble);
        expect(bubble.style.getPropertyValue('--ig-bubble-shift')).toBe('58px');
    });

    it('opens and closes on a click', () => {
        expect(instance.isBubbleOpen).toBe(false);
        instance.toggleBubble();
        expect(instance.isBubbleOpen).toBe(true);
        instance.toggleBubble();
        expect(instance.isBubbleOpen).toBe(false);
    });

    it('returns the focus to the label when closed, and only then', () => {
        instance.closeBubble();
        expect(document.activeElement).toBe(document.body);

        instance.toggleBubble();
        instance.closeBubble();
        expect(instance.isBubbleOpen).toBe(false);
        expect(document.activeElement).toBe(toggle);
    });

    it('keeps the open bubble in the window', () => {
        Object.defineProperty(document.documentElement, 'clientWidth', { value: 1000, configurable: true });
        bubble.getBoundingClientRect = () => ({ left: -50, right: 400 });

        instance.fitBubble();
        expect(bubble.style.getPropertyValue('--ig-bubble-shift')).toBe('');

        instance.toggleBubble();
        expect(bubble.style.getPropertyValue('--ig-bubble-shift')).toBe('58px');
    });
});
