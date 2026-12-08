<?php

namespace App\Filament\Resources\FlockCycles\Pages;

use App\Filament\Resources\FlockCycles\FlockCycleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFlockCycles extends ListRecords
{
    protected static string $resource = FlockCycleResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Check-in ayam')];
    }
}
