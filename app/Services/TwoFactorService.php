<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Notifications\TwoFactorCodeNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Service 2FA pour super-admins : OTP email (fallback), TOTP Authenticator, codes de secours.
 */
class TwoFactorService
{
    public const CODE_TTL_MINUTES = 10;

    private const TOTP_PERIOD = 30;

    private const TOTP_DIGITS = 6;

    private const RECOVERY_CODE_COUNT = 8;

    /**
     * Génère et envoie un code OTP email au super-admin (fallback).
     */
    public function sendCode(User $user): void
    {
        $code = (string) random_int(100000, 999999);

        $user->forceFill([
            'two_factor_code' => Hash::make($code),
            'two_factor_expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
        ])->save();

        try {
            $user->notify(new TwoFactorCodeNotification($code));
        } catch (\Throwable $e) {
            Log::warning('Échec envoi code 2FA', ['user_id' => $user->id, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Vérifie un challenge 2FA : TOTP, puis code de secours, puis OTP email fallback.
     */
    public function verifyChallenge(User $user, string $code): bool
    {
        $normalized = trim($code);

        if ($this->hasTotpEnabled($user) && $this->verifyTotp($user, $normalized)) {
            $this->markConfirmed($user);

            return true;
        }

        if ($this->verifyRecoveryCode($user, $normalized)) {
            $this->markConfirmed($user);

            return true;
        }

        return $this->verifyEmailCode($user, $normalized);
    }

    /**
     * Vérifie le code OTP email.
     */
    public function verifyEmailCode(User $user, string $code): bool
    {
        if (! $user->two_factor_code || ! $user->two_factor_expires_at) {
            return false;
        }

        if (now()->greaterThan($user->two_factor_expires_at)) {
            return false;
        }

        if (! Hash::check($code, $user->two_factor_code)) {
            return false;
        }

        $user->forceFill([
            'two_factor_code' => null,
            'two_factor_expires_at' => null,
        ])->save();
        $this->markConfirmed($user);

        return true;
    }

    /**
     * Compatibilité ancienne API : vérifie un code 2FA.
     */
    public function verifyCode(User $user, string $code): bool
    {
        return $this->verifyChallenge($user, $code);
    }

    /**
     * Indique si l'utilisateur doit passer le challenge 2FA.
     */
    public function requiresChallenge(User $user): bool
    {
        return (bool) $user->is_super_admin;
    }

    /**
     * Indique si le TOTP est activé et confirmé.
     */
    public function hasTotpEnabled(User $user): bool
    {
        return ! empty($user->two_factor_secret) && ! empty($user->two_factor_confirmed_at);
    }

    /**
     * Génère un secret TOTP base32 et le stocke temporairement (non confirmé).
     */
    public function beginTotpSetup(User $user): string
    {
        $secret = $this->generateBase32Secret();
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => null,
        ])->save();

        return $secret;
    }

    /**
     * Construit l'URI otpauth pour applications Authenticator.
     */
    public function getOtpauthUri(User $user, string $secret): string
    {
        $issuer = rawurlencode((string) config('app.name', 'Facturation'));
        $label = rawurlencode($issuer.':'.$user->email);

        return sprintf('otpauth://totp/%s?secret=%s&issuer=%s&algorithm=SHA1&digits=%d&period=%d', $label, $secret, $issuer, self::TOTP_DIGITS, self::TOTP_PERIOD);
    }

    /**
     * Confirme l'activation TOTP avec un code valide et génère des codes de secours.
     *
     * @return array<int, string>
     */
    public function confirmTotpSetup(User $user, string $code): array
    {
        if (empty($user->two_factor_secret)) {
            return [];
        }

        if (! $this->verifyTotpCode($user->two_factor_secret, $code)) {
            return [];
        }

        $recoveryCodes = $this->generateRecoveryCodes();
        $user->forceFill([
            'two_factor_enabled' => true,
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $this->hashRecoveryCodes($recoveryCodes),
            'two_factor_code' => null,
            'two_factor_expires_at' => null,
        ])->save();

        return $recoveryCodes;
    }

    /**
     * Désactive TOTP/codes de secours (l'OTP email reste disponible comme fallback).
     */
    public function disableTotp(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_enabled' => false,
        ])->save();
    }

