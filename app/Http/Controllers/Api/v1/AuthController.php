<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1;

use App\Actions\Auth\GoogleAuthAction;
use App\Actions\Auth\LoginAction;
use App\Actions\Auth\RegisterCompanyAction;
use App\DTOs\GoogleRegisterDTO;
use App\DTOs\LoginDTO;
use App\DTOs\RegisterCompanyDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterCompanyRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\EmailVerificationService;
use App\Services\GoogleTokenVerifier;
use App\Services\SubscriptionService;
use App\Services\TwoFactorService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class AuthController
 * Manages tenant registration and authentication API endpoints.
 */
class AuthController extends Controller
{
    /**
     * Register a new company (tenant) and its owner.
     */
    public function register(
        RegisterCompanyRequest $request,
        RegisterCompanyAction $action,
        EmailVerificationService $verification,
    ): JsonResponse {
        $dto = RegisterCompanyDTO::fromRequest($request->validated());

        $result = $action->execute($dto);

        // Envoi du code de vérification e-mail (anti-bots) : pas de token tant que l'e-mail n'est pas confirmé.
        // Si l'envoi échoue (SMTP indisponible), le compte reste créé : le code
        // est déjà enregistré en base et pourra être renvoyé via /resend-verification.
        $emailSent = true;
        try {
            $verification->sendCode($result['user']->email, $result['user']->name);
        } catch (\Throwable $e) {
            $emailSent = false;
            Log::warning('Échec envoi code de vérification à l\'inscription', [
                'email' => $result['user']->email,
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'user' => new UserResource($result['user']->load('company', 'roles')),
            'requires_verification' => true,
            'email_sent' => $emailSent,
            'message' => $emailSent
                ? 'Compte créé. Un code de vérification a été envoyé à votre adresse e-mail.'
                : 'Compte créé, mais l\'e-mail de vérification n\'a pas pu être envoyé. Utilisez « Renvoyer le code ».',
        ], Response::HTTP_CREATED);
    }

    /**
     * Confirm the registered account with the emailed code.
     */
    public function verifyEmail(Request $request, EmailVerificationService $verification, SubscriptionService $subscriptions): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = User::withoutGlobalScopes()
            ->where('email', $validated['email'])
            ->first();

        if ($user === null) {
            throw ValidationException::withMessages([
                'email' => ['Aucun compte ne correspond à cette adresse e-mail.'],
            ]);
        }

        if ($user->email_verified_at !== null) {
            throw ValidationException::withMessages([
                'email' => ['Cette adresse e-mail est déjà vérifiée.'],
            ]);
        }

        $result = $verification->verify($validated['email'], $validated['code']);

        if ($result['status'] !== 'ok') {
            throw ValidationException::withMessages([
                'code' => [$result['message']],
            ]);
        }

        $user->forceFill(['email_verified_at' => now()])->save();

        // Le compte n'est activé qu'après vérification : l'essai de 14 jours démarre ici.
        $company = $user->company;
        if ($company !== null && $company->status === 'pending') {
            $subscriptions->startTrial($company);
        }

        // Génère un token API ; durée/abilities adaptées pour les super-admins.
        $token = $this->issueToken($user);

        return response()->json([
            'user' => new UserResource($user->load('company', 'roles')),
            'access_token' => $token,
            'token_type' => 'Bearer',
        ], Response::HTTP_OK);
    }

    /**
     * Resend the verification code (rate-limited per email).
     */
    public function resendVerification(Request $request, EmailVerificationService $verification): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $key = 'resend-verification:'.strtolower($validated['email']);

        if (RateLimiter::tooManyAttempts($key, 3)) {
            throw ValidationException::withMessages([
                'email' => ['Trop de demandes. Réessayez dans quelques minutes.'],
            ]);
        }

        RateLimiter::hit($key, 300);

        if (! $verification->canResend($validated['email'])) {
            throw ValidationException::withMessages([
                'email' => ['Un code a déjà été envoyé récemment. Attendez quelques secondes.'],
            ]);
        }

        $user = User::withoutGlobalScopes()
            ->where('email', $validated['email'])
            ->first();

