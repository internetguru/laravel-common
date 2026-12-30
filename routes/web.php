<?php

use InternetGuru\LaravelCommon\Http\Controllers\PrivacyController;

// The shared privacy policy page, only when the application opts in; its sections come from
// whichever packages are installed (and the application itself) through PrivacyPolicy::register().
if (config('ig-common.privacy.enabled')) {
    Route::get('/privacy', PrivacyController::class)->name('privacy');
}

// Unknown addresses go through the web group, so their 404 page has the session its layout needs
Route::fallback(function (): never {
    abort(404);
});
