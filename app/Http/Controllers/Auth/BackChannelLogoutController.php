<?php

namespace App\Http\Controllers\Auth;

use App\Models\OidcSession;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\OpenIdConnect;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Session;
use InvalidArgumentException;
use UnexpectedValueException;

/**
 * Ends the sessions of a user who logged out at the OpenID Connect provider
 * (OpenID Connect Back-Channel Logout 1.0).
 *
 * The provider calls this directly, not the user's browser: there is no
 * session and no CSRF token, so the route runs without the web middleware.
 * Whether the call is genuine is decided by the logout token alone, which the
 * provider signs and the package verifies (signature, issuer, audience,
 * lifetime, events claim and replay of its jti).
 */
class BackChannelLogoutController
{
    public function __invoke(Request $request): Response
    {
        $token = $request->input('logout_token');
        if (! is_string($token) || $token === '') {
            return $this->response(400);
        }

        try {
            $claims = OpenIdConnect::provider()->verifyLogoutToken($token);
        } catch (InvalidArgumentException|UnexpectedValueException|DomainException) {
            // A token that is malformed, forged, expired or replayed
            return $this->response(400);
        }

        $sessions = OidcSession::query();
        if (is_string($claims['sid'] ?? null) && $claims['sid'] !== '') {
            // One session at the provider ended: end the session it was used for
            $sessions->where('sid', $claims['sid']);
        } else {
            // No session given: the user logged out everywhere
            $sessions->whereIn('user_id', User::where('sub', $claims['sub'] ?? null)->select('id'));
        }

        $handler = Session::getHandler();
        foreach ($sessions->with('user')->get() as $session) {
            $handler->destroy($session->session_id);
            $session->delete();
            if ($session->user !== null) {
                resolve(ActivityLogger::class)->record('auth.backchannel_logout', $session->user, label: $session->user->name);
            }
        }

        return $this->response(200);
    }

    private function response(int $status): Response
    {
        // The specification asks for responses that are never cached
        return response('', $status)->header('Cache-Control', 'no-store');
    }
}
