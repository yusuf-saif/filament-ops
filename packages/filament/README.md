# Filament Ops

Native Filament 4 & 5 UI adapter for `yusuf-saif/laravel-ops-core`.

## Installation

```bash
composer require yusuf-saif/filament-ops
```

Register the plugin on your Filament panel:

```php
use YusufSaif\FilamentOps\FilamentOpsPlugin;

public function panel(\Filament\Panel $panel): \Filament\Panel
{
    return $panel->plugin(
        FilamentOpsPlugin::make()
            ->navigationGroup('Operations')
            ->canViewOverview(fn ($user) => $user?->hasRole('admin') ?? false)
            ->canViewTechnicalDetails(fn ($user) => $user?->hasRole('developer') ?? false)
            ->canManageIncidents(fn ($user) => $user?->hasRole('ops') ?? false)
            ->canRunChecks(fn ($user) => $user?->hasRole('ops') ?? false)
    );
}
```
