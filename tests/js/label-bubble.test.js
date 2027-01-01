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
            $refs: { bubble, bubbleToggle: toggle },
            $nextTick: (callback) => callback(),
        });
    });

    afterEach(() => vi.unstubAllGlobals());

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
