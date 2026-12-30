import { siteAnswers } from './site-check';
import { failsQuietly, showConnectionLost } from './watch-clock';

// A proxy answers with these as well while the site restarts
const mayComeFromProxy = (status) => status === 404 || status >= 500;

async function reloadOnceSiteAnswers() {
    const { href } = window.location;
    if (!await siteAnswers()) {
        showConnectionLost();
    } else if (window.location.href === href) {
        window.location.reload();
    }
}

// A failed Livewire request (e.g. an upstream timeout) is shown by Livewire as a
// raw HTML overlay on top of the current page by default. The backend Handler
// renders the same styled error page for a failed Livewire request as it would
// for a normal request (see InternetGuru\LaravelCommon\Exceptions\Handler), so
// here we swap that page in directly instead of letting Livewire draw its overlay.
export default function registerLivewireErrorHandling() {
    // Livewire attaches itself to window.Livewire as soon as its module is
    // imported by the app, before this runs, so it's always available here.
    if (!window.Livewire) {
        return;
    }

    window.Livewire.hook('request', ({ payload, fail }) => {
        fail(({ status, content, preventDefault }) => {
            preventDefault();

            // a background watch check retries or shows its own notice, and a closed notice is gone already
            if (failsQuietly(payload)) {
                console.warn(`Background Livewire request failed with status ${status}`);
                return;
            }
            // a request that never reached the server keeps the page and what was typed into it
            if (content === null || !navigator.onLine) {
                console.warn('Livewire request did not reach the server');
                showConnectionLost();
                return;
            }
            console.error(`Livewire request failed with status ${status}`);

            // only swap in the response when it is a full HTML error page; some
            // error responses are JSON (e.g. 401 from the default auth handling)
            if (content && content.trimStart().startsWith('<')) {
                document.open();
                document.write(content);
                document.close();
                return;
            }

            if (mayComeFromProxy(status)) {
                reloadOnceSiteAnswers();
                return;
            }

            // a non-HTML error body has no page to show, so reload the current page
            window.location.reload();
        });
    });
}
