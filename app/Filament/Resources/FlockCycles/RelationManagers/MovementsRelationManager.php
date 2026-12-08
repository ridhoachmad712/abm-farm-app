<?php

namespace App\Filament\Resources\FlockCycles\RelationManagers;

use App\Enums\MovementType;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MovementsRelationManager extends RelationManager
{
    protected static string $relationship = 'movements';

    protected static ?string $title = 'Riwayat mutasi populasi';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('movement_date')->label('Tanggal')->date('d-m-Y')->sortable(),
                TextColumn::make('type')->label('Jenis')->badge(),
                TextColumn::make('quantity')->label('Jumlah')
                    ->formatStateUsing(fn ($state, $record) => ($record->type->sign() > 0 ? '+' : '−').number_format($state, 0, ',', '.')),
                TextColumn::make('detail')->label('Keterangan')->state(fn ($record) => collect([
                    $record->cause,
                    $record->buyer ? 'Pembeli: '.$record->buyer : null,
                    $record->unit_price ? 'Rp'.number_format((float) $record->unit_price, 0, ',', '.').'/ekor' : null,
                    $record->relatedFlockCycle ? ($record->type === MovementType::PindahKeluar ? 'ke ' : 'dari ').$record->relatedFlockCycle->code : null,
                    $record->notes,
                ])->filter()->implode(' · '))->wrap(),
                TextColumn::make('creator.name')->label('Dicatat oleh')->placeholder('-'),
                TextColumn::make('created_at')->label('Waktu input')->dateTime('d-m-Y H:i')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with(['relatedFlockCycle', 'creator']))
            ->defaultSort('movement_date', 'desc')
            ->filters([SelectFilter::make('type')->label('Jenis')->options(MovementType::class)]);
    }
}
