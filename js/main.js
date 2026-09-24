/* ==========================================================================
   VES.QZZ.IO — LÓGICA PRINCIPAL
   Módulo ES6: menú móvil, header glass, reveal al scroll y luz de tarjetas.
   Optimizado y defensivo: nada rompe si un nodo falta.
   ========================================================================== */

const $ = (sel, ctx = document) => ctx.querySelector(sel);
const $$ = (sel, ctx = document) => [...ctx.querySelectorAll(sel)];

/* --------------------------------------------------------------------------
   1. MENÚ MÓVIL
   -------------------------------------------------------------------------- */
function initMobileMenu() {
    const menuBtn = $('#mobile-menu-btn');
    const navList = $('#nav-list');
    if (!menuBtn || !navList) return;

    const icon = menuBtn.querySelector('i');

    const setExpanded = (expanded) => {
        menuBtn.setAttribute('aria-expanded', String(expanded));
        navList.classList.toggle('nav-active', expanded);
        if (icon) {
            icon.classList.toggle('fa-xmark', expanded);
            icon.classList.toggle('fa-bars-staggered', !expanded);
        }
    };

    menuBtn.addEventListener('click', () => {
        setExpanded(menuBtn.getAttribute('aria-expanded') !== 'true');
    });

    // Cierra el menú al pulsar un enlace o al hacer clic fuera
    $$('.nav-link', navList).forEach((link) => {
        link.addEventListener('click', () => setExpanded(false));
    });

    document.addEventListener('click', (e) => {
        if (!navList.contains(e.target) && !menuBtn.contains(e.target)) {
            setExpanded(false);
        }
    });

    // Tecla Escape para accesibilidad
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && navList.classList.contains('nav-active')) {
            setExpanded(false);
            menuBtn.focus();
        }
    });

    // Restablece estado al salir del breakpoint móvil
    window.addEventListener('resize', () => {
        if (window.innerWidth > 820) setExpanded(false);
    });
}

/* --------------------------------------------------------------------------
   2. HEADER "GLASS" AL HACER SCROLL
   Detecta soporte de backdrop-filter para degradar con elegancia.
   -------------------------------------------------------------------------- */
function initHeader() {
    const header = $('#main-header');
    if (!header) return;

    const supportsBlur =
        CSS.supports('backdrop-filter', 'blur(1px)') ||
        CSS.supports('-webkit-backdrop-filter', 'blur(1px)');

    const onScroll = () => {
        const scrolled = window.scrollY > 20;
        header.classList.toggle('scrolled', scrolled);
        if (!supportsBlur) header.classList.toggle('no-blur', scrolled);
    };

    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
}

/* --------------------------------------------------------------------------
   3. REVEAL AL SCROLL (IntersectionObserver)
   -------------------------------------------------------------------------- */
function initReveal() {
    const revealElements = $$('.reveal');
    if (!revealElements.length) return;

    // Fallback: si no hay IntersectionObserver, muestra todo
    if (!('IntersectionObserver' in window)) {
        revealElements.forEach((el) => el.classList.add('active'));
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
        { root: null, threshold: 0.1, rootMargin: '0px 0px -50px 0px' }
    );

    revealElements.forEach((el) => observer.observe(el));
}

/* --------------------------------------------------------------------------
   4. LUZ DINÁMICA EN TARJETAS (Mouse Tracking)
   Usa rAF para evitar flood de reflow y solo en dispositivos con puntero.
   -------------------------------------------------------------------------- */
function initCardLight() {
    const cards = $$('.bento-card');
    if (!cards.length || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;

    cards.forEach((card) => {
        let ticking = false;

        card.addEventListener('mousemove', (e) => {
            if (ticking) return;
            ticking = true;

            requestAnimationFrame(() => {
                const rect = card.getBoundingClientRect();
                card.style.setProperty('--mouse-x', `${e.clientX - rect.left}px`);
                card.style.setProperty('--mouse-y', `${e.clientY - rect.top}px`);
                ticking = false;
            });
        });
    });
}

/* --------------------------------------------------------------------------
   ARRANQUE
   -------------------------------------------------------------------------- */
function init() {
    initMobileMenu();
    initHeader();
    initReveal();
    initCardLight();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
