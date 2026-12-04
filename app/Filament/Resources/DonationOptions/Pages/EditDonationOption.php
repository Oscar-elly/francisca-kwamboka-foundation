<?php
namespace App\Filament\Resources\DonationOptions\Pages;
use App\Filament\Resources\DonationOptions\DonationOptionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
class EditDonationOption extends EditRecord
{
    protected static string $resource = DonationOptionResource::class;
    protected function getHeaderActions(): array { return [DeleteAction::make()]; }
}
