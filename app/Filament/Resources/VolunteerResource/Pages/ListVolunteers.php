<?php

namespace App\Filament\Resources\VolunteerResource\Pages;

use App\Filament\Resources\VolunteerResource;
use App\Filament\Support\ListApplications;

class ListVolunteers extends ListApplications
{
    protected static string $resource = VolunteerResource::class;

    public function getSubheading(): ?string
    {
        return 'Accept volunteers and assign photo, video and social media roles.';
    }
}
