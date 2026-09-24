<?php
require_once __DIR__ . '/lib/md_common.php';

$posts = md_all_posts();
$total = count($posts);
$brand = defined('MD_BRAND_NAME') ? MD_BRAND_NAME : 'linx posts';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
?>
<!DOCTYPE html>
<html lang="es" class="dark">
<head>
    <script>(function(){try{if(localStorage.getItem('lp-theme')==='light'){document.documentElement.classList.remove('dark');document.documentElement.classList.add('light');}}catch(e){}})();</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog — <?= e(ucfirst($brand)) ?> | uam.lol</title>
    <meta name="description" content="Guías, apuntes y publicaciones técnicas en Markdown: ingeniería inversa, Unreal Engine 4, MCP para IA y más.">
    <meta name="theme-color" content="#0a0a0a">
    <meta name="color-scheme" content="dark light">
    <link rel="canonical" href="https://uam.lol/blog">
    <link rel="icon" type="image/x-icon" href="/favicon.ico?v=3">
    <link rel="apple-touch-icon" href="/sinfondo-512.png?v=3">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= e(ucfirst($brand)) ?>">
    <meta property="og:title" content="Blog — <?= e(ucfirst($brand)) ?>">
    <meta property="og:description" content="Publicaciones técnicas en Markdown sobre UE4, MCP e ingeniería inversa.">
    <meta property="og:url" content="https://uam.lol/blog">
    <meta property="og:image" content="https://uam.lol/icono-512.jpg?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;450;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <style>
        :root, html.dark {
            --background:#0a0a0a;
            --foreground:#fafafa;
            --card:#121212;
            --popover:#000;
            --primary:#fafafa;
            --primary-foreground:#191919;
            --secondary:#202020;
            --secondary-foreground:#fafafa;
            --muted:#1d1c1c;
            --muted-foreground:#a6a6a6;
            --accent:#333;
            --accent-foreground:#fafafa;
            --destructive:#e61a1a;
            --border:#101010;
            --input:#333;
            --ring:#fafafa;
            --radius:.7rem;
            --hover-card:rgba(255,255,255,.03);
            --selection:rgba(250,250,250,.18);
        }
        html.light {
            --background:#f8f9fa;
            --foreground:#09090b;
            --card:#ffffff;
            --popover:#ffffff;
            --primary:#09090b;
            --primary-foreground:#ffffff;
            --secondary:#f4f4f5;
            --secondary-foreground:#09090b;
            --muted:#f4f4f5;
            --muted-foreground:#71717a;
            --accent:#f4f4f5;
            --accent-foreground:#09090b;
            --destructive:#ef4444;
            --border:#e4e4e7;
            --input:#d4d4d8;
            --ring:#09090b;
            --hover-card:#ffffff;
            --selection:rgba(0,0,0,.08);
        }

        * { margin:0; padding:0; box-sizing:border-box; }
        html { scroll-behavior:smooth; -webkit-text-size-adjust:100%; }
        body {
            background:var(--background);
            color:var(--foreground);
            font-family:'Inter',ui-sans-serif,system-ui,-apple-system,'Segoe UI',sans-serif;
            font-size:16px;
            line-height:1.6;
            min-height:100vh;
            display:flex;
            flex-direction:column;
        }
        ::selection { background:var(--selection); }
        ::-webkit-scrollbar { width:10px; height:10px; }
        ::-webkit-scrollbar-track { background:transparent; }
        ::-webkit-scrollbar-thumb { background:var(--accent); border-radius:9999px; border:2px solid var(--background); }
        :focus-visible { outline:2px solid var(--ring); outline-offset:2px; }
        svg { display:block; }

        .wrap { width:100%; max-width:48rem; margin:0 auto; padding:0 1.25rem; }
        main.wrap { flex:1; width:100%; }

        /* Barra flotante superior derecha */
        .toolbar {
            position:fixed; top:16px; right:16px; z-index:50;
            display:flex; align-items:center; gap:4px;
            padding:4px; border-radius:9999px;
            border:1px solid var(--border);
            background:color-mix(in srgb, var(--background) 80%, transparent);
            -webkit-backdrop-filter:blur(12px); backdrop-filter:blur(12px);
            box-shadow:0 1px 2px rgba(0,0,0,.10), 0 8px 24px -8px rgba(0,0,0,.28);
        }
        @supports not (background:color-mix(in srgb, red 50%, blue)) {
            .toolbar { background:var(--background); }
        }
        .tool-btn {
            display:inline-flex; align-items:center; justify-content:center;
            width:32px; height:32px; border-radius:9999px;
            border:none; background:transparent; color:var(--foreground);
            cursor:pointer; text-decoration:none;
            transition:background .15s ease, transform .15s ease;
        }
        .tool-btn:hover { background:var(--accent); color:var(--accent-foreground); }
        .tool-btn:active { transform:scale(.94); }
        .tool-btn svg { width:16px; height:16px; stroke:currentColor; fill:none; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; }
        html:not(.light) #iconSun { display:none; }
        html.light #iconMoon { display:none; }

        /* Selector de idioma */
        .lang-dd { position:relative; }
        .lang-btn {
            display:inline-flex; align-items:center; justify-content:center;
            width:32px; height:32px; border-radius:9999px;
            border:none; background:transparent; color:var(--foreground); cursor:pointer;
            transition:background .15s ease, transform .15s ease;
        }
        .lang-btn:hover, .lang-dd.open .lang-btn { background:var(--accent); }
        .lang-btn:active { transform:scale(.94); }
        .flg {
            width:19px; height:13px; border-radius:2px; flex-shrink:0; display:block;
            box-shadow:0 0 0 1px rgba(128,128,128,.4);
        }
        .lang-menu {
            position:absolute; top:calc(100% + 8px); right:0; z-index:80;
            min-width:172px; padding:6px;
            background:var(--popover); border:1px solid var(--border);
            border-radius:.9rem;
            box-shadow:0 16px 40px rgba(0,0,0,.35);
            opacity:0; visibility:hidden; transform:translateY(-6px);
            transition:opacity .2s ease, transform .2s ease, visibility .2s;
        }
        .lang-dd.open .lang-menu { opacity:1; visibility:visible; transform:translateY(0); }
        .lang-opt {
            display:flex; align-items:center; gap:10px; width:100%;
            background:transparent; border:0; border-radius:.55rem;
            color:var(--muted-foreground);
            font-family:'Inter',sans-serif; font-size:.85rem; font-weight:500;
            padding:8px 10px; cursor:pointer; text-align:left;
            transition:background .15s ease, color .15s ease;
        }
        .lang-opt:hover { background:var(--muted); color:var(--foreground); }
        .lang-opt.selected { color:var(--foreground); font-weight:600; background:var(--muted); }

        /* Traduccion: ocultar interfaz de Google Translate */
        iframe.goog-te-banner-frame, .goog-te-banner-frame, .skiptranslate,
        #goog-gt-tt, .goog-te-balloon-frame, .goog-te-ftab {
            display:none !important;
            visibility:hidden !important;
            height:0 !important;
            overflow:hidden !important;
            border:none !important;
        }
        body { top:0 !important; margin-top:0 !important; }
        .goog-text-highlight { background-color:transparent !important; box-shadow:none !important; }

        /* Marca */
        .site-head { display:flex; align-items:center; justify-content:space-between; padding-top:28px; }
        .brand { display:inline-flex; align-items:center; gap:10px; text-decoration:none; color:var(--foreground); }
        .brand-badge {
            width:32px; height:32px; border-radius:.55rem;
            background:var(--primary); color:var(--primary-foreground);
            display:inline-flex; align-items:center; justify-content:center;
            font-family:'Poppins',sans-serif; font-weight:700; font-size:.95rem; line-height:1;
            user-select:none;
        }
        .brand-name { font-family:'Poppins',sans-serif; font-weight:600; font-size:1rem; letter-spacing:-.01em; }
        .head-actions { display:flex; align-items:center; gap:10px; }
        .icon-link {
            display:inline-flex; align-items:center; justify-content:center;
            width:34px; height:34px; border-radius:9999px;
            color:var(--muted-foreground);
            transition:background .15s ease, color .15s ease;
        }
        .icon-link:hover { background:var(--accent); color:var(--accent-foreground); }
        .icon-link svg { width:16px; height:16px; stroke:currentColor; fill:none; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; }

        /* Hero */
        .hero { padding:72px 0 34px; }
        .hero h1 {
            font-family:'Poppins',sans-serif;
            font-size:clamp(1.9rem, 4.5vw, 2.6rem);
            font-weight:700; letter-spacing:-.03em; line-height:1.15;
            margin-bottom:12px;
        }
        .hero p { color:var(--muted-foreground); font-size:1rem; max-width:38rem; }

        /* Buscador */
        .search-wrap { position:relative; margin-top:26px; }
        .search-wrap svg {
            position:absolute; left:15px; top:50%; transform:translateY(-50%);
            width:16px; height:16px; stroke:var(--muted-foreground); fill:none;
            stroke-width:2; stroke-linecap:round; stroke-linejoin:round; pointer-events:none;
        }
        #searchInput {
            width:100%;
            padding:11px 16px 11px 42px;
            font-family:inherit; font-size:.925rem;
            background:var(--card); color:var(--foreground);
            border:1px solid var(--border); border-radius:9999px;
            outline:none;
            transition:border-color .15s ease, box-shadow .15s ease;
        }
        #searchInput:focus { border-color:var(--input); box-shadow:0 0 0 3px color-mix(in srgb, var(--ring) 12%, transparent); }
        #searchInput::placeholder { color:var(--muted-foreground); }

        /* Listado */
        .list-info { margin-top:34px; margin-bottom:12px; font-size:.78rem; color:var(--muted-foreground); }
        .post-list { display:flex; flex-direction:column; gap:12px; padding-bottom:64px; }
        .post-card {
            display:block; position:relative;
            background:var(--card); border:1px solid var(--border);
            border-radius:calc(var(--radius) * 1.55);
            padding:22px 24px;
            text-decoration:none; color:inherit;
            transition:background .15s ease, border-color .15s ease, transform .2s cubic-bezier(.16,1,.3,1), box-shadow .2s ease;
        }
        .post-card:hover { background:var(--hover-card); border-color:var(--input); transform:translateY(-1px); }
        html.light .post-card { box-shadow: 0 1px 3px rgba(0,0,0,.04), 0 4px 12px -4px rgba(0,0,0,.03); }
        html.light .post-card:hover { border-color: #d4d4d8; box-shadow: 0 4px 20px -2px rgba(0,0,0,.07); }
        .card-top { display:flex; align-items:center; justify-content:space-between; gap:14px; }
        .card-title-wrap { display:flex; align-items:center; gap:12px; min-width:0; }
        .card-icon {
            width:38px; height:38px; min-width:38px; border-radius:.65rem;
            background:var(--secondary); color:var(--foreground);
            border:1px solid var(--border);
            display:flex; align-items:center; justify-content:center;
            font-size:1.15rem; flex-shrink:0;
            overflow:hidden;
            transition:border-color .15s ease, background-color .15s ease;
        }
        .post-card:hover .card-icon {
            border-color:var(--input);
            background:var(--card);
        }
        .card-icon-img {
            width:100%; height:100%; object-fit:cover;
            border-radius:inherit; display:block;
        }
        .card-icon svg {
            width:18px; height:18px; stroke:currentColor; fill:none;
            stroke-width:2; stroke-linecap:round; stroke-linejoin:round;
        }
        .post-card h2 {
            font-family:'Poppins',sans-serif;
            font-size:1.13rem; font-weight:600; letter-spacing:-.02em; line-height:1.35;
            color:var(--foreground);
        }
        .card-arrow {
            flex-shrink:0; width:16px; height:16px; margin-top:0;
            stroke:var(--muted-foreground); fill:none; stroke-width:2;
            stroke-linecap:round; stroke-linejoin:round;
            opacity:0; transform:translate(-3px,3px);
            transition:opacity .15s ease, transform .15s ease;
        }
        .post-card:hover .card-arrow { opacity:1; transform:none; stroke:var(--foreground); }
        .card-desc {
            margin-top:7px; color:var(--muted-foreground); font-size:.88rem; line-height:1.65;
            display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;
        }
        .card-foot { display:flex; align-items:center; flex-wrap:wrap; gap:8px; margin-top:15px; }
        .card-date { font-size:.78rem; color:var(--muted-foreground); }
        .card-dot { color:var(--muted-foreground); opacity:.5; font-size:.78rem; }
        .card-upd {
            font-size:.64rem; font-weight:700; letter-spacing:.5px; text-transform:uppercase;
            padding:2px 9px; border-radius:999px;
            color:#a78bfa; background:rgba(167,139,250,.12); border:1px solid rgba(167,139,250,.35);
            transition:opacity .25s ease;
        }
        .card-upd.seen-hidden { display:none !important; }
        html.light .card-upd { color:#7c3aed; background:rgba(124,58,237,.08); border-color:rgba(124,58,237,.3); }
        body { overflow-x:hidden; }
        .post-card h2, .card-desc, .chip { overflow-wrap:anywhere; }
        .chip {
            font-size:.68rem; font-weight:500; line-height:1;
            padding:5px 9px; border-radius:9999px;
            background:var(--muted); color:var(--muted-foreground);
            white-space:nowrap;
        }

        /* Estados vacíos */
        .empty { text-align:center; padding:64px 20px; color:var(--muted-foreground); }
        .empty .glyph { font-size:2.2rem; margin-bottom:10px; opacity:.85; }
        .empty h3 { font-family:'Poppins',sans-serif; font-weight:600; color:var(--foreground); font-size:1.05rem; margin-bottom:6px; }
        .empty p { font-size:.88rem; }
        #noResults { display:none; }
        #noResults.visible { display:block; }

        /* Footer */
        footer { border-top:1px solid var(--border); padding:26px 0 30px; }
        .foot-inner { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; }
        .foot-home {
            display:inline-flex; align-items:center; gap:8px;
            color:var(--muted-foreground); font-size:.8rem; font-weight:500;
            text-decoration:none; transition:color .15s ease;
        }
        .foot-home:hover { color:var(--foreground); }
        .foot-home svg { width:15px; height:15px; stroke:currentColor; fill:none; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; }

        /* Insiginia flotante inferior derecha */
        .float-badge {
            position:fixed; bottom:18px; right:18px; z-index:40;
            display:inline-flex; align-items:center; gap:8px;
            padding:7px 14px 7px 8px; border-radius:9999px;
            border:1px solid var(--border);
            background:color-mix(in srgb, var(--background) 70%, transparent);
            -webkit-backdrop-filter:blur(10px); backdrop-filter:blur(10px);
            box-shadow:0 1px 3px rgba(0,0,0,.12);
            text-decoration:none; color:var(--muted-foreground);
            font-size:.8rem; font-weight:500;
            transition:color .15s ease, border-color .15s ease;
        }
        .float-badge:hover { color:var(--foreground); border-color:var(--input); }
        .float-badge .brand-badge { width:22px; height:22px; border-radius:.4rem; font-size:.68rem; }

        /* Aparición suave */
        .reveal { opacity:0; transform:translateY(10px); transition:opacity .45s ease, transform .45s cubic-bezier(.16,1,.3,1); }
        .reveal.visible { opacity:1; transform:none; }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior:auto; }
            .reveal { opacity:1; transform:none; transition:none; }
        }

        @media (max-width: 640px) {
            .toolbar { top:12px; right:12px; }
            .hero { padding:52px 0 26px; }
            .site-head { padding-top:20px; }
            .post-card { padding:18px 18px; }
            .float-badge { bottom:12px; right:12px; }
        }
    </style>
