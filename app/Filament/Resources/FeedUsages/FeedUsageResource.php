<?php

namespace App\Filament\Resources\FeedUsages;

use App\Enums\DocumentStatus;
use App\Enums\Role;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Resources\FeedUsages\Pages\CreateFeedUsage;
use App\Filament\Resources\FeedUsages\Pages\EditFeedUsage;
use App\Filament\Resources\FeedUsages\Pages\ListFeedUsages;
use App\Filament\Resources\FeedUsages\Pages\ViewFeedUsage;
use App\Filament\Support\DocumentActions;
use App\Filament\Support\Fmt;
use App\Models\FeedFormulation;
use App\Models\FeedItem;
use App\Models\FeedUsage;
use App\Models\FeedUsageLine;
use App\Models\FlockCycle;
use App\Models\House;
use App\Services\FeedInventoryService;
use App\Services\FeedTargetCalculator;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use UnitEnum;

class FeedUsageResource extends Resource
{
    use HasRoleAccess;

    protected static ?string $model = FeedUsage::class;

    protected static ?string $modelLabel = 'Pemakaian Pakan';

    protected static ?string $pluralModelLabel = 'Pemakaian Pakan';

    protected static string|UnitEnum|null $navigationGroup = 'Persediaan Pakan';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static ?string $recordTitleAttribute = 'number';

    protected static function viewRoles(): array
    {
        return [Role::Supervisor, Role::PetugasGudang];
    }

    /** Petugas kandang membuat draft realisasi; posting oleh supervisor/gudang/owner. */
    protected static function manageRoles(): array
    {
        return [Role::Supervisor, Role::PetugasGudang, Role::PetugasKandang];
    }

    protected static function postRoles(): array
    {
        return [Role::Supervisor, Role::PetugasGudang];
    }

    public static function canEdit(Model $record): bool
    {
        return $record->isDraft() && static::userHas(static::manageRoles());
    }

    private static function tolerance(): float
    {
        return (float) config('farm.feed_variance_tolerance', 5);
    }

    private static function variance(?string $target, ?string $actual): ?float
    {
        if (! is_numeric($target) || (float) $target == 0.0 || ! is_numeric($actual)) {
            return null;
        }

        return round(((float) $actual - (float) $target) / (float) $target * 100, 2);
    }

    private static function population(?int $houseId, Carbon $date): int
    {
        $calc = app(FeedTargetCalculator::class);

        return $houseId
            ? $calc->populationForHouse(House::findOrFail($houseId), $date)
            : FlockCycle::where('status', 'aktif')->get()->sum(fn (FlockCycle $c) => $c->populationAt($date));
    }

