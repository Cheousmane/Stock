<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1\Admin;

use App\Exports\AdminAuditLogsExport;
use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/**
 * Contrôleur du journal dédié aux actions super-admin.
 * Permet de consulter qui a fait quoi, quand, depuis quelle IP et avec quel résultat.
 */
class AdminAuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $logs = $this->filteredQuery($request)
            ->latest('created_at')
            ->paginate(min($request->integer('per_page', 25), 100));

        return response()->json($logs, Response::HTTP_OK);
    }

    /**
     * Exporte les entrées d'audit filtrées en CSV.
     */
    public function export(Request $request)
    {
        $logs = $this->filteredQuery($request)->latest('created_at')->limit(10000)->get();

        return Excel::download(
            new AdminAuditLogsExport($logs),
            'audit-admin-'.date('Y-m-d-His').'.csv',
            \Maatwebsite\Excel\Excel::CSV
        );
    }

    private function filteredQuery(Request $request)
    {
        return AdminAuditLog::query()
            ->with('user:id,name,email,is_super_admin')
            ->when($request->input('search'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('action', 'like', "%{$search}%")
                        ->orWhere('path', 'like', "%{$search}%")
                        ->orWhere('route_name', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($userQuery) use ($search) {
                            $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->when($request->input('user_id'), fn ($q, $userId) => $q->where('user_id', $userId))
            ->when($request->input('method'), fn ($q, $method) => $q->where('method', strtoupper($method)))
            ->when($request->input('status_code'), fn ($q, $status) => $q->where('status_code', $status))
            ->when($request->input('date_from'), fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($request->input('date_to'), fn ($q, $date) => $q->whereDate('created_at', '<=', $date));
    }
}
