<?php

namespace App\Filament\Resources\Inquiries\Schemas;

use Filament\Schemas\Schema;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;

class InquiryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Inquiry')->schema([
                    TextEntry::make('name'),
                    TextEntry::make('email')->copyable(),
                    TextEntry::make('phone')->placeholder('Not provided'),
                    TextEntry::make('subject'),
                    TextEntry::make('message')->columnSpanFull(),
                    TextEntry::make('status')->badge(),
                    TextEntry::make('created_at')->dateTime(),
                ])->columns(2),
                Section::make('Response')->schema([
                    TextEntry::make('response_text')->placeholder('No response recorded')->columnSpanFull(),
                    TextEntry::make('responded_at')->dateTime()->placeholder('Not yet responded'),
                    TextEntry::make('responder.name')->label('Responded by')->placeholder('Not yet assigned'),
                ]),
            ]);
    }
}
