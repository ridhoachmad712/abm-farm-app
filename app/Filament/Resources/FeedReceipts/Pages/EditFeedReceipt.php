<?php

namespace App\Filament\Resources\FeedReceipts\Pages;

use App\Filament\Resources\FeedReceipts\FeedReceiptResource;
use Filament\Resources\Pages\EditRecord;

class EditFeedReceipt extends EditRecord
{
    protected static string $resource = FeedReceiptResource::class;

    protected function getHeaderActions(): array
    {
        return [FeedReceiptResource::postAction()];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
