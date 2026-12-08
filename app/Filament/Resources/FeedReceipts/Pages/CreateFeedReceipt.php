<?php

namespace App\Filament\Resources\FeedReceipts\Pages;

use App\Filament\Resources\FeedReceipts\FeedReceiptResource;
use App\Support\DocumentNumber;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Carbon;

class CreateFeedReceipt extends CreateRecord
{
    protected static string $resource = FeedReceiptResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['number'] = DocumentNumber::next('PNR', 'feed_receipts', Carbon::parse($data['receipt_date']));
        $data['status'] = 'draft';
        $data['created_by'] = auth()->id();

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
