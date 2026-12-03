<?php

declare(strict_types=1);

namespace YusufSaif\FilamentOps\Widgets;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use YusufSaif\FilamentOps\FilamentOpsPlugin;
use YusufSaif\FilamentOps\Resources\IncidentResource;
use YusufSaif\LaravelOpsCore\Enums\IncidentSeverity;
use YusufSaif\LaravelOpsCore\Enums\IncidentStatus;
use YusufSaif\LaravelOpsCore\Models\Incident;

final class ActiveIncidentsWidget extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return FilamentOpsPlugin::get()->userCanViewOverview();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Active Incidents')
            ->query(
                Incident::query()
                    ->whereIn('status', [IncidentStatus::Open->value, IncidentStatus::Reopened->value])
                    ->latest('last_seen_at')
                    ->limit(10)
            )
            ->columns([
                TextColumn::make('code')->label('Code'),
                TextColumn::make('severity')
                    ->badge()
                    ->color(fn (IncidentSeverity $state): string => match ($state) {
                        IncidentSeverity::Critical => 'danger',
                        IncidentSeverity::Warning => 'warning',
                        IncidentSeverity::Info => 'info',
                    }),
                TextColumn::make('title')->limit(50),
                TextColumn::make('occurrence_count')->label('Occurrences'),
                TextColumn::make('last_seen_at')->since(),
            ])
            ->recordUrl(fn (Incident $record): string => IncidentResource::getUrl('view', ['record' => $record]))
            ->paginated(false);
    }
}
