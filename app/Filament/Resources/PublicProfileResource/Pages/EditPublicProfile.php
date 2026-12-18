<?php

namespace App\Filament\Resources\PublicProfileResource\Pages;

use App\Filament\Resources\PublicProfileResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPublicProfile extends EditRecord
{
    protected static string $resource = PublicProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
