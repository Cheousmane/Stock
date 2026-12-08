<?php

declare(strict_types=1);

namespace App\Support;

use App\Services\AnalyticsService;
use Illuminate\Support\Facades\Cache;

final class DashboardCache
{
    public const TTL = 120;

    public static function key(int $companyId, string $period = '30d'): string
    {
        return "dashboard.{$companyId}.{$period}";
    }

    public static function forget(int $companyId): void
    {
        // Invalide toutes les variantes de période du dashboard
        foreach (['30d', '90d', '12m'] as $p) {
            Cache::forget(self::key($companyId, $p));
        }
        Cache::forget("dashboard.{$companyId}");
        Cache::forget("dashboard.aggregates.v2.{$companyId}");
        Cache::forget("capital.{$companyId}");
        AnalyticsService::forgetForCompany($companyId);
    }
}