</head>
<body>

    <svg xmlns="http://www.w3.org/2000/svg" style="display:none" aria-hidden="true">
        <defs>
            <path id="uastar" d="M0,-1 L0.2245,-0.309 L0.951,-0.309 L0.3633,0.118 L0.588,0.809 L0,0.382 L-0.588,0.809 L-0.3633,0.118 L-0.951,-0.309 L-0.2245,-0.309 Z"/>
            <symbol id="flag-es" viewBox="0 0 30 20">
                <rect width="30" height="20" fill="#AA151B"/>
                <rect y="5" width="30" height="10" fill="#F1BF00"/>
            </symbol>
            <symbol id="flag-us" viewBox="0 0 30 20">
                <rect width="30" height="20" fill="#FFFFFF"/>
                <rect y="0" width="30" height="2.86" fill="#B22234"/>
                <rect y="5.71" width="30" height="2.86" fill="#B22234"/>
                <rect y="11.43" width="30" height="2.86" fill="#B22234"/>
                <rect y="17.14" width="30" height="2.86" fill="#B22234"/>
                <rect width="13" height="10.8" fill="#3C3B6E"/>
                <circle cx="2.6" cy="2.7" r="0.55" fill="#FFF"/><circle cx="6.5" cy="2.7" r="0.55" fill="#FFF"/><circle cx="10.4" cy="2.7" r="0.55" fill="#FFF"/>
                <circle cx="4.5" cy="5.4" r="0.55" fill="#FFF"/><circle cx="8.4" cy="5.4" r="0.55" fill="#FFF"/>
                <circle cx="2.6" cy="8.1" r="0.55" fill="#FFF"/><circle cx="6.5" cy="8.1" r="0.55" fill="#FFF"/><circle cx="10.4" cy="8.1" r="0.55" fill="#FFF"/>
            </symbol>
            <symbol id="flag-br" viewBox="0 0 30 20">
                <rect width="30" height="20" fill="#009C3B"/>
                <polygon points="15,2 27,10 15,18 3,10" fill="#FFDF00"/>
                <circle cx="15" cy="10" r="4.2" fill="#002776"/>
                <path d="M11.2,9 Q15,11.4 18.8,8.5" stroke="#FFFFFF" stroke-width="0.8" fill="none"/>
            </symbol>
            <symbol id="flag-ru" viewBox="0 0 30 20">
                <rect width="30" height="6.67" fill="#FFFFFF"/>
                <rect y="6.67" width="30" height="6.67" fill="#0039A6"/>
                <rect y="13.33" width="30" height="6.67" fill="#D52B1E"/>
            </symbol>
            <symbol id="flag-cn" viewBox="0 0 30 20">
                <rect width="30" height="20" fill="#DE2910"/>
                <use href="#uastar" transform="translate(5,5) scale(3)" fill="#FFDE00"/>
                <use href="#uastar" transform="translate(10,2) scale(1)" fill="#FFDE00"/>
                <use href="#uastar" transform="translate(12,4) scale(1)" fill="#FFDE00"/>
                <use href="#uastar" transform="translate(12,7) scale(1)" fill="#FFDE00"/>
                <use href="#uastar" transform="translate(10,9) scale(1)" fill="#FFDE00"/>
            </symbol>
            <symbol id="flag-sa" viewBox="0 0 30 20">
                <rect width="30" height="20" fill="#006C35"/>
                <rect x="6" y="6" width="18" height="1.7" rx="0.85" fill="#FFFFFF"/>
                <rect x="8" y="11.5" width="14" height="1.3" rx="0.65" fill="#FFFFFF"/>
            </symbol>
            <symbol id="flag-fr" viewBox="0 0 30 20">
                <rect width="10" height="20" fill="#0055A4"/>
                <rect x="10" width="10" height="20" fill="#FFFFFF"/>
                <rect x="20" width="10" height="20" fill="#EF4135"/>
            </symbol>
            <symbol id="flag-in" viewBox="0 0 30 20">
                <rect width="30" height="6.67" fill="#FF9933"/>
                <rect y="6.67" width="30" height="6.67" fill="#FFFFFF"/>
                <rect y="13.33" width="30" height="6.67" fill="#138808"/>
                <circle cx="15" cy="10" r="2.1" fill="none" stroke="#000080" stroke-width="0.5"/>
                <circle cx="15" cy="10" r="0.45" fill="#000080"/>
            </symbol>
        </defs>
    </svg>
    <div id="google_translate_element" style="display:none"></div>

    <div class="toolbar">
        <div class="lang-dd" id="langDd">
            <button type="button" class="lang-btn" id="langBtn" aria-haspopup="listbox" aria-expanded="false" onclick="toggleLangMenu(event)" aria-label="Idioma" title="Idioma">
                <svg class="flg" id="langBtnFlag" aria-hidden="true"><use href="#flag-es"/></svg>
            </button>
            <div class="lang-menu" id="langMenu" role="listbox" aria-label="Seleccionar idioma">
                <button type="button" class="lang-opt selected" role="option" data-lang="es" onclick="pickLanguage('es')"><svg class="flg" aria-hidden="true"><use href="#flag-es"/></svg><span>Espa&ntilde;ol</span></button>
                <button type="button" class="lang-opt" role="option" data-lang="en" onclick="pickLanguage('en')"><svg class="flg" aria-hidden="true"><use href="#flag-us"/></svg><span>English</span></button>
                <button type="button" class="lang-opt" role="option" data-lang="pt" onclick="pickLanguage('pt')"><svg class="flg" aria-hidden="true"><use href="#flag-br"/></svg><span>Portugu&ecirc;s</span></button>
                <button type="button" class="lang-opt" role="option" data-lang="ru" onclick="pickLanguage('ru')"><svg class="flg" aria-hidden="true"><use href="#flag-ru"/></svg><span>&#1056;&#1091;&#1089;&#1089;&#1082;&#1080;&#1081;</span></button>
                <button type="button" class="lang-opt" role="option" data-lang="zh-CN" onclick="pickLanguage('zh-CN')"><svg class="flg" aria-hidden="true"><use href="#flag-cn"/></svg><span>&#20013;&#25991;</span></button>
                <button type="button" class="lang-opt" role="option" data-lang="ar" onclick="pickLanguage('ar')"><svg class="flg" aria-hidden="true"><use href="#flag-sa"/></svg><span dir="rtl">&#1575;&#1604;&#1593;&#1585;&#1576;&#1610;&#1577;</span></button>
                <button type="button" class="lang-opt" role="option" data-lang="fr" onclick="pickLanguage('fr')"><svg class="flg" aria-hidden="true"><use href="#flag-fr"/></svg><span>Fran&ccedil;ais</span></button>
                <button type="button" class="lang-opt" role="option" data-lang="hi" onclick="pickLanguage('hi')"><svg class="flg" aria-hidden="true"><use href="#flag-in"/></svg><span>&#2361;&#2367;&#2344;&#2381;&#2342;&#2368;</span></button>
            </div>
        </div>
        <a class="tool-btn" href="https://github.com/xxnonxxp11/LINX_MCP_LECTOR" target="_blank" rel="noopener noreferrer" aria-label="GitHub" title="GitHub">
            <svg viewBox="0 0 24 24"><path d="M9 19c-4.3 1.4-4.3-2.5-6-3m12 5v-3.5c0-1 .1-1.4-.5-2 2.8-.3 5.5-1.4 5.5-6a4.6 4.6 0 0 0-1.3-3.2 4.2 4.2 0 0 0-.1-3.2s-1.1-.3-3.5 1.3a12.3 12.3 0 0 0-6.2 0C6.5 2.8 5.4 3.1 5.4 3.1a4.2 4.2 0 0 0-.1 3.2A4.6 4.6 0 0 0 4 9.5c0 4.6 2.7 5.7 5.5 6-.6.6-.6 1.2-.5 2V21"/></svg>
        </a>
        <button class="tool-btn" id="themeBtn" onclick="toggleTheme()" aria-label="Cambiar tema" title="Cambiar tema">
            <svg id="iconMoon" viewBox="0 0 24 24"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
            <svg id="iconSun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>
        </button>
    </div>

    <main class="wrap">
        <header class="site-head">
            <a href="/blog" class="brand">
                <span class="brand-badge">L</span>
                <span class="brand-name"><?= e($brand) ?></span>
            </a>
            <nav class="head-actions">
                <a class="icon-link" href="https://uam.lol/j" target="_blank" rel="noopener noreferrer" aria-label="Telegram" title="Telegram">
                    <svg viewBox="0 0 24 24"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
                </a>
            </nav>
        </header>

        <section class="hero">
            <h1>Publicaciones</h1>
            <p>Guías, apuntes y artículos técnicos en Markdown sobre ingeniería inversa, UE4 y herramientas para IA.</p>
            <?php if ($total > 0): ?>
            <div class="search-wrap">
                <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="search" id="searchInput" placeholder="Buscar publicaciones…" autocomplete="off">
            </div>
            <?php endif; ?>
        </section>

        <div class="list-info" id="listInfo"></div>

        <section class="post-list" id="postsList">
            <?php if ($total === 0): ?>
                <div class="empty">
                    <div class="glyph">✎</div>
                    <h3>Aún no hay publicaciones</h3>
                    <p>Pronto habrá contenido nuevo por aquí.</p>
                </div>
            <?php else: ?>
                <?php foreach ($posts as $p): ?>
                <a class="post-card reveal"
                   href="/p/<?= e($p['slug']) ?>"
                   data-search="<?= e(md_mb_lower($p['title'] . ' ' . $p['description'] . ' ' . implode(' ', $p['tags']))) ?>">
                    <div class="card-top">
                        <div class="card-title-wrap">
                            <div class="card-icon" aria-hidden="true"><?= md_post_icon($p) ?></div>
                            <h2><?= e($p['title']) ?></h2>
                        </div>
                        <svg class="card-arrow" viewBox="0 0 24 24"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
                    </div>
                    <p class="card-desc"><?= e($p['description'] !== '' ? $p['description'] : md_excerpt($p['body'])) ?></p>
                    <div class="card-foot">
                        <span class="card-date"><?= e(md_fecha_es($p['timestamp'], false)) ?></span>
                        <?php if (!empty($p['is_updated'])): ?>
                            <span class="card-upd" data-slug="<?= e($p['slug']) ?>" data-upd="<?= (int) $p['updated_ts'] ?>" title="Editado el <?= e(md_fecha_es($p['updated_ts'], false)) ?>">Actualizado</span>
                        <?php endif; ?>
                        <span class="card-dot">·</span>
                        <span class="card-date"><?= md_reading_minutes($p['body']) ?> min de lectura</span>
                        <?php foreach (array_slice($p['tags'], 0, 3) as $tag): ?>
                            <span class="chip"><?= e($tag) ?></span>
                        <?php endforeach; ?>
                    </div>
                </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <div class="empty" id="noResults">
            <div class="glyph">⌕</div>
            <h3>Sin resultados</h3>
            <p>Ninguna publicación coincide con tu búsqueda.</p>
        </div>
    </main>

    <footer>
        <div class="wrap foot-inner">
            <a href="/" class="foot-home">
                <svg viewBox="0 0 24 24"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/></svg>
                <span>principal · uam.lol</span>
            </a>
        </div>
    </footer>

    <a class="float-badge" href="/blog">
        <span class="brand-badge">L</span>
        <span><?= e($brand) ?></span>
    </a>

