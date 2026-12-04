<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Support\PreviewMedia;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 12])
            ->components([
                Section::make('Story content')
                    ->description('Prepare a news item, blog post, or article and review it as you edit.')
                    ->schema([
                        Select::make('type')
                            ->options(['news' => 'News', 'blog' => 'Blog', 'article' => 'Article'])
                            ->required()
                            ->live(),
                        TextInput::make('title')
                            ->required()
                            ->maxLength(190)
                            ->live(debounce: 300),
                        TextInput::make('slug')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(190)
                            ->live(debounce: 500),
                        Textarea::make('excerpt')
                            ->rows(3)
                            ->live(debounce: 300),
                        Textarea::make('body')
                            ->required()
                            ->rows(16)
                            ->live(debounce: 500),
                        FileUpload::make('image_path')
                            ->label('Featured image')
                            ->disk('public')
                            ->directory('posts')
                            ->image()
                            ->imageEditor()
                            ->maxSize(5120)
                            ->live(),
                        Select::make('status')
                            ->options(['draft' => 'Draft', 'published' => 'Published'])
                            ->required()
                            ->default('draft')
                            ->disabled()
                            ->dehydrated(false),
                        DateTimePicker::make('published_at')
                            ->seconds(false)
                            ->disabled()
                            ->dehydrated(false),
                    ])
                    ->columnSpan(['default' => 1, 'lg' => 8]),
                Section::make('Live preview')
                    ->description('Updates as you edit. Save or publish to make these changes public.')
                    ->extraAttributes([
                        'class' => 'live-preview-column',
                    ])
                    ->schema([
                        ViewField::make('post_preview')
                            ->view('filament.editors.live-preview')
                            ->viewData(fn (Get $get): array => [
                                'contentKind' => 'post',
                                'type' => (string) ($get('type') ?? 'article'),
                                'title' => (string) ($get('title') ?? ''),
                                'slug' => (string) ($get('slug') ?? ''),
                                'previewUrl' => request()->getSchemeAndHttpHost()
                                    . '/' . ((string) ($get('type') ?? 'article')) . '/'
                                    . rawurlencode((string) ($get('slug') ?? '')),
                                'excerpt' => (string) ($get('excerpt') ?? ''),
                                'body' => (string) ($get('body') ?? ''),
                                'imageUrl' => PreviewMedia::url($get('image_path')),
                                'sections' => [],
                            ])
                            ->dehydrated(false),
                    ])
                    ->columnSpan(['default' => 1, 'lg' => 4]),
            ]);
    }
}
