<?php

namespace App\Filament\Resources\FeedFormulations\Pages;

use App\Filament\Resources\FeedFormulations\FeedFormulationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageFeedFormulations extends ManageRecords
{
    protected static string $resource = FeedFormulationResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
