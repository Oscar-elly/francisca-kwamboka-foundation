<?php

namespace App\Filament\Resources\SiteSettings\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SiteSettingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('setting_key')->required()->maxLength(100)->unique(ignoreRecord: true),
                Textarea::make('setting_value')->required()->rows(5)->columnSpanFull(),
            ]);
    }
}
