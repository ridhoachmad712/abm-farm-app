<?php

namespace App\Filament\Resources\FlockCycles;

use App\Enums\MovementType;
use App\Enums\Role;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Resources\FlockCycles\Pages\CreateFlockCycle;
use App\Filament\Resources\FlockCycles\Pages\EditFlockCycle;
use App\Filament\Resources\FlockCycles\Pages\ListFlockCycles;
use App\Filament\Resources\FlockCycles\Pages\ViewFlockCycle;
use App\Filament\Resources\FlockCycles\RelationManagers\MovementsRelationManager;
use App\Filament\Resources\Vendors\VendorResource;
use App\Models\FlockCycle;
use App\Models\House;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class FlockCycleResource extends Resource
{
    use HasRoleAccess;

    protected static ?string $model = FlockCycle::class;

    protected static ?string $modelLabel = 'Siklus Ayam';

    protected static ?string $pluralModelLabel = 'Siklus & Populasi';

    protected static string|UnitEnum|null $navigationGroup = 'Populasi';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $recordTitleAttribute = 'code';

    protected static function viewRoles(): array
    {
        return [Role::PetugasKandang];
    }

    protected static function manageRoles(): array
    {
        return [Role::Supervisor];
    }

    public static function form(Schema $schema): Schema
    {
        $locked = fn (string $operation) => $operation === 'edit';

        return $schema->components([
            Section::make('Check-in ayam')
                ->description('Populasi awal dicatat sebagai mutasi "Ayam masuk". Setelah tersimpan, jumlah dan tanggal tidak diubah di sini; koreksi lewat mutasi.')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('code')->label('Kode siklus/batch')->required()->maxLength(30)->unique(ignoreRecord: true)
                        ->placeholder('mis. SKL-2026-01'),
                    Select::make('house_id')->label('Kandang')->required()->disabled($locked)
                        ->options(fn () => House::where('is_active', true)->orderBy('code')->pluck('name', 'id')),
                    Select::make('vendor_id')->label('Asal / vendor')->relationship('vendor', 'name')->searchable()->preload()
                        ->createOptionForm(VendorResource::formFields()),
                    TextInput::make('strain')->label('Strain')->maxLength(100)->datalist(['Isa Brown', 'Lohmann Brown', 'Hy-Line Brown']),
                    DatePicker::make('hatch_date')->label('Tanggal menetas')->required()->maxDate(now())->disabled($locked)
                        ->helperText('Acuan perhitungan umur.'),
                    DatePicker::make('checkin_date')->label('Tanggal masuk')->required()->maxDate(now())->default(now())
                        ->afterOrEqual('hatch_date')->disabled($locked),
                    TextInput::make('initial_population')->label('Jumlah ayam masuk (ekor)')->numeric()->integer()->minValue(1)
                        ->required()->disabled($locked),
                    TextInput::make('price_per_bird')->label('Harga per ekor')->numeric()->prefix('Rp')->minValue(0)
                        ->visible(fn () => auth()->user()?->canSeeCosts()),
                    Textarea::make('notes')->label('Catatan')->columnSpanFull(),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(4)->columnSpanFull()->schema([
                TextEntry::make('code')->label('Kode'),
                TextEntry::make('house.name')->label('Kandang'),
                TextEntry::make('strain')->label('Strain')->placeholder('-'),
                TextEntry::make('status')->label('Status')->badge()
                    ->color(fn ($state) => $state === 'aktif' ? 'success' : 'gray'),
                TextEntry::make('hatch_date')->label('Menetas')->date('d-m-Y'),
                TextEntry::make('checkin_date')->label('Masuk')->date('d-m-Y'),
                TextEntry::make('age')->label('Umur')
                    ->state(fn (FlockCycle $r) => $r->ageInWeeks().' minggu ('.$r->ageInDays().' hari)'),
                TextEntry::make('vendor.name')->label('Vendor')->placeholder('-'),
                TextEntry::make('initial_population')->label('Populasi awal')->numeric(locale: 'id')->suffix(' ekor'),
                TextEntry::make('current')->label('Populasi aktif')
                    ->state(fn (FlockCycle $r) => $r->currentPopulation())->numeric(locale: 'id')->suffix(' ekor')
                    ->weight('bold')->color('primary'),
                TextEntry::make('mortality')->label('Mortalitas kumulatif')
                    ->state(fn (FlockCycle $r) => self::mortality($r)),
                TextEntry::make('culled')->label('Afkir kumulatif')
                    ->state(fn (FlockCycle $r) => number_format((int) $r->movements()->where('type', MovementType::Afkir)->sum('quantity'), 0, ',', '.').' ekor'),
                TextEntry::make('notes')->label('Catatan')->placeholder('-')->columnSpanFull(),
            ]),
        ]);
    }

    /** Mortalitas kumulatif = total mati ÷ (populasi awal + pindah masuk) × 100%. */
    public static function mortality(FlockCycle $r): string
    {
        $dead = (int) $r->movements()->where('type', MovementType::Mati)->sum('quantity');
        $base = (int) $r->movements()->whereIn('type', [MovementType::Masuk, MovementType::PindahMasuk])->sum('quantity');
        $pct = $base > 0 ? $dead / $base * 100 : 0;

        return number_format($dead, 0, ',', '.').' ekor ('.number_format($pct, 2, ',', '.').'%)';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                TextColumn::make('house.name')->label('Kandang')->sortable(),
                TextColumn::make('age')->label('Umur')->state(fn (FlockCycle $r) => $r->ageInWeeks().' mgg'),
                TextColumn::make('initial_population')->label('Awal')->numeric(locale: 'id'),
                TextColumn::make('current')->label('Populasi aktif')
                    ->state(fn (FlockCycle $r) => $r->currentPopulation())->numeric(locale: 'id')->weight('bold'),
                TextColumn::make('mortality')->label('Mortalitas')->state(fn (FlockCycle $r) => self::mortality($r)),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn ($state) => $state === 'aktif' ? 'success' : 'gray'),
            ])
            ->defaultSort('checkin_date', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('house'))
            ->filters([
                SelectFilter::make('status')->options(['aktif' => 'Aktif', 'selesai' => 'Selesai'])->default('aktif'),
                SelectFilter::make('house_id')->label('Kandang')->relationship('house', 'name'),
            ])
            ->recordActions([
                ViewAction::make(),
                ActionGroup::make([
                    FlockCycleActions::recordReduction(),
                    FlockCycleActions::transfer(),
                    EditAction::make(),
                    FlockCycleActions::close(),
                ]),
            ]);
    }

    public static function canEdit(Model $record): bool
    {
        return $record->status === 'aktif' && static::userHas(static::manageRoles());
    }

    public static function getRelations(): array
    {
        return [MovementsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFlockCycles::route('/'),
            'create' => CreateFlockCycle::route('/create'),
            'view' => ViewFlockCycle::route('/{record}'),
            'edit' => EditFlockCycle::route('/{record}/edit'),
        ];
    }
}
