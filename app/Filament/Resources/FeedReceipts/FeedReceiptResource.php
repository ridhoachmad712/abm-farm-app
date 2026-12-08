<?php

namespace App\Filament\Resources\FeedReceipts;

use App\Enums\DocumentStatus;
use App\Enums\Role;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Resources\FeedReceipts\Pages\CreateFeedReceipt;
use App\Filament\Resources\FeedReceipts\Pages\EditFeedReceipt;
use App\Filament\Resources\FeedReceipts\Pages\ListFeedReceipts;
use App\Filament\Resources\FeedReceipts\Pages\ViewFeedReceipt;
use App\Filament\Resources\Vendors\VendorResource;
use App\Filament\Support\DocumentActions;
use App\Filament\Support\Fmt;
use App\Models\FeedItem;
use App\Models\FeedReceipt;
use App\Services\FeedInventoryService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class FeedReceiptResource extends Resource
{
    use HasRoleAccess;

    protected static ?string $model = FeedReceipt::class;

    protected static ?string $modelLabel = 'Penerimaan Pakan';

    protected static ?string $pluralModelLabel = 'Penerimaan Pakan';

    protected static string|UnitEnum|null $navigationGroup = 'Persediaan Pakan';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?string $recordTitleAttribute = 'number';

    protected static function viewRoles(): array
    {
        return [Role::Supervisor];
    }

    protected static function manageRoles(): array
    {
        return [Role::PetugasGudang];
    }

    public static function canEdit(Model $record): bool
    {
        return $record->isDraft() && static::userHas(static::manageRoles());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Dokumen')->columns(3)->columnSpanFull()->schema([
                DatePicker::make('receipt_date')->label('Tanggal terima')->required()->default(now())->maxDate(now()),
                Select::make('vendor_id')->label('Vendor')->relationship('vendor', 'name', fn ($query) => $query->where('is_active', true))
                    ->searchable()->preload()->createOptionForm(VendorResource::formFields()),
                TextInput::make('invoice_number')->label('No. faktur')->maxLength(100),
                DatePicker::make('invoice_date')->label('Tanggal faktur'),
                Textarea::make('notes')->label('Catatan')->columnSpan(2),
            ]),
            Repeater::make('lines')
                ->label('Bahan diterima')
                ->relationship()
                ->columnSpanFull()
                ->columns(5)
                ->minItems(1)
                ->live()
                ->schema([
                    Select::make('feed_item_id')->label('Bahan')->required()->searchable()->distinct()
                        ->options(fn () => FeedItem::where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                        ->columnSpan(2),
                    TextInput::make('quantity')->label('Jumlah (kg)')->numeric()->minValue(0.001)->required()->live(onBlur: true),
                    TextInput::make('unit_price')->label('Harga / kg')->numeric()->prefix('Rp')->minValue(0)->required()->live(onBlur: true),
                    TextInput::make('extra_cost')->label('Biaya tambahan')->numeric()->prefix('Rp')->minValue(0)->default(0)
                        ->helperText('Ongkir/bongkar; masuk ke biaya per kg.')->live(onBlur: true),
                ]),
            TextEntry::make('grand_total')->label('Total nilai penerimaan')
                ->state(fn (Get $get) => Fmt::rp(collect($get('lines') ?? [])->sum(
                    fn ($l) => (float) ($l['quantity'] ?? 0) * (float) ($l['unit_price'] ?? 0) + (float) ($l['extra_cost'] ?? 0)
                )))
                ->weight('bold'),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(4)->columnSpanFull()->schema([
                TextEntry::make('number')->label('Nomor'),
                TextEntry::make('receipt_date')->label('Tanggal terima')->date('d-m-Y'),
                TextEntry::make('vendor.name')->label('Vendor')->placeholder('-'),
                TextEntry::make('status')->label('Status')->badge(),
                TextEntry::make('invoice_number')->label('No. faktur')->placeholder('-'),
                TextEntry::make('total_amount')->label('Total')->formatStateUsing(fn ($state) => Fmt::rp($state))
                    ->visible(fn () => auth()->user()?->canSeeCosts() || auth()->user()?->hasAnyAppRole(Role::PetugasGudang)),
                TextEntry::make('posted_at')->label('Diposting')->dateTime('d-m-Y H:i')->placeholder('-'),
                TextEntry::make('cancel_reason')->label('Alasan batal')->placeholder('-')
                    ->visible(fn (FeedReceipt $r) => $r->status === DocumentStatus::Cancelled),
                TextEntry::make('notes')->label('Catatan')->placeholder('-')->columnSpanFull(),
            ]),
            RepeatableEntry::make('lines')->label('Rincian & batch')->columnSpanFull()->columns(6)->schema([
                TextEntry::make('feedItem.name')->label('Bahan'),
                TextEntry::make('quantity')->label('Jumlah')->formatStateUsing(fn ($state) => Fmt::qty($state).' kg'),
                TextEntry::make('unit_price')->label('Harga/kg')->formatStateUsing(fn ($state) => Fmt::rp($state)),
                TextEntry::make('extra_cost')->label('Biaya tambahan')->formatStateUsing(fn ($state) => Fmt::rp($state)),
                TextEntry::make('line_total')->label('Nilai')->formatStateUsing(fn ($state) => Fmt::rp($state)),
                TextEntry::make('batch.batch_number')->label('Batch')->placeholder('belum diposting'),
            ]),
        ]);
    }

    public static function postAction(): Action
    {
        return DocumentActions::post(
            fn (FeedReceipt $r) => app(FeedInventoryService::class)->postReceipt($r, auth()->user()),
            fn (FeedReceipt $r) => $r->isDraft() && static::userHas(static::manageRoles()),
            'Setiap baris akan menjadi batch FIFO dengan harganya sendiri. Setelah diposting, dokumen tidak dapat diubah.',
        );
    }

    public static function cancelAction(): Action
    {
        return DocumentActions::cancel(
            fn (FeedReceipt $r, string $reason) => app(FeedInventoryService::class)->cancelReceipt($r, $reason, auth()->user()),
            fn (FeedReceipt $r) => $r->status !== DocumentStatus::Cancelled && static::userHas($r->isDraft() ? static::manageRoles() : []),
        );
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')->label('Nomor')->searchable(),
                TextColumn::make('receipt_date')->label('Tanggal')->date('d-m-Y')->sortable(),
                TextColumn::make('vendor.name')->label('Vendor')->placeholder('-'),
                TextColumn::make('invoice_number')->label('No. faktur')->placeholder('-')->toggleable(),
                TextColumn::make('items')->label('Bahan')
                    ->state(fn (FeedReceipt $r) => $r->lines->map(fn ($l) => $l->feedItem->name.' '.Fmt::qty($l->quantity).' kg')->implode(', '))
                    ->wrap(),
                TextColumn::make('total_amount')->label('Total')->formatStateUsing(fn ($state, FeedReceipt $r) => $r->isDraft() ? '-' : Fmt::rp($state)),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with(['vendor', 'lines.feedItem']))
            ->defaultSort('receipt_date', 'desc')
            ->filters([SelectFilter::make('status')->options(DocumentStatus::class)])
            ->recordActions([
                ViewAction::make(),
                ActionGroup::make([EditAction::make(), static::postAction(), static::cancelAction()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFeedReceipts::route('/'),
            'create' => CreateFeedReceipt::route('/create'),
            'view' => ViewFeedReceipt::route('/{record}'),
            'edit' => EditFeedReceipt::route('/{record}/edit'),
        ];
    }
}
