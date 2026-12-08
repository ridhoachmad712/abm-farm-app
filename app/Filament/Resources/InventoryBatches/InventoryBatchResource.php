<?php

namespace App\Filament\Resources\InventoryBatches;

use App\Enums\Role;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Resources\InventoryBatches\Pages\ListInventoryBatches;
use App\Filament\Support\Fmt;
use App\Models\InventoryBatch;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class InventoryBatchResource extends Resource
{
    use HasRoleAccess;

    protected static ?string $model = InventoryBatch::class;

    protected static ?string $modelLabel = 'Batch Persediaan';

    protected static ?string $pluralModelLabel = 'Batch FIFO';

    protected static string|UnitEnum|null $navigationGroup = 'Persediaan Pakan';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquare3Stack3d;

    protected static function viewRoles(): array
    {
        return [Role::Supervisor];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('batch_number')->label('Batch')->searchable(),
                TextColumn::make('feedItem.name')->label('Bahan')->sortable(),
                TextColumn::make('received_date')->label('Tgl terima')->date('d-m-Y')->sortable(),
                TextColumn::make('quantity_in')->label('Masuk')->formatStateUsing(fn ($state) => Fmt::qty($state).' kg'),
                TextColumn::make('quantity_remaining')->label('Sisa')->formatStateUsing(fn ($state) => Fmt::qty($state).' kg')->weight('bold'),
                TextColumn::make('unit_cost')->label('Biaya/kg')->formatStateUsing(fn ($state) => Fmt::rp($state, 2)),
                TextColumn::make('value')->label('Nilai sisa')
                    ->state(fn (InventoryBatch $r) => (float) $r->quantity_remaining * (float) $r->unit_cost)
                    ->formatStateUsing(fn ($state) => Fmt::rp($state)),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn ($state) => match ($state) {
                        'aktif' => 'success', 'habis' => 'gray', default => 'danger'
                    }),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('feedItem'))
            ->defaultSort(fn ($query) => $query->orderBy('feed_item_id')->orderBy('received_date')->orderBy('id'))
            ->filters([
                SelectFilter::make('feed_item_id')->label('Bahan')->relationship('feedItem', 'name'),
                SelectFilter::make('status')->options(['aktif' => 'Aktif', 'habis' => 'Habis', 'dibatalkan' => 'Dibatalkan'])->default('aktif'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListInventoryBatches::route('/')];
    }
}
