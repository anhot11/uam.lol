/**
 * UAM.lol — Internationalization Engine (js/i18n.js)
 * Zero external dependencies. Automatic country-based language detection.
 * Supports: English ('en') & Spanish ('es').
 */

(function (window, document) {
  'use strict';

  var SPANISH_COUNTRIES = [
    'ES', 'MX', 'AR', 'CO', 'CL', 'PE', 'VE', 'EC', 'GT',
    'CU', 'BO', 'DO', 'HN', 'PY', 'SV', 'NI', 'CR', 'PA',
    'UY', 'PR', 'GQ'
  ];

  var CACHE_KEY = 'uam_i18n_lang';
  var CACHE_TIME_KEY = 'uam_i18n_ts';
  var CACHE_MAX_AGE_MS = 7 * 24 * 60 * 60 * 1000; // 7 days

  var DICTIONARY = {
    en: {
      page_title: "uam.lol | Tools, Apps & Research",
      meta_description: "uam.lol — High-performance software, native Android apps, and real-time Unreal Engine memory tools with AI support: MCP Reader, yCode, yNotes, and lwBrowser.",
      og_title: "uam.lol | Tools, Apps & Research",
      og_description: "Open ecosystem of native apps, reverse engineering, and real-time AI memory tooling: MCP Reader for Unreal Engine, yCode, yNotes, and lwBrowser.",
      
      nav_brand_alt: "UAM.lol logo",
      nav_projects: "Projects",
      nav_research: "Research",
      nav_contact: "Contact",
      btn_chinese: "中文 · View in Chinese",
      btn_chinese_extra: " · View in Chinese",
      btn_menu_label: "Toggle navigation menu",
      
      hero_badge: "Tools · Applications · Research",
      hero_title_1: "Reverse engineering, apps &",
      hero_title_hl: "tools",
      hero_desc: "We build high-performance software: real-time memory readers for Unreal Engine with MCP support, touch-first mobile workspaces for AI coding agents, and ultra-light Android utilities.",
      hero_cta_projects: "Explore projects",
      hero_cta_research: "Read research",
      hero_stat_open_source: "100% Open source",
      hero_stat_direct: "Direct access, no middleman",
      hero_stat_perf: "High performance",
      hero_badge_live: "Live memory",

      sec_projects_kicker: "Project Catalog",
      sec_projects_title: "Featured tools & applications",
      sec_projects_sub: "Each project solves a specific challenge in system architecture, real-time memory analysis, or mobile experience.",

      mcp_badge: "Featured Project",
      mcp_title: "MCP Memory Reader",
      mcp_tagline: "MCP server that reads Unreal Engine game memory in real time for AI analysis.",
      mcp_feat_1: "30+ MCP tools ready for deep inspection of actors, components, and hierarchies.",
      mcp_feat_2: "Interactive web dashboard to monitor live streams and memory events.",
      mcp_feat_3: "Compatible with Antigravity, Claude Code, and Gemini via standard MCP.",
      mcp_feat_4: "Stealth architecture: external reader without destructive injection or intrusive ptrace.",
      mcp_btn_web: "View docs",
      mcp_btn_github: "GitHub",
      mcp_latency: "11ms latency",

      ycode_title: "yCode",
      ycode_tagline: "Native Android workspace for AI coding agents: Antigravity, Claude Code & OpenCode.",
      ycode_feat_1: "Run agents locally on-device via PRoot or connect to remote OpenCode servers on PC/VPS.",
      ycode_feat_2: "Repository workspace with full file tree navigator and project viewer.",
      ycode_feat_3: "Git review & diff, interactive tool approval, and voice input.",
      ycode_disclaimer: "Independent project, not affiliated with Anthropic, Google, or OpenCode.",
      ycode_btn_web: "View web",
      ycode_btn_github: "GitHub",
      ycode_btn_apk: "APK (20 MB)",

      ynotes_title: "yNotes",
      ynotes_tagline: "Beautiful, clean note-taking app for Android built with Jetpack Compose.",
      ynotes_feat_1: "Secure vault to protect your confidential notes and sensitive documents.",
      ynotes_feat_2: "Intuitive notebook system to organize thoughts, tasks, and code snippets.",
      ynotes_feat_3: "Live Markdown rendering and direct app launching from the secure vault.",
      ynotes_btn_web: "View web",
      ynotes_btn_github: "GitHub",
      ynotes_btn_apk: "APK (3.4 MB)",

      lwbrowser_title: "lwBrowser",
      lwbrowser_tagline: "Ultra-lightweight ~4.5 MB Android browser: blazing-fast with ergonomic one-handed UI.",
      lwbrowser_feat_1: "Integrated in-memory uBlock ad & tracking script filter with zero latency.",
      lwbrowser_feat_2: "Intelligent dark mode automatically matched to system OS preferences.",
      lwbrowser_feat_3: "Ergonomic bottom navigation designed for comfortable one-handed use, reader & incognito mode.",
      lwbrowser_btn_web: "View web",
      lwbrowser_btn_github: "GitHub",
      lwbrowser_btn_apk: "APK (4.5 MB)",

      research_badge: "Technical Analysis & Reversing",
      research_title: "Code and Unreal Engine Research",
      research_desc: "In-depth technical write-ups on memory dumps, shared library (.so) internal structures, transform decryption, and binary analysis on Android ARM64.",
      research_cta: "Explore Research",

      contact_kicker: "Direct Communication",
      contact_title: "Let's talk code & projects",
      contact_sub: "Have questions about our tools, technical inquiries, or bug reports? Reach out directly or check the GitHub repositories.",
      contact_copy_btn: "Copy",
      contact_copied_btn: "Copied!",
      contact_send_email: "Send email",
      contact_github_profile: "GitHub Profile",

      footer_desc: "Compact tools, native mobile development, and applied reverse engineering for game engines and modern platforms.",
      footer_chinese_trans: "Welcome to UAM.lol, let's be friends!",
      footer_col_projects: "Projects",
      footer_col_resources: "Resources",
      footer_col_contact: "Contact & Social",
      footer_rights: "© 2026 uam.lol · All rights reserved."
    },
    es: {
      page_title: "uam.lol | Herramientas, Apps e Investigación",
      meta_description: "uam.lol — Software de alto rendimiento, aplicaciones Android nativas y herramientas de memoria para Unreal Engine con soporte de IA: MCP Lector, yCode, yNotes y lwBrowser.",
      og_title: "uam.lol | Herramientas, Apps e Investigación",
      og_description: "Ecosistema de proyectos abiertos, ingeniería inversa y herramientas nativas: MCP Lector para Unreal Engine, yCode, yNotes y lwBrowser.",
      
      nav_brand_alt: "Logo de UAM.lol",
      nav_projects: "Proyectos",
      nav_research: "Investigaciones",
      nav_contact: "Contacto",
      btn_chinese: "中文 · Ver en chino",
      btn_chinese_extra: " · Ver en chino",
      btn_menu_label: "Abrir menú de navegación",
      
      hero_badge: "Herramientas · Aplicaciones · Investigación",
      hero_title_1: "Ingeniería inversa, apps y",
      hero_title_hl: "herramientas",
      hero_desc: "Desarrollamos software de alto rendimiento: lectores de memoria en tiempo real para Unreal Engine con soporte MCP, interfaces móviles para agentes de IA y utilidades Android ultraligeras.",
      hero_cta_projects: "Explorar proyectos",
      hero_cta_research: "Leer investigaciones",
      hero_stat_open_source: "100% Código abierto",
      hero_stat_direct: "Sin intermediarios",
      hero_stat_perf: "Alto rendimiento",
      hero_badge_live: "Memoria viva",

      sec_projects_kicker: "Catálogo de Proyectos",
      sec_projects_title: "Herramientas y aplicaciones desarrolladas",
      sec_projects_sub: "Cada proyecto resuelve un reto específico de arquitectura, análisis en tiempo real o experiencia móvil.",

      mcp_badge: "Proyecto Destacado",
      mcp_title: "MCP Lector de Memoria",
      mcp_tagline: "MCP que lee la memoria de juegos de Unreal Engine en tiempo real para que una IA la analice.",
      mcp_feat_1: "30+ herramientas MCP listas para inspección de actores, componentes y jerarquías.",
      mcp_feat_2: "Dashboard web interactivo para monitorizar streams y eventos en tiempo real.",
      mcp_feat_3: "Compatible con Antigravity, Claude Code y Gemini mediante el protocolo MCP estándar.",
      mcp_feat_4: "Arquitectura sigilosa: lector externo sin inyección destructiva ni ptrace invasivo.",
      mcp_btn_web: "Ver documentación",
      mcp_btn_github: "GitHub",
      mcp_latency: "11ms latencia",

      ycode_title: "yCode",
      ycode_tagline: "Workspace nativo Android para agentes de IA: Antigravity, Claude Code y OpenCode.",
      ycode_feat_1: "Agentes en el móvil vía PRoot o conectados a OpenCode remoto en PC/VPS.",
      ycode_feat_2: "Workspace de repositorios con navegador de archivos y visor de proyectos.",
      ycode_feat_3: "Revisión de Git, aprobación interactiva de herramientas y dictado por voz.",
      ycode_disclaimer: "Proyecto independiente, sin afiliación con Anthropic, Google ni OpenCode.",
      ycode_btn_web: "Ver web",
      ycode_btn_github: "GitHub",
      ycode_btn_apk: "APK (20 MB)",

      ynotes_title: "yNotes",
      ynotes_tagline: "App de notas moderna y bonita para Android desarrollada con Jetpack Compose.",
      ynotes_feat_1: "Zona segura protegida para resguardar tus notas confidenciales.",
      ynotes_feat_2: "Sistema ágil de cuadernos para estructurar ideas, tareas y proyectos.",
      ynotes_feat_3: "Soporte fluido para Markdown y apertura de apps desde la zona segura.",
      ynotes_btn_web: "Ver web",
      ynotes_btn_github: "GitHub",
      ynotes_btn_apk: "APK (3.4 MB)",

      lwbrowser_title: "lwBrowser",
      lwbrowser_tagline: "Navegador Android ultraligero de ~4.5 MB, veloz y con interfaz ergonómica.",
      lwbrowser_feat_1: "Bloqueador de anuncios uBlock y scripts de rastreo integrado en memoria.",
      lwbrowser_feat_2: "Modo oscuro inteligente adaptado automáticamente al sistema operativo.",
      lwbrowser_feat_3: "Menú inferior diseñado para uso cómodo a una sola mano, modo lectura e incógnito.",
      lwbrowser_btn_web: "Ver web",
      lwbrowser_btn_github: "GitHub",
      lwbrowser_btn_apk: "APK (4.5 MB)",

      research_badge: "Análisis Técnico & Reversing",
      research_title: "Investigaciones de código y Unreal Engine",
      research_desc: "Documentación técnica sobre volcados de memoria, estructuras internas de librerías (.so), descifrado de transforms y análisis profundo de ejecutables en Android ARM64.",
      research_cta: "Explorar Investigaciones",

      contact_kicker: "Comunicación Directa",
      contact_title: "Hablemos de código y proyectos",
      contact_sub: "¿Preguntas sobre las herramientas, colaboraciones técnicas o reportes de bugs? Escríbenos directamente o revisa los repositorios en GitHub.",
      contact_copy_btn: "Copiar",
      contact_copied_btn: "¡Copiado!",
      contact_send_email: "Enviar email",
      contact_github_profile: "Perfil en GitHub",

      footer_desc: "Herramientas compactas, desarrollo nativo e ingeniería inversa aplicada para motores y entornos móviles.",
      footer_chinese_trans: "¡Bienvenido a UAM.lol, seamos amigos!",
      footer_col_projects: "Proyectos",
      footer_col_resources: "Recursos",
      footer_col_contact: "Contacto & Redes",
      footer_rights: "© 2026 uam.lol · Todos los derechos reservados."
    }
  };

  function getQueryLang() {
    try {
      var params = new URLSearchParams(window.location.search);
      var lang = params.get('lang');
      if (lang) {
        lang = lang.toLowerCase();
        if (lang === 'es' || lang === 'en') return lang;
      }
    } catch (e) {}
    return null;
  }

  function getCachedLang() {
    try {
      var saved = localStorage.getItem(CACHE_KEY);
      var savedTs = parseInt(localStorage.getItem(CACHE_TIME_KEY), 10);
      if (saved && savedTs && Date.now() - savedTs < CACHE_MAX_AGE_MS) {
        if (saved === 'es' || saved === 'en') return saved;
      }
    } catch (e) {}
    return null;
  }

  function setCachedLang(lang) {
    try {
      localStorage.setItem(CACHE_KEY, lang);
      localStorage.setItem(CACHE_TIME_KEY, String(Date.now()));
    } catch (e) {}
  }

  function getBrowserLang() {
    try {
      var langs = navigator.languages || [navigator.language || ''];
      for (var i = 0; i < langs.length; i++) {
        var l = (langs[i] || '').toLowerCase();
        if (l === 'es' || l.indexOf('es-') === 0 || l.indexOf('es_') === 0) {
          return 'es';
        }
      }
    } catch (e) {}
    return 'en';
  }

  function fetchWithTimeout(url, options, timeoutMs) {
    return new Promise(function (resolve, reject) {
      var timer = setTimeout(function () {
        reject(new Error('Request timed out'));
      }, timeoutMs);

      fetch(url, options)
        .then(function (res) {
          clearTimeout(timer);
          resolve(res);
        })
        .catch(function (err) {
          clearTimeout(timer);
          reject(err);
        });
    });
  }

  function detectCountryByIP() {
    return new Promise(function (resolve) {
      // 1. Try /cdn-cgi/trace (same-origin, Cloudflare)
      fetchWithTimeout('/cdn-cgi/trace', { method: 'GET' }, 800)
        .then(function (res) {
          if (!res.ok) throw new Error('Not found');
          return res.text();
        })
        .then(function (text) {
          var lines = text.split('\n');
          for (var i = 0; i < lines.length; i++) {
            if (lines[i].indexOf('loc=') === 0) {
              var loc = lines[i].substring(4).trim().toUpperCase();
              if (loc) return resolve(loc);
            }
          }
          throw new Error('No loc in trace');
        })
        .catch(function () {
          // 2. Try api.country.is
          return fetchWithTimeout('https://api.country.is/', { method: 'GET' }, 900)
            .then(function (res) {
              if (!res.ok) throw new Error('API error');
              return res.json();
            })
            .then(function (data) {
              if (data && data.country) return resolve(data.country.toUpperCase());
              throw new Error('No country code');
            });
        })
        .catch(function () {
          // 3. Try get.geojs.io fallback
          return fetchWithTimeout('https://get.geojs.io/v1/ip/country.json', { method: 'GET' }, 900)
            .then(function (res) {
              if (!res.ok) throw new Error('API error');
              return res.json();
            })
            .then(function (data) {
              if (data && data.country) return resolve(data.country.toUpperCase());
              throw new Error('No country code');
            });
        })
        .catch(function () {
          resolve(null);
        });
    });
  }

  function applyLanguage(lang) {
    var dict = DICTIONARY[lang] || DICTIONARY.en;
    document.documentElement.lang = lang;
    document.documentElement.setAttribute('data-current-lang', lang);

    // Update <title>
    if (dict.page_title) {
      document.title = dict.page_title;
    }

    // Update Meta description & OpenGraph
    var metaDesc = document.querySelector('meta[name="description"]');
    if (metaDesc && dict.meta_description) metaDesc.setAttribute('content', dict.meta_description);

    var ogTitle = document.querySelector('meta[property="og:title"]');
    if (ogTitle && dict.og_title) ogTitle.setAttribute('content', dict.og_title);

    var ogDesc = document.querySelector('meta[property="og:description"]');
    if (ogDesc && dict.og_description) ogDesc.setAttribute('content', dict.og_description);

    // Update text elements with data-i18n
    var elements = document.querySelectorAll('[data-i18n]');
    elements.forEach(function (el) {
      var key = el.getAttribute('data-i18n');
      if (dict[key] !== undefined) {
        el.textContent = dict[key];
      }
    });

    // Update attribute elements with data-i18n-attr (e.g. "aria-label:key,alt:key2")
    var attrElements = document.querySelectorAll('[data-i18n-attr]');
    attrElements.forEach(function (el) {
      var mappings = el.getAttribute('data-i18n-attr').split(',');
      mappings.forEach(function (m) {
        var pair = m.split(':');
        if (pair.length === 2) {
          var attrName = pair[0].trim();
          var key = pair[1].trim();
          if (dict[key] !== undefined) {
            el.setAttribute(attrName, dict[key]);
          }
        }
      });
    });

    // Dispatch event for other scripts if needed
    window.dispatchEvent(new CustomEvent('uam:langchange', { detail: { lang: lang } }));
  }

  function resolveLanguage() {
    // Step 1: URL parameter (?lang=es or ?lang=en)
    var urlLang = getQueryLang();
    if (urlLang) {
      setCachedLang(urlLang);
      applyLanguage(urlLang);
      return;
    }

    // Step 2: LocalStorage Cache
    var cached = getCachedLang();
    if (cached) {
      applyLanguage(cached);
      return;
    }

    // Step 3: Country by IP
    detectCountryByIP().then(function (countryCode) {
      var resolvedLang = 'en';
      if (countryCode && SPANISH_COUNTRIES.indexOf(countryCode) !== -1) {
        resolvedLang = 'es';
      } else if (!countryCode) {
        // Step 4: Browser language fallback if IP failed
        resolvedLang = getBrowserLang();
      }
      setCachedLang(resolvedLang);
      applyLanguage(resolvedLang);
    });
  }

  // Expose API
  window.UAM_I18N = {
    dictionary: DICTIONARY,
    applyLanguage: applyLanguage,
    resolveLanguage: resolveLanguage,
    getLanguage: function () {
      return document.documentElement.lang || 'en';
    }
  };

  // Run as early as possible or on DOMContentLoaded
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', resolveLanguage);
  } else {
    resolveLanguage();
  }
})(window, document);
