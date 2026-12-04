<?php

namespace App\Filament\Support;

use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

/** The list page of an applicant audience, with the CSV download in the header. */
abstract class ListApplications extends ListRecords
{
    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCsv')->label('Export CSV')->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->tooltip('Download every application of this audience as a spreadsheet file')
                ->url(route('filament.admin.export', static::getResource()::audience())),
        ];
    }
}
