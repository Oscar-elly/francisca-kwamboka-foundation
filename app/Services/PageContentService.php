<?php

namespace App\Services;

use App\Models\Page;
use App\Models\PageSection;
use Illuminate\Support\Facades\DB;

class PageContentService
{
    public function preserveLegacyBodyAsSection(Page $page, string $body): void
    {
        if (trim($body) === '') {
            return;
        }

        $existingCopy = PageSection::query()
            ->where('page_id', $page->getKey())
            ->where('section_type', 'rich_text')
            ->where('title', 'Further details')
            ->where('body', $body)
            ->exists();

        DB::transaction(function () use ($existingCopy, $page, $body): void {
            if (! $existingCopy) {
                $sortOrder = (int) PageSection::query()
                    ->where('page_id', $page->getKey())
                    ->max('sort_order');

                $page->sections()->create([
                    'section_type' => 'rich_text',
                    'title' => 'Further details',
                    'body' => $body,
                    'sort_order' => $sortOrder + 1,
                    'is_enabled' => true,
                ]);
            }

            $page->forceFill(['body' => ''])->saveQuietly();
        });
    }
}
