<?php

namespace App\Filament\Resources\Pages\Tables;

use App\Models\Page;
use App\Support\PublicPagePresentation;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('slug')->searchable()->limit(40),
                TextColumn::make('public_url')
                    ->label('Public page')
                    ->state(fn (Page $record): string => $record->status === 'published'
                        ? PublicPagePresentation::pathForSlug($record->slug)
                        : 'Draft - not publicly accessible')
                    ->url(fn (Page $record): ?string => $record->status === 'published'
                        ? url(PublicPagePresentation::pathForSlug($record->slug))
                        : null)
                    ->openUrlInNewTab(),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('published_at')->dateTime()->sortable(),
                TextColumn::make('updated_at')->since(),
            ])
            ->filters([
                SelectFilter::make('status')->options(['draft' => 'Draft', 'published' => 'Published']),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