    public static function calcTargetAction(): Action
    {
        return Action::make('calcTarget')
            ->label('Hitung target dari populasi')
            ->icon(Heroicon::OutlinedCalculator)
            ->color('info')
            ->action(function (Get $get, Set $set) {
                $formulation = FeedFormulation::find($get('feed_formulation_id'));
                if (! $formulation) {
                    Notification::make()->title('Pilih formulasi terlebih dahulu')->warning()->send();

                    return;
                }
                $date = Carbon::parse($get('usage_date') ?: today());
                $houseId = $get('house_id') ? (int) $get('house_id') : null;
                $pop = self::population($houseId, $date);
                $result = app(FeedTargetCalculator::class)->calculate($pop, $formulation);

                $existing = collect($get('lines') ?? [])->keyBy(fn ($l) => (string) ($l['feed_item_id'] ?? ''));
                $lines = [];
                foreach ($result['lines'] as $l) {
                    $prev = $existing->get((string) $l['feed_item_id'], []);
                    $lines[(string) Str::uuid()] = [
                        'feed_item_id' => $l['feed_item_id'],
                        'target_quantity' => $l['target_quantity'],
                        'actual_quantity' => $prev['actual_quantity'] ?? null,
                        'variance_note' => $prev['variance_note'] ?? null,
                    ];
                }
                $set('lines', $lines);
                $set('population_snapshot', $pop);

                Notification::make()
                    ->title('Target dihitung')
                    ->body(sprintf('%s ekor × %s g = %s kg', number_format($pop, 0, ',', '.'), Fmt::qty($formulation->grams_per_bird, 2), Fmt::qty($result['total_kg'])))
                    ->success()->send();
            });
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Pemakaian')->columns(3)->columnSpanFull()->schema([
                DatePicker::make('usage_date')->label('Tanggal pemakaian')->required()->default(now())->maxDate(now())->live(),
                Select::make('house_id')->label('Kandang')->placeholder('Seluruh peternakan')
                    ->options(fn () => House::where('is_active', true)->orderBy('code')->pluck('name', 'id'))
                    ->live()
                    ->afterStateUpdated(function ($state, Get $get, Set $set) {
                        if (! $state || $get('feed_formulation_id')) {
                            return;
                        }
                        $cycle = FlockCycle::where('house_id', $state)->where('status', 'aktif')->orderBy('hatch_date')->first();
                        $date = Carbon::parse($get('usage_date') ?: today());
                        if ($cycle && ($f = app(FeedTargetCalculator::class)->suggestFormulation($cycle->ageInWeeks($date), $date))) {
                            $set('feed_formulation_id', $f->id);
                        }
                    }),
                Select::make('feed_formulation_id')->label('Formulasi')
                    ->options(fn () => FeedFormulation::where('is_active', true)->orderBy('name')->get()
                        ->mapWithKeys(fn ($f) => [$f->id => "{$f->name} (v{$f->version}, ".Fmt::qty($f->grams_per_bird, 2).' g/ekor)'])),
                Hidden::make('population_snapshot'),
                TextEntry::make('population_info')->label('Populasi acuan')
                    ->state(fn (Get $get) => $get('population_snapshot') !== null ? number_format((int) $get('population_snapshot'), 0, ',', '.').' ekor' : 'Belum dihitung'),
                Actions::make([self::calcTargetAction()])->columnSpan(2)->alignEnd(),
            ]),
            Repeater::make('lines')
                ->label('Realisasi per bahan')
                ->relationship()
                ->columnSpanFull()
                ->columns(6)
                ->minItems(1)
                ->schema([
                    Select::make('feed_item_id')->label('Bahan')->required()->searchable()->distinct()
                        ->options(fn () => FeedItem::where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                        ->columnSpan(2),
                    TextInput::make('target_quantity')->label('Target (kg)')->numeric()->readOnly()
                        ->helperText('Dari populasi × formulasi'),
                    TextInput::make('actual_quantity')->label('Aktual (kg)')->numeric()->minValue(0.001)->required()->live(onBlur: true),
                    TextEntry::make('variance')->label('Selisih')
                        ->state(function (Get $get) {
                            $v = self::variance($get('target_quantity'), $get('actual_quantity'));

                            return $v === null ? '-' : ($v > 0 ? '+' : '').number_format($v, 2, ',', '.').'%';
                        })
                        ->color(fn (Get $get) => abs(self::variance($get('target_quantity'), $get('actual_quantity')) ?? 0) > self::tolerance() ? 'danger' : 'success'),
                    Textarea::make('variance_note')->label('Keterangan selisih')->rows(1)
                        ->required(fn (Get $get) => abs(self::variance($get('target_quantity'), $get('actual_quantity')) ?? 0) > self::tolerance())
                        ->validationMessages(['required' => 'Selisih melebihi toleransi; isi keterangan.']),
                ]),
            Textarea::make('notes')->label('Catatan')->columnSpanFull(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $costs = fn () => (bool) auth()->user()?->canSeeCosts();

        return $schema->components([
            Section::make()->columns(4)->columnSpanFull()->schema([
                TextEntry::make('number')->label('Nomor'),
                TextEntry::make('usage_date')->label('Tanggal')->date('d-m-Y'),
                TextEntry::make('house.name')->label('Kandang')->placeholder('Seluruh peternakan'),
                TextEntry::make('status')->label('Status')->badge(),
                TextEntry::make('formulation.name')->label('Formulasi')->placeholder('-'),
                TextEntry::make('population_snapshot')->label('Populasi acuan')->numeric(locale: 'id')->suffix(' ekor')->placeholder('-'),
                TextEntry::make('total_cost')->label('Biaya konsumsi (FIFO)')->formatStateUsing(fn ($state) => Fmt::rp($state))
                    ->weight('bold')->visible($costs),
                TextEntry::make('posted_at')->label('Diposting')->dateTime('d-m-Y H:i')->placeholder('-'),
                TextEntry::make('cancel_reason')->label('Alasan batal')->placeholder('-')
                    ->visible(fn (FeedUsage $r) => $r->status === DocumentStatus::Cancelled),
                TextEntry::make('notes')->label('Catatan')->placeholder('-')->columnSpanFull(),
            ]),
            RepeatableEntry::make('lines')->label('Rincian per bahan')->columnSpanFull()->columns(6)->schema([
                TextEntry::make('feedItem.name')->label('Bahan'),
                TextEntry::make('target_quantity')->label('Target')->formatStateUsing(fn ($state) => Fmt::qty($state).' kg')->placeholder('-'),
                TextEntry::make('actual_quantity')->label('Aktual')->formatStateUsing(fn ($state) => Fmt::qty($state).' kg'),
                TextEntry::make('variance')->label('Selisih')
                    ->state(fn (FeedUsageLine $r) => ($v = $r->variancePercent()) === null ? '-' : ($v > 0 ? '+' : '').number_format($v, 2, ',', '.').'%'),
                TextEntry::make('total_cost')->label('Biaya')->formatStateUsing(fn ($state) => Fmt::rp($state))->visible($costs),
                TextEntry::make('variance_note')->label('Keterangan')->placeholder('-'),
                RepeatableEntry::make('allocations')->label('Alokasi batch FIFO')->columnSpanFull()->columns(4)->visible($costs)
                    ->schema([
                        TextEntry::make('batch.batch_number')->label('Batch'),
                        TextEntry::make('quantity')->label('Diambil')->formatStateUsing(fn ($state) => Fmt::qty($state).' kg'),
                        TextEntry::make('unit_cost')->label('Biaya/kg')->formatStateUsing(fn ($state) => Fmt::rp($state, 2)),
                        TextEntry::make('cost')->label('Biaya')->formatStateUsing(fn ($state) => Fmt::rp($state)),
                    ]),
            ]),
        ]);
    }

    public static function postAction(): Action
    {
        return DocumentActions::post(
            fn (FeedUsage $r) => app(FeedInventoryService::class)->postUsage($r, auth()->user()),
            fn (FeedUsage $r) => $r->isDraft() && static::userHas(static::postRoles()),
            'Stok akan dikurangi dari batch tertua (FIFO) dan biaya konsumsi dihitung. Ditolak bila stok tidak cukup.',
        );
    }

    public static function cancelAction(): Action
    {
        return DocumentActions::cancel(
            fn (FeedUsage $r, string $reason) => app(FeedInventoryService::class)->cancelUsage($r, $reason, auth()->user()),
            fn (FeedUsage $r) => $r->status !== DocumentStatus::Cancelled
                && static::userHas($r->isDraft() ? static::manageRoles() : [Role::Supervisor]),
        );
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')->label('Nomor')->searchable(),
                TextColumn::make('usage_date')->label('Tanggal')->date('d-m-Y')->sortable(),
                TextColumn::make('house.name')->label('Kandang')->placeholder('Seluruh peternakan'),
                TextColumn::make('qty')->label('Total aktual')
                    ->state(fn (FeedUsage $r) => Fmt::qty($r->lines->sum(fn ($l) => (float) $l->actual_quantity)).' kg'),
                TextColumn::make('total_cost')->label('Biaya FIFO')
                    ->formatStateUsing(fn ($state, FeedUsage $r) => $r->status === DocumentStatus::Posted ? Fmt::rp($state) : '-')
                    ->visible(fn () => auth()->user()?->canSeeCosts()),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with(['house', 'lines']))
            ->defaultSort('usage_date', 'desc')
            ->filters([
                SelectFilter::make('status')->options(DocumentStatus::class),
                SelectFilter::make('house_id')->label('Kandang')->relationship('house', 'name'),
            ])
            ->recordActions([
                ViewAction::make(),
                ActionGroup::make([EditAction::make(), static::postAction(), static::cancelAction()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFeedUsages::route('/'),
            'create' => CreateFeedUsage::route('/create'),
            'view' => ViewFeedUsage::route('/{record}'),
            'edit' => EditFeedUsage::route('/{record}/edit'),
        ];
    }
}
