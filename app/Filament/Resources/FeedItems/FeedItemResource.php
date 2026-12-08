<?php

namespace App\Filament\Resources\FeedItems;

use App\Enums\Role;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Resources\FeedItems\Pages\ManageFeedItems;
use App\Filament\Support\Fmt;
use App\Models\FeedItem;
use App\Services\FeedInventoryService;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class FeedItemResource extends Resource
{
    use HasRoleAccess;

    protected static ?string $model = FeedItem::class;

    protected static ?string $modelLabel = 'Bahan Pakan';

    protected static ?string $pluralModelLabel = 'Bahan Pakan';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function viewRoles(): array
    {
        return [Role::Supervisor, Role::PetugasGudang, Role::PetugasKandang];
    }

    protected static function manageRoles(): array
    {
        return [];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama bahan')->required()->maxLength(255),
            TextInput::make('code')->label('Kode (opsional)')->maxLength(20)->unique(ignoreRecord: true),
            TextInput::make('category')->label('Kategori')->maxLength(100)->datalist(['Bahan baku', 'Konsentrat', 'Premix', 'Pakan jadi']),
            TextInput::make('unit')->label('Satuan dasar')->default('kg')->required()->maxLength(10),
            TextInput::make('min_stock')->label('Stok minimum')->numeric()->minValue(0)->default(0),
            TextInput::make('safety_stock')->label('Stok pengaman')->numeric()->minValue(0)->default(0),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        $svc = app(FeedInventoryService::class);

        return $table
            ->columns([
                TextColumn::make('name')->label('Bahan')->searchable()->sortable(),
                TextColumn::make('category')->label('Kategori')->toggleable(),
                TextColumn::make('stock')->label('Stok')
                    ->state(fn (FeedItem $r) => $svc->stockSummary($r)['quantity'])
                    ->formatStateUsing(fn ($state, FeedItem $r) => Fmt::qty($state).' '.$r->unit)
                    ->badge()
                    ->color(fn ($state, FeedItem $r) => (float) $state <= (float) $r->min_stock ? 'danger' : 'success'),
                TextColumn::make('min_stock')->label('Minimum')
                    ->formatStateUsing(fn ($state, FeedItem $r) => Fmt::qty($state).' '.$r->unit),
                TextColumn::make('value')->label('Nilai persediaan (FIFO)')
                    ->state(fn (FeedItem $r) => $svc->stockSummary($r)['value'])
                    ->formatStateUsing(fn ($state) => Fmt::rp($state))
                    ->visible(fn () => auth()->user()?->canSeeCosts()),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageFeedItems::route('/')];
    }
}
