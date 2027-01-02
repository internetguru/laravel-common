import showError from './show-error';

function write(text, html) {
    if (! html) {
        return navigator.clipboard.writeText(text);
    }

    return navigator.clipboard.write([new ClipboardItem({
        'text/plain': new Blob([text], { type: 'text/plain' }),
        'text/html': new Blob([html], { type: 'text/html' }),
    })]);
}

// Over plain http the browser offers no clipboard, only copying what is selected
function copySelected(text, html) {
    const focused = document.activeElement;
    const source = document.createElement(html ? 'div' : 'textarea');
    source.style.position = 'fixed';
    source.style.left = '-9999px';
    if (html) {
        source.innerHTML = html;
    } else {
        source.value = text;
        source.readOnly = true;
    }
    document.body.appendChild(source);

    const selection = window.getSelection();
    if (html) {
        const range = document.createRange();
        range.selectNode(source);
        selection.removeAllRanges();
        selection.addRange(range);
    } else {
        source.focus({ preventScroll: true });
        source.select();
    }

    try {
        return document.execCommand('copy');
    } catch (e) {
        console.error(e);

        return false;
    } finally {
        selection.removeAllRanges();
        source.remove();
        focused?.focus?.({ preventScroll: true });
    }
}

/**
 * Copies a text, or with `html` a formatted content the text stands for, and tells whether it worked.
 * `error` is the message shown when it did not.
 */
export default async function copy(text, { html = null, error = null } = {}) {
    let isCopied = false;
    if (navigator.clipboard && (! html || window.ClipboardItem)) {
        try {
            await write(text, html);
            isCopied = true;
        } catch (e) {
            console.error(e);
        }
    }
    isCopied ||= copySelected(text, html);
    if (! isCopied && error) {
        showError(error);
    }

    return isCopied;
}

// The text is read on use, as Livewire may change it after Alpine has started
export const copyButton = () => ({
    copied: false,

    async copy() {
        const { copyText, copyError } = this.$root.dataset;
        if (await copy(copyText, { error: copyError })) {
            this.copied = true;
            setTimeout(() => this.copied = false, 2000);
        }
    },
});
