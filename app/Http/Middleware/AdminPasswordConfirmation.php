<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exige une re-confirmation du mot de passe pour les actions admin sensibles.
 * Le client doit envoyer `current_password` dans la requête.
 */
class AdminPasswordConfirmation
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Vérifie la présence du mot de passe de confirmation.
        $request->validate([
            'current_password' => ['required', 'string'],
        ]);

        // Compare avec le hash du mot de passe de l'admin connecté.
        if (! $user || ! Hash::check((string) $request->input('current_password'), (string) $user->password)) {
            abort(Response::HTTP_FORBIDDEN, 'Mot de passe administrateur invalide.');
        }

        return $next($request);
    }
}
