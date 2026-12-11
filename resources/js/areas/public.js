// Area script for "public": scroll reveal, count-up numbers, timeline progress, spotlight, parallax-lite.
// Everything is progressive enhancement and disabled under prefers-reduced-motion.
(function () {
    if (typeof window === 'undefined') return;
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const hasIO = 'IntersectionObserver' in window;

    document.addEventListener('DOMContentLoaded', () => {
        if (reduce || !hasIO) return;

        // Scroll reveal
        const items = document.querySelectorAll('[data-reveal]');
        if (items.length) {
            document.documentElement.classList.add('reveal-ready');
            const io = new IntersectionObserver(
                (entries) => {
                    entries.forEach((e) => {
                        if (e.isIntersecting) {
                            e.target.classList.add('is-visible');
                            io.unobserve(e.target);
                        }
                    });
                },
                { rootMargin: '0px 0px -8% 0px', threshold: 0.08 },
            );
            items.forEach((el) => io.observe(el));
        }

        // Count-up: <span data-count="500" data-prefix="" data-suffix="+">500+</span>
        const counters = document.querySelectorAll('[data-count]');
        if (counters.length) {
            const run = (el) => {
                const target = parseFloat(el.dataset.count);
                if (!isFinite(target)) return;
                const decimals = (el.dataset.count.split('.')[1] || '').length;
                const comma = el.dataset.comma === '1';
                const pre = el.dataset.prefix || '';
                const suf = el.dataset.suffix || '';
                const dur = 1400;
                const t0 = performance.now();
                const fmt = (v) => {
                    const s = v.toFixed(decimals);
                    return pre + (comma ? Number(s).toLocaleString('en-US', { minimumFractionDigits: decimals }) : s) + suf;
                };
                const step = (now) => {
                    const k = Math.min(1, (now - t0) / dur);
                    const eased = 1 - Math.pow(1 - k, 3);
                    el.textContent = fmt(target * eased);
                    if (k < 1) requestAnimationFrame(step);
                    else el.textContent = fmt(target);
                };
                requestAnimationFrame(step);
            };
            const cio = new IntersectionObserver(
                (entries) => {
                    entries.forEach((e) => {
                        if (e.isIntersecting) {
                            run(e.target);
                            cio.unobserve(e.target);
                        }
                    });
                },
                { threshold: 0.6 },
            );
            counters.forEach((el) => cio.observe(el));
        }

        // Spotlight cards follow the pointer
        document.querySelectorAll('.spotlight').forEach((el) => {
            el.addEventListener(
                'pointermove',
                (ev) => {
                    const r = el.getBoundingClientRect();
                    el.style.setProperty('--mx', ev.clientX - r.left + 'px');
                    el.style.setProperty('--my', ev.clientY - r.top + 'px');
                },
                { passive: true },
            );
        });

        // Timeline progress line + parallax-lite (one rAF-throttled scroll handler)
        const timelines = document.querySelectorAll('[data-timeline]');
        const para = document.querySelectorAll('[data-parallax]');
        if (!timelines.length && !para.length) return;
        let ticking = false;
        const update = () => {
            ticking = false;
            const vh = window.innerHeight;
            timelines.forEach((tl) => {
                const r = tl.getBoundingClientRect();
                const p = Math.min(1, Math.max(0, (vh * 0.6 - r.top) / Math.max(1, r.height)));
                tl.style.setProperty('--p', p.toFixed(3));
            });
            para.forEach((el) => {
                const r = el.getBoundingClientRect();
                if (r.bottom < -100 || r.top > vh + 100) return;
                const f = parseFloat(el.dataset.parallax) || 0.08;
                el.style.transform = 'translate3d(0,' + ((r.top + r.height / 2 - vh / 2) * -f).toFixed(1) + 'px,0)';
            });
        };
        const onScroll = () => {
            if (!ticking && !document.hidden) {
                ticking = true;
                requestAnimationFrame(update);
            }
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', onScroll, { passive: true });
        update();
    });
})();
