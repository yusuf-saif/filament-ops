<?php

declare(strict_types=1);

namespace YusufSaif\FilamentOps\Resources\IncidentResource\Pages;

use Filament\Resources\Pages\ListRecords;
use YusufSaif\FilamentOps\Resources\IncidentResource;

final class ListIncidents extends ListRecords
{
    protected static string $resource = IncidentResource::class;
}
