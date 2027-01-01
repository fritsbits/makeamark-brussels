<?php

namespace App\Filament\Resources\MakerResource\Pages;

use App\Filament\Resources\MakerResource;
use App\Filament\Support\EditApplication;

class EditMaker extends EditApplication
{
    protected static string $resource = MakerResource::class;

    protected function getHeaderActions(): array
    {
        return [MakerResource::printMakerAction(), MakerResource::deleteAction()];
    }
}
