<?php

declare(strict_types=1);

namespace YusufSaif\FilamentOps;

use Closure;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Illuminate\Support\Facades\Gate;
use YusufSaif\FilamentOps\Pages\HealthChecksPage;
use YusufSaif\FilamentOps\Pages\SystemHealthPage;
use YusufSaif\FilamentOps\Resources\IncidentResource;
use YusufSaif\FilamentOps\Widgets\ActiveIncidentsWidget;
use YusufSaif\FilamentOps\Widgets\LatestCheckRunsWidget;
use YusufSaif\FilamentOps\Widgets\OpsHealthOverviewWidget;

final class FilamentOpsPlugin implements Plugin
{
    private string|Closure|null $navigationGroup = 'Operations';

    private int $navigationSort = 100;

    private bool $registerWidgets = true;

    private ?Closure $canViewOverviewUsing = null;

    private ?Closure $canViewTechnicalDetailsUsing = null;

    private ?Closure $canManageIncidentsUsing = null;

    private ?Closure $canRunChecksUsing = null;

    public static function make(): static
    {
        return app(self::class);
    }

    public static function get(): static
    {
        /** @var static $plugin */
        $plugin = filament(app(self::class)->getId());

        return $plugin;
    }

    public function getId(): string
    {
        return 'filament-ops';
    }

    public function navigationGroup(string|Closure|null $group = 'Operations'): static
    {
        $this->navigationGroup = $group;

        return $this;
    }

    public function getNavigationGroup(): ?string
    {
        return $this->navigationGroup instanceof Closure
            ? ($this->navigationGroup)()
            : $this->navigationGroup;
    }

    public function navigationSort(int $sort = 100): static
    {
        $this->navigationSort = $sort;

        return $this;
    }

    public function getNavigationSort(): int
    {
        return $this->navigationSort;
    }

    public function registerWidgets(bool $condition = true): static
    {
        $this->registerWidgets = $condition;

        return $this;
    }

    public function shouldRegisterWidgets(): bool
    {
        return $this->registerWidgets;
    }

    public function canViewOverview(?Closure $callback): static
    {
        $this->canViewOverviewUsing = $callback;

        return $this;
    }

    public function canViewTechnicalDetails(?Closure $callback): static
    {
        $this->canViewTechnicalDetailsUsing = $callback;

        return $this;
    }

    public function canManageIncidents(?Closure $callback): static
    {
        $this->canManageIncidentsUsing = $callback;

        return $this;
    }

    public function canRunChecks(?Closure $callback): static
    {
        $this->canRunChecksUsing = $callback;

        return $this;
    }

    public function userCanViewOverview(): bool
    {
        return $this->evaluateAuthorization($this->canViewOverviewUsing, 'ops.view-overview');
    }

    public function userCanViewTechnicalDetails(): bool
    {
        return $this->evaluateAuthorization($this->canViewTechnicalDetailsUsing, 'ops.view-technical-details');
    }

    public function userCanManageIncidents(): bool
    {
        return $this->evaluateAuthorization($this->canManageIncidentsUsing, 'ops.manage-incidents');
    }

    public function userCanRunChecks(): bool
    {
        return $this->evaluateAuthorization($this->canRunChecksUsing, 'ops.run-checks');
    }

    public function register(Panel $panel): void
    {
        $panel
            ->pages([
                SystemHealthPage::class,
                HealthChecksPage::class,
            ])
            ->resources([
                IncidentResource::class,
            ]);

        if ($this->registerWidgets) {
            $panel->widgets([
                OpsHealthOverviewWidget::class,
                LatestCheckRunsWidget::class,
                ActiveIncidentsWidget::class,
            ]);
        }
    }

    public function boot(Panel $panel): void
    {
        //
    }

    private function evaluateAuthorization(?Closure $callback, string $ability): bool
    {
        $user = auth()->user();

        if ($callback !== null) {
            return (bool) $callback($user);
        }

        if ($user === null) {
            return false;
        }

        return Gate::forUser($user)->allows($ability);
    }
}
