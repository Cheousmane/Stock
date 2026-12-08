<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Protège les routes du panneau super-administrateur.
     *
     * Contrôles appliqués :
     * - utilisateur authentifié et super-admin ;
     * - compte actif (non suspendu) ;
     * - compte non gelé ;
     * - liste blanche IP optionnelle via ADMIN_ALLOWED_IPS (séparée par des virgules).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Refuse l'accès si l'utilisateur n'est pas un super-administrateur.
        if (! $user || ! $user->is_super_admin) {
            abort(Response::HTTP_FORBIDDEN, __('Accès administrateur requis.'));
        }

        // Exige un token Sanctum avec l'ability admin:access pour les accès API admin.
        if ($user->currentAccessToken() && ! $user->tokenCan('admin:access')) {
            abort(Response::HTTP_FORBIDDEN, 'Token administrateur requis.');
        }

        // Refuse l'accès aux comptes désactivés, même s'ils sont super-admin.
        if ($user->is_active === false) {
            abort(Response::HTTP_FORBIDDEN, 'Compte administrateur désactivé.');
        }

        // Refuse l'accès aux comptes gelés.
        if (method_exists($user, 'isFrozen') && $user->isFrozen()) {
            abort(Response::HTTP_FORBIDDEN, 'Compte administrateur gelé.');
        }

        // Restriction optionnelle par IP pour réduire la surface d'attaque.
        $allowedIps = array_values(array_filter(array_map(
            static fn (string $ip): string => trim($ip),
            explode(',', (string) env('ADMIN_ALLOWED_IPS', ''))
        )));

        if ($allowedIps !== [] && ! in_array((string) $request->ip(), $allowedIps, true)) {
            abort(Response::HTTP_FORBIDDEN, 'Accès administrateur refusé depuis cette adresse IP.');
        }

        // Met à jour la présence sans déclencher d'événements inutiles.
        if (! $user->last_seen_at || $user->last_seen_at->diffInMinutes(now()) >= 5) {
            $user->withoutEvents(fn () => $user->updateQuietly(['last_seen_at' => now()]));
        }

        return $next($request);
    }
}
