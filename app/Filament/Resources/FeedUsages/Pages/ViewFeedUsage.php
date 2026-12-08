<?php

namespace App\Filament\Resources\FeedUsages\Pages;

use App\Filament\Resources\FeedUsages\FeedUsageResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewFeedUsage extends ViewRecord
{
    protected static string $resource = FeedUsageResource::class;

    protected function getHeaderActions(): array
    {
        $reload = fn () => $this->redirect($this->getResource()::getUrl('view', ['record' => $this->getRecord()]));

        return [
            EditAction::make(),
            FeedUsageResource::postAction()->after($reload),
            FeedUsageResource::cancelAction()->after($reload),
        ];
    }
}
