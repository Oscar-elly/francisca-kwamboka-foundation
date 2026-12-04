<?php

namespace App\Filament\Resources\Inquiries\Pages;

use App\Filament\Resources\Inquiries\InquiryResource;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ViewInquiry extends ViewRecord
{
    protected static string $resource = InquiryResource::class;

    protected function getHeaderActions(): array
    {
        $replyForm = [
            Textarea::make('response_text')->label('Reply')->required()->rows(8),
        ];
        $fillReply = fn (): array => ['response_text' => $this->record->response_text];

        return [
            EditAction::make(),
            Action::make('markRead')
                ->label('Mark as read')
                ->visible(fn () => $this->record->status === 'new')
                ->action(function () {
                    $this->record->update(['status' => 'read']);
                    $this->refreshFormData(['status']);
                }),
            Action::make('saveReplyDraft')
                ->label('Save reply draft')
                ->icon('heroicon-o-pencil-square')
                ->schema($replyForm)
                ->fillForm($fillReply)
                ->action(function (array $data) {
                    $this->record->update([
                        'response_text' => $data['response_text'],
                        'responded_by' => Auth::id(),
                    ]);
                    $this->refreshFormData(['response_text', 'responded_by']);
                    Notification::make()
                        ->title('Reply draft saved')
                        ->body('The reply has not been sent to the contact.')
                        ->success()
                        ->send();
                }),
            Action::make('sendReply')
                ->label('Send email reply')
                ->icon('heroicon-o-chat-bubble-left-right')
                ->schema($replyForm)
                ->fillForm($fillReply)
                ->action(function (array $data) {
                    $this->record->update([
                        'response_text' => $data['response_text'],
                        'responded_by' => Auth::id(),
                    ]);

                    if (in_array(config('mail.default'), ['log', 'array'], true)) {
                        $this->refreshFormData(['response_text', 'responded_by']);
                        Notification::make()
                            ->title('Reply saved as a draft')
                            ->body('Outbound email is not configured. Set MAIL_MAILER to a working email transport before sending.')
                            ->warning()
                            ->send();

                        return;
                    }

                    try {
                        Mail::raw($data['response_text'], function ($message) {
                            $message
                                ->to($this->record->email)
                                ->subject('Re: '.$this->record->subject);
                        });
                    } catch (TransportExceptionInterface $exception) {
                        Log::error('Inquiry reply email could not be delivered.', [
                            'inquiry_id' => $this->record->getKey(),
                            'exception' => $exception,
                        ]);
                        $this->refreshFormData(['response_text', 'responded_by']);
                        Notification::make()
                            ->title('Reply saved but not sent')
                            ->body('Email delivery failed. Check the mail transport settings and logs, then try again.')
                            ->danger()
                            ->send();

                        return;
                    }

                    $this->record->update([
                        'status' => 'replied',
                        'responded_at' => now(),
                    ]);
                    $this->refreshFormData(['status', 'response_text', 'responded_by', 'responded_at']);
                    Notification::make()
                        ->title('Reply email sent')
                        ->body('The reply was sent to '.$this->record->email.'.')
                        ->success()
                        ->send();
                }),
        ];
    }
}
