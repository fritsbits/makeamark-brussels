<?php

namespace Tests\Feature;

use App\Filament\Resources\MakerResource\Pages\EditMaker;
use App\Filament\Resources\MakerResource\Pages\ListMakers;
use App\Filament\Resources\OrganisationResource\Pages\EditOrganisation;
use App\Filament\Resources\OrganisationResource\Pages\ListOrganisations;
use App\Filament\Resources\VolunteerResource\Pages\EditVolunteer;
use App\Filament\Resources\VolunteerResource\Pages\ListVolunteers;
use App\Models\Application;
use App\Models\Team;
use App\Models\User;
use App\Services\Matchmaking;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminApplicationDeletionTest extends TestCase
{
    use RefreshDatabase;

    public static function audiences(): array
    {
        return [
            'makers' => ['makers', ListMakers::class, EditMaker::class],
            'organisations' => ['organisations', ListOrganisations::class, EditOrganisation::class],
            'volunteers' => ['volunteers', ListVolunteers::class, EditVolunteer::class],
        ];
    }

    #[DataProvider('audiences')]
    public function test_an_organiser_deletes_an_application_from_the_list_and_its_own_page(string $audience, string $list, string $edit): void
    {
        [$first, $second, $kept] = [$this->application($audience), $this->application($audience), $this->application($audience)];
        $this->signIn();

        Livewire::test($list)->callAction(TestAction::make('delete')->table($first))->assertHasNoActionErrors()->assertNotified('Deleted');
        $this->assertModelMissing($first);

        Livewire::test($edit, ['record' => $second->id])->callAction('delete')->assertHasNoActionErrors()->assertRedirect($list::getUrl());
        $this->assertModelMissing($second);
        $this->assertModelExists($kept);
    }

    public function test_deleting_an_organisation_removes_its_reviews(): void
    {
        $organisation = $this->application('organisations');
        $admin = $this->signIn();
        $organisation->reviews()->create(['user_id' => $admin->id, 'rating' => 4]);

        Livewire::test(EditOrganisation::class, ['record' => $organisation->id])->callAction('delete');
        $this->assertModelMissing($organisation);
        $this->assertDatabaseCount('application_reviews', 0);
    }

    public function test_applications_in_a_team_are_kept_until_they_leave_it(): void
    {
        $organisation = $this->application('organisations', 'selected');
        $maker = $this->application('makers', 'selected');
        $team = app(Matchmaking::class)->save(new Team, ['name' => 'Youth team', 'edition_year' => 2027, 'organisation_application_id' => $organisation->id, 'status' => 'draft'], [$maker->id]);
        $this->signIn();

        Livewire::test(EditOrganisation::class, ['record' => $organisation->id])->callAction('delete')->assertNotified('This application is in a team')->assertNoRedirect();
        Livewire::test(ListMakers::class)->callAction(TestAction::make('delete')->table($maker))->assertNotified('This application is in a team');
        $this->assertModelExists($organisation);
        $this->assertModelExists($maker);
        $this->assertDatabaseCount('application_team', 1);

        $team->delete();
        Livewire::test(ListMakers::class)->callAction(TestAction::make('delete')->table($maker));
        Livewire::test(ListOrganisations::class)->callAction(TestAction::make('delete')->table($organisation));
        $this->assertDatabaseCount('applications', 0);
    }

    public function test_only_active_organisers_may_delete_applications(): void
    {
        $application = $this->application('makers');
        $this->assertTrue(Gate::forUser(User::factory()->create(['is_admin' => true]))->allows('delete', $application));
        $this->assertFalse(Gate::forUser(User::factory()->create())->allows('delete', $application));
        $this->assertFalse(Gate::forUser(User::factory()->create(['is_admin' => true, 'is_active' => false]))->allows('delete', $application));
    }

    private function signIn(): User
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        return $admin;
    }

    private function application(string $audience, string $status = 'applied'): Application
    {
        return Application::create([
            'audience' => $audience, 'edition_year' => 2027, 'status' => $status, 'contact_name' => 'Test '.$audience,
            'email' => fake()->unique()->safeEmail(), 'answers' => ['motivation' => 'Help'],
        ]);
    }
}
