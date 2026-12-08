<?php

namespace App\Filament\Resources\FlockCycles\Pages;

use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\FlockCycles\FlockCycleResource;
use App\Services\PopulationService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateFlockCycle extends CreateRecord
{
    protected static string $resource = FlockCycleResource::class;

    protected static ?string $title = 'Check-in ayam';

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(PopulationService::class)->checkIn($data, auth()->user());
        } catch (BusinessRuleException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
            $this->halt();
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
