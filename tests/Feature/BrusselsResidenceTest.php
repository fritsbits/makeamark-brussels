<?php

namespace Tests\Feature;

use App\Filament\Resources\MakerResource\Pages\ListMakers;
use App\Models\Application;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class BrusselsResidenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_a_maker_derives_residence_and_follows_edits(): void
    {
        $maker = $this->maker('Ada', ['postal_code' => 'B-1000', 'municipality' => 'Bruxelles']);
        $this->assertSame('yes', $maker->fresh()->lives_in_brussels);

        $maker->update(['answers' => ['postal_code' => '2000', 'municipality' => 'Antwerpen']]);
        $this->assertSame('no', $maker->fresh()->lives_in_brussels);

        $maker->update(['answers' => ['postal_code' => '1000', 'municipality' => 'Leuven']]);
        $this->assertSame('unknown', $maker->fresh()->lives_in_brussels);
    }

    public function test_other_audiences_have_no_residence(): void
    {
        $volunteer = Application::create(['audience' => 'volunteers', 'edition_year' => 2027, 'contact_name' => 'Vi', 'email' => 'vi@example.com', 'answers' => ['postal_code' => '1000']]);

        $this->assertNull($volunteer->fresh()->lives_in_brussels);
    }

    public function test_the_migration_backfills_existing_makers(): void
    {
        $migration = '2026_12_04_000000_add_lives_in_brussels_to_applications';
        Artisan::call('migrate:rollback', ['--path' => "database/migrations/{$migration}.php", '--realpath' => false, '--force' => true]);

        $insert = fn (string $name, string $audience, array $answers) => DB::table('applications')->insertGetId([
            'audience' => $audience, 'edition_year' => 2026, 'contact_name' => $name, 'email' => $name.'@example.com',
            'answers' => json_encode($answers), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $inside = $insert('inside', 'makers', ['postal_code' => '1050', 'municipality' => 'Elsene']);
        $outside = $insert('outside', 'makers', ['postal_code' => '9000', 'municipality' => 'Gent']);
        $oldForm = $insert('oldform', 'makers', ['motivation' => 'Before postal codes existed']);
        $organisation = $insert('org', 'organisations', ['organisation_name' => 'Org']);

        Artisan::call('migrate', ['--force' => true]);

        $this->assertSame('yes', Application::find($inside)->lives_in_brussels);
        $this->assertSame('no', Application::find($outside)->lives_in_brussels);
        $this->assertSame('unknown', Application::find($oldForm)->lives_in_brussels);
        $this->assertNull(Application::find($organisation)->lives_in_brussels);
    }

    public function test_the_maker_list_filters_on_residence_and_shows_counts(): void
    {
        $in = $this->maker('Inside', ['postal_code' => '1000', 'municipality' => 'Brussels']);
        $out = $this->maker('Outside', ['postal_code' => '9000', 'municipality' => 'Gent']);
        $unknown = $this->maker('Unknown', []);
        $old = $this->maker('Last year', ['postal_code' => '1000', 'municipality' => 'Brussels'], 2026);
        $this->actingAs(User::factory()->create(['is_admin' => true, 'is_active' => true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $page = Livewire::test(ListMakers::class)->assertCanSeeTableRecords([$in, $out, $unknown, $old]);
        $tabs = collect($page->instance()->getCachedTabs());
        $this->assertSame([2, 1, 1], array_map('intval', [$tabs['yes']->getBadge(), $tabs['no']->getBadge(), $tabs['unknown']->getBadge()]));
        $this->assertSame('4', (string) $tabs['all']->getBadge());

        $page->set('activeTab', 'yes')->assertCanSeeTableRecords([$in, $old])->assertCanNotSeeTableRecords([$out, $unknown]);
        $page->set('activeTab', 'no')->assertCanSeeTableRecords([$out])->assertCanNotSeeTableRecords([$in, $unknown]);
        $page->set('activeTab', 'unknown')->assertCanSeeTableRecords([$unknown])->assertCanNotSeeTableRecords([$in, $out]);

        // The counts follow the edition filter.
        $filtered = new ListMakers;
        $filtered->tableFilters = ['edition_year' => ['value' => '2027']];
        $tabs = collect($filtered->getTabs());
        $this->assertSame([1, 1, 1], array_map('intval', [$tabs['yes']->getBadge(), $tabs['no']->getBadge(), $tabs['unknown']->getBadge()]));
    }

    private function maker(string $name, array $answers, int $year = 2027): Application
    {
        return Application::create(['audience' => 'makers', 'edition_year' => $year, 'contact_name' => $name, 'email' => strtolower($name).'@example.com', 'answers' => $answers]);
    }
}
