<?php

namespace App\Filament\Resources\FlockCycles\Pages;

use App\Filament\Resources\FlockCycles\FlockCycleResource;
use Filament\Resources\Pages\EditRecord;

class EditFlockCycle extends EditRecord
{
    protected static string $resource = FlockCycleResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Field yang membentuk populasi tidak boleh berubah lewat edit.
        unset($data['house_id'], $data['hatch_date'], $data['checkin_date'], $data['initial_population']);

        return $data;
    }
}
