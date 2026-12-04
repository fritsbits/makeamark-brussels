<?php

namespace Tests\Feature;

use App\Filament\Resources\MakerResource\Pages\EditMaker;
use App\Filament\Resources\MakerResource\Pages\ListMakers;
use App\Models\Application;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MakerSheetTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_sheet_shows_what_matters_for_matching_and_no_contact_details(): void
    {
        $maker = $this->maker();

        $this->actingAs($this->admin())->withoutVite()->get(route('filament.admin.print.maker', $maker))->assertOk()
            ->assertSee('Zoë Nuñez-Ølsen')
            ->assertSee('Make a Mark Brussels 2027')
            ->assertSee('Yes')->assertSee('Ixelles')
            ->assertSee('2–5 years')
            ->assertSee('18:30–19:30')->assertSee('20:00–21:00')
            ->assertSee('Graphic design')->assertSee('Photography')->assertSee('Illustrations')
            ->assertSee('Education and learning')
            ->assertSee('https://example.com/zoe')->assertSee('@zoe.makes')
            ->assertSee('I like making posters for neighbourhood events.')
            ->assertSee('Dutch 4/5')
            ->assertSee('Print Maker sheet')
            ->assertDontSee('zoe@example.com')
            ->assertDontSee('0470 12 34 56')
            ->assertDontSee('1050')
            ->assertDontSee('Heard it from a friend');
    }

    public function test_a_maker_without_a_postal_code_or_new_answers_still_prints(): void
    {
        $maker = Application::create(['audience' => 'makers', 'edition_year' => 2026, 'contact_name' => 'Old Form', 'email' => 'old@example.com',
            'answers' => ['phone' => '0470 99 99 99', 'meeting_availability' => 'Tuesday evenings', 'motivation' => 'Before round two']]);

        $this->actingAs($this->admin())->withoutVite()->get(route('filament.admin.print.maker', $maker))->assertOk()
            ->assertSee('Old Form')->assertSee('Unknown')->assertSee('Tuesday evenings')->assertSee('Not supplied')
            ->assertDontSee('old@example.com')->assertDontSee('0470 99 99 99');
    }

    public function test_the_sheet_is_for_active_organisers_and_makers_only(): void
    {
        $maker = $this->maker();
        $organisation = Application::create(['audience' => 'organisations', 'edition_year' => 2027, 'contact_name' => 'Marie', 'email' => 'm@example.com', 'answers' => []]);
        $url = route('filament.admin.print.maker', $maker);

        $this->get($url)->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true, 'is_active' => false]))->get($url)->assertForbidden();
        $this->actingAs($this->admin())->get(route('filament.admin.print.maker', $organisation))->assertNotFound();
    }

    public function test_the_maker_admin_offers_the_sheet(): void
    {
        $maker = $this->maker();
        $this->actingAs($this->admin());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ListMakers::class)->assertTableActionVisible('printMakerSheet', $maker)
            ->assertTableActionHasUrl('printMakerSheet', route('filament.admin.print.maker', $maker), $maker);
        Livewire::test(EditMaker::class, ['record' => $maker->getKey()])->assertActionVisible('printMakerSheet');
    }

    private function maker(): Application
    {
        return Application::create(['audience' => 'makers', 'edition_year' => 2027, 'contact_name' => 'Zoë Nuñez-Ølsen', 'email' => 'zoe@example.com', 'answers' => [
            'name' => 'Zoë Nuñez-Ølsen', 'email' => 'zoe@example.com', 'phone' => '0470 12 34 56', 'postal_code' => '1050', 'municipality' => 'Ixelles',
            'work_experience' => '2-5-years', 'meeting_slots' => ['1830-1930', '2000-2100'], 'main_skills' => ['graphic-design', 'photography'], 'backup_skills' => ['illustrations'],
            'themes' => ['Education and learning'], 'dutch' => '4', 'english' => '5', 'referral' => 'Heard it from a friend',
            'motivation' => 'I like making posters for neighbourhood events.', 'portfolio' => 'https://example.com/zoe', 'social_media' => '@zoe.makes',
        ]]);
    }

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true, 'is_active' => true]);
    }
}