<script>
function toggleTheme() {
    var root = document.documentElement;
    var light = root.classList.contains('light');
    root.classList.toggle('light', !light);
    root.classList.toggle('dark', light);
    try { localStorage.setItem('lp-theme', light ? 'dark' : 'light'); } catch (e) {}
    var m = document.querySelector('meta[name="theme-color"]');
    if (m) m.setAttribute('content', light ? '#0a0a0a' : '#f1f1f1');
}

(function () {
    "use strict";

    var revealEls = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window && revealEls.length) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) { en.target.classList.add('visible'); io.unobserve(en.target); }
            });
        }, { threshold: 0.05 });
        revealEls.forEach(function (el) { io.observe(el); });
    } else {
        revealEls.forEach(function (el) { el.classList.add('visible'); });
    }

    var input = document.getElementById('searchInput');
    var info = document.getElementById('listInfo');
    var noResults = document.getElementById('noResults');

    function refreshCount(shown, q) {
        if (!info) return;
        var total = document.querySelectorAll('#postsList .post-card').length;
        if (!q) { info.textContent = total + (total === 1 ? ' publicación' : ' publicaciones'); return; }
        info.textContent = shown + ' de ' + total + ' publicaciones';
    }

    var cards = Array.prototype.slice.call(document.querySelectorAll('#postsList .post-card'));
    if (input && cards.length) {
        refreshCount(cards.length, '');
        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase();
            var shown = 0;
            cards.forEach(function (card) {
                var hay = card.getAttribute('data-search') || '';
                var match = q === '' || hay.indexOf(q) !== -1;
                card.style.display = match ? '' : 'none';
                card.classList.add('visible');
                if (match) shown++;
            });
            refreshCount(shown, q);
            if (noResults) noResults.classList.toggle('visible', shown === 0);
        });
    }

    // Gestionar el badge 'Actualizado' para que solo aparezca 1 vez tras la actualización
    try {
        var seenUpdates = JSON.parse(localStorage.getItem('seen_updates') || '{}');
        var updBadges = document.querySelectorAll('.card-upd[data-slug]');
        updBadges.forEach(function (badge) {
            var slug = badge.getAttribute('data-slug');
            var upd = parseInt(badge.getAttribute('data-upd') || '0', 10);
            if (seenUpdates[slug] && seenUpdates[slug] >= upd) {
                badge.classList.add('seen-hidden');
            }
        });

        // Registrar como visto tras unos segundos en pantalla
        setTimeout(function () {
            var changed = false;
            updBadges.forEach(function (badge) {
                var slug = badge.getAttribute('data-slug');
                var upd = parseInt(badge.getAttribute('data-upd') || '0', 10);
                if (!seenUpdates[slug] || seenUpdates[slug] < upd) {
                    seenUpdates[slug] = upd;
                    changed = true;
                }
            });
            if (changed) {
                try { localStorage.setItem('seen_updates', JSON.stringify(seenUpdates)); } catch (e) {}
            }
        }, 1200);
    } catch (err) {}
})();
</script>

