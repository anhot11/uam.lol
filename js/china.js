/* ==========================================================================
   uam.lol — 中国 CHINA
   Interacciones: header al scroll, reveal con IntersectionObserver,
   contadores animados y faroles con parallax. Defensivo: no rompe si algo falta.
   ========================================================================== */

const $ = (sel, ctx = document) => ctx.querySelector(sel);
const $$ = (sel, ctx = document) => [...ctx.querySelectorAll(sel)];

/* --------------------------------------------------------------------------
   1. HEADER AL SCROLL
   -------------------------------------------------------------------------- */
function initHeader() {
    const header = $('#top');
    if (!header) return;
    const onScroll = () => header.classList.toggle('scrolled', window.scrollY > 30);
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
}

/* --------------------------------------------------------------------------
   2. REVEAL AL SCROLL
   -------------------------------------------------------------------------- */
function initReveal() {
    const elements = $$('.reveal');
    if (!elements.length) return;
    if (!('IntersectionObserver' in window)) {
        elements.forEach((el) => el.classList.add('active'));
        return;
    }
    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('active');
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.15, rootMargin: '0px 0px -60px 0px' }
    );
    elements.forEach((el) => observer.observe(el));
}

/* --------------------------------------------------------------------------
   3. CONTADORES ANIMADOS
   -------------------------------------------------------------------------- */
function initCounters() {
    const counters = $$('[data-count]');
    if (!counters.length) return;

    const animate = (el) => {
        const target = Number(el.dataset.count);
        const duration = 1800;
        const start = performance.now();

        const tick = (now) => {
            const progress = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = Math.floor(eased * target).toLocaleString('es-ES');
            if (progress < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    };

    if (!('IntersectionObserver' in window)) {
        counters.forEach(animate);
        return;
    }
    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    animate(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.5 }
    );
    counters.forEach((el) => observer.observe(el));
}

/* --------------------------------------------------------------------------
   ARRANQUE
   -------------------------------------------------------------------------- */
function init() {
    initHeader();
    initReveal();
    initCounters();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
