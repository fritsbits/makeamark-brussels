@props(['image', 'sizes'])
@inject('caseStudy', 'App\Content\SolumobCaseStudy')
@php($media = $caseStudy->responsiveImage($image))
<img src="{{ $media['src'] }}" srcset="{{ $media['srcset'] }}" sizes="{{ $sizes }}" width="{{ $media['width'] }}" height="{{ $media['height'] }}" {{ $attributes }}>
