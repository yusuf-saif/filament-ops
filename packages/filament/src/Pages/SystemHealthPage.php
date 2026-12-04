<?php

declare(strict_types=1);

namespace YusufSaif\FilamentOps\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\RateLimiter;
use UnitEnum;
use YusufSaif\FilamentOps\FilamentOpsPlugin;
use YusufSaif\FilamentOps\Widgets\ActiveIncidentsWidget;
use YusufSaif\FilamentOps\Widgets\LatestCheckRunsWidget;
use YusufSaif\FilamentOps\Widgets\OpsHealthOverviewWidget;
use YusufSaif\LaravelOpsCore\Adapters\Pulse\PulseLinkResolver;
use YusufSaif\LaravelOpsCore\Incidents\IncidentManager;
use YusufSaif\LaravelOpsCore\Repositories\CheckRunRepository;
use YusufSaif\LaravelOpsCore\Runner\HealthCheckRunner;

final class SystemHealthPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-heart';

    protected static ?string $navigationLabel = 'System Health';

    protected static ?string $title = 'System Health';

    protected string $view = 'filament-ops::pages.system-health';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return FilamentOpsPlugin::get()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        return FilamentOpsPlugin::get()->getNavigationSort();
    }

    public static function canAccess(): bool
    {
        return FilamentOpsPlugin::get()->userCanViewOverview();
    }

    protected function getHeaderActions(): array
    {
        $pulseUrl = app(PulseLinkResolver::class)->resolveUrl();

        return [
            Action::make('openPulse')
                ->label('Open in Laravel Pulse')
                ->icon('heroicon-o-chart-bar')
                ->color('gray')
                ->url($pulseUrl)
                ->openUrlInNewTab()
                ->visible(fn (): bool => $pulseUrl !== null && FilamentOpsPlugin::get()->userCanViewTechnicalDetails()),

            Action::make('runChecks')
                ->label('Run Checks Now')
                ->icon('heroicon-o-play')
                ->visible(fn (): bool => FilamentOpsPlugin::get()->userCanRunChecks())
                ->action(function (HealthCheckRunner $runner, CheckRunRepository $repository, IncidentManager $incidents): void {
                    $key = 'filament-ops:run-checks:'.(auth()->id() ?? 'guest');

                    if (RateLimiter::tooManyAttempts($key, 5)) {
                        Notification::make()
                            ->title('Rate limit exceeded')
                            ->body('Please wait a moment before running checks again.')
                            ->warning()
                            ->send();

                        return;
                    }

                    RateLimiter::hit($key, 60);

                    $results = $runner->runAll();
                    $repository->storeMany($results);

                    foreach ($results as $result) {
                        $incidents->recordCheckResult($result);
                    }

                    Notification::make()
                        ->title('Health checks completed')
                        ->body(count($results).' check(s) executed.')
                        ->success()
                        ->send();
                }),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            OpsHealthOverviewWidget::class,
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [
            LatestCheckRunsWidget::class,
            ActiveIncidentsWidget::class,
        ];
    }
}
