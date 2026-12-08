<?php

namespace App\Filament\Resources\FeedFormulations;

use App\Enums\Role;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Resources\FeedFormulations\Pages\ManageFeedFormulations;
use App\Models\FeedFormulation;
use App\Models\FeedItem;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class FeedFormulationResource extends Resource
{
    use HasRoleAccess;

    protected static ?string $model = FeedFormulation::class;

    protected static ?string $modelLabel = 'Formulasi Pakan';

    protected static ?string $pluralModelLabel = 'Formulasi Pakan';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function viewRoles(): array
    {
        return [Role::Supervisor, Role::PetugasGudang, Role::PetugasKandang];
    }

    private static function sumPercent(?array $lines): float
    {
        return round(collect($lines ?? [])->sum(fn ($l) => (float) ($l['percentage'] ?? 0)), 3);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->columnSpanFull()->schema([
                TextInput::make('name')->label('Nama formulasi')->required()->maxLength(255),
                TextInput::make('phase')->label('Fase')->maxLength(100)->datalist(['Starter', 'Grower', 'Pre-layer', 'Layer']),
                TextInput::make('grams_per_bird')->label('Kebutuhan (gram/ekor/hari)')->numeric()->required()->minValue(0.01),
                TextInput::make('min_age_weeks')->label('Umur dari (minggu)')->numeric()->integer()->minValue(0),
                TextInput::make('max_age_weeks')->label('Umur sampai (minggu)')->numeric()->integer()->minValue(0)->gte('min_age_weeks'),
                DatePicker::make('effective_date')->label('Berlaku mulai')->required()->default(now()),
                TextInput::make('version')->label('Versi')->numeric()->integer()->default(1)->required(),
                Toggle::make('is_active')->label('Aktif')->default(true)->inline(false),
            ]),
            Repeater::make('lines')
                ->label('Komposisi bahan')
                ->relationship()
                ->columnSpanFull()
                ->columns(2)
                ->minItems(1)
                ->live()
                ->schema([
                    Select::make('feed_item_id')->label('Bahan')
                        ->options(fn () => FeedItem::where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                        ->required()->searchable()->distinct(),
                    TextInput::make('percentage')->label('Persentase')->numeric()->suffix('%')->required()
                        ->minValue(0.001)->maxValue(100)->live(onBlur: true),
                ])
                ->rules([
                    fn (): Closure => function (string $attribute, $value, Closure $fail) {
                        $total = self::sumPercent($value);
                        if (abs($total - 100) > 0.001) {
                            $fail('Total komposisi harus 100%. Saat ini '.number_format($total, 3, ',', '.').'%.');
                        }
                    },
                ]),
            TextEntry::make('total_info')->label('Total komposisi')
                ->state(fn (Get $get) => number_format(self::sumPercent($get('lines')), 3, ',', '.').'%')
                ->color(fn (Get $get) => abs(self::sumPercent($get('lines')) - 100) > 0.001 ? 'danger' : 'success'),
            Textarea::make('notes')->label('Catatan / persetujuan')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('phase')->label('Fase'),
                TextColumn::make('age_range')->label('Umur (mgg)')
                    ->state(fn (FeedFormulation $r) => ($r->min_age_weeks ?? '…').' – '.($r->max_age_weeks ?? '…')),
                TextColumn::make('grams_per_bird')->label('g/ekor/hari')->numeric(locale: 'id'),
                TextColumn::make('lines_summary')->label('Komposisi')
                    ->state(fn (FeedFormulation $r) => $r->lines->map(fn ($l) => $l->feedItem->name.' '.rtrim(rtrim(number_format((float) $l->percentage, 3, ',', '.'), '0'), ',').'%')->implode(', '))
                    ->wrap(),
                TextColumn::make('effective_date')->label('Berlaku')->date('d-m-Y'),
                TextColumn::make('version')->label('Versi'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('lines.feedItem'))
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageFeedFormulations::route('/')];
    }
}
