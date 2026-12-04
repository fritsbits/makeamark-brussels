// The white edition card swells to the whole viewport once its content is near the centre of the screen,
// and settles back once the reader scrolls on. Scrolling only flips the state; time runs the motion.
const ENTER = 0.14; // distance of the card centre from the viewport centre, as a share of the viewport height
const LEAVE = 0.26; // wider than ENTER, so the card does not flicker at the threshold
const GROW_MS = 760;
const SHRINK_MS = 460;

function register() {
    window.Alpine.data('editionExpand', () => {
        let motion;
        let open = false;
        let amount = 0; // 0 card, 1 viewport
        let last = 0;
        let frame = null;
        let update;
        let tick;

        const ease = (t) => 1 - Math.pow(1 - t, 4); // exponential-style ease-out, confident arrival

        const paint = (el) => {
            const eased = ease(amount);
            if (eased === 0) {
                el.style.removeProperty('--edition-clip');
                el.style.removeProperty('--edition-ext-x');
                el.style.removeProperty('--edition-ext-y');
                return;
            }
            const rect = el.getBoundingClientRect();
            const vw = document.documentElement.clientWidth;
            const vh = window.innerHeight;
            // The surface reaches past the card by what the viewport needs, and no further.
            const extX = Math.ceil(rect.left) + 2;
            const extY = Math.ceil(vh * 0.6);
            const radius = parseFloat(getComputedStyle(el).getPropertyValue('--radius-block')) || 18;
            const lerp = (from, to) => Math.max(0, from + (to - from) * eased);
            const top = lerp(extY, extY - rect.top);
            const left = lerp(extX, extX - rect.left);
            const right = lerp(extX, rect.left + rect.width + extX - vw);
            const bottom = lerp(extY, rect.top + rect.height + extY - vh);
            el.style.setProperty('--edition-ext-x', `${extX}px`);
            el.style.setProperty('--edition-ext-y', `${extY}px`);
            el.style.setProperty('--edition-clip', `inset(${top}px ${right}px ${bottom}px ${left}px round ${radius * (1 - eased)}px)`);
        };

        return {
            init() {
                motion = window.matchMedia('(prefers-reduced-motion: reduce)');
                const el = this.$el;
                tick = (now) => {
                    frame = null;
                    const dt = Math.min(64, now - last);
                    last = now;
                    const target = open ? 1 : 0;
                    const step = dt / (open ? GROW_MS : SHRINK_MS);
                    amount = open ? Math.min(target, amount + step) : Math.max(target, amount - step);
                    paint(el);
                    if (amount !== target) frame = window.requestAnimationFrame(tick);
                };
                update = () => {
                    const rect = el.getBoundingClientRect();
                    const vh = window.innerHeight;
                    const distance = Math.abs(rect.top + rect.height / 2 - vh / 2) / vh;
                    const wanted = motion.matches ? false : open ? distance < LEAVE : distance < ENTER;
                    if (wanted !== open) {
                        open = wanted;
                        if (frame === null) {
                            last = performance.now();
                            frame = window.requestAnimationFrame(tick);
                        }
                    } else if (amount > 0 && frame === null) {
                        // Settled open: keep the surface locked to the viewport while the card moves.
                        paint(el);
                    }
                };
                window.addEventListener('scroll', update, { passive: true });
                window.addEventListener('resize', update);
                motion.addEventListener('change', update);
                this.$nextTick(update);
            },
            destroy() {
                if (frame !== null) window.cancelAnimationFrame(frame);
                window.removeEventListener('scroll', update);
                window.removeEventListener('resize', update);
                motion.removeEventListener('change', update);
            },
        };
    });
}

if (window.Alpine) register();
else document.addEventListener('alpine:init', register, { once: true });
