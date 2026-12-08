<?php

namespace App\Filament\Resources\FeedUsages\Pages;

use App\Filament\Resources\FeedUsages\FeedUsageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFeedUsages extends ListRecords
{
    protected static string $resource = FeedUsageResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
