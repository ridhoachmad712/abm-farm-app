<?php

namespace App\Filament\Resources\FlockMovements;

use App\Enums\MovementType;
use App\Enums\Role;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Resources\FlockMovements\Pages\ListFlockMovements;
use App\Models\FlockMovement;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class FlockMovementResource extends Resource
{
    use HasRoleAccess;

    protected static ?string $model = FlockMovement::class;

    protected static ?string $modelLabel = 'Mutasi Populasi';

    protected static ?string $pluralModelLabel = 'Riwayat Mutasi';

    protected static string|UnitEnum|null $navigationGroup = 'Populasi';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static function viewRoles(): array
    {
        return [Role::Supervisor, Role::PetugasKandang];
    }

    public static function canCreate(): bool
    {
        return false; // mutasi dicatat dari halaman siklus
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('movement_date')->label('Tanggal')->date('d-m-Y')->sortable(),
                TextColumn::make('flockCycle.code')->label('Siklus')->searchable(),
                TextColumn::make('flockCycle.house.name')->label('Kandang'),
                TextColumn::make('type')->label('Jenis')->badge(),
                TextColumn::make('quantity')->label('Jumlah (ekor)')->numeric(locale: 'id'),
                TextColumn::make('cause')->label('Penyebab')->placeholder('-')->toggleable(),
                TextColumn::make('creator.name')->label('Dicatat oleh')->placeholder('-'),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with(['flockCycle.house', 'creator']))
            ->defaultSort('movement_date', 'desc')
            ->filters([
                SelectFilter::make('type')->label('Jenis')->options(MovementType::class)->multiple(),
                SelectFilter::make('flock_cycle_id')->label('Siklus')->relationship('flockCycle', 'code'),
                Filter::make('period')->label('Periode')
                    ->schema([
                        DatePicker::make('from')->label('Dari'),
                        DatePicker::make('until')->label('Sampai'),
                    ])
                    ->query(fn ($query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('movement_date', '>=', $d))
                        ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('movement_date', '<=', $d))),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListFlockMovements::route('/')];
    }
}
