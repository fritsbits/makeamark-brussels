<?php

namespace Tests\Feature;

use App\Filament\Resources\OrganisationResource\Pages\ListOrganisations;
use App\Filament\Resources\TeamResource\Pages\ListTeams;
use App\Models\Application;
use App\Models\Team;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PrintViewsTest extends TestCase
{
    use RefreshDatabase, \Tests\Concerns\SubmitsApplicationForms;

    public function test_the_team_briefing_prints_the_brief_without_contact_details(): void
    {
        $organisation = $this->organisation();
        $team = Team::create(['name' => 'Team Zinneke', 'edition_year' => 2027, 'organisation_application_id' => $organisation->id]);
        $this->actingAs($this->admin());

        foreach ([route('filament.admin.print.team', $team), route('filament.admin.print.organisation', $organisation)] as $url) {
            $this->withoutVite()->get($url)->assertOk()
                ->assertSee('Zinneke Youth House')
                ->assertSee('Help us reach teenagers who left school.')
                ->assertSee('Graphic design')
                ->assertSee('Education and learning')
                ->assertSee('French')
                ->assertDontSee('Dutch')
                ->assertSee('Print briefing')
                ->assertDontSee('Marie Contact')
                ->assertDontSee('marie@zinneke.example')
                ->assertDontSee('0470 12 34 56')
                ->assertDontSee('Youth communication challenge');
        }
    }

    public function test_the_briefing_is_for_active_organisers_and_organisations_only(): void
    {
        $organisation = $this->organisation();
        $maker = Application::create(['audience' => 'makers', 'edition_year' => 2027, 'contact_name' => 'A Maker', 'email' => 'maker@example.com', 'answers' => []]);
        $url = route('filament.admin.print.organisation', $organisation);

        $this->get($url)->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs($this->admin())->get(route('filament.admin.print.organisation', $maker))->assertNotFound();
    }

    public function test_print_briefing_actions_are_offered_in_the_admin(): void
    {
        $organisation = $this->organisation();
        $team = Team::create(['name' => 'Team Zinneke', 'edition_year' => 2027, 'organisation_application_id' => $organisation->id]);
        $this->actingAs($this->admin());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ListOrganisations::class)->assertTableActionVisible('printBriefing', $organisation);
        Livewire::test(ListTeams::class)->assertTableActionVisible('printBriefing', $team);
    }

    public function test_the_organisation_confirmation_does_not_repeat_the_answers(): void
    {
        $organisation = $this->organisation();

        $this->withSession(['application_confirmations.organisations' => ['email_sent' => false, 'application_id' => $organisation->id, 'expires_at' => time() + 600]])
            ->withoutVite()->get('/organisations')->assertOk()
            ->assertSee('Application received')
            ->assertDontSee('Your answers')
            ->assertDontSee('Print your answers')
            ->assertDontSee('marie@zinneke.example');
    }

    private function organisation(): Application
    {
        return Application::create([
            'audience' => 'organisations', 'edition_year' => 2027,
            'contact_name' => 'Marie Contact', 'email' => 'marie@zinneke.example',
            'refined_brief' => 'Help us reach teenagers who left school.',
            'skills_needed' => ['graphic-design'],
            'answers' => [
                'organisation_name' => 'Zinneke Youth House', 'challenge' => 'Youth communication challenge',
                'contact_name' => 'Marie Contact', 'email' => 'marie@zinneke.example', 'phone' => '0470 12 34 56',
                'organisation_languages' => ['French'], 'languages' => ['Dutch'], 'themes' => ['Education and learning'],
            ],
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true, 'is_active' => true]);
    }
}
