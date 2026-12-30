<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\RedirectResponse;
use App\Models\User;

/**
 * Signs in a channel with Nightbot, Twitch or Kick, both find the same channel by its platform id
 */
class AuthController extends Controller
{
    // As few permissions as each platform allows, Kick requires one to read the user
    public const SCOPES = [
        'twitch' => [],
        'kick' => ['user:read'],
    ];

    public function redirectToNightbot()
    {
        return Socialite::driver('nightbot')->redirect();
    }

    public function handleNightbotCallback()
    {
        try {
            $nightbotUser = Socialite::driver('nightbot')->user();
        } catch (InvalidStateException) {
            return $this->invalidState('nightbot');
        }

        $this->login($nightbotUser['provider'], $nightbotUser['providerId'], $nightbotUser['name'], $nightbotUser['displayName']);

        return redirect('/settings');
    }

    public function redirectToPlatform(string $platform)
    {
        return Socialite::driver($platform)->setScopes(self::SCOPES[$platform])->redirect();
    }

    public function handlePlatformCallback(string $platform)
    {
        try {
            $platformUser = Socialite::driver($platform)->user();
        } catch (InvalidStateException) {
            return $this->invalidState($platform);
        }

        $this->login($platform, $platformUser->getId(), $platformUser['login'] ?? $platformUser->getNickname(), $platformUser->getName());

        return redirect('/settings');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    // Usually a double click on the platform's authorize button, which reuses a state that works once
    private function invalidState(string $platform): RedirectResponse
    {
        Log::warning('Sign in with an invalid state', [
            'platform' => $platform,
            'signed_in' => Auth::check(),
            'session_cookie' => request()->hasCookie(config('session.cookie')),
        ]);

        if (Auth::check()) {
            return redirect('/settings');
        }

        return redirect('/login')->with(['message' => "Sign in didn't complete, please try again.", 'alert-class' => 'alert-error']);
    }

    private function login(string $provider, string $providerId, string $name, string $displayName): void
    {
        $user = User::firstOrCreate(
            ['provider' => $provider, 'provider_id' => $providerId],
            ['name' => $name, 'display_name' => $displayName]
        );

        Auth::login($user);
    }
}
