<?php

namespace App\Filament\Resources\FeedUsages\Pages;

use App\Filament\Resources\FeedUsages\FeedUsageResource;
use Filament\Resources\Pages\EditRecord;

class EditFeedUsage extends EditRecord
{
    protected static string $resource = FeedUsageResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
