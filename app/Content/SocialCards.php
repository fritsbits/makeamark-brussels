<?php

namespace App\Content;

use App\Support\Audiences;
use InvalidArgumentException;

/**
 * The share image (og:image) for each public page: headline, label and date on cream, with Ines' flower.
 * `scripts/build-social-images.cjs` renders each card from `/tools/social-cards/{page}` to `public/social/{page}.png`.
 */
class SocialCards
{
    public const WIDTH = 1200;

    public const HEIGHT = 630;

    public function __construct(private Homepage $homepage) {}

    /** @return list<string> */
    public function pages(): array
    {
        return ['home', ...Audiences::slugs()];
    }

    /** @return array{label: string, title: string, date: string, alt: string} */
    public function card(string $page): array
    {
        $edition = $this->homepage->currentEdition();

        [$label, $title] = match (true) {
            $page === 'home' => [$edition['kicker'], rtrim($edition['title'], '.').'.'],
            in_array($page, Audiences::slugs(), true) => [Audiences::find($page)->pageTitle, Audiences::find($page)->headline],
            default => throw new InvalidArgumentException("Unknown social card [{$page}]."),
        };

        return [
            'label' => $label,
            'title' => $title,
            'date' => $edition['dates'],
            'alt' => "Make a Mark Brussels. {$title} {$label}, {$edition['dates']}.",
        ];
    }

    /** Public path with a content hash, so a regenerated image is fetched again by link previews. */
    public function url(string $page): string
    {
        $path = '/social/'.$page.'.png';
        $file = public_path($path);

        return is_file($file) ? $path.'?v='.substr(hash_file('sha256', $file), 0, 12) : $path;
    }
}
