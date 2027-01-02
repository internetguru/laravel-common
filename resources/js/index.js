import closeWhenSeen from './close-when-seen';
import initEditable from './editable';
import print from './print';
import copy, { copyButton } from './copy';
import clearable from './clearable';
import cardRow from './card-row';
import nativeShare from './native-share';
import labelBubble from './label-bubble';
import noticeBar from './notice-bar';
import tagCloud from './tag-cloud';
import registerLivewireErrorHandling from './livewire-error-handling';
import registerDatePlaceholders from './date-placeholder';
import registerSubmitGuard from './submit-guard';
import watch from './watch';
import pageWatch, { ownChange } from './page-watch';
import fitToasts from './fit-toasts';
import { addWatchMethods, allowReload, checkAll as checkWatchers, isWatchRequest } from './watch-clock';

// Set up for Alpine.js
document.addEventListener('alpine:init', () => {
    Alpine.data('editable', initEditable);
    Alpine.data('print', print);
    Alpine.data('clearable', clearable);
    Alpine.data('copyButton', copyButton);
    Alpine.data('cardRow', cardRow);
    Alpine.data('nativeShare', nativeShare);
    Alpine.data('labelBubble', labelBubble);
    Alpine.data('noticeBar', noticeBar);
    Alpine.data('tagCloud', tagCloud);
    Alpine.data('igWatch', watch);
    Alpine.data('igPageWatch', pageWatch);
});

// The watch clock for apps: skip background checks in their error hooks, add background calls, allow a reload, check now, save without news
window.igWatch = { isWatchRequest, addWatchMethods, allowReload, checkAll: checkWatchers, ownChange };

// Copies a text or a formatted content, for the buttons of packages and applications
window.igCopy = copy;

// For the script of <livewire:ig-messages />
window.igCloseWhenSeen = closeWhenSeen;

registerLivewireErrorHandling();
registerDatePlaceholders();
registerSubmitGuard();
fitToasts();

export { initEditable, print, clearable, copy, cardRow, nativeShare, labelBubble, noticeBar, tagCloud, watch, pageWatch };
