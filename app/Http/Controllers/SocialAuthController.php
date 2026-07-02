<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController extends Controller
{
    private const ALLOWED_PROVIDERS = ['google', 'facebook'];

    public function redirect(string $provider)
    {
        if (!in_array($provider, self::ALLOWED_PROVIDERS, true)) {
            abort(404);
        }

        return Socialite::driver($provider)->stateless()->redirect();
    }

    public function callback(string $provider)
    {
        if (!in_array($provider, self::ALLOWED_PROVIDERS, true)) {
            abort(404);
        }

        try {
            $socialUser = Socialite::driver($provider)->stateless()->user();
        } catch (\Throwable $e) {
            Log::warning('Social login callback failed', [
                'provider' => $provider,
                'error' => $e->getMessage(),
            ]);

            return $this->redirectToLoginWithError('Social login failed. Please try again.');
        }

        $email = trim((string) $socialUser->getEmail());

        if ($email === '') {
            return $this->redirectToLoginWithError('Your social account does not provide an email address.');
        }

        $user = User::where('email', $email)->first();

        if (!$user) {
            $name = trim((string) ($socialUser->getName() ?: $socialUser->getNickname() ?: 'User'));

            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make(Str::random(48)),
                'role' => 'user',
                'email_verified_at' => now(),
            ]);
        } elseif (!$user->email_verified_at) {
            $user->update(['email_verified_at' => now()]);
        }

        if ($user->is_banned) {
            return $this->redirectToLoginWithError('Your account is suspended. Please contact support.');
        }

        $token = auth('api')->login($user);

        return redirect()->away($this->frontendLoginUrl([
            'social_token' => $token,
        ]));
    }

    private function redirectToLoginWithError(string $message)
    {
        return redirect()->away($this->frontendLoginUrl([
            'social_error' => $message,
        ]));
    }

    private function frontendLoginUrl(array $params = []): string
    {
        $base = rtrim((string) env('FRONTEND_URL', config('app.url')), '/');
        $url = $base . '/login';

        if (empty($params)) {
            return $url;
        }

        return $url . '?' . http_build_query($params);
    }
}
