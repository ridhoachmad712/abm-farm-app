<?php

namespace App\Filament\Resources\FlockCycles;

use App\Enums\MovementType;
use App\Enums\Role;
use App\Exceptions\BusinessRuleException;
use App\Models\FlockCycle;
use App\Services\PopulationService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

final class FlockCycleActions
{
    private static function canRecord(): bool
    {
        return (bool) auth()->user()?->hasAnyAppRole(Role::Supervisor, Role::PetugasKandang);
    }

    private static function run(callable $fn, Action $action, string $ok): void
    {
        try {
            $fn();
        } catch (BusinessRuleException $e) {
            Notification::make()->title('Gagal disimpan')->body($e->getMessage())->danger()->persistent()->send();
            $action->halt();
        }
        Notification::make()->title($ok)->success()->send();
    }

    public static function recordReduction(): Action
    {
        return Action::make('recordReduction')
            ->label('Catat kematian / afkir')
            ->icon(Heroicon::OutlinedMinusCircle)
            ->color('danger')
            ->visible(fn (FlockCycle $record) => $record->status === 'aktif' && self::canRecord())
            ->modalDescription(fn (FlockCycle $record) => 'Populasi saat ini: '.number_format($record->currentPopulation(), 0, ',', '.').' ekor.')
            ->schema([
                DatePicker::make('movement_date')->label('Tanggal')->default(now())->maxDate(now())->required(),
                Select::make('type')->label('Jenis')->options(MovementType::manualOptions())->default('mati')->required()->live(),
                TextInput::make('quantity')->label('Jumlah (ekor)')->numeric()->integer()->minValue(1)->required(),
                TextInput::make('cause')->label('Dugaan penyebab')
                    ->visible(fn (Get $get) => $get('type') === 'mati'),
                TextInput::make('unit_price')->label('Harga per ekor')->numeric()->prefix('Rp')->minValue(0)
                    ->visible(fn (Get $get) => $get('type') === 'afkir'),
                TextInput::make('buyer')->label('Pembeli')
                    ->visible(fn (Get $get) => $get('type') === 'afkir'),
                Textarea::make('notes')->label('Catatan'),
            ])
            ->action(function (FlockCycle $record, array $data, Action $action) {
                self::run(fn () => app(PopulationService::class)->recordReduction(
                    $record,
                    MovementType::from($data['type']),
                    (int) $data['quantity'],
                    $data['movement_date'],
                    array_filter([
                        'cause' => $data['cause'] ?? null,
                        'unit_price' => $data['unit_price'] ?? null,
                        'buyer' => $data['buyer'] ?? null,
                        'notes' => $data['notes'] ?? null,
                    ], fn ($v) => $v !== null && $v !== ''),
                    auth()->user(),
                ), $action, 'Mutasi populasi tersimpan');
            });
    }

    public static function transfer(): Action
    {
        return Action::make('transfer')
            ->label('Pindah kandang')
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->color('gray')
            ->visible(fn (FlockCycle $record) => $record->status === 'aktif' && self::canRecord())
            ->schema(fn (FlockCycle $record) => [
                Select::make('to_cycle_id')->label('Siklus tujuan')
                    ->options(FlockCycle::with('house')->where('status', 'aktif')->whereKeyNot($record->id)->get()->pluck('label', 'id'))
                    ->helperText('Siklus tujuan harus sudah ada di kandang tujuan.')
                    ->required(),
                DatePicker::make('date')->label('Tanggal')->default(now())->maxDate(now())->required(),
                TextInput::make('quantity')->label('Jumlah (ekor)')->numeric()->integer()->minValue(1)->required(),
                Textarea::make('notes')->label('Catatan'),
            ])
            ->action(function (FlockCycle $record, array $data, Action $action) {
                self::run(fn () => app(PopulationService::class)->transfer(
                    $record,
                    FlockCycle::findOrFail($data['to_cycle_id']),
                    (int) $data['quantity'],
                    $data['date'],
                    $data['notes'] ?? null,
                    auth()->user(),
                ), $action, 'Perpindahan tersimpan');
            });
    }

    public static function close(): Action
    {
        return Action::make('close')
            ->label('Selesaikan siklus')
            ->icon(Heroicon::OutlinedLockClosed)
            ->color('warning')
            ->requiresConfirmation()
            ->modalDescription('Siklus yang selesai tidak dapat menerima mutasi baru. Pastikan populasi sudah 0 (semua ayam afkir/keluar).')
            ->visible(fn (FlockCycle $record) => $record->status === 'aktif' && (bool) auth()->user()?->hasAnyAppRole())
            ->action(function (FlockCycle $record, Action $action) {
                if ($record->currentPopulation() > 0) {
                    Notification::make()->title('Populasi masih '.$record->currentPopulation().' ekor')
                        ->body('Catat afkir atau perpindahan terlebih dahulu.')->danger()->send();
                    $action->halt();
                }
                $record->update(['status' => 'selesai']);
                Notification::make()->title('Siklus diselesaikan')->success()->send();
            });
    }
}
