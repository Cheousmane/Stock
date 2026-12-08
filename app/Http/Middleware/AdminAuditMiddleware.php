<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\AdminAlertService;
use App\Services\AdminAuditService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware de journalisation des actions admin.
 * Enregistre chaque requête admin avec IP, user-agent, action et statut.
 * Déclenche aussi une alerte sur les actions critiques.
 */
class AdminAuditMiddleware
{
    public function __construct(
        private readonly AdminAuditService $audit,
        private readonly AdminAlertService $alerts,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Journalise après exécution pour capturer le code de statut final.
        try {
            // Fusionne le contexte avant/après éventuellement posé par le contrôleur.
            $context = array_merge(
                (array) $request->attributes->get('admin_audit', []),
                ['status_code' => $response->getStatusCode()],
            );
            $this->audit->log($request, $context);
            $this->alerts->notifyIfCritical($request, $response->getStatusCode());
        } catch (\Throwable) {
            // L'audit/l'alerte ne doivent jamais casser la requête admin.
        }

        return $response;
    }
}