        if ($user === null) {
            throw ValidationException::withMessages([
                'email' => ['Aucun compte ne correspond à cette adresse e-mail.'],
            ]);
        }

        if ($user->email_verified_at !== null) {
            throw ValidationException::withMessages([
                'email' => ['Cette adresse e-mail est déjà vérifiée.'],
            ]);
        }

        try {
            $verification->sendCode($user->email, $user->name);
        } catch (\Throwable $e) {
            Log::warning('Échec renvoi code de vérification', [
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Service e-mail momentanément indisponible. Réessayez dans quelques minutes.',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return response()->json([
            'message' => 'Un nouveau code de vérification a été envoyé.',
        ], Response::HTTP_OK);
    }

    /**
     * Inspect a Google ID token: tells the frontend whether the account
     * already exists (direct login) or is new (prefill company form).
     */
    public function googleProfile(Request $request, GoogleTokenVerifier $verifier): JsonResponse
    {
        $validated = $request->validate([
            'id_token' => ['required', 'string'],
        ]);

        $profile = $this->verifiedGoogleProfile($verifier, $validated['id_token']);

        $exists = User::withoutGlobalScopes()
            ->where('google_id', $profile['sub'])
            ->orWhere('email', $profile['email'])
            ->exists();

        return response()->json([
            'is_new' => ! $exists,
            'name' => $profile['name'],
            'email' => $profile['email'],
            'avatar' => $profile['picture'],
        ], Response::HTTP_OK);
    }

    /**
     * Login or register-with-company from a Google ID token.
     * Existing accounts (google_id or matching e-mail) receive a token
     * directly; new accounts must provide company_name + company_slug.
     */
    public function google(
        Request $request,
        GoogleTokenVerifier $verifier,
        GoogleAuthAction $auth,
        RegisterCompanyAction $register,
        TwoFactorService $twoFactor,
    ): JsonResponse {
        $validated = $request->validate([
            'id_token' => ['required', 'string'],
            'company_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'company_slug' => ['sometimes', 'nullable', 'string', 'alpha_dash', 'max:255', 'unique:companies,slug'],
            'industry' => ['sometimes', 'nullable', 'string', 'max:100'],
            'size' => ['sometimes', 'nullable', 'string', 'in:petite,moyenne,grande'],
        ]);

        $profile = $this->verifiedGoogleProfile($verifier, $validated['id_token']);

        $exists = User::withoutGlobalScopes()
            ->where('google_id', $profile['sub'])
            ->orWhere('email', $profile['email'])
            ->exists();

        if ($exists) {
            $user = $auth->execute($profile);
            $status = Response::HTTP_OK;
        } else {
            $companyData = $request->validate([
                'company_name' => ['required', 'string', 'max:255'],
                'company_slug' => ['required', 'string', 'alpha_dash', 'max:255', 'unique:companies,slug'],
            ]);

            $result = $register->executeWithGoogle(new GoogleRegisterDTO(
                googleId: $profile['sub'],
                userEmail: $profile['email'],
                userName: $profile['name'] !== '' ? $profile['name'] : $profile['email'],
                companyName: $companyData['company_name'],
                companySlug: $companyData['company_slug'],
                avatar: $profile['picture'],
                companyIndustry: $validated['industry'] ?? null,
                companySize: $validated['size'] ?? null,
            ));

            $user = $result['user'];
            $status = Response::HTTP_CREATED;
        }

        // 2FA obligatoire pour les super-admins avant émission du token final.
        if ($twoFactor->requiresChallenge($user)) {
            try {
                $twoFactor->sendCode($user);
            } catch (\Throwable $e) {
                Log::warning('Échec envoi 2FA super-admin', ['user_id' => $user->id, 'error' => $e->getMessage()]);

                return response()->json([
                    'message' => 'Impossible d’envoyer le code 2FA. Réessayez plus tard.',
                ], Response::HTTP_SERVICE_UNAVAILABLE);
            }

            $challengeToken = $user->createToken('2fa_challenge', ['two_factor:challenge'], now()->addMinutes(TwoFactorService::CODE_TTL_MINUTES))->plainTextToken;

            return response()->json([
                'requires_2fa' => true,
                'challenge_token' => $challengeToken,
                'message' => 'Code de vérification envoyé par e-mail.',
            ], Response::HTTP_OK);
        }

        // Génère un token API ; durée/abilities adaptées pour les super-admins.
        $token = $this->issueToken($user);

        return response()->json([
            'user' => new UserResource($user->load('company', 'roles')),
            'access_token' => $token,
            'token_type' => 'Bearer',
        ], $status);
    }

