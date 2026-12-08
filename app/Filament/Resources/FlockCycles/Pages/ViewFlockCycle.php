<?php

namespace App\Filament\Resources\FlockCycles\Pages;

use App\Filament\Resources\FlockCycles\FlockCycleActions;
use App\Filament\Resources\FlockCycles\FlockCycleResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewFlockCycle extends ViewRecord
{
    protected static string $resource = FlockCycleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            FlockCycleActions::recordReduction()->after(fn () => $this->refreshFormData([])),
            FlockCycleActions::transfer(),
            EditAction::make(),
            FlockCycleActions::close(),
        ];
    }
}