<script>
function setLangUI(lang) {
    var FLAGS = { es:'es', en:'us', pt:'br', ru:'ru', 'zh-CN':'cn', ar:'sa', fr:'fr', hi:'in' };
    var use = document.querySelector('#langBtnFlag use');
    if (use) use.setAttribute('href', '#flag-' + (FLAGS[lang] || 'es'));
    document.querySelectorAll('.lang-opt').forEach(function (o) {
        o.classList.toggle('selected', o.dataset.lang === lang);
    });
}
function toggleLangMenu(e) {
    e.stopPropagation();
    var dd = document.getElementById('langDd');
    var btn = document.getElementById('langBtn');
    var open = dd.classList.toggle('open');
    btn.setAttribute('aria-expanded', String(open));
}
function closeLangMenu() {
    var dd = document.getElementById('langDd');
    var btn = document.getElementById('langBtn');
    if (dd) dd.classList.remove('open');
    if (btn) btn.setAttribute('aria-expanded', 'false');
}
function pickLanguage(lang) {
    closeLangMenu();
    changeLanguage(lang);
}
function openExternalTranslator(lang) {
    var url = window.location.href;
    if (lang === 'zh-CN' || lang === 'zh') {
        // Visor público de Baidu (sin cuentas, 100% operativo en China)
        window.location.href = 'https://fanyi.baidu.com/transpage?query=' + encodeURIComponent(url) + '&from=auto&to=zh&source=url';
    } else {
        // Microsoft Bing Web Translator (global)
        window.location.href = 'https://www.translatetheweb.com/?from=auto&to=' + encodeURIComponent(lang) + '&a=' + encodeURIComponent(url);
    }
}
function changeLanguage(lang) {
    var exp = 'expires=' + new Date(Date.now() + 365 * 24 * 60 * 60 * 1000).toUTCString();
    var isLocal = location.hostname === 'localhost' || /^\d+\.\d+\.\d+\.\d+$/.test(location.hostname);
    var hostParts = location.hostname.split('.');
    var rootDomain = (!isLocal && hostParts.length >= 2) ? '; domain=.' + hostParts.slice(-2).join('.') : '';

    if (lang === 'es') {
        try {
            localStorage.setItem('disable_autotranslate', 'true');
            localStorage.removeItem('saved_lang');
        } catch (err) {}
        document.cookie = 'googtrans=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;' + rootDomain;
        document.cookie = 'googtrans=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';
    } else {
        try {
            localStorage.removeItem('disable_autotranslate');
            localStorage.setItem('saved_lang', lang);
        } catch (err) {}
        document.cookie = 'googtrans=/es/' + lang + '; path=/; ' + exp + rootDomain;
        document.cookie = 'googtrans=/es/' + lang + '; path=/; ' + exp;
    }
    location.reload();
}
document.addEventListener('click', function (e) {
    var dd = document.getElementById('langDd');
    if (dd && dd.classList.contains('open') && !dd.contains(e.target)) closeLangMenu();
});
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeLangMenu();
});
window.googleTranslateElementInit = function () {
    new google.translate.TranslateElement({ pageLanguage: 'es', autoDisplay: false }, 'google_translate_element');
};
(function () {
    var savedLang = null;
    try { savedLang = localStorage.getItem('saved_lang'); } catch (e) {}
    var m = document.cookie.match(/googtrans=\/es\/([a-zA-Z-]+)/);
    var activeLang = (m && m[1]) ? m[1] : savedLang;
    var disableAuto = false;
    try { disableAuto = localStorage.getItem('disable_autotranslate') === 'true'; } catch (err) {}

    if (activeLang && activeLang !== 'es' && !disableAuto) {
        var exp = 'expires=' + new Date(Date.now() + 365 * 24 * 60 * 60 * 1000).toUTCString();
        var isLocal = location.hostname === 'localhost' || /^\d+\.\d+\.\d+\.\d+$/.test(location.hostname);
        var hostParts = location.hostname.split('.');
        var rootDomain = (!isLocal && hostParts.length >= 2) ? '; domain=.' + hostParts.slice(-2).join('.') : '';
        if (!m || m[1] !== activeLang) {
            document.cookie = 'googtrans=/es/' + activeLang + '; path=/; ' + exp + rootDomain;
            document.cookie = 'googtrans=/es/' + activeLang + '; path=/; ' + exp;
        }
        setLangUI(activeLang);
    } else if (activeLang && activeLang !== 'es') {
        setLangUI(activeLang);
    }

    function loadTranslateScript(targetLang) {
        if (document.getElementById('gtScript')) return;
        var scriptLoaded = false;
        var s = document.createElement('script');
        s.id = 'gtScript';
        s.src = 'https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit';
        
        s.onload = function () {
            scriptLoaded = true;
        };

        s.onerror = function () {
            if (targetLang && targetLang !== 'es') {
                openExternalTranslator(targetLang);
            }
        };

        document.body.appendChild(s);

        // Si tras 2.8s Google Translate está bloqueado (China GFW), redirigir al puente de traducción
        setTimeout(function () {
            if (!scriptLoaded && (!window.google || !window.google.translate)) {
                if (targetLang && targetLang !== 'es') {
                    openExternalTranslator(targetLang);
                }
            }
        }, 2800);
    }

    if (activeLang && activeLang !== 'es') {
        loadTranslateScript(activeLang);
    }
})();
(function () {
    function gtClean() {
        document.querySelectorAll('.goog-te-banner-frame, #goog-gt-tt, .goog-te-balloon-frame, .goog-te-ftab').forEach(function (el) {
            if (el.parentNode) el.parentNode.removeChild(el);
        });
        if (document.body && document.body.style.top !== '0px') document.body.style.top = '0px';
    }
    setTimeout(function () { gtClean(); setInterval(gtClean, 600); }, 300);
})();
</script>
</body>
</html>
