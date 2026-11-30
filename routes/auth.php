<?php

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Laravel\Socialite\Facades\Socialite;
use SocialiteProviders\OpenIDConnect\Provider as OidcProvider;

$oidcProvider = static function (): OidcProvider {
    $provider = Socialite::driver('openidconnect');

    if (! $provider instanceof OidcProvider) {
        throw new RuntimeException('The "openidconnect" Socialite driver is not an OpenID Connect provider.');
    }

    return $provider;
};

Route::get('/auth/login', function () use ($oidcProvider): RedirectResponse {
    // Store the requested URL in the session
    session()->put('intended_url', url()->previous());

    // Redirect to the OpenID Connect provider for authentication
    return $oidcProvider()->redirect();
})->name('login');

Route::get('/auth/callback', function () use ($oidcProvider) {
    // Get user information from the OpenID Connect provider
    $oidcUser = $oidcProvider()->user();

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
        'groups' => json_encode($claims['groups'] ?? []),
        'id_token' => $oidcUser->accessTokenResponseBody['id_token'] ?? null,
    ])->save();

    // Log the user in
    Auth::login($user);
    session()->regenerate();

    // Redirect to the requested URL
    return redirect()->intended(session()->pull('intended_url', route('home')));
});

Route::get('/auth/logout', function (Request $request) use ($oidcProvider): RedirectResponse {
    $idToken = $request->user()?->id_token;
    $redirectUrl = url()->previous();

    // Log out the user from the application
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    // Tell the provider to end its session and redirect to the last page visited in the application
    return $oidcProvider()->logout($idToken, $redirectUrl);
})->name('logout');
