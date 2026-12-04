<?php

namespace Tests\Feature;

use App\Filament\Resources\MakerResource\Pages\ListMakers;
use App\Models\Application;
use App\Models\Team;
use App\Models\User;
use App\Support\ApplicationExport;
use App\Support\Audiences;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ApplicationExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_non_admins_get_no_export(): void
    {
        $this->maker();

        foreach (Audiences::slugs() as $audience) {
            $url = route('filament.admin.export', $audience);
            auth()->logout();

            $this->get($url)->assertRedirect('/admin/login');
            $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
            $this->actingAs(User::factory()->create(['is_admin' => true, 'is_active' => false]))->get($url)->assertForbidden();
        }
    }

    public function test_an_admin_downloads_a_utf8_csv_with_byte_order_mark(): void
    {
        $this->maker();

        $response = $this->actingAs($this->admin())->get(route('filament.admin.export', 'makers'))->assertOk();

        $this->assertStringContainsString('text/csv; charset=UTF-8', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment; filename=make-a-mark-makers-', $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith("\xEF\xBB\xBF", $response->streamedContent());
    }

    public function test_an_unknown_audience_is_not_found(): void
    {
        $this->actingAs($this->admin())->get('/admin/export/teams')->assertNotFound();
    }

    public function test_the_export_has_a_column_for_every_answer_field_of_each_audience(): void
    {
        foreach (Audiences::slugs() as $audience) {
            $definition = Audiences::find($audience);
            $expected = [...array_keys($definition->fields), ...$definition->checkboxes, ...array_keys($definition->lists)];
            // A new validation rule without a column would also fail here.
            $ruled = collect(array_keys($definition->rules([])))->map(fn (string $key): string => explode('.', $key)[0])->unique()->all();
            $identity = ['name', 'email', 'contact_name'];
            $columns = array_keys(ApplicationExport::answerColumns($audience));

            foreach (array_diff([...$expected, ...$ruled], $identity) as $key) {
                $this->assertContains($key, $columns, "The {$audience} export has no column for [{$key}].");
            }

            [$headings] = ApplicationExport::table($audience, collect());
            $this->assertSame($headings, array_unique($headings), "Duplicate headings in the {$audience} export.");
            $this->assertContains('Email', $headings);
        }
    }

    public function test_every_maker_answer_and_the_derived_residence_appear_in_the_csv(): void
    {
        $maker = $this->maker();
        $organisation = Application::create(['audience' => 'organisations', 'edition_year' => 2027, 'contact_name' => 'Marie', 'email' => 'm@example.com', 'answers' => []]);
        $team = Team::create(['name' => 'Team Zinneke', 'edition_year' => 2027, 'organisation_application_id' => $organisation->id]);
        $maker->teams()->attach($team);

        $table = $this->download('makers');
        $row = array_combine($table[0], $table[1]);

        $this->assertSame('Zoë Nuñez-Ølsen', $row['Name']);
        $this->assertSame('zoe@example.com', $row['Email']);
        $this->assertSame('Yes', $row['Lives in Brussels']);
        $this->assertSame('2–5 years', $row['Work experience']);
        $this->assertSame('18:30–19:30; 20:00–21:00', $row['Planning meeting slots']);
        $this->assertSame('Graphic design; Photography', $row['Main skills']);
        $this->assertSame('Yes', $row['Available on the event date']);
        $this->assertSame('Team Zinneke', $row['Team']);
        $this->assertSame('Applied', $row['Status']);
        $this->assertSame('2027', $row['Edition']);
        $this->assertSame('Café "Ångström", Ixelles', $row['Motivation']);
        $this->assertSame("Line one\nline two", $row['Other skills']);
    }

    public function test_a_non_ascii_name_survives_a_round_trip(): void
    {
        $this->maker();

        $raw = $this->actingAs($this->admin())->get(route('filament.admin.export', 'makers'))->streamedContent();

        $this->assertStringContainsString('Zoë Nuñez-Ølsen', $raw);
        $this->assertTrue(mb_check_encoding($raw, 'UTF-8'));
        $this->assertSame('Zoë Nuñez-Ølsen', $this->parse($raw)[1][array_search('Name', $this->parse($raw)[0], true)]);
    }

    public function test_older_answers_and_formula_like_text_are_kept_safe(): void
    {
        Application::create(['audience' => 'makers', 'edition_year' => 2026, 'contact_name' => '=HYPERLINK("http://x")', 'email' => 'old@example.com',
            'answers' => ['phone' => '+32 470 12 34 56', 'meeting_availability' => 'Tuesday evenings', 'motivation' => '@SUM(1)']]);

        $table = $this->download('makers');
        $row = array_combine($table[0], $table[1]);

        $this->assertSame('\'=HYPERLINK("http://x")', $row['Name']);
        $this->assertSame('+32 470 12 34 56', $row['Phone']);
        $this->assertSame("'@SUM(1)", $row['Motivation']);
        $this->assertSame('Tuesday evenings', $row['Planning meeting availability (free text, earlier form)']);
        $this->assertSame('Unknown', $row['Lives in Brussels']);
    }

    public function test_organisation_and_volunteer_exports_list_their_answers(): void
    {
        Application::create(['audience' => 'organisations', 'edition_year' => 2027, 'contact_name' => 'Marie', 'email' => 'm@example.com', 'answers' => [
            'organisation_name' => 'Zinneke', 'challenge_areas' => ['branding', 'other'], 'challenge_other' => 'Signage', 'organisation_languages' => ['French', 'Dutch'], 'planning_meeting' => '1']]);
        Application::create(['audience' => 'volunteers', 'edition_year' => 2027, 'contact_name' => 'Vi', 'email' => 'v@example.com', 'assigned_roles' => ['photographer'],
            'answers' => ['roles' => ['photographer', 'videographer'], 'day_parts' => ['daytime']]]);

        $org = $this->download('organisations');
        $org = array_combine($org[0], $org[1]);
        $this->assertSame('Zinneke', $org['Organisation name']);
        $this->assertSame('Marie', $org['Contact name']);
        $this->assertSame('Branding; Other', $org['Areas for improvement']);
        $this->assertSame('Signage', $org['Areas for improvement (other)']);
        $this->assertSame('French; Dutch', $org['Languages the organisation works in']);
        $this->assertArrayNotHasKey('Lives in Brussels', $org);

        $volunteer = $this->download('volunteers');
        $volunteer = array_combine($volunteer[0], $volunteer[1]);
        $this->assertStringContainsString(';', $volunteer['Roles requested']);
        $this->assertNotSame('', $volunteer['Assigned roles']);
    }

    public function test_the_maker_list_offers_the_download(): void
    {
        $this->actingAs($this->admin());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ListMakers::class)->assertActionVisible('exportCsv')
            ->assertActionHasUrl('exportCsv', route('filament.admin.export', 'makers'));
    }

    /** @return list<list<string>> */
    private function download(string $audience): array
    {
        return $this->parse($this->actingAs($this->admin())->get(route('filament.admin.export', $audience))->assertOk()->streamedContent());
    }

    /** @return list<list<string>> */
    private function parse(string $csv): array
    {
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $handle = fopen('php://memory', 'w+');
        fwrite($handle, substr($csv, 3));
        rewind($handle);
        $rows = [];
        while (($row = fgetcsv($handle, null, ',', '"', '\\')) !== false) {
            $rows[] = $row;
        }

        return $rows;
    }

    private function maker(): Application
    {
        return Application::create(['audience' => 'makers', 'edition_year' => 2027, 'contact_name' => 'Zoë Nuñez-Ølsen', 'email' => 'zoe@example.com', 'answers' => [
            'name' => 'Zoë Nuñez-Ølsen', 'email' => 'zoe@example.com', 'phone' => '0470 12 34 56', 'postal_code' => '1050', 'municipality' => 'Ixelles',
            'work_experience' => '2-5-years', 'meeting_slots' => ['1830-1930', '2000-2100'], 'main_skills' => ['graphic-design', 'photography'],
            'motivation' => 'Café "Ångström", Ixelles', 'other_skills' => "Line one\nline two", 'date_confirmed' => '1', 'full_commitment' => '1',
            'portfolio' => 'https://example.com',
        ]]);
    }

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true, 'is_active' => true]);
    }
}
