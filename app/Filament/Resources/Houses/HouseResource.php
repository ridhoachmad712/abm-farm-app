<?php

namespace App\Filament\Resources\Houses;

use App\Enums\Role;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Resources\Houses\Pages\ManageHouses;
use App\Models\House;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class HouseResource extends Resource
{
    use HasRoleAccess;

    protected static ?string $model = House::class;

    protected static ?string $modelLabel = 'Kandang';

    protected static ?string $pluralModelLabel = 'Kandang';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHomeModern;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function viewRoles(): array
    {
        return [Role::Supervisor, Role::PetugasKandang];
    }

    protected static function manageRoles(): array
    {
        return [];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Kode')->required()->maxLength(20)->unique(ignoreRecord: true),
            TextInput::make('name')->label('Nama kandang')->required()->maxLength(255),
            TextInput::make('capacity')->label('Kapasitas (ekor)')->numeric()->minValue(0)->integer(),
            Toggle::make('is_active')->label('Aktif')->default(true),
            Textarea::make('notes')->label('Catatan')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('capacity')->label('Kapasitas')->numeric(locale: 'id')->suffix(' ekor'),
                TextColumn::make('population')->label('Populasi aktif')
                    ->state(fn (House $r) => $r->activeCycles->sum(fn ($c) => $c->currentPopulation()))
                    ->numeric(locale: 'id')->suffix(' ekor'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('activeCycles'))
            ->filters([TernaryFilter::make('is_active')->label('Aktif')])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageHouses::route('/')];
    }
}
