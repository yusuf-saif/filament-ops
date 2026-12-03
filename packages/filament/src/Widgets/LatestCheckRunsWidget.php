<?php

declare(strict_types=1);

namespace YusufSaif\FilamentOps\Widgets;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use YusufSaif\FilamentOps\FilamentOpsPlugin;
use YusufSaif\LaravelOpsCore\Enums\HealthStatus;
use YusufSaif\LaravelOpsCore\Models\CheckRun;

final class LatestCheckRunsWidget extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return FilamentOpsPlugin::get()->userCanViewOverview();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Latest Check Runs')
            ->query(
                CheckRun::query()->latest('checked_at')->limit(10)
            )
            ->columns([
                TextColumn::make('check_id')->label('Check'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (HealthStatus $state): string => match ($state) {
                        HealthStatus::Healthy => 'success',
                        HealthStatus::Warning => 'warning',
                        HealthStatus::Failed => 'danger',
                        HealthStatus::Unknown => 'gray',
                    }),
                TextColumn::make('summary')->limit(60),
                TextColumn::make('duration_ms')
                    ->label('Duration')
                    ->formatStateUsing(fn (?float $state): string => $state !== null ? number_format($state, 2).' ms' : '-'),
                TextColumn::make('checked_at')->since(),
            ])
            ->paginated(false);
    }
}
