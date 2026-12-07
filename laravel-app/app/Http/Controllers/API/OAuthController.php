<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\User\UserResource;
use App\Models\User;
use App\Rules\AllowedFrontendCallbackUrl;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;

class OAuthController extends Controller
{
    function OAuthRedirect(Request $request, $driver = 'google')
    {
        $callback_url = $request->query('callback_url', '');
        if (!AllowedFrontendCallbackUrl::isAllowed($callback_url, ['/google/oauth/callback'])) {
            return response(['message' => 'Invalid OAuth callback URL.'], 422);
        }

        $redirectUrl = Socialite::driver($driver)
            ->stateless()
            ->with(['state' => base64_encode($callback_url)])
            ->redirect()
            ->getTargetUrl();

        return response(['redirect_url' => $redirectUrl], 200);
    }

    function OAuthCallback(Request $request, $driver = 'google')
    {
        $state = $request->query('state', '');
        $callback_url = is_string($state) ? base64_decode($state, true) : false;
        if (!AllowedFrontendCallbackUrl::isAllowed($callback_url, ['/google/oauth/callback'])) {
            return response(['message' => 'Invalid OAuth callback URL.'], 400);
        }

        try {
            $oauthUser = Socialite::driver($driver)->stateless()->user();
        } catch (\Exception $e) {
            return redirect($callback_url . '?error=' . $driver . '_oauth_failed');
        }

        $user = User::firstOrCreate(
            ['email' => $oauthUser->getEmail()],
            [
                'name' => $oauthUser->getName() ?? $oauthUser->getNickname() ?? 'User',
            ]
        );

        if ($user->status === 'DISABLED') {
            return redirect($callback_url . '?error=account_disabled');
        }

        $user->save();

        if (!$user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        $token = $user->createToken('auth_token', ['exchange-new-token'], now()->addMinute())->plainTextToken;

        return redirect($callback_url . '?token=' . urlencode($token));
    }

    function OAuthExchangeToken(Request $request)
    {
        $user = $request->user();

        if (!$user->currentAccessToken()->can('exchange-new-token')) {
            return response(['message' => 'Invalid token.'], 403);
        }

        $user->currentAccessToken()->delete();

        $token = $user->createToken('auth_token')->plainTextToken;

        return response([
            'message' => 'User signed in.',
            'user' => new UserResource($user),
            'token' => $token
        ], 200);
    }
}
