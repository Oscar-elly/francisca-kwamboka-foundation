<?php

namespace App\Services;

use App\Models\ContentRevision;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Post;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use UnexpectedValueException;

class ContentRevisionService
{
    private const PAGE_ATTRIBUTES = [
        'title',
        'slug',
        'excerpt',
        'body',
        'image_path',
        'status',
        'published_at',
        'created_by',
    ];

    private const POST_ATTRIBUTES = [
        'type',
        'title',
        'slug',
        'excerpt',
        'body',
        'image_path',
        'status',
        'published_at',
        'created_by',
    ];

    private const SECTION_ATTRIBUTES = [
        'section_type',
        'eyebrow',
        'title',
        'body',
        'image_path',
        'link_label',
        'link_url',
        'sort_order',
        'is_enabled',
    ];

    public function capture(Page|Post $record, string $reason): ContentRevision
    {
        $attributes = $record instanceof Page
            ? self::PAGE_ATTRIBUTES
            : self::POST_ATTRIBUTES;

        $snapshot = [
            'record' => Arr::only($record->getAttributes(), $attributes),
        ];

        if ($record instanceof Page) {
            $snapshot['sections'] = $record->sections()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (PageSection $section): array => Arr::only(
                    $section->getAttributes(),
                    self::SECTION_ATTRIBUTES,
                ))
                ->all();
        }

        return ContentRevision::query()->create([
            'revisionable_type' => $record::class,
            'revisionable_id' => $record->getKey(),
            'snapshot' => $snapshot,
            'reason' => $reason,
            'created_by' => Auth::id(),
        ]);
    }

    public function restore(ContentRevision $revision): Page|Post
    {
        $recordClass = $revision->revisionable_type;
        if (! \in_array($recordClass, [Page::class, Post::class], true)) {
            throw new InvalidArgumentException('This revision does not belong to a supported content type.');
        }

        $snapshot = $revision->snapshot;
        if (! \is_array($snapshot) || ! \is_array($snapshot['record'] ?? null)) {
            throw new UnexpectedValueException('The selected revision does not contain a valid content snapshot.');
        }

        return DB::transaction(function () use ($recordClass, $revision, $snapshot): Page|Post {
            $record = $recordClass::query()
                ->lockForUpdate()
                ->findOrFail($revision->revisionable_id);

            $attributes = $record instanceof Page
                ? self::PAGE_ATTRIBUTES
                : self::POST_ATTRIBUTES;
            $record->forceFill(Arr::only($snapshot['record'], $attributes))->saveQuietly();

            if ($record instanceof Page) {
                if (! \is_array($snapshot['sections'] ?? null)) {
                    throw new UnexpectedValueException('The selected page revision is missing its section snapshot.');
                }

                $record->sections()->delete();

                foreach ($snapshot['sections'] as $section) {
                    if (! \is_array($section)) {
                        throw new UnexpectedValueException('The selected page revision contains an invalid section.');
                    }

                    $record->sections()->create(Arr::only($section, self::SECTION_ATTRIBUTES));
                }
            }

            $record->refresh();
            $this->capture($record, 'restored');

            return $record;
        });
    }

    public function summary(ContentRevision $revision): string
    {
        $snapshot = $revision->snapshot;
        $record = \is_array($snapshot) && \is_array($snapshot['record'] ?? null)
            ? $snapshot['record']
            : [];
        $title = (string) ($record['title'] ?? 'Untitled');
        $body = Str::limit(trim((string) ($record['body'] ?? '')), 360);
        $sectionTitles = collect($snapshot['sections'] ?? [])
            ->filter(fn (mixed $section): bool => \is_array($section) && filled($section['title'] ?? null))
            ->pluck('title')
            ->take(6)
            ->implode(', ');

        $summary = $title;
        if ($body !== '') {
            $summary .= "\n" . $body;
        }
        if ($sectionTitles !== '') {
            $summary .= "\nSections: " . $sectionTitles;
        }

        return $summary;
    }
}
