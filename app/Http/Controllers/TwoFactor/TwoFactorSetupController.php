<?php

declare(strict_types=1);

namespace App\Http\Controllers\TwoFactor;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

/**
 * TOTP enrolment (S2).
 *
 * The secret is stored encrypted with the `encrypt()` helper (no `encrypted`
 * cast on the model), so it is always decrypted explicitly here.
 */
class TwoFactorSetupController extends Controller
{
    public function show(Request $request): View
    {
        $user      = $request->user();
        $google2fa = new Google2FA;

        $secret = $this->decryptSecret($user->two_factor_secret);

        if (\blank($secret)) {
            $secret = $google2fa->generateSecretKey();

            $user->forceFill(['two_factor_secret' => \encrypt($secret)])->save();
        }

        return \view('two-factor.setup', [
            'secret'    => $secret,
            'qrCodeUrl' => $google2fa->getQRCodeUrl(
                \config('two-factor-auth.issuer', 'SAT Ica'),
                $user->email,
                $secret,
            ),
            'enabled' => (bool) $user->two_factor_enabled,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'code' => ['required', 'string'],
        ]);

        $secret = $this->decryptSecret($user->two_factor_secret);

        $google2fa = new Google2FA;
        $code      = \preg_replace('/\D/', '', (string) $request->input('code'));

        if (\blank($secret) || ! $google2fa->verifyKey($secret, $code, (int) \config('two-factor-auth.window', 1))) {
            throw ValidationException::withMessages([
                'code' => 'Código de verificación inválido.',
            ]);
        }

        $recoveryCodes = $this->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_enabled'        => true,
            'two_factor_recovery_codes' => \encrypt(\json_encode($recoveryCodes)),
        ])->save();

        // Proving possession of the secret counts as verified for this session.
        $request->session()->put('2fa_verified', true);
        $request->session()->regenerate();

        return \redirect()->intended(\route('filament.admin.pages.dashboard'))
            ->with('status', 'Autenticación de dos factores activada.')
            ->with('recovery_codes', $recoveryCodes);
    }

    /**
     * @return array<int, string>
     */
    private function generateRecoveryCodes(): array
    {
        $count = (int) \config('two-factor-auth.recovery_codes', 8);

        return \collect(\range(1, \max($count, 1)))
            ->map(static fn (): string => Str::upper(Str::random(12)))
            ->all();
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
}
