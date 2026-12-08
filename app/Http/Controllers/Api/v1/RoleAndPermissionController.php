<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\RoleRequest;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

class RoleAndPermissionController extends Controller
{
    private function authorizeUserManagement(): void
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId(TenantContext::getCompanyId());
        if (! auth()->user()->hasPermissionTo('manage_users') && ! auth()->user()->hasRole('admin')) {
            abort(Response::HTTP_FORBIDDEN, 'Action non autorisée.');
        }
    }

    public function roles(): JsonResponse
    {
        $this->authorizeUserManagement();
        $companyId = TenantContext::getCompanyId();

        return response()->json(
            Role::query()
                ->where('company_id', $companyId)
                ->with('permissions')
                ->orderBy('name')
                ->get()
                ->map(fn (Role $role) => $this->serializeRole($role))
                ->values()
        );
    }

    public function permissions(): JsonResponse
    {
        $this->authorizeUserManagement();

        return response()->json(
            Permission::query()
                ->where('guard_name', 'web')
                ->orderBy('name')
                ->pluck('name')
                ->values()
        );
    }

    /**
     * Crée un rôle personnalisé pour l'entreprise courante.
     */
    public function store(RoleRequest $request): JsonResponse
    {
        $this->authorizeUserManagement();
        $companyId = TenantContext::getCompanyId();

        $role = Role::create([
            'name' => $request->string('name')->trim()->value(),
            'guard_name' => 'web',
            'company_id' => $companyId,
        ]);

        $permissions = $request->input('permissions', []);
        $role->syncPermissions($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return response()->json($this->serializeRole($role->load('permissions')), Response::HTTP_CREATED);
    }

    /**
     * Met à jour un rôle du tenant et synchronise ses permissions.
     */
    public function update(RoleRequest $request, Role $role): JsonResponse
    {
        $this->authorizeUserManagement();
        $this->assertRoleBelongsToTenant($role);

        $role->update([
            'name' => $request->string('name')->trim()->value(),
        ]);

        if ($request->has('permissions')) {
            $role->syncPermissions($request->input('permissions', []));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return response()->json($this->serializeRole($role->load('permissions')));
    }

    /**
     * Supprime un rôle personnalisé (interdit pour admin ou rôle encore assigné).
     */
    public function destroy(Role $role): JsonResponse
    {
        $this->authorizeUserManagement();
        $this->assertRoleBelongsToTenant($role);

        if ($role->name === 'admin') {
            abort(Response::HTTP_UNPROCESSABLE_ENTITY, 'Le rôle admin ne peut pas être supprimé.');
        }

        if ($role->users()->exists()) {
            abort(Response::HTTP_UNPROCESSABLE_ENTITY, 'Ce rôle est attribué à des utilisateurs.');
        }

        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    private function assertRoleBelongsToTenant(Role $role): void
    {
        if ((int) $role->company_id !== (int) TenantContext::getCompanyId()) {
            abort(Response::HTTP_NOT_FOUND);
        }
    }

    /** @return array{id:int,name:string,permissions:Collection<int,string>} */
    private function serializeRole(Role $role): array
    {
        return [
            'id' => $role->id,
            'name' => $role->name,
            'permissions' => $role->permissions->pluck('name')->values(),
        ];
    }
}
