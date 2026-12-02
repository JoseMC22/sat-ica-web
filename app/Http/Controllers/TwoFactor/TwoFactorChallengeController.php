<?php

declare(strict_types=1);

namespace App\Http\Controllers\TwoFactor;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use PragmaRX\Google2FA\Google2FA;
use Symfony\Component\HttpFoundation\Response;

/**
 * 2FA challenge for panel roles (S2/S3).
 *
 * Failed attempts are throttled with the `two_factor` policy of
 * config/rate-limiter.php (5 attempts / 5 minutes) on a per-user key.
 */
class TwoFactorChallengeController extends Controller
{
    public function show(Request $request): View
    {
        return \view('two-factor.challenge', [
            'recoveryCodesAvailable' => \filled($request->user()?->two_factor_recovery_codes),
        ]);
    }

    public function store(Request $request): RedirectResponse|Response
    {
        $user = $request->user();

        if (! $user) {
            return \redirect()->route('filament.admin.auth.login');
        }

        $config       = \config('rate-limiter.two_factor');
        $limit        = (int) ($config['limit'] ?? 5);
        $decaySeconds = ((int) ($config['decay'] ?? 5)) * 60;
        $key          = ($config['prefix'] ?? 'two_factor') . ':' . $user->getAuthIdentifier();

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            return $this->lockoutResponse($key, $config, $decaySeconds);
        }

        $verified = $request->filled('recovery_code')
            ? $this->consumeRecoveryCode($user, (string) $request->input('recovery_code'))
            : $this->verifyTotpCode($user, (string) $request->input('code'));

        if (! $verified) {
            RateLimiter::hit($key, $decaySeconds);

            return \back()->withErrors([
                'code' => 'Código de verificación inválido.',
            ]);
        }

        RateLimiter::clear($key);

        $request->session()->put('2fa_verified', true);
        $request->session()->regenerate();

        // The post-sign-in destination is the news module (the staff's working
        // screen); an intended URL still wins when present.
        return \redirect()->intended(\route('admin.articles.index'));
    }

    private function verifyTotpCode(User $user, string $code): bool
    {
        $secret = $this->decryptSecret($user->two_factor_secret);
        $code   = \preg_replace('/\D/', '', $code);

        if (\blank($secret) || $code === '' || $code === null) {
            return false;
        }

        return (new Google2FA)->verifyKey(
            $secret,
            $code,
            (int) \config('two-factor-auth.window', 1),
        );
    }

    private function consumeRecoveryCode(User $user, string $code): bool
    {
        $code  = \trim($code);
        $codes = $this->recoveryCodes($user);

        $index = \array_search($code, $codes, true);

        if ($index === false) {
            return false;
        }

        unset($codes[$index]);

        $user->forceFill([
            'two_factor_recovery_codes' => \encrypt(\json_encode(\array_values($codes))),
        ])->save();

        return true;
    }

    /**
     * @return array<int, string>
     */
    private function recoveryCodes(mixed $user): array
    {
        $encrypted = $user->two_factor_recovery_codes;

        if (\blank($encrypted)) {
            return [];
        }

        try {
            $codes = \json_decode(\decrypt($encrypted), true);
        } catch (DecryptException) {
            return [];
        }

        return \is_array($codes) ? \array_values($codes) : [];
    }

    private function decryptSecret(?string $encrypted): ?string
    {
        if (\blank($encrypted)) {
            return null;
        }

        try {
            $secret = \decrypt($encrypted);
        } catch (DecryptException) {
            return null;
        }

        return \is_string($secret) && $secret !== '' ? $secret : null;
    }

    /**
     * @param array<string, mixed> $config
     */
    private function lockoutResponse(string $key, array $config, int $decaySeconds): Response
    {
        $retryAfter = RateLimiter::availableIn($key) ?: $decaySeconds;

        return \response(
            $config['message'] ?? 'Demasiados códigos 2FA incorrectos. Intente en 5 minutos.',
            429,
            ['Retry-After' => (string) $retryAfter],
        );
    }
}
