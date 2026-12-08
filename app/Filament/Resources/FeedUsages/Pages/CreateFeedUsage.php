<?php

namespace App\Filament\Resources\FeedUsages\Pages;

use App\Filament\Resources\FeedUsages\FeedUsageResource;
use App\Support\DocumentNumber;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Carbon;

class CreateFeedUsage extends CreateRecord
{
    protected static string $resource = FeedUsageResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['number'] = DocumentNumber::next('PMK', 'feed_usages', Carbon::parse($data['usage_date']));
        $data['status'] = 'draft';
        $data['created_by'] = auth()->id();

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
