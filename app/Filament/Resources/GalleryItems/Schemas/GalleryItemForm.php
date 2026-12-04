<?php

namespace App\Filament\Resources\GalleryItems\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class GalleryItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')->required()->maxLength(190),
                Textarea::make('caption')->rows(4),
                TextInput::make('alt_text')->required()->maxLength(255),
                FileUpload::make('image_path')
                    ->label('Gallery image')
                    ->disk('public')
                    ->directory('gallery')
                    ->image()
                    ->imageEditor()
                    ->required()
                    ->maxSize(5120)
                    ->columnSpanFull(),
                TextInput::make('sort_order')->numeric()->default(0)->required(),
                Toggle::make('is_published')->default(true),
            ]);
    }
}
