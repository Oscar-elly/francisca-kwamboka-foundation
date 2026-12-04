<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Models\ContentRevision;
use App\Filament\Resources\Posts\PostResource;
use App\Services\ContentRevisionService;
use Filament\Actions\DeleteAction;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use App\Models\Post;
use LogicException;

class EditPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('revisionHistory')
                ->label('Revision history')
                ->modalHeading('Story revision history')
                ->modalDescription('Select an earlier saved or published version to restore it. Restoring creates a new revision.')
                ->modalContent(fn () => view('filament.editors.revision-history', [
                    'revisions' => $this->postRecord()->revisions()->with('createdBy')->limit(30)->get(),
                    'summary' => fn (ContentRevision $revision): string => app(ContentRevisionService::class)->summary($revision),
                ]))
                ->form([
                    Select::make('revision_id')
                        ->label('Version to restore')
                        ->options(fn (): array => $this->postRecord()->revisions()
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
                    $revision = $this->postRecord()->revisions()->findOrFail($data['revision_id']);
                    $this->record = app(ContentRevisionService::class)->restore($revision);
                    $this->fillForm();

                    Notification::make()
                        ->title('Story version restored')
                        ->body('The restored version is now in the editor. Save or publish it when ready.')
                        ->success()
                        ->send();
                })
                ->color('gray'),
            Action::make('publish')
                ->label(fn () => $this->postRecord()->status === 'published' ? 'Unpublish' : 'Publish')
                ->requiresConfirmation()
                ->action(function () {
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);
                    $post = $this->postRecord();
                    $publish = $post->status !== 'published';
                    $post->update([
                        'status' => $publish ? 'published' : 'draft',
                        'published_at' => $publish ? now() : null,
                    ]);
                    app(ContentRevisionService::class)->capture($post, $publish ? 'published' : 'unpublished');
                    Notification::make()
                        ->title($publish ? 'Post published' : 'Post moved to draft')
                        ->success()
                        ->send();
                }),
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        app(ContentRevisionService::class)->capture($this->postRecord(), 'saved');
    }

    private function postRecord(): Post
    {
        $record = $this->getRecord();
        if (! $record instanceof Post) {
            throw new LogicException('The post editor loaded an unexpected record type.');
        }

        return $record;
    }
}
