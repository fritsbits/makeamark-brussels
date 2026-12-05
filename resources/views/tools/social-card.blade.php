{{-- Source for one share image. scripts/build-social-images.cjs captures the .social-card element to public/social/{page}.png. --}}
<x-layouts.app :site="$site" page-title="Share image · {{ $page }}" robots="noindex, nofollow">
    <div class="social-card-page">
        <div class="social-card" data-social-card>
            <div class="social-card__wordmark">{{ $site['name'] }}</div>
            <img class="social-card__flower" src="/images/flower-ines.640.webp" width="640" height="765" alt="">
            <p @class(['social-card__title', 'social-card__title--long' => mb_strlen($card['title']) > 40])>{{ $card['title'] }}</p>
            <div class="social-card__footer">
                <span class="social-card__label">{{ $card['label'] }}</span>
                <span class="social-card__date">{{ $card['date'] }}</span>
            </div>
        </div>
    </div>
</x-layouts.app>
