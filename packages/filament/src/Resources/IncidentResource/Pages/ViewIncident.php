<?php

declare(strict_types=1);

namespace YusufSaif\FilamentOps\Resources\IncidentResource\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use YusufSaif\FilamentOps\FilamentOpsPlugin;
use YusufSaif\FilamentOps\Resources\IncidentResource;
use YusufSaif\LaravelOpsCore\Adapters\Telescope\TelescopeLinkResolver;
use YusufSaif\LaravelOpsCore\Enums\IncidentStatus;
use YusufSaif\LaravelOpsCore\Incidents\IncidentManager;
use YusufSaif\LaravelOpsCore\Models\Incident;

final class ViewIncident extends ViewRecord
{
    protected static string $resource = IncidentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewInTelescope')
                ->label('View in Telescope')
                ->icon('heroicon-o-magnifying-glass')
                ->color('gray')
                ->url(fn (Incident $record): ?string => app(TelescopeLinkResolver::class)->resolveForIncident($record))
                ->openUrlInNewTab()
                ->visible(fn (Incident $record): bool => FilamentOpsPlugin::get()->userCanViewTechnicalDetails()
                    && app(TelescopeLinkResolver::class)->resolveForIncident($record) !== null),

            Action::make('acknowledge')
                ->label('Acknowledge')
                ->color('warning')
                ->icon('heroicon-o-eye')
                ->visible(fn (Incident $record): bool => FilamentOpsPlugin::get()->userCanManageIncidents()
                    && in_array($record->status, [IncidentStatus::Open, IncidentStatus::Reopened], true))
                ->form([
                    Textarea::make('note')->label('Investigation Note'),
                ])
                ->action(function (Incident $record, array $data, IncidentManager $manager): void {
                    $manager->acknowledge($record, auth()->id(), $data['note'] ?? null);

                    Notification::make()->title('Incident acknowledged')->success()->send();
                }),

            Action::make('resolve')
                ->label('Resolve')
                ->color('success')
                ->icon('heroicon-o-check-circle')
                ->visible(fn (Incident $record): bool => FilamentOpsPlugin::get()->userCanManageIncidents()
                    && $record->status !== IncidentStatus::Resolved)
                ->form([
                    Textarea::make('note')->label('Resolution Note'),
                ])
                ->action(function (Incident $record, array $data, IncidentManager $manager): void {
                    $manager->resolve($record, auth()->id(), $data['note'] ?? null);

                    Notification::make()->title('Incident resolved')->success()->send();
                }),

            Action::make('reopen')
                ->label('Reopen')
                ->color('danger')
                ->icon('heroicon-o-arrow-path')
                ->visible(fn (Incident $record): bool => FilamentOpsPlugin::get()->userCanManageIncidents()
                    && $record->status === IncidentStatus::Resolved)
                ->form([
                    Textarea::make('note')->label('Reopen Reason'),
                ])
                ->action(function (Incident $record, array $data, IncidentManager $manager): void {
                    $manager->reopen($record, auth()->id(), $data['note'] ?? null);

                    Notification::make()->title('Incident reopened')->warning()->send();
                }),
        ];
    }
}
