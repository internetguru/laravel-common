import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import nativeShare from '../../resources/js/native-share';

function component(attributes = '') {
    document.body.innerHTML = `<a href="https://example.com/page" data-share-error="Failed" ${attributes}></a>`;
    const instance = Object.assign(nativeShare(), { $root: document.querySelector('a') });
    instance.init();

    return instance;
}

function failWith(name) {
    navigator.share = vi.fn().mockRejectedValue(Object.assign(new Error(name), { name }));
}

beforeEach(() => {
    document.title = 'Page title';
    window.Livewire = { dispatch: vi.fn() };
    vi.spyOn(console, 'error').mockImplementation(() => {});
});

afterEach(() => {
    delete navigator.share;
    delete navigator.canShare;
    delete window.Livewire;
    vi.restoreAllMocks();
});

describe('native share', () => {
    it('is supported only where the browser can share the link', () => {
        expect(component().supported).toBe(false);

        navigator.share = vi.fn();
        expect(component().supported).toBe(true);

        navigator.canShare = () => false;
        expect(component().supported).toBe(false);
    });

    it('shares the link with the title of the page, a given one or none', async () => {
        navigator.share = vi.fn().mockResolvedValue();
        const url = 'https://example.com/page';

        await component().share();
        expect(navigator.share).toHaveBeenLastCalledWith({ url, title: 'Page title' });

        await component('data-share-title="Menu"').share();
        expect(navigator.share).toHaveBeenLastCalledWith({ url, title: 'Menu' });

        await component('data-share-title=""').share();
        expect(navigator.share).toHaveBeenLastCalledWith({ url });
    });

    it('stays silent when the person closes the menu', async () => {
        failWith('AbortError');
        await component().share();

        expect(window.Livewire.dispatch).not.toHaveBeenCalled();
    });

    it('reports any other failure', async () => {
        failWith('NotAllowedError');
        await component().share();

        expect(window.Livewire.dispatch).toHaveBeenCalledWith('ig-message', { type: 'error', message: 'Failed' });
    });
});
