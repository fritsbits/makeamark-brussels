<?php

namespace App\Filament\Resources\VolunteerResource\Pages;

use App\Filament\Resources\VolunteerResource;
use App\Filament\Support\EditApplication;

class EditVolunteer extends EditApplication
{
    protected static string $resource = VolunteerResource::class;

    protected function getHeaderActions(): array
    {
        return [VolunteerResource::deleteAction()];
    }
}
