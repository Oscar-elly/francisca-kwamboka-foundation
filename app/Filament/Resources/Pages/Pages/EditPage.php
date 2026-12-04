<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Models\ContentRevision;
use App\Filament\Resources\Pages\PageResource;
use App\Services\ContentRevisionService;
use App\Services\PageContentService;
use Filament\Actions\DeleteAction;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use App\Models\Page;
use LogicException;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    private bool $hadEnabledSectionsBeforeSave = false;

    private string $bodyBeforeSave = '';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('revisionHistory')
                ->label('Revision history')
                ->modalHeading('Page revision history')
                ->modalDescription('Select an earlier saved or published version to restore it. Restoring creates a new revision.')
                ->modalContent(fn () => view('filament.editors.revision-history', [
                    'revisions' => $this->pageRecord()->revisions()->with('createdBy')->limit(30)->get(),
                    'summary' => fn (ContentRevision $revision): string => app(ContentRevisionService::class)->summary($revision),
                ]))
                ->form([
                    Select::make('revision_id')
                        ->label('Version to restore')
                        ->options(fn (): array => $this->pageRecord()->revisions()
                            ->limit(30)
                            ->get()
                            ->mapWithKeys(fn (ContentRevision $revision): array => [
                                $revision->getKey() => \sprintf(
                                    '%s · %s · %s',
                                    $revision->created_at?->format('M j, Y g:i A') ?? 'Unknown date',
                                    ucfirst($revision->reason),
                                    $revision->snapshot['record']['title'] ?? 'Untitled',
                                ),
                            ])
                            ->all())
                        ->required()
                        ->searchable(),
                ])
                ->requiresConfirmation()
                ->modalSubmitActionLabel('Restore selected version')
                ->modalWidth('7xl')
                ->action(function (array $data): void {
                    $revision = $this->pageRecord()->revisions()->findOrFail($data['revision_id']);
                    $this->record = app(ContentRevisionService::class)->restore($revision);
                    $this->fillForm();

                    Notification::make()
                        ->title('Page version restored')
                        ->body('The restored version is now in the editor. Save or publish it when ready.')
                        ->success()
                        ->send();
                })
                ->color('gray'),
            Action::make('publish')
                ->label(fn () => $this->pageRecord()->status === 'published' ? 'Unpublish' : 'Publish')
                ->requiresConfirmation()
                ->action(function () {
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);
                    $page = $this->pageRecord();
                    $publish = $page->status !== 'published';
                    $page->update([
                        'status' => $publish ? 'published' : 'draft',
                        'published_at' => $publish ? now() : null,
                    ]);
                    app(ContentRevisionService::class)->capture($page, $publish ? 'published' : 'unpublished');
                    Notification::make()
                        ->title($publish ? 'Page published' : 'Page moved to draft')
                        ->success()
                        ->send();
                }),
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $page = $this->pageRecord();

        if (
            ! $this->hadEnabledSectionsBeforeSave
            && $page->sections()->where('is_enabled', true)->exists()
        ) {
            app(PageContentService::class)->preserveLegacyBodyAsSection($page, $this->bodyBeforeSave);
        }

        app(ContentRevisionService::class)->capture($page, 'saved');
    }

    protected function beforeSave(): void
    {
        $page = $this->pageRecord();
        $this->hadEnabledSectionsBeforeSave = $page->sections()->where('is_enabled', true)->exists();
        $this->bodyBeforeSave = (string) $page->body;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if ($this->hadEnabledSectionsBeforeSave || ! \array_key_exists('body', $data) || $data['body'] === null) {
            $data['body'] = $this->bodyBeforeSave;
        } else {
            $this->bodyBeforeSave = (string) $data['body'];
        }

        return $data;
    }

    private function pageRecord(): Page
    {
        $record = $this->getRecord();
        if (! $record instanceof Page) {
            throw new LogicException('The page editor loaded an unexpected record type.');
        }

        return $record;
    }
}