    /**
     * Régénère les codes de secours.
     *
     * @return array<int, string>
     */
    public function regenerateRecoveryCodes(User $user): array
    {
        $codes = $this->generateRecoveryCodes();
        $user->forceFill([
            'two_factor_recovery_codes' => $this->hashRecoveryCodes($codes),
        ])->save();

        return $codes;
    }

    /**
     * Vérifie un code TOTP pour l'utilisateur.
     */
    private function verifyTotp(User $user, string $code): bool
    {
        if (empty($user->two_factor_secret)) {
            return false;
        }

        return $this->verifyTotpCode($user->two_factor_secret, $code);
    }

    /**
     * Vérifie un code TOTP contre un secret, avec fenêtre de tolérance.
     */
    private function verifyTotpCode(string $secret, string $code): bool
    {
        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $timestamp = (int) floor(time() / self::TOTP_PERIOD);
        for ($i = -1; $i <= 1; $i++) {
            if (hash_equals($this->totpAt($secret, $timestamp + $i), $code)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Calcule un TOTP pour un compteur temporel donné.
     */
    private function totpAt(string $secret, int $counter): string
    {
        $key = $this->base32Decode($secret);
        $binaryCounter = pack('N2', 0, $counter);
        $hash = hash_hmac('sha1', $binaryCounter, $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $value = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        ) % (10 ** self::TOTP_DIGITS);

        return str_pad((string) $value, self::TOTP_DIGITS, '0', STR_PAD_LEFT);
    }

    /**
     * Génère un secret base32.
     */
    private function generateBase32Secret(int $bytes = 20): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $random = random_bytes($bytes);
        $secret = '';
        for ($i = 0, $len = strlen($random); $i < $len; $i++) {
            $secret .= $alphabet[ord($random[$i]) % 32];
        }

        return $secret;
    }

    /**
     * Décode une chaîne base32.
     */
    private function base32Decode(string $secret): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/', '', $secret) ?? '');
        $bits = '';
        for ($i = 0, $len = strlen($secret); $i < $len; $i++) {
            $val = strpos($alphabet, $secret[$i]);
            if ($val === false) {
                continue;
            }
            $bits .= str_pad(decbin($val), 5, '0', STR_PAD_LEFT);
        }

        $output = '';
        for ($i = 0; $i + 8 <= strlen($bits); $i += 8) {
            $output .= chr(bindec(substr($bits, $i, 8)));
        }

        return $output;
    }

    /**
     * Génère des codes de secours lisibles.
     *
     * @return array<int, string>
     */
    private function generateRecoveryCodes(): array
    {
        $codes = [];
        for ($i = 0; $i < self::RECOVERY_CODE_COUNT; $i++) {
            $codes[] = Str::upper(Str::random(10));
        }

        return $codes;
    }

    /**
     * Hash les codes de secours pour stockage.
     *
     * @param  array<int, string>  $codes
     * @return array<int, string>
     */
    private function hashRecoveryCodes(array $codes): array
    {
        return array_values(array_map(fn (string $code) => Hash::make($this->normalizeRecoveryCode($code)), $codes));
    }

    /**
     * Vérifie et consomme un code de secours.
     */
    private function verifyRecoveryCode(User $user, string $code): bool
    {
        $codes = $user->two_factor_recovery_codes;
        if (! is_array($codes) || $codes === []) {
            return false;
        }

        $normalized = $this->normalizeRecoveryCode($code);
        foreach ($codes as $index => $hash) {
            if (is_string($hash) && Hash::check($normalized, $hash)) {
                unset($codes[$index]);
                $user->forceFill([
                    'two_factor_recovery_codes' => array_values($codes),
                ])->save();

                return true;
            }
        }

        return false;
    }

    private function normalizeRecoveryCode(string $code): string
    {
        return Str::upper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
    }

    /**
     * Marque la 2FA comme confirmée.
     */
    private function markConfirmed(User $user): void
    {
        if (! $user->two_factor_confirmed_at) {
            $user->forceFill(['two_factor_confirmed_at' => now(), 'two_factor_enabled' => true])->save();
        }
    }
}
