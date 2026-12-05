<?php

namespace App\Content;

use InvalidArgumentException;

class SolumobCaseStudy
{
    /** @var array<string, array{source: string, width?: int, height?: int, widths?: list<int>}>|null */
    private ?array $media = null;

    public function isPublished(): bool
    {
        return config('case-studies.solumob.published', false) === true;
    }

    public function isVisible(): bool
    {
        return $this->isPublished() || app()->environment('local', 'testing');
    }

    /**
     * Resolve a media alias (`hero`) to its original, or `hero.960` to a built WebP variant.
     */
    public function mediaPath(string $image): ?string
    {
        if (! preg_match('/^([a-z][a-z-]*)(?:\.(\d+))?$/', $image, $match)) {
            return null;
        }
        $media = $this->media()[$match[1]] ?? null;
        if ($media === null) {
            return null;
        }
        if (! isset($match[2])) {
            return base_path($media['source']);
        }
        if (! in_array((int) $match[2], $media['widths'] ?? [], true)) {
            return null;
        }
        $path = resource_path('images/case-studies/solumob/variants/'.$match[1].'.'.$match[2].'.webp');

        return is_file($path) ? $path : null;
    }

    /**
     * @return array{src: string, srcset: string, width: int, height: int}
     */
    public function responsiveImage(string $image): array
    {
        $media = $this->media()[$image] ?? null;
        if (! isset($media['widths'])) {
            throw new InvalidArgumentException("Case-study media [{$image}] has no responsive variants.");
        }
        $url = fn (int $width) => route('case-studies.solumob.media', $image.'.'.$width, false);

        return [
            'src' => $url(max($media['widths'])),
            'srcset' => implode(', ', array_map(fn (int $width) => $url($width).' '.$width.'w', $media['widths'])),
            'width' => $media['width'],
            'height' => $media['height'],
        ];
    }

    /** @return array<string, array{source: string, width?: int, height?: int, widths?: list<int>}> */
    private function media(): array
    {
        return $this->media ??= json_decode(
            file_get_contents(resource_path('content/case-studies/solumob-media.json')),
            true,
            flags: JSON_THROW_ON_ERROR,
        )['media'];
    }
}
