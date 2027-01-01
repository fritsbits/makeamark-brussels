<?php

namespace App\Support;

use App\Content\ApplicationWindow;
use App\Models\Application;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Application figures for the last full week, Monday to Sunday in Brussels time.
 *
 * Every application received for the edition counts, whatever its status. An email address counts once per audience,
 * in the week of its first application.
 */
final readonly class WeeklyUpdate
{
    private const ZONE = 'Europe/Brussels';

    /** @param array<string, array{label: string, new: int, previous: int, total: int}> $figures */
    private function __construct(
        public int $editionYear,
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public array $figures,
    ) {}

    public static function before(CarbonInterface $now, int $editionYear): self
    {
        $end = CarbonImmutable::instance($now)->setTimezone(self::ZONE)->startOfWeek(CarbonInterface::MONDAY);
        $start = $end->subWeek();
        $previousStart = $start->subWeek();

        $figures = [];
        foreach (['organisations' => 'Organisations', 'makers' => 'Makers', 'volunteers' => 'Volunteers'] as $audience => $label) {
            $first = Application::query()->toBase()
                ->where('audience', $audience)->where('edition_year', $editionYear)
                ->selectRaw('min(created_at) as first_at')->groupByRaw('lower(email)')
                ->pluck('first_at')
                ->map(fn (string $moment) => CarbonImmutable::parse($moment, config('app.timezone')));

            $figures[$audience] = [
                'label' => $label,
                'new' => $first->filter(fn ($at) => $at->gte($start) && $at->lt($end))->count(),
                'previous' => $first->filter(fn ($at) => $at->gte($previousStart) && $at->lt($start))->count(),
                'total' => $first->filter(fn ($at) => $at->lt($end))->count(),
            ];
        }

        return new self($editionYear, $start, $end, $figures);
    }

    /** True while the reported week overlaps the edition's application window, so the last update covers the deadline week. */
    public function isDue(array $edition): bool
    {
        $opens = ApplicationWindow::opens($edition);
        $closes = ApplicationWindow::closes($edition);

        return ($opens === null || $this->end->gt($opens)) && ($closes === null || $this->start->lt($closes));
    }

    public function period(): string
    {
        return $this->start->format('j F').' to '.$this->end->subDay()->format('j F Y');
    }
}
