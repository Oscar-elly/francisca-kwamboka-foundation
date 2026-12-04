<?php

namespace App\Filament\Resources\Donations;

use App\Models\Donation;
use BackedEnum;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DonationResource extends Resource
{
    protected static ?string $model = Donation::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;
    protected static ?string $navigationLabel = 'Donations';
    protected static ?string $recordTitleAttribute = 'payment_reference';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('donor_name')->maxLength(150),
            TextInput::make('donor_email')->email()->maxLength(190),
            TextInput::make('amount')->numeric()->required()->prefix('KES'),
            TextInput::make('currency')->required()->default('KES')->maxLength(10),
            Select::make('donation_option_id')->relationship('option', 'title')->searchable()->preload(),
            TextInput::make('payment_method')->maxLength(50),
            TextInput::make('payment_reference')->maxLength(190),
            Select::make('status')->options(['pledged' => 'Pledged', 'received' => 'Received', 'cancelled' => 'Cancelled'])->required()->default('pledged'),
            Textarea::make('notes')->rows(4)->columnSpanFull(),
            DateTimePicker::make('received_at')->seconds(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('donor_name')->placeholder('Anonymous')->searchable(),
                TextColumn::make('amount')->money(fn ($record) => $record->currency)->sortable(),
                TextColumn::make('payment_reference')->searchable(),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(['pledged' => 'Pledged', 'received' => 'Received', 'cancelled' => 'Cancelled']),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDonations::route('/'),
            'create' => Pages\CreateDonation::route('/create'),
            'edit' => Pages\EditDonation::route('/{record}/edit'),
        ];
    }
}
