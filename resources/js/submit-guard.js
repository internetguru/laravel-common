// A second click on a form already sent makes the browser drop the first response and send the form again,
// so the person never sees what the first one did; it is ignored while the page is leaving
const LOCK_MS = 10000;
let sentAt = new WeakMap();
const locks = new Set();

const methodOf = (event) => (event.submitter?.getAttribute('formmethod') ?? event.target.getAttribute('method') ?? 'get').toLowerCase();

// A form opening another tab or downloading a file leaves this page as it was
const leavesPage = (event) => {
    const target = event.submitter?.getAttribute('formtarget') ?? event.target.getAttribute('target');
    return !target || target === '_self';
};

// Not the disabled attribute, which would leave the pressed button's name and value out of the sent data
function lockButtons(form) {
    const buttons = [...form.elements]
        .filter((element) => element.type === 'submit' && !element.disabled)
        .filter((element) => !element.classList.contains('disabled') && !element.hasAttribute('aria-disabled'));
    let timer = null;
    const unlock = () => {
        clearTimeout(timer);
        locks.delete(unlock);
        buttons.forEach((button) => {
            button.classList.remove('disabled');
            button.removeAttribute('aria-disabled');
        });
    };
    buttons.forEach((button) => {
        button.classList.add('disabled');
        button.setAttribute('aria-disabled', 'true');
    });
    locks.add(unlock);
    timer = setTimeout(unlock, LOCK_MS);
}

function onSubmit(event) {
    const form = event.target;
    if (event.defaultPrevented || !(form instanceof HTMLFormElement) || methodOf(event) !== 'post' || !leavesPage(event)) {
        return;
    }
    const last = sentAt.get(form);
    if (last !== undefined && Date.now() - last < LOCK_MS) {
        event.preventDefault();
        return;
    }
    sentAt.set(form, Date.now());
    lockButtons(form);
}

export default function registerSubmitGuard() {
    window.addEventListener('submit', onSubmit);
    // Back to a page kept in memory: its forms may be sent again
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            sentAt = new WeakMap();
            locks.forEach((unlock) => unlock());
        }
    });
}
