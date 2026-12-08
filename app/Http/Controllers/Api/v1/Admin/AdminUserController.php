<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminUserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $sortable = ['name', 'email', 'created_at', 'last_login_at', 'last_seen_at', 'id'];
        $sort = $request->input('sort', 'created_at');
        $order = strtolower($request->input('order', 'desc')) === 'asc' ? 'asc' : 'desc';

        if (! in_array($sort, $sortable, true)) {
            $sort = 'created_at';
        }

        $users = User::withoutGlobalScopes()
            ->with('company:id,name,slug,plan_id,status,trial_started_at,trial_ends_at', 'company.plan', 'roles')
            ->when($request->input('search'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->input('company_id'), function ($query, $companyId) {
                $query->where('company_id', $companyId);
            })
            ->when($request->input('is_super_admin') !== null, function ($query) use ($request) {
                $query->where('is_super_admin', filter_var($request->input('is_super_admin'), FILTER_VALIDATE_BOOLEAN));
            })
            ->when($request->input('frozen') !== null, function ($query) use ($request) {
                filter_var($request->input('frozen'), FILTER_VALIDATE_BOOLEAN)
                    ? $query->whereNotNull('frozen_at')
                    : $query->whereNull('frozen_at');
            })
            ->orderBy($sort, $order)
            ->paginate(min($request->integer('per_page', 20), 100));

        $users->getCollection()->transform(function ($user) {
            return [
                'id' => $user->id,
                'uuid' => $user->uuid,
                'name' => $user->name,
                'email' => $user->email,
                'locale' => $user->locale,
                'is_super_admin' => $user->is_super_admin,
                'is_active' => $user->is_active,
                'frozen_at' => $user->frozen_at?->toIso8601String(),
                'is_frozen' => $user->frozen_at !== null,
                'is_online' => $user->isOnline(),
                'last_login_at' => $user->last_login_at?->toIso8601String(),
                'last_seen_at' => $user->last_seen_at?->toIso8601String(),
                'created_at' => $user->created_at?->toIso8601String(),
                'company' => $user->company ? [
                    'id' => $user->company->id,
                    'name' => $user->company->name,
                    'slug' => $user->company->slug,
                    'status' => $user->company->status,
                    'trial_started_at' => $user->company->trial_started_at?->toIso8601String(),
                    'trial_ends_at' => $user->company->trial_ends_at?->toIso8601String(),
                    'plan' => $user->company->plan ? [
                        'id' => $user->company->plan->id,
                        'name' => $user->company->plan->name,
                        'slug' => $user->company->plan->slug,
                        'price_xof' => $user->company->plan->price_xof,
                    ] : null,
                ] : null,
                'roles' => $user->roles->pluck('name'),
            ];
        });

        return response()->json($users, Response::HTTP_OK);
    }

    public function suspend(Request $request, $id): JsonResponse
    {
        // Récupère l'utilisateur cible hors scope tenant pour l'administration globale.
        $user = User::withoutGlobalScopes()->findOrFail($id);

        // Empêche la suspension d'un super-admin ou du compte connecté lui-même.
        if ($user->is_super_admin) {
            return response()->json(['message' => 'Impossible de suspendre un Super Admin.'], Response::HTTP_FORBIDDEN);
        }
        if ((int) $request->user()->id === (int) $user->id) {
            return response()->json(['message' => 'Vous ne pouvez pas suspendre votre propre compte.'], Response::HTTP_FORBIDDEN);
        }

        // Capture l'état avant/après pour l'audit admin.
        $request->attributes->set('admin_audit', [
            'before_state' => ['user_id' => $user->id, 'is_active' => $user->is_active, 'email' => $user->email],
        ]);

        $user->forceFill(['is_active' => false])->save();
        $request->attributes->set('admin_audit', [
            'before_state' => ['user_id' => $user->id, 'is_active' => true, 'email' => $user->email],
            'after_state' => ['user_id' => $user->id, 'is_active' => false, 'email' => $user->email],
        ]);

        // Révoque tous les tokens API pour couper immédiatement l'accès.
        $user->tokens()->delete();

        // Journalise l'action sensible pour audit.
        activity()
            ->causedBy($request->user())
            ->performedOn($user)
            ->event('admin.user.suspended')
            ->withProperties([
                'target_user_id' => $user->id,
                'target_email' => $user->email,
                'company_id' => $user->company_id,
            ])
            ->log('Utilisateur suspendu par un super-admin');

        return response()->json(['message' => 'Utilisateur suspendu.', 'is_active' => false], Response::HTTP_OK);
    }

    public function activate(Request $request, $id): JsonResponse
    {
        // Récupère l'utilisateur cible hors scope tenant pour l'administration globale.
        $user = User::withoutGlobalScopes()->findOrFail($id);
        // Capture l'état avant/après pour l'audit admin.
        $request->attributes->set('admin_audit', [
            'before_state' => ['user_id' => $user->id, 'is_active' => $user->is_active, 'email' => $user->email],
            'after_state' => ['user_id' => $user->id, 'is_active' => true, 'email' => $user->email],
        ]);
        $user->forceFill(['is_active' => true])->save();

        // Journalise la réactivation pour audit.
        activity()
            ->causedBy($request->user())
            ->performedOn($user)
            ->event('admin.user.activated')
            ->withProperties([
                'target_user_id' => $user->id,
                'target_email' => $user->email,
                'company_id' => $user->company_id,
            ])
            ->log('Utilisateur réactivé par un super-admin');

        return response()->json(['message' => 'Utilisateur activé.', 'is_active' => true], Response::HTTP_OK);
    }
}
