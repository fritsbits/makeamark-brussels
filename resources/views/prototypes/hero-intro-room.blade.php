{{-- PROTOTYPE, throwaway. Question: how much room does the hero intro need, and where should it sit?
     Three layouts for landscape screens (from 901px wide), switchable with ?variant=0|A|B|C (0 = current). Portrait screens and phones stay as they are. Local environment only. --}}
@php
    $variants = ['0' => 'Current', 'A' => 'Deeper bite, narrower intro', 'B' => 'Intro stepped in under "a Mark"', 'C' => 'Intro as caption under the photo'];
    $variant = strtoupper((string) request()->query('variant', 'A'));
    $variant = array_key_exists($variant, $variants) ? $variant : 'A';
    $keys = array_map('strval', array_keys($variants));
    $at = array_search($variant, $keys, true);
    $previous = $keys[($at + count($keys) - 1) % count($keys)];
    $next = $keys[($at + 1) % count($keys)];
    $landscape = '(min-width: 901px) and (min-aspect-ratio: 6 / 5)';
@endphp
<style>
    .proto-bar { position: fixed; z-index: 99; bottom: 14px; left: 50%; translate: -50% 0; display: flex; align-items: center; gap: 4px; padding: 5px; border-radius: 999px; background: #111; color: #fff; font: 500 13px/1 system-ui, sans-serif; white-space: nowrap; box-shadow: 0 6px 20px rgb(0 0 0 / 35%); }
    .proto-bar a { display: grid; place-items: center; width: 32px; height: 32px; border-radius: 999px; background: #333; color: #fff; text-decoration: none; }
    .proto-bar span { min-width: 260px; text-align: center; }

@if ($variant === 'A')
    /* Wider text column; the photo slides further under the title; the intro stops well short of the photo. */
    @media {{ $landscape }} {
        #top.hero-group {
            --col: clamp(340px, 37vw, 740px); --fs: min(var(--col) / 2.75, 26svh); --off: -1.5vw;
            --pw: min((var(--hero-h) - 40px) * 4 / 3, 100cqw - var(--col) - var(--gutter) - var(--off) - var(--block-margin));
            --tx: max(var(--gutter), (100cqw - var(--col) - var(--off) - var(--pw)) / 2);
        }
        #top .hero-group__frame { left: calc(var(--tx) + var(--col) + var(--off)); }
        #top .hero-group__title { margin-bottom: clamp(32px, 6svh, 72px); }
        #top .hero-group__intro { max-width: calc(var(--col) - 7vw); padding: 0 0 clamp(24px, 4svh, 48px); }
    }
@endif

@if ($variant === 'B')
    /* The intro steps in under "a Mark", narrower and with lots of air above and below: a quiet note under the poster. */
    @media {{ $landscape }} {
        #top .hero-group__title { margin-bottom: clamp(40px, 8svh, 96px); }
        #top .hero-group__intro { max-width: 27ch; margin-left: calc(var(--fs) * .36); padding: 0 0 clamp(32px, 6svh, 72px); }
    }
@endif

@if ($variant === 'C')
    /* The column holds only the title. The intro moves under the photo like a caption, aligned with its left edge; the photo gives up height for it. */
    @media {{ $landscape }} {
        #top.hero-group {
            --cap: clamp(110px, 15svh, 170px);
            --pw: min((var(--hero-h) - 40px - var(--cap)) * 4 / 3, 100cqw - var(--col) - var(--gutter) - 24px - var(--block-margin));
            --py: max(var(--block-margin), (var(--hero-h) - var(--pw) * .75 - var(--cap)) / 2);
        }
        #top .hero-group__frame { top: var(--py); }
        #top .hero-group__title { margin: 0; }
        #top .hero-group__intro { position: absolute; top: calc(var(--py) + var(--pw) * .75 + clamp(28px, 4svh, 48px)); left: calc(var(--col) + 24px + 12px); width: min(48ch, calc(var(--pw) - 24px)); padding: 0; }
    }
@endif
</style>
<nav class="proto-bar" aria-label="Prototype variants">
    <a href="?variant={{ $previous }}" data-proto-previous aria-label="Previous variant">←</a>
    <span>{{ $variant }} · {{ $variants[$variant] }}</span>
    <a href="?variant={{ $next }}" data-proto-next aria-label="Next variant">→</a>
</nav>
<script>
    addEventListener('keydown', event => {
        if (event.defaultPrevented || event.target.closest('input, textarea, select, [contenteditable]')) return;
        if (event.key === 'ArrowLeft') location.href = document.querySelector('[data-proto-previous]').href;
        if (event.key === 'ArrowRight') location.href = document.querySelector('[data-proto-next]').href;
    });
</script>
