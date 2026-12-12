// Area script for "public": premium motion — 3D scroll reveal, pointer tilt, a draggable 3D hero
// coverflow, count-up numbers, timeline progress, spotlight, parallax and a scroll-progress bar.
// Everything is progressive enhancement and the motion parts are disabled under prefers-reduced-motion.
(function () {
    if (typeof window === 'undefined') return;
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const hasIO = 'IntersectionObserver' in window;
    const fine = window.matchMedia('(pointer: fine)').matches;

    document.addEventListener('DOMContentLoaded', () => {
        // The 3D ring must be laid out even when motion is reduced, so arrange it first.
        initCoverflow();
        initScrollProgress();

        if (reduce || !hasIO) return;

        initReveal();
        initCounters();
        initTilt();
        initSpotlight();
        initParallaxAndTimeline();
    });

    // ---- Scroll reveal (with optional per-group stagger via [data-stagger]) ----
    function initReveal() {
        const items = document.querySelectorAll('[data-reveal]');
        if (!items.length) return;
        document.documentElement.classList.add('reveal-ready');

        // Auto-stagger direct [data-reveal] children inside a [data-stagger] container.
        document.querySelectorAll('[data-stagger]').forEach((group) => {
            const base = parseInt(group.dataset.stagger, 10) || 90;
            let i = 0;
            group.querySelectorAll(':scope [data-reveal]').forEach((el) => {
                if (!el.style.getPropertyValue('--reveal-delay')) {
                    el.style.setProperty('--reveal-delay', i * base + 'ms');
                    i++;
                }
            });
        });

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

    // ---- Count-up: <span data-count="500" data-prefix="" data-suffix="+">500+</span> ----
    function initCounters() {
        const counters = document.querySelectorAll('[data-count]');
        if (!counters.length) return;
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

    // ---- Pointer tilt: cards lean toward the cursor; [data-depth] layers parallax in 3D ----
    function initTilt() {
        if (!fine) return; // touch devices skip tilt
        document.querySelectorAll('[data-tilt]').forEach((el) => {
            const max = parseFloat(el.dataset.tilt) || 9;
            const onMove = (ev) => {
                const r = el.getBoundingClientRect();
                const px = (ev.clientX - r.left) / r.width;
                const py = (ev.clientY - r.top) / r.height;
                el.style.setProperty('--ry', ((px - 0.5) * 2 * max).toFixed(2) + 'deg');
                el.style.setProperty('--rx', (-(py - 0.5) * 2 * max).toFixed(2) + 'deg');
                el.style.setProperty('--mx', (px * 100).toFixed(1) + '%');
                el.style.setProperty('--my', (py * 100).toFixed(1) + '%');
            };
            el.addEventListener('pointerenter', () => el.classList.add('is-tilting'));
            el.addEventListener('pointermove', onMove, { passive: true });
            el.addEventListener('pointerleave', () => {
                el.classList.remove('is-tilting');
                el.style.setProperty('--rx', '0deg');
                el.style.setProperty('--ry', '0deg');
            });
        });
    }

    // ---- Spotlight cards follow the pointer ----
    function initSpotlight() {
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
    }

    // ---- Hero 3D coverflow: a ring of glass cards; drag / flick / scroll to spin, auto-rotate idle ----
    function initCoverflow() {
        document.querySelectorAll('[data-carousel-3d]').forEach((scene) => {
            const flow = scene.querySelector('.coverflow');
            if (!flow) return;
            const items = flow.querySelectorAll('.coverflow-item');
            const count = items.length;
            if (!count) return;

            // Always arrange the ring (works even under reduced motion / no interaction).
            const step = 360 / count;
            flow.style.setProperty('--step', step + 'deg');
            items.forEach((it, i) => it.style.setProperty('--i', i));

            if (reduce) return; // static ring, no spin/drag

            let angle = 0;
            let velocity = 0;
            const auto = -0.16; // idle spin (deg/frame)
            let dragging = false;
            let paused = false;
            let lastX = 0;
            let tiltX = 0;
            let targetTiltX = 0;

            const apply = () => {
                flow.style.setProperty('--angle', angle.toFixed(2) + 'deg');
                flow.style.setProperty('--tiltX', tiltX.toFixed(2) + 'deg');
            };

            const loop = () => {
                if (!dragging) {
                    velocity += (auto - velocity) * 0.035;
                    if (!paused) angle += velocity;
                }
                tiltX += (targetTiltX - tiltX) * 0.08;
                apply();
                requestAnimationFrame(loop);
            };

            flow.addEventListener('pointerdown', (ev) => {
                dragging = true;
                flow.classList.add('is-dragging');
                lastX = ev.clientX;
                try { flow.setPointerCapture(ev.pointerId); } catch (_) {}
            });
            window.addEventListener(
                'pointermove',
                (ev) => {
                    if (dragging) {
                        const d = (ev.clientX - lastX) * 0.35;
                        lastX = ev.clientX;
                        angle += d;
                        velocity = d;
                    }
                    const r = scene.getBoundingClientRect();
                    if (ev.clientX >= r.left && ev.clientX <= r.right && ev.clientY >= r.top && ev.clientY <= r.bottom) {
                        targetTiltX = ((ev.clientY - r.top) / r.height - 0.5) * -14;
                    }
                },
                { passive: true },
            );
            window.addEventListener('pointerup', () => {
                if (dragging) {
                    dragging = false;
                    flow.classList.remove('is-dragging');
                }
            });

            scene.addEventListener('pointerenter', () => (paused = true));
            scene.addEventListener('pointerleave', () => {
                paused = false;
                targetTiltX = 0;
            });
            // A gentle nudge when the wheel scrolls over the hero (never traps the page).
            scene.addEventListener('wheel', (ev) => (velocity += ev.deltaY * 0.0035), { passive: true });

            requestAnimationFrame(loop);
        });
    }

    // ---- Scroll-progress bar + timeline fill + parallax-lite (one rAF-throttled handler) ----
    function initScrollProgress() {
        const bar = document.querySelector('.scroll-progress');
        const timelines = reduce ? [] : document.querySelectorAll('[data-timeline]');
        const para = reduce ? [] : document.querySelectorAll('[data-parallax]');
        if (!bar && !timelines.length && !para.length) return;

        let ticking = false;
        const update = () => {
            ticking = false;
            const vh = window.innerHeight;
            if (bar) {
                const max = document.documentElement.scrollHeight - vh;
                bar.style.setProperty('--sp', max > 0 ? (window.scrollY / max).toFixed(4) : '0');
            }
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
    }

    function initParallaxAndTimeline() {
        // Parallax + timeline are driven inside initScrollProgress; this keeps the public API tidy.
    }
})();
