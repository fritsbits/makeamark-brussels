<?php

namespace App\Filament\Resources\OrganisationResource\Pages;

use App\Filament\Resources\OrganisationResource;
use App\Filament\Support\ListApplications;

class ListOrganisations extends ListApplications
{
    protected static string $resource = OrganisationResource::class;

    public function getSubheading(): ?string
    {
        return 'Review separately, compare assessments, then refine the briefing and skills needed.';
    }
}
