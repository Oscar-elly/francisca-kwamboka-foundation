<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Support\PreviewMedia;
use App\Support\PublicPagePresentation;
use App\Models\Page;
use App\Models\SiteSetting;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Str;
use Filament\Schemas\Schema;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 12])
            ->components([
                                Section::make('Page sections')
                    ->description('Build the page in the order visitors will see it. Add a part, choose what it should look like, then add its words, photo and button.')
                    ->schema([
                        Repeater::make('sections')
                            ->relationship()
                            ->orderColumn('sort_order')
                            ->schema([
                                Select::make('section_type')->options([
                                    'hero' => 'Main banner',
                                    'image_text' => 'Photo and text',
                                    'feature_cards' => 'Highlights or programme cards',
                                    'call_to_action' => 'Action banner',
                                    'profile' => 'Team member',
                                    'donation_options' => 'Giving options',
                                    'rich_text' => 'Text section',
                                ])->required()->live()
                                    ->helperText('Choose the kind of part you want to add. The website will apply the matching layout.'),
                                TextInput::make('eyebrow')
                                    ->label('Small heading (optional)')
                                    ->placeholder('e.g. Our work')
                                    ->maxLength(190)
                                    ->live(debounce: 300),
                                TextInput::make('title')
                                    ->label('Heading')
                                    ->required()
                                    ->maxLength(190)
                                    ->live(debounce: 300),
                                Textarea::make('body')
                                    ->label('Text or description')
                                    ->helperText(fn (Get $get): string => $get('section_type') === 'feature_cards'
                                        ? 'Add one card per line: heading | short description | optional link.'
                                        : 'Write the text visitors should read in this part of the page.')
                                    ->rows(5)
                                    ->live(debounce: 500)
                                    ->columnSpanFull(),
                                FileUpload::make('image_path')
                                    ->label('Photo for this section')
                                    ->disk('public')
                                    ->directory('sections')
                                    ->image()
                                    ->imageEditor()
                                    ->maxSize(5120)
                                    ->visible(fn (Get $get): bool => \in_array(
                                        $get('section_type'),
                                        ['hero', 'image_text', 'feature_cards', 'profile', 'rich_text'],
                                        true,
                                    ))
                                    ->helperText('Shown on hero, image-and-text, feature-card, profile, and rich-text sections.')
                                    ->live(),
                                TextInput::make('link_label')
                                    ->label('Button text (optional)')
                                    ->placeholder('e.g. Learn more')
                                    ->maxLength(100)
                                    ->live(debounce: 300),
                                TextInput::make('link_url')
                                    ->label('Button destination')
                                    ->maxLength(255)
                                    ->helperText('Enter a page such as /donate or /contact, or paste a full web address.')
                                    ->live(debounce: 300),
                                Toggle::make('is_enabled')
                                    ->label('Show on public page')
                                    ->default(true)
                                    ->live(),
                            ])
                            ->columns(2)
                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                            ->collapsible()
                            ->collapsed()
                            ->reorderableWithButtons()
                            ->addActionLabel('Add page section')
                            ->live()
                            ->columnSpanFull(),
                    ])
                    ->columnSpan(['default' => 1, 'lg' => 8]),
                Section::make('Page information')
                    ->description('Basic page details. Most of the page is built using the sections above.')
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(190)
                            ->live(debounce: 300)
                            ->afterStateUpdated(function (Set $set, Get $get, ?string $state, ?string $old): void {
                                $currentSlug = (string) ($get('slug') ?? '');
                                if ($currentSlug === '' || $currentSlug === Str::slug((string) $old)) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('slug')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(190)
                            ->helperText('This becomes the page address. It is filled in from the page name; change it only when needed.')
                            ->live(debounce: 500),
                        Textarea::make('excerpt')
                            ->rows(3)
                            ->live(debounce: 300),
                        Textarea::make('body')
                            ->label('Fallback page content')
                            ->helperText('Used when this page has no content sections. Existing copy is kept if you add the first section.')
                            ->rows(12)
                            ->visible(fn (Get $get): bool => array_filter(
                                $get('sections') ?? [],
                                static fn (mixed $section): bool => \is_array($section)
                                    && (bool) ($section['is_enabled'] ?? true),
                            ) === [])
                            ->dehydratedWhenHidden()
                            ->dehydrateStateUsing(fn (?string $state): string => $state ?? '')
                            ->live(debounce: 500),
                        FileUpload::make('image_path')
                            ->label('Page image')
                            ->disk('public')
                            ->directory('pages')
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
                        ViewField::make('page_preview')
                            ->view('filament.editors.live-preview')
                            ->viewData(function (Get $get, ?Page $record = null): array {
                                $sections = array_values(array_filter($get('sections') ?? [], 'is_array'));
                                $enabledSections = array_values(array_filter(
                                    $sections,
                                    static fn (array $section): bool => (bool) ($section['is_enabled'] ?? true),
                                ));
                                $body = (string) ($get('body') ?? '');
                                $hasStoredSections = $record?->sections()->where('is_enabled', true)->exists() ?? false;

                                if (! $hasStoredSections && $enabledSections !== [] && trim($body) !== '') {
                                    $sections[] = [
                                        'section_type' => 'rich_text',
                                        'title' => 'Further details',
                                        'body' => $body,
                                        'is_enabled' => true,
                                    ];
                                }

                                foreach ($sections as &$section) {
                                    $section['preview_image_url'] = PreviewMedia::url($section['image_path'] ?? null);
                                }
                                unset($section);

                                $slug = (string) ($get('slug') ?? '');
                                $posts = match ($slug) {
                                    'home' => \array_map(
                                        static fn (array $post): array => [
                                            'type' => $post['type'],
                                            'title' => $post['title'],
                                            'slug' => $post['slug'],
                                            'excerpt' => $post['excerpt'],
                                            'image_url' => PreviewMedia::url($post['image_path']),
                                        ],
                                        \App\Models\Post::query()
                                        ->where('status', 'published')
                                        ->orderByDesc('published_at')
                                        ->limit(3)
                                        ->get(['type', 'title', 'slug', 'excerpt', 'image_path'])
                                        ->toArray(),
                                    ),
                                    'events-news' => \array_map(
                                        static fn (array $post): array => [
                                            'type' => $post['type'],
                                            'title' => $post['title'],
                                            'slug' => $post['slug'],
                                            'excerpt' => $post['excerpt'],
                                            'image_url' => PreviewMedia::url($post['image_path']),
                                        ],
                                        \App\Models\Post::query()
                                        ->where('type', 'news')
                                        ->where('status', 'published')
                                        ->orderByDesc('published_at')
                                        ->limit(100)
                                        ->get(['type', 'title', 'slug', 'excerpt', 'image_path'])
                                        ->toArray(),
                                    ),
                                    default => [],
                                };
                                $galleryItems = $slug === 'gallery'
                                    ? \array_map(
                                        static fn (array $item): array => [
                                            'title' => $item['title'],
                                            'caption' => $item['caption'],
                                            'alt_text' => $item['alt_text'],
                                            'image_url' => PreviewMedia::url($item['image_path']),
                                        ],
                                        \App\Models\GalleryItem::query()
                                            ->where('is_published', true)
                                            ->orderBy('sort_order')
                                            ->orderByDesc('id')
                                            ->get(['title', 'caption', 'alt_text', 'image_path'])
                                            ->toArray(),
                                    )
                                    : [];
                                $causes = \in_array($slug, ['home', 'our-causes'], true)
                                    ? \array_map(
                                        static fn (array $cause): array => [
                                            'title' => $cause['title'],
                                            'slug' => $cause['slug'],
                                            'excerpt' => $cause['excerpt'],
                                            'image_url' => PreviewMedia::url(
                                                PublicPagePresentation::pageImageForSlug(
                                                    $cause['slug'],
                                                    $cause['image_path'],
                                                ),
                                            ),
                                        ],
                                        Page::query()
                                            ->where('status', 'published')
                                            ->whereIn('slug', [
                                                'health-education',
                                                'youth-women-empowerment',
                                                'girlie-camp',
                                                'sexual-gender-based-violence',
                                                'mentorship',
                                                'scholarships',
                                            ])
                                            ->orderBy('title')
                                            ->get(['title', 'slug', 'excerpt', 'image_path'])
                                            ->toArray(),
                                    )
                                    : [];
                                $faqs = $slug === 'faqs'
                                    ? \array_map(
                                        static fn (array $faq): array => [
                                            'question' => $faq['question'],
                                            'answer' => $faq['answer'],
                                        ],
                                        \App\Models\Faq::query()
                                            ->where('is_published', true)
                                            ->orderBy('sort_order')
                                            ->orderBy('id')
                                            ->get(['question', 'answer'])
                                            ->toArray(),
                                    )
                                    : [];
                                $donationOptions = $slug === 'donate'
                                    ? \array_map(
                                        static fn (array $option): array => [
                                            'title' => $option['title'],
                                            'description' => $option['description'],
                                            'suggested_amount' => $option['suggested_amount'],
                                            'currency' => $option['currency'],
                                        ],
                                        \App\Models\DonationOption::query()
                                            ->where('is_published', true)
                                            ->orderBy('sort_order')
                                            ->get(['title', 'description', 'suggested_amount', 'currency'])
                                            ->toArray(),
                                    )
                                    : [];
                                $siteDetails = SiteSetting::query()->pluck('setting_value', 'setting_key')->all();

                                return [
                                    'contentKind' => 'page',
                                    'title' => (string) ($get('title') ?? ''),
                                    'slug' => $slug,
                                    'previewUrl' => request()->getSchemeAndHttpHost()
                                        . PublicPagePresentation::pathForSlug($slug),
                                    'excerpt' => (string) ($get('excerpt') ?? ''),
                                    'body' => $body,
                                    'imageUrl' => PreviewMedia::url($get('image_path'))
                                        ?? PreviewMedia::url(PublicPagePresentation::heroImageForSlug(
                                            $slug,
                                            null,
                                        )),
                                    'sections' => $sections,
                                    'posts' => $posts,
                                    'galleryItems' => $galleryItems,
                                    'causes' => $causes,
                                    'faqs' => $faqs,
                                    'donationOptions' => $donationOptions,
                                    'siteDetails' => $siteDetails,
                                    'settings' => $siteDetails,
                                ];
                            })
                            ->dehydrated(false),
                    ])
                    ->columnSpan(['default' => 1, 'lg' => 4]),
            ]);
    }
}
