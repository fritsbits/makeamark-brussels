@props(['file', 'widths' => [320], 'defaultWidth' => null, 'treatment' => null])
@php
    if (!preg_match('/^[a-z\d][a-z\d_-]*\.(jpe?g|png|webp)$/i', $file)) {
        throw new InvalidArgumentException('Photo filenames must be simple image basenames.');
    }
    if ($treatment !== null && $treatment !== 'monochrome') {
        throw new InvalidArgumentException('Unknown photo treatment.');
    }
    $name = pathinfo($file, PATHINFO_FILENAME);
    $defaultWidth ??= $widths[0];
    $imageUrl = fn ($width) => '/images/'.$name.'.'.$width.'.webp';
    $srcset = implode(', ', array_map(fn ($width) => $imageUrl($width).' '.$width.'w', $widths));
@endphp
<img src="{{ $imageUrl($defaultWidth) }}" srcset="{{ $srcset }}" @if($treatment) data-photo-treatment="{{ $treatment }}" @endif {{ $attributes->class(['photo--monochrome' => $treatment === 'monochrome']) }}>
