// Tells an answer of the application from one of a proxy while the site restarts, by the same rules as the 503 page
const TIMEOUT_MS = 4000;
const CLIENT_ERROR_MS = 30000;
// Longer than the slowest retry of a watcher; an error last seen before that belongs to an earlier restart
const FORGET_MS = 360000;

let clientError = null;
let running = null;

export function forgetClientError() {
    clientError = null;
}

async function check() {
    let response;
    try {
        const signal = typeof AbortSignal !== 'undefined' && AbortSignal.timeout ? AbortSignal.timeout(TIMEOUT_MS) : undefined;
        response = await fetch('/', { cache: 'no-store', redirect: 'manual', signal });
    } catch {
        forgetClientError();
        return false;
    }
    if (response.ok || response.type === 'opaqueredirect') {
        forgetClientError();
        return true;
    }
    if (response.status < 400 || response.status >= 500) {
        forgetClientError();
        return false;
    }
    const now = Date.now();
    if (clientError?.status !== response.status || now - clientError.seenAt > FORGET_MS) {
        clientError = { status: response.status, since: now };
    }
    clientError.seenAt = now;
    return now - clientError.since >= CLIENT_ERROR_MS;
}

// Whether a reload would show the application's own page; requests failing together share one check
export function siteAnswers() {
    running ??= check().finally(() => {
        running = null;
    });
    return running;
}
