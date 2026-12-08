<?php

namespace App\Providers;

use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Carbon;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        // Format tanggal Indonesia (hari-bulan-tahun) di seluruh panel.
        DatePicker::configureUsing(fn (DatePicker $c) => $c->native(false)->displayFormat('d/m/Y')->firstDayOfWeek(1));
        TextColumn::configureUsing(fn (TextColumn $c) => $c->placeholder('-'));
        TextEntry::configureUsing(fn (TextEntry $c) => $c->placeholder('-'));
    }
}
