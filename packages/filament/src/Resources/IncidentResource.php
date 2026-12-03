<?php

declare(strict_types=1);

namespace YusufSaif\FilamentOps\Resources;

use BackedEnum;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;
use YusufSaif\FilamentOps\FilamentOpsPlugin;
use YusufSaif\FilamentOps\Resources\IncidentResource\Pages\ListIncidents;
use YusufSaif\FilamentOps\Resources\IncidentResource\Pages\ViewIncident;
use YusufSaif\LaravelOpsCore\Enums\IncidentSeverity;
use YusufSaif\LaravelOpsCore\Enums\IncidentStatus;
use YusufSaif\LaravelOpsCore\Models\Incident;

final class IncidentResource extends Resource
{
    protected static ?string $model = Incident::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static ?string $navigationLabel = 'Incidents';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return FilamentOpsPlugin::get()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        return FilamentOpsPlugin::get()->getNavigationSort() + 2;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Incident::query()
            ->whereIn('status', [IncidentStatus::Open->value, IncidentStatus::Reopened->value])
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function canAccess(): bool
    {
        return FilamentOpsPlugin::get()->userCanViewOverview();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->searchable()->sortable(),
                TextColumn::make('severity')
                    ->badge()
                    ->color(fn (IncidentSeverity $state): string => match ($state) {
                        IncidentSeverity::Critical => 'danger',
                        IncidentSeverity::Warning => 'warning',
                        IncidentSeverity::Info => 'info',
                    }),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (IncidentStatus $state): string => match ($state) {
                        IncidentStatus::Open, IncidentStatus::Reopened => 'danger',
                        IncidentStatus::Acknowledged => 'warning',
                        IncidentStatus::Resolved => 'success',
                    }),
                TextColumn::make('source')->badge()->color('gray'),
                TextColumn::make('title')->searchable()->limit(50),
                TextColumn::make('occurrence_count')->label('Count')->sortable(),
                TextColumn::make('last_seen_at')->since()->sortable(),
            ])
            ->defaultSort('last_seen_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(IncidentStatus::cases())->mapWithKeys(
                        fn (IncidentStatus $status): array => [$status->value => ucfirst($status->value)]
                    )->all()),
                SelectFilter::make('severity')
                    ->options(collect(IncidentSeverity::cases())->mapWithKeys(
                        fn (IncidentSeverity $severity): array => [$severity->value => ucfirst($severity->value)]
                    )->all()),
                SelectFilter::make('source')
                    ->options([
                        'check' => 'Check',
                        'failed_job' => 'Failed Job',
                        'exception' => 'Exception',
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Incident Summary')
                ->columns(3)
                ->schema([
                    TextEntry::make('code'),
                    TextEntry::make('severity')->badge(),
                    TextEntry::make('status')->badge(),
                    TextEntry::make('title')->columnSpanFull(),
                    TextEntry::make('summary')->columnSpanFull(),
                    TextEntry::make('guidance')
                        ->placeholder('No guidance provided.')
                        ->columnSpanFull(),
                    TextEntry::make('occurrence_count')->label('Occurrences'),
                    TextEntry::make('first_seen_at')->dateTime(),
                    TextEntry::make('last_seen_at')->dateTime(),
                ]),

            Section::make('Technical Metadata')
                ->visible(fn (): bool => FilamentOpsPlugin::get()->userCanViewTechnicalDetails())
                ->schema([
                    TextEntry::make('metadata')
                        ->formatStateUsing(fn (mixed $state): string => json_encode($state, JSON_PRETTY_PRINT) ?: '{}'),
                ]),

            Section::make('Audit Timeline')
                ->schema([
                    RepeatableEntry::make('events')
                        ->schema([
                            TextEntry::make('type')->badge(),
                            TextEntry::make('actor_type'),
                            TextEntry::make('note')->placeholder('-'),
                            TextEntry::make('created_at')->dateTime(),
                        ])
                        ->columns(4),
                ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListIncidents::route('/'),
            'view' => ViewIncident::route('/{record}'),
        ];
    }
}
