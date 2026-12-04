<?php

namespace Tests\Unit;

use App\Content\ApplicationWindow;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ApplicationWindowTest extends TestCase
{
    private function edition(string $status = 'preparing'): array
    {
        return [
            'status' => $status,
            'applicationOpeningDate' => '2026-12-05',
            'applicationOpeningTime' => '09:00',
            'applicationDeadline' => '2027-01-24',
        ];
    }

    public static function moments(): array
    {
        return [
            'long before' => ['2026-12-04 12:00:00', 'preparing', 'preparing'],
            'one second before opening' => ['2026-12-05 08:59:59', 'preparing', 'preparing'],
            'at opening' => ['2026-12-05 09:00:00', 'preparing', 'open'],
            'mid window' => ['2027-01-10 12:00:00', 'preparing', 'open'],
            'last second of deadline day' => ['2027-01-24 23:59:59', 'preparing', 'open'],
            'start of next day' => ['2027-01-25 00:00:00', 'preparing', 'closed'],
            'authored open follows the same window before' => ['2026-12-05 08:59:59', 'open', 'preparing'],
            'authored open follows the same window after' => ['2027-01-25 00:00:00', 'open', 'closed'],
            'closed brake inside the window' => ['2027-01-10 12:00:00', 'closed', 'closed'],
            'selected brake inside the window' => ['2027-01-10 12:00:00', 'selected', 'selected'],
            'done brake inside the window' => ['2027-01-10 12:00:00', 'done', 'done'],
            'selected stays selected after the deadline' => ['2027-02-10 12:00:00', 'selected', 'selected'],
        ];
    }

    #[DataProvider('moments')]
    public function test_status_follows_the_brussels_clock(string $brussels, string $authored, string $expected): void
    {
        $now = CarbonImmutable::parse($brussels, 'Europe/Brussels')->utc();

        $this->assertSame($expected, ApplicationWindow::status($this->edition($authored), $now));
    }

    public function test_the_clock_is_read_in_brussels_time_whatever_its_own_zone(): void
    {
        // 07:59:59 UTC is 08:59:59 in Brussels in winter.
        $this->assertSame('preparing', ApplicationWindow::status($this->edition(), CarbonImmutable::parse('2026-12-05 07:59:59', 'UTC')));
        $this->assertSame('open', ApplicationWindow::status($this->edition(), CarbonImmutable::parse('2026-12-05 08:00:00', 'UTC')));
    }

    public function test_an_edition_without_dates_keeps_its_authored_status(): void
    {
        $now = CarbonImmutable::parse('2027-01-10 12:00:00', 'Europe/Brussels');

        $this->assertSame('open', ApplicationWindow::status(['status' => 'open'], $now));
        $this->assertSame('preparing', ApplicationWindow::status(['status' => 'preparing'], $now));
    }

    public function test_opening_time_defaults_to_the_start_of_the_day(): void
    {
        $edition = ['status' => 'preparing', 'applicationOpeningDate' => '2026-12-05', 'applicationDeadline' => '2027-01-24'];

        $this->assertSame('open', ApplicationWindow::status($edition, CarbonImmutable::parse('2026-12-05 00:00:00', 'Europe/Brussels')));
    }
}
