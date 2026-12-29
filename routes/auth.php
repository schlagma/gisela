<?php

use App\Models\OidcSession;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\OpenIdConnect;
use App\Support\PreviousUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/auth/login', function (): RedirectResponse {
    // Store the requested URL in the session
    session()->put('intended_url', PreviousUrl::withinApp());

    // Redirect to the OpenID Connect provider for authentication
    return OpenIdConnect::provider()->redirect();
})->name('login');

Route::get('/auth/callback', function () {
    // Get user information from the OpenID Connect provider
    $oidcUser = OpenIdConnect::provider()->user();

    $claims = $oidcUser->getRaw();

    // The "sub" claim is the stable identifier of the user at the provider
    $user = User::firstWhere('sub', $oidcUser->getId());

    // Link accounts created before "sub" was used as identifier
    $user ??= User::whereNull('sub')
        ->where('username', $claims['preferred_username'] ?? null)
        ->first();

    $user ??= new User;

    $user->fill([
        'sub' => $oidcUser->getId(),
        'username' => $claims['preferred_username'] ?? $oidcUser->getNickname() ?? $oidcUser->getId(),
        'name' => $oidcUser->getName(),
        'email' => $oidcUser->getEmail(),
        'locale' => app()->getLocale(),
        'groups' => json_encode($claims['groups'] ?? []),
    ])->save();

    // Log the user in
    Auth::login($user);
    session()->regenerate();
    resolve(ActivityLogger::class)->record('auth.login', $user, label: $user->name);

    // The id_token belongs to this login, not to the user: it is sent back
    // as id_token_hint when this session logs out at the provider
    session()->put('oidc_id_token', $oidcUser->accessTokenResponseBody['id_token'] ?? null);

    // Remember which session at the provider this login belongs to, so that
    // the provider can end it through a back-channel logout
    if (is_string($claims['sid'] ?? null) && $claims['sid'] !== '') {
        OidcSession::updateOrCreate(
            ['sid' => $claims['sid']],
            ['session_id' => session()->getId(), 'user_id' => $user->id],
        );
    }

    // Redirect to the requested URL
    return redirect()->intended(session()->pull('intended_url', route('home')));
});

Route::get('/auth/logout', function (Request $request): RedirectResponse {
    $idToken = $request->session()->get('oidc_id_token');
    $idToken = is_string($idToken) ? $idToken : null;
    $redirectUrl = PreviousUrl::withinApp();

    // Log out the user from the application
    $user = $request->user();
    if ($user instanceof User) {
        resolve(ActivityLogger::class)->record('auth.logout', $user, label: $user->name);
    }
    OidcSession::where('session_id', $request->session()->getId())->delete();
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    // Tell the provider to end its session and redirect to the last page visited in the application
    return OpenIdConnect::provider()->logout($idToken, $redirectUrl);
})->name('logout');
