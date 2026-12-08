<?php

declare(strict_types=1);

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Export CSV du journal d'audit super-admin.
 */
class AdminAuditLogsExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(private readonly Collection $logs) {}

    public function collection(): Collection
    {
        return $this->logs;
    }

    public function headings(): array
    {
        return ['Date', 'Admin', 'Email', 'Méthode', 'Chemin', 'Action', 'Statut', 'IP', 'User-Agent'];
    }

    public function map($log): array
    {
        return [
            $log->created_at?->format('Y-m-d H:i:s'),
            $log->user?->name ?? 'Système',
            $log->user?->email ?? '',
            $log->method ?? '',
            $log->path ?? '',
            $log->action ?? '',
            $log->status_code ?? '',
            $log->ip_address ?? '',
            $log->user_agent ?? '',
        ];
    }
}
