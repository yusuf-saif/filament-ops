<?php

declare(strict_types=1);

namespace YusufSaif\FilamentOps\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use YusufSaif\FilamentOps\FilamentOpsPlugin;
use YusufSaif\LaravelOpsCore\Enums\HealthStatus;
use YusufSaif\LaravelOpsCore\Enums\IncidentStatus;
use YusufSaif\LaravelOpsCore\Models\CheckRun;
use YusufSaif\LaravelOpsCore\Models\Incident;
use YusufSaif\LaravelOpsCore\Registry\HealthCheckRegistry;

final class OpsHealthOverviewWidget extends StatsOverviewWidget
{
    public static function canView(): bool
    {
        return FilamentOpsPlugin::get()->userCanViewOverview();
    }

    protected function getStats(): array
    {
        $registry = app(HealthCheckRegistry::class);
        $checkIds = array_keys($registry->all());

        $statuses = [];
        $healthyCount = 0;
        $lastCheckedAt = null;

        foreach ($checkIds as $checkId) {
            $latest = CheckRun::query()
                ->where('check_id', $checkId)
                ->latest('checked_at')
                ->first();

            if ($latest !== null) {
                $statuses[] = $latest->status;

                if ($latest->status === HealthStatus::Healthy) {
                    $healthyCount++;
                }

                if ($lastCheckedAt === null || $latest->checked_at?->greaterThan($lastCheckedAt)) {
                    $lastCheckedAt = $latest->checked_at;
                }
            }
        }

        $overall = HealthStatus::worstOf(...$statuses);
        $activeIncidents = Incident::query()
            ->whereIn('status', [IncidentStatus::Open->value, IncidentStatus::Reopened->value])
            ->count();

        return [
            Stat::make('Overall Status', strtoupper($overall->value))
                ->color(match ($overall) {
                    HealthStatus::Healthy => 'success',
                    HealthStatus::Warning => 'warning',
                    HealthStatus::Failed => 'danger',
                    HealthStatus::Unknown => 'gray',
                }),
            Stat::make('Active Incidents', (string) $activeIncidents)
                ->color($activeIncidents > 0 ? 'danger' : 'success'),
            Stat::make('Healthy Checks', "{$healthyCount} / ".count($checkIds)),
            Stat::make('Last Run', $lastCheckedAt?->diffForHumans() ?? 'Never'),
        ];
    }
}
