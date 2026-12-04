<?php

namespace App\Providers\Filament;

use App\Filament\Resources\OrganisationResource;
use App\Http\Controllers\ApplicationExportController;
use App\Http\Controllers\ApplicationPrintController;
use App\Support\Audiences;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->passwordReset()
            ->profile()
            ->brandName('Make a Mark · Admin')
            ->homeUrl(fn (): string => OrganisationResource::getUrl())
            ->unsavedChangesAlerts()
            ->colors([
                'primary' => Color::Orange,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authenticatedRoutes(function (): void {
                Route::get('print/organisations/{application}', [ApplicationPrintController::class, 'organisation'])->name('print.organisation');
                Route::get('print/makers/{application}', [ApplicationPrintController::class, 'maker'])->name('print.maker');
                Route::get('export/{audience}', ApplicationExportController::class)->whereIn('audience', Audiences::slugs())->name('export');
                Route::get('print/teams/{team}', [ApplicationPrintController::class, 'team'])->name('print.team');
            })
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
