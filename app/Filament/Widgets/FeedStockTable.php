<?php

namespace App\Filament\Widgets;

use App\Filament\Support\Fmt;
use App\Models\FeedItem;
use App\Services\FeedInventoryService;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class FeedStockTable extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Stok pakan saat ini';

    public function table(Table $table): Table
    {
        $svc = app(FeedInventoryService::class);

        return $table
            ->query(FeedItem::query()->where('is_active', true)->orderBy('name'))
            ->paginated(false)
            ->columns([
                TextColumn::make('name')->label('Bahan'),
                TextColumn::make('stock')->label('Stok')
                    ->state(fn (FeedItem $r) => $svc->stockSummary($r)['quantity'])
                    ->formatStateUsing(fn ($state, FeedItem $r) => Fmt::qty($state).' '.$r->unit)
                    ->badge()
                    ->color(fn ($state, FeedItem $r) => (float) $state <= (float) $r->min_stock ? 'danger' : 'success'),
                TextColumn::make('min_stock')->label('Minimum')->formatStateUsing(fn ($state, FeedItem $r) => Fmt::qty($state).' '.$r->unit),
                TextColumn::make('batches')->label('Batch aktif')->state(fn (FeedItem $r) => $r->openBatches()->count()),
                TextColumn::make('value')->label('Nilai (FIFO)')
                    ->state(fn (FeedItem $r) => $svc->stockSummary($r)['value'])
                    ->formatStateUsing(fn ($state) => Fmt::rp($state))
                    ->visible(fn () => auth()->user()?->canSeeCosts()),
            ]);
    }
}
