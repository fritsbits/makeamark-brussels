<?php

namespace App\Filament\Resources\MakerResource\Pages;

use App\Filament\Resources\MakerResource;
use App\Filament\Support\ListApplications;
use App\Models\Application;
use App\Support\BrusselsResidence;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListMakers extends ListApplications
{
    protected static string $resource = MakerResource::class;

    public function getSubheading(): ?string
    {
        return 'Select Makers, review their skills and find who still needs a team.';
    }

    /** One tab per residence value, with the number of Makers. The counts follow the edition filter. */
    public function getTabs(): array
    {
        $edition = $this->tableFilters['edition_year']['value'] ?? null;
        $count = fn (?string $value): int => Application::query()->where('audience', 'makers')
            ->when(filled($edition), fn (Builder $query): Builder => $query->where('edition_year', $edition))
            ->when($value, fn (Builder $query, string $value): Builder => $query->where('lives_in_brussels', $value))
            ->count();

        $tabs = ['all' => Tab::make('All Makers')->badge($count(null))];

        foreach (BrusselsResidence::options() as $value => $label) {
            $tabs[$value] = Tab::make($label)->badge($count($value))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('lives_in_brussels', $value));
        }

        return $tabs;
    }
}
