<?php

declare(strict_types=1);

namespace YusufSaif\FilamentOps\Pages;

use BackedEnum;
use Filament\Pages\Page;
use UnitEnum;
use YusufSaif\FilamentOps\FilamentOpsPlugin;
use YusufSaif\LaravelOpsCore\Models\CheckRun;
use YusufSaif\LaravelOpsCore\Registry\HealthCheckRegistry;

final class HealthChecksPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-check-badge';

    protected static ?string $navigationLabel = 'Health Checks';

    protected static ?string $title = 'Health Checks';

    protected string $view = 'filament-ops::pages.health-checks';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return FilamentOpsPlugin::get()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        return FilamentOpsPlugin::get()->getNavigationSort() + 1;
    }

    public static function canAccess(): bool
    {
        return FilamentOpsPlugin::get()->userCanViewOverview();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getChecksData(): array
    {
        $registry = app(HealthCheckRegistry::class);
        $showTechnical = FilamentOpsPlugin::get()->userCanViewTechnicalDetails();
        $rows = [];

        foreach ($registry->all() as $id => $check) {
            $latest = CheckRun::query()
                ->where('check_id', $id)
                ->latest('checked_at')
                ->first();

            $rows[] = [
                'id' => $id,
                'name' => $check->name(),
                'category' => $check->category(),
                'status' => $latest?->status->value ?? 'unknown',
                'summary' => $latest?->summary ?? 'Not yet run.',
                'guidance' => $latest?->guidance,
                'duration_ms' => $latest?->duration_ms,
                'checked_at' => $latest?->checked_at?->diffForHumans(),
                'metadata' => $showTechnical ? $latest?->metadata : null,
            ];
        }

        return $rows;
    }
}
