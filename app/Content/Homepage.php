<?php

namespace App\Content;

use Carbon\CarbonInterface;
use Illuminate\Support\Str;
use RuntimeException;

class Homepage
{
    /** `$at` is a simulated moment for admin previews of the window. Only page controllers pass it, never the submission endpoint. */
    public function data(?CarbonInterface $at = null): array
    {
        $site = $this->read('site.json');
        $edition = $this->currentEdition();
        $edition['html'] = $this->markdown($edition['body']);
        $photo = pathinfo($edition['photo'], PATHINFO_FILENAME);
        $edition['image'] = '/images/'.$photo.'.440.webp';
        $edition['imageLarge'] = '/images/'.$photo.'.880.webp';
        [$width, $height] = getimagesize(public_path($edition['image']));
        $edition['photoHeight'] = (int) round(440 * $height / $width);
        // A 24px copy, inlined, so the hero shows the photo's colours before the full image arrives.
        $placeholder = public_path('images/'.$photo.'.24.webp');
        $edition['photoPlaceholder'] = is_file($placeholder) ? 'data:image/webp;base64,'.base64_encode(file_get_contents($placeholder)) : null;
        // One rule for the whole site: the edition dates decide whether applications are open, the authored status can only close them.
        $edition['authoredStatus'] = $edition['status'];
        $edition['status'] = ApplicationWindow::status($edition, $at ?? now());
        $edition['asOf'] = $at;
        // The deadline only makes sense while applications are, or are about to be, open; the date window or a closing status removes it.
        $edition['deadline'] = in_array($edition['status'], ['preparing', 'open'], true) && filled($edition['applicationDeadline'] ?? null)
            ? new \DateTimeImmutable($edition['applicationDeadline'])
            : null;
        $edition['pill'] = EditionStatus::pill($edition['status'], $edition['year'], $edition['applyUrl'] ?? null, $site['instagramUrl'], $site['edition']['statusLabels']);

        $faq = collect(glob(resource_path('content/faq/*.json')))
            ->map(fn ($file) => $this->read('faq/'.basename($file)))
            ->sortBy('order')
            ->map(fn ($entry) => [...$entry, 'html' => $this->markdown($entry['body'])]);

        return [
            'site' => $site,
            'edition' => $edition,
            'faq' => $faq,
            'stories' => $this->read('stories.json'),
            'organisations' => collect($this->read('organisations.json'))->sortBy(fn ($org) => Str::lower(Str::ascii($org['name']))),
        ];
    }

    /** The newest edition's authored content, without the derived fields `data()` adds. */
    public function currentEdition(): array
    {
        return collect(glob(resource_path('content/editions/*.json')))
            ->map(fn ($file) => $this->read('editions/'.basename($file)))
            ->sortByDesc('year')
            ->first() ?? throw new RuntimeException('No edition found in resources/content/editions.');
    }

    /** One edition's authored content, without the derived fields `data()` adds; receipts resolve the edition the application was made for. */
    public function editionForYear(int $year): array
    {
        $file = 'editions/'.$year.'.json';
        abort_unless($year >= 1000 && $year <= 9999 && is_file(resource_path('content/'.$file)), 404);

        return $this->read($file);
    }

    public function site(): array
    {
        return $this->read('site.json');
    }

    protected function read(string $file): array
    {
        return json_decode(file_get_contents(resource_path('content/'.$file)), true, flags: JSON_THROW_ON_ERROR);
    }

    private function markdown(string $text): string
    {
        return Str::markdown($text, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }
}
