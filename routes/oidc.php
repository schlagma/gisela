<?php

use App\Http\Controllers\Auth\BackChannelLogoutController;
use Illuminate\Support\Facades\Route;

// Called by the OpenID Connect provider, not by a browser: loaded without the
// web middleware, so there is no session, no cookie and no CSRF check
Route::post('/auth/backchannel-logout', BackChannelLogoutController::class)->name('oidc.backchannel-logout');
