<?php

namespace App\Filament\Resources\Inquiries\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class InquiryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->required()->maxLength(150),
                TextInput::make('email')->email()->required()->maxLength(190),
                TextInput::make('phone')->maxLength(50),
                TextInput::make('subject')->required()->maxLength(190),
                Textarea::make('message')->required()->rows(8)->columnSpanFull(),
                Select::make('status')->options(['new' => 'New', 'read' => 'Read', 'replied' => 'Replied'])->required(),
                Textarea::make('response_text')->label('Response')->rows(8)->columnSpanFull(),
            ]);
    }
}
