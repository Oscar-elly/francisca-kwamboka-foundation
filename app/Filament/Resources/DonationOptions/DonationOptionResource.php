<?php

namespace App\Filament\Resources\DonationOptions;

use App\Models\DonationOption;
use BackedEnum;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DonationOptionResource extends Resource
{
    protected static ?string $model = DonationOption::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;
    protected static ?string $navigationLabel = 'Donation options';
    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->required()->maxLength(190),
            Textarea::make('description')->rows(5)->columnSpanFull(),
            TextInput::make('suggested_amount')->numeric()->prefix('KES'),
            TextInput::make('currency')->required()->default('KES')->maxLength(10),
            TextInput::make('sort_order')->numeric()->default(0)->required(),
            Toggle::make('is_published')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('suggested_amount')->money('KES')->sortable(),
                TextColumn::make('sort_order')->sortable(),
                IconColumn::make('is_published')->boolean(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDonationOptions::route('/'),
            'create' => Pages\CreateDonationOption::route('/create'),
            'edit' => Pages\EditDonationOption::route('/{record}/edit'),
        ];
    }
}
