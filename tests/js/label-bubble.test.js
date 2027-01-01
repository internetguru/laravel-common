import { beforeEach, describe, expect, it } from 'vitest';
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
