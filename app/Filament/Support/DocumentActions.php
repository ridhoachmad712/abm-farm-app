<?php

namespace App\Filament\Support;

use App\Exceptions\BusinessRuleException;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/** Aksi Posting dan Batalkan yang dipakai dokumen stok. */
final class DocumentActions
{
    /** @param callable(Model):void $handler */
    public static function post(callable $handler, callable $visible, string $description): Action
    {
        return Action::make('post')
            ->label('Posting')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Posting dokumen?')
            ->modalDescription($description)
            ->modalSubmitActionLabel('Ya, posting')
            ->visible($visible)
            ->action(function (Model $record, Action $action) use ($handler) {
                try {
                    $handler($record);
                } catch (BusinessRuleException $e) {
                    Notification::make()->title('Tidak dapat diposting')->body($e->getMessage())->danger()->persistent()->send();
                    $action->halt();
                }
                Notification::make()->title('Dokumen berhasil diposting')->success()->send();
            });
    }

    /** @param callable(Model,string):void $handler */
    public static function cancel(callable $handler, callable $visible): Action
    {
        return Action::make('cancel')
            ->label('Batalkan')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->modalHeading('Batalkan dokumen')
            ->modalDescription('Dokumen tidak dihapus. Statusnya menjadi Dibatalkan dan stok dikembalikan bila sudah diposting.')
            ->schema([
                Textarea::make('reason')->label('Alasan pembatalan')->required()->maxLength(500),
            ])
            ->visible($visible)
            ->action(function (Model $record, array $data, Action $action) use ($handler) {
                try {
                    $handler($record, $data['reason']);
                } catch (BusinessRuleException $e) {
                    Notification::make()->title('Tidak dapat dibatalkan')->body($e->getMessage())->danger()->persistent()->send();
                    $action->halt();
                }
                Notification::make()->title('Dokumen dibatalkan')->warning()->send();
            });
    }
}