    /**
     * Émet un token Sanctum adapté au profil.
     * Les super-admins reçoivent un token court avec l'ability `admin:access`.
     */
    private function issueToken(User $user, bool $remember = false): string
    {
        if ($user->is_super_admin) {
            $expiration = Carbon::now()->addMinutes((int) config('sanctum.admin_expiration', 120));

            return $user->createToken('admin_token', ['admin:access'], $expiration)->plainTextToken;
        }

        $expiration = $remember ? Carbon::now()->addDays(30) : null;

        return $user->createToken('auth_token', ['*'], $expiration)->plainTextToken;
    }

    /**
     * @return array{sub:string,email:string,email_verified:bool,name:string,picture?:string}
     */
    private function verifiedGoogleProfile(GoogleTokenVerifier $verifier, string $idToken): array
    {
        try {
            return $verifier->verify($idToken);
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages([
                'id_token' => [$e->getMessage()],
            ]);
        }
    }

    /**
     * Authenticate a user scoped by the active tenant.
     */
    public function login(LoginRequest $request, LoginAction $action, TwoFactorService $twoFactor): JsonResponse
    {
        $dto = LoginDTO::fromRequest($request->validated());

        $user = $action->execute($dto);

        // 2FA obligatoire pour les super-admins : envoi d'un code OTP avant émission du token final.
        if ($twoFactor->requiresChallenge($user)) {
            try {
                $twoFactor->sendCode($user);
            } catch (\Throwable $e) {
                Log::warning('Échec envoi 2FA super-admin', ['user_id' => $user->id, 'error' => $e->getMessage()]);

                return response()->json([
                    'message' => 'Impossible d’envoyer le code 2FA. Réessayez plus tard.',
                ], Response::HTTP_SERVICE_UNAVAILABLE);
            }

            $challengeToken = $user->createToken('2fa_challenge', ['two_factor:challenge'], now()->addMinutes(TwoFactorService::CODE_TTL_MINUTES))->plainTextToken;

            return response()->json([
                'requires_2fa' => true,
                'challenge_token' => $challengeToken,
                'message' => 'Code de vérification envoyé par e-mail.',
            ], Response::HTTP_OK);
        }

        // Génère un token API ; durée/abilities adaptées pour les super-admins.
        $token = $this->issueToken($user, $dto->remember);

        $user->loadMissing('company', 'roles', 'permissions');

        return response()->json([
            'user' => new UserResource($user),
            'access_token' => $token,
            'token_type' => 'Bearer',
        ], Response::HTTP_OK);
    }

    /**
     * Vérifie le code 2FA et émet le token admin final.
     */
    public function verifyTwoFactor(Request $request, TwoFactorService $twoFactor): JsonResponse
    {
        $request->validate([
            // Accepte TOTP (6 chiffres), OTP email (6 chiffres) ou code de secours.
            'code' => ['required', 'string', 'min:6', 'max:20'],
        ]);

        $user = $request->user();
        if (! $user || ! $user->currentAccessToken()?->can('two_factor:challenge')) {
            abort(Response::HTTP_FORBIDDEN, 'Challenge 2FA invalide.');
        }

        if (! $twoFactor->verifyChallenge($user, (string) $request->input('code'))) {
            throw ValidationException::withMessages([
                'code' => ['Code 2FA invalide ou expiré.'],
            ]);
        }

        // Révoque le token de challenge puis émet le token admin court.
        $user->currentAccessToken()->delete();
        $token = $this->issueToken($user);

        return response()->json([
            'user' => new UserResource($user->load('company', 'roles', 'permissions')),
            'access_token' => $token,
            'token_type' => 'Bearer',
        ], Response::HTTP_OK);
    }

