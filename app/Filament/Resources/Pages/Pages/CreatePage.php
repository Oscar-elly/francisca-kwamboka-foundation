<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Services\ContentRevisionService;
use App\Services\PageContentService;
use Filament\Resources\Pages\CreateRecord;

class CreatePage extends CreateRecord
{
    protected static string $resource = PageResource::class;

    protected function afterCreate(): void
    {
        if ($this->record->sections()->where('is_enabled', true)->exists()) {
            app(PageContentService::class)->preserveLegacyBodyAsSection(
                $this->record,
                (string) $this->record->body,
            );
        }

        app(ContentRevisionService::class)->capture($this->record, 'created');
    }
}
