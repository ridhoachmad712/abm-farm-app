<?php

namespace App\Filament\Resources\FeedReceipts\Pages;

use App\Filament\Resources\FeedReceipts\FeedReceiptResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewFeedReceipt extends ViewRecord
{
    protected static string $resource = FeedReceiptResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            FeedReceiptResource::postAction()->after(fn () => $this->redirect($this->getResource()::getUrl('view', ['record' => $this->getRecord()]))),
            FeedReceiptResource::cancelAction()->after(fn () => $this->redirect($this->getResource()::getUrl('view', ['record' => $this->getRecord()]))),
        ];
    }
}
