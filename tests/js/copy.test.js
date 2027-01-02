import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import copy, { copyButton } from '../../resources/js/copy';

const setClipboard = (clipboard) => Object.defineProperty(navigator, 'clipboard', { value: clipboard, configurable: true });

beforeEach(() => {
    document.body.innerHTML = '<button type="button"></button>';
    document.execCommand = vi.fn(() => false);
    window.Livewire = { dispatch: vi.fn() };
    window.ClipboardItem = class {
        constructor(items) {
            this.items = items;
        }
    };
    vi.spyOn(console, 'error').mockImplementation(() => {});
});

afterEach(() => {
    delete navigator.clipboard;
    delete window.ClipboardItem;
    delete window.Livewire;
    vi.restoreAllMocks();
});

describe('copy', () => {
    it('uses the clipboard of the browser', async () => {
        setClipboard({ writeText: vi.fn().mockResolvedValue() });

        expect(await copy('abc')).toBe(true);
        expect(navigator.clipboard.writeText).toHaveBeenCalledWith('abc');
        expect(document.execCommand).not.toHaveBeenCalled();
    });

    it('copies a formatted content with its plain text', async () => {
        setClipboard({ write: vi.fn().mockResolvedValue() });

        expect(await copy('a', { html: '<b>a</b>' })).toBe(true);
        expect(Object.keys(navigator.clipboard.write.mock.calls[0][0][0].items)).toEqual(['text/plain', 'text/html']);
    });

    it('copies a selection over plain http and gives the focus back', async () => {
        const button = document.querySelector('button');
        button.focus();
        let selected;
        document.execCommand = vi.fn(() => {
            selected = document.activeElement.value;

            return true;
        });

        expect(await copy('abc')).toBe(true);
        expect(selected).toBe('abc');
        expect(document.activeElement).toBe(button);
        expect(document.querySelector('textarea')).toBeNull();
    });

    it('shows the error when nothing worked', async () => {
        setClipboard({ writeText: vi.fn().mockRejectedValue(new Error('NotAllowedError')) });

        expect(await copy('abc', { error: 'Failed' })).toBe(false);
        expect(window.Livewire.dispatch).toHaveBeenCalledWith('ig-message', { type: 'error', message: 'Failed' });
    });
});

describe('copy button', () => {
    const click = async () => {
        const instance = Object.assign(copyButton(), { $root: document.querySelector('button') });
        Object.assign(instance.$root.dataset, { copyText: 'abc', copyError: 'Failed' });
        await instance.copy();

        return instance;
    };

    it('confirms only a text that was copied', async () => {
        expect((await click()).copied).toBe(false);

        document.execCommand = vi.fn(() => true);
        expect((await click()).copied).toBe(true);
    });
});
