/**
 * UAM.lol — Home JavaScript (js/home.js)
 * Exclusivo para index.html (no compartido con otras páginas)
 */

(function () {
  'use strict';

  // 1. Header scroll effect
  var navPill = document.getElementById('navPill');
  function onScroll() {
    if (!navPill) return;
    if (window.scrollY > 20) {
      navPill.classList.add('scrolled');
    } else {
      navPill.classList.remove('scrolled');
    }
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  // 2. Mobile Menu Toggle
  var menuBtn = document.getElementById('menuBtn');
  var mobileMenu = document.getElementById('mobileMenu');

  if (menuBtn && mobileMenu) {
    menuBtn.addEventListener('click', function () {
      var isOpen = mobileMenu.classList.toggle('open');
      menuBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    mobileMenu.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', function () {
        mobileMenu.classList.remove('open');
        menuBtn.setAttribute('aria-expanded', 'false');
      });
    });

    document.addEventListener('click', function (e) {
      if (!navPill.contains(e.target)) {
        mobileMenu.classList.remove('open');
        menuBtn.setAttribute('aria-expanded', 'false');
      }
    });
  }

  // 3. Scroll Reveal Animations (Intersection Observer)
  var reveals = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && reveals.length > 0) {
    var observer = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add('visible');
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.1, rootMargin: '0px 0px -40px 0px' }
    );

    reveals.forEach(function (el) {
      observer.observe(el);
    });
  } else {
    reveals.forEach(function (el) {
      el.classList.add('visible');
    });
  }

  // 4. Copy Email to Clipboard
  var copyBtn = document.getElementById('copyEmailBtn');
  var copyText = document.getElementById('copyBtnText');

  if (copyBtn) {
    copyBtn.addEventListener('click', function () {
      var isEs = (document.documentElement.lang || 'en').indexOf('es') === 0;
      var copiedMsg = isEs ? '¡Copiado!' : 'Copied!';
      var normalMsg = isEs ? 'Copiar' : 'Copy';

      function showSuccess() {
        copyBtn.classList.add('copied');
        if (copyText) copyText.textContent = copiedMsg;
        setTimeout(function () {
          copyBtn.classList.remove('copied');
          if (copyText) copyText.textContent = normalMsg;
        }, 2200);
      }

      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(email).then(showSuccess).catch(function () {
          fallbackCopy(email);
        });
      } else {
        fallbackCopy(email);
      }

      function fallbackCopy(text) {
        var textArea = document.createElement('textarea');
        textArea.value = text;
        textArea.style.position = 'fixed';
        textArea.style.left = '-9999px';
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        try {
          document.execCommand('copy');
          showSuccess();
        } catch (err) {
          console.error('No se pudo copiar el texto', err);
        }
        document.body.removeChild(textArea);
      }
    });
  }
})();