    /**
     * Renvoie un code 2FA pour un challenge en cours.
     */
    public function resendTwoFactor(Request $request, TwoFactorService $twoFactor): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->currentAccessToken()?->can('two_factor:challenge')) {
            abort(Response::HTTP_FORBIDDEN, 'Challenge 2FA invalide.');
        }

        $twoFactor->sendCode($user);

        return response()->json(['message' => 'Nouveau code 2FA envoyé.']);
    }

    /**
     * Démarre la configuration TOTP pour un super-admin authentifié.
     */
    public function totpSetup(Request $request, TwoFactorService $twoFactor): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->is_super_admin) {
            abort(Response::HTTP_FORBIDDEN, 'Réservé aux super-admins.');
        }

        $secret = $twoFactor->beginTotpSetup($user);

        return response()->json([
            'secret' => $secret,
            'otpauth_url' => $twoFactor->getOtpauthUri($user, $secret),
        ]);
    }

    /**
     * Confirme l'activation TOTP avec un code valide.
     */
    public function totpConfirm(Request $request, TwoFactorService $twoFactor): JsonResponse
    {
        $request->validate(['code' => ['required', 'string', 'size:6']]);
        $user = $request->user();
        if (! $user || ! $user->is_super_admin) {
            abort(Response::HTTP_FORBIDDEN, 'Réservé aux super-admins.');
        }

        $codes = $twoFactor->confirmTotpSetup($user, (string) $request->input('code'));
        if ($codes === []) {
            throw ValidationException::withMessages(['code' => ['Code TOTP invalide ou configuration expirée.']]);
        }

        return response()->json([
            'message' => 'TOTP activé.',
            'recovery_codes' => $codes,
        ]);
    }

    /**
     * Désactive le TOTP (nécessite confirmation par mot de passe).
     */
    public function totpDisable(Request $request, TwoFactorService $twoFactor): JsonResponse
    {
        $request->validate(['current_password' => ['required', 'string']]);
        $user = $request->user();
        if (! $user || ! $user->is_super_admin) {
            abort(Response::HTTP_FORBIDDEN, 'Réservé aux super-admins.');
        }
        if (! Hash::check((string) $request->input('current_password'), (string) $user->password)) {
            abort(Response::HTTP_FORBIDDEN, 'Mot de passe invalide.');
        }

        $twoFactor->disableTotp($user);

        return response()->json(['message' => 'TOTP désactivé.']);
    }

    /**
     * Régénère les codes de secours (nécessite mot de passe).
     */
    public function totpRecoveryCodesRegenerate(Request $request, TwoFactorService $twoFactor): JsonResponse
    {
        $request->validate(['current_password' => ['required', 'string']]);
        $user = $request->user();
        if (! $user || ! $user->is_super_admin) {
            abort(Response::HTTP_FORBIDDEN, 'Réservé aux super-admins.');
        }
        if (! Hash::check((string) $request->input('current_password'), (string) $user->password)) {
            abort(Response::HTTP_FORBIDDEN, 'Mot de passe invalide.');
        }
        if (! $twoFactor->hasTotpEnabled($user)) {
            abort(Response::HTTP_UNPROCESSABLE_ENTITY, 'TOTP non activé.');
        }

        $codes = $twoFactor->regenerateRecoveryCodes($user);

        return response()->json(['recovery_codes' => $codes]);
    }

    /**
     * Retrieve the authenticated user's details.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => new UserResource($request->user()->load('company', 'roles')),
        ]);
    }

    /**
     * Heartbeat endpoint to update last_seen_at.
     */
    public function ping(Request $request): JsonResponse
    {
        $request->user()->withoutEvents(fn () => $request->user()->updateQuietly(['last_seen_at' => now()]));

        return response()->json(['status' => 'ok']);
    }

    /**
     * Update the authenticated user's locale preference.
     */
    public function updateLocale(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', 'in:fr,en'],
        ]);

        $request->user()->update(['locale' => $validated['locale']]);

        return response()->json([
            'locale' => $validated['locale'],
            'message' => 'Locale updated.',
        ]);
    }

    /**
     * Log out the user and revoke their token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Déconnexion réussie.',
        ]);
    }
}
