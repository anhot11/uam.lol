<?php
require_once __DIR__ . '/lib/md_common.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');

$slug = isset($_GET['p']) ? trim((string) $_GET['p']) : '';
$post = ($slug !== '') ? md_find_post($slug) : null;

$html = '';

if ($post !== null) {
    // Garantizar que el título H1 siempre se muestre al inicio del artículo
    $bodyText = ltrim($post['body']);
    if (!preg_match('/^#\s+[^\r\n]+/m', $bodyText)) {
        $bodyText = '# ' . $post['title'] . "\n\n" . $bodyText;
    }

    $html = md_render($bodyText);

    $usedIds = [];
    $html = preg_replace_callback('/<h([1-6])>(.*?)<\/h\1>/s', function ($m) use (&$usedIds) {
        $level = (int) $m[1];
        $inner = $m[2];
        $text = trim((string) preg_replace('/\s+/u', ' ', strip_tags($inner)));
        $id = md_to_slug($text);
        if ($id === '0' || is_numeric(substr($id, 0, 1))) $id = 's-' . $id;
        if ($id === '') $id = 'seccion';
        $base = $id; $n = 2;
        while (isset($usedIds[$id])) { $id = $base . '-' . $n; $n++; }
        $usedIds[$id] = true;
        return '<h' . $level . ' id="' . $id . '">' . $inner . '</h' . $level . '>';
    }, $html);

    $html = preg_replace('/<table>/', '<div class="table-responsive"><table>', $html);
    $html = preg_replace('/<\/table>/', '</table></div>', $html);

    $allPosts = md_all_posts();
    $idx = null;
    foreach ($allPosts as $i => $pp) { if ($pp['slug'] === $post['slug']) { $idx = $i; break; } }
    $prev = ($idx !== null && $idx > 0) ? $allPosts[$idx - 1] : null;
    $next = ($idx !== null && $idx < count($allPosts) - 1) ? $allPosts[$idx + 1] : null;
}

$brand = defined('MD_BRAND_NAME') ? MD_BRAND_NAME : 'linx posts';
if ($post === null) { http_response_code(404); }
$pageTitle = $post !== null ? $post['title'] . ' | ' . ucfirst($brand) : 'Publicación no encontrada | uam.lol';
$pageDesc  = $post !== null ? ($post['description'] !== '' ? $post['description'] : md_excerpt($post['body'], 150)) : '';
?>
<!DOCTYPE html>
<html lang="es" class="dark">
<head>
    <script>(function(){try{if(localStorage.getItem('lp-theme')==='light'){document.documentElement.classList.remove('dark');document.documentElement.classList.add('light');}}catch(e){}})();</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= e($pageTitle) ?></title>
    <?php if ($pageDesc !== ''): ?><meta name="description" content="<?= e($pageDesc) ?>"><?php endif; ?>
    <meta name="theme-color" content="#09090b">
    <meta name="color-scheme" content="dark light">
    <?php if ($post !== null): ?><link rel="canonical" href="https://uam.lol/p/<?= e($post['slug']) ?>"><?php else: ?><link rel="canonical" href="https://uam.lol/blog"><?php endif; ?>
    <link rel="icon" type="image/x-icon" href="/favicon.ico?v=3">
    <link rel="apple-touch-icon" href="/sinfondo-512.png?v=3">
    <?php if ($post !== null): ?>
    <meta property="og:type" content="article">
    <meta property="og:site_name" content="<?= e(ucfirst($brand)) ?>">
    <meta property="og:title" content="<?= e($post['title']) ?>">
    <?php if ($pageDesc !== ''): ?><meta property="og:description" content="<?= e($pageDesc) ?>"><?php endif; ?>
    <meta property="og:url" content="https://uam.lol/p/<?= e($post['slug']) ?>">
    <meta property="og:image" content="https://uam.lol/icono-512.jpg?v=2">
    <?php endif; ?>

    <!-- Fuentes Google: Inter, Poppins, Fira Code -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500;600&family=Inter:wght@400;450;500;600;700&family=Poppins:wght@600;700;800;900&display=swap" rel="stylesheet">

    <!-- KaTeX para renderizado matemático limpio -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.9/dist/katex.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.9/dist/katex.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.9/dist/contrib/auto-render.min.js"></script>

    <style>
        :root, html.dark {
            --background: #09090b;
            --foreground: #fafafa;
            --card: #121215;
            --card-foreground: #fafafa;
            --popover: #121215;
            --popover-foreground: #fafafa;
            --primary: #fafafa;
            --primary-foreground: #18181b;
            --secondary: #27272a;
            --secondary-foreground: #fafafa;
            --muted: #18181b;
            --muted-foreground: #a1a1aa;
            --accent: #27272a;
            --accent-foreground: #fafafa;
            --destructive: #ef4444;
            --destructive-foreground: #fafafa;
            --border: #27272a;
            --input: #27272a;
            --ring: #52525b;
            --radius: 0.5rem;
            --selection: rgba(255, 255, 255, 0.15);
            --progress: #3b82f6;
            --code-bg: #141417;
            --code-fg: #fafafa;
            --p-body: #a1a1aa;
            --p-headings: #ffffff;
            --p-captions: #71717a;
            --p-bold: #ffffff;
            --p-bullets: #52525b;
            --p-hr: #27272a;
            --p-quote: #fafafa;
            --p-quote-border: #3f3f46;
            --p-th-border: #3f3f46;
            --p-td-border: #27272a;
        }

        html.light {
            --background: #ffffff;
            --foreground: #09090b;
            --card: #f4f4f5;
            --card-foreground: #09090b;
            --popover: #ffffff;
            --popover-foreground: #09090b;
            --primary: #09090b;
            --primary-foreground: #fafafa;
            --secondary: #f4f4f5;
            --secondary-foreground: #18181b;
            --muted: #f4f4f5;
            --muted-foreground: #71717a;
            --accent: #e4e4e7;
            --accent-foreground: #18181b;
            --destructive: #ef4444;
            --destructive-foreground: #fafafa;
            --border: #e4e4e7;
            --input: #e4e4e7;
            --ring: #a1a1aa;
            --radius: 0.5rem;
            --selection: rgba(0, 0, 0, 0.08);
            --progress: #2563eb;
            --code-bg: #f4f4f5;
            --code-fg: #09090b;
            --p-body: #52525b;
            --p-headings: #09090b;
            --p-captions: #71717a;
            --p-bold: #09090b;
            --p-bullets: #d4d4d8;
            --p-hr: #e4e4e7;
            --p-quote: #18181b;
            --p-quote-border: #d4d4d8;
            --p-th-border: #d4d4d8;
            --p-td-border: #e4e4e7;
        }

        * { margin:0; padding:0; box-sizing:border-box; }
        html { scroll-behavior:smooth; -webkit-text-size-adjust:100%; }
        body {
            background-color: var(--background);
            color: var(--foreground);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            font-size: 16px;
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            width: 100%;
            max-width: 100vw;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        ::selection { background: var(--selection); }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: var(--secondary); border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--ring); }
        
        button, a, input { -webkit-tap-highlight-color: transparent; outline: none; }
        button:focus, a:focus { outline: none; }
        button:focus-visible, a:focus-visible { outline: 2px solid var(--ring); outline-offset: 2px; }
        svg { display: block; }

        /* Barra de progreso superior */
        #progress {
            position: fixed; top: 0; left: 0; height: 2px; width: 0%;
            background: var(--progress); z-index: 100; pointer-events: none;
            transition: width 0.05s ease-out;
        }

        /* Contenedor principal responsive idéntico a Notesh */
        #public-note-scroll-area {
            min-height: 100vh;
            width: 100%;
            max-width: 100%;
            background-color: var(--background);
            position: relative;
            box-sizing: border-box;
        }

        .main-layout {
            padding: 1rem max(1rem, env(safe-area-inset-right)) 2rem max(1rem, env(safe-area-inset-left));
            display: flex;
            justify-content: center;
            min-height: 100%;
            width: 100%;
            max-width: 100%;
            min-width: 0;
            box-sizing: border-box;
        }
        @media (min-width: 768px) {
            .main-layout { padding: 2rem 1.5rem 4rem; }
        }

        .content-box {
            max-width: 48rem; /* max-w-3xl (768px) */
            width: 100%;
            min-width: 0;
            position: relative;
            padding-bottom: 5rem;
            box-sizing: border-box;
        }

        /* Barra flotante superior estilo pill Notesh (translúcido estilo Apple optimizado) */
        .toolbar-wrap {
            position: sticky;
            top: 1rem;
            z-index: 50;
            display: flex;
            justify-content: flex-end;
            margin-bottom: 1.5rem;
            pointer-events: none;
        }

        .toolbar-pill {
            display: flex;
            align-items: center;
            gap: 2px;
            background: rgba(9, 9, 11, 0.75);
            -webkit-backdrop-filter: blur(14px) saturate(180%);
            backdrop-filter: blur(14px) saturate(180%);
            border: 1px solid rgba(255, 255, 255, 0.08);
            padding: 3px;
            border-radius: 9999px;
            pointer-events: auto;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);
        }
        html.light .toolbar-pill {
            background: rgba(255, 255, 255, 0.8);
            border: 1px solid rgba(0, 0, 0, 0.08);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        }

        .tool-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 9999px;
            color: var(--muted-foreground);
            background: transparent;
            border: none;
            cursor: pointer;
            text-decoration: none;
            position: relative;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .tool-btn:hover {
            color: var(--foreground);
            background: rgba(255, 255, 255, 0.08);
        }
        html.light .tool-btn:hover {
            background: rgba(0, 0, 0, 0.06);
        }
        .tool-btn:active {
            transform: scale(0.95);
        }
        .tool-btn svg {
            width: 16px;
            height: 16px;
            stroke: currentColor;
            fill: none;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        html:not(.light) #iconSun { display: none; }
        html.light #iconMoon { display: none; }

        /* Selector de idioma sin bordes feos */
        .lang-dd { position: relative; }
        .flg {
            width: 18px;
            height: 12px;
            border-radius: 2px;
            flex-shrink: 0;
            display: block;
        }
        .lang-menu {
            position: absolute;
            top: calc(100% + 6px);
            right: 0;
            z-index: 80;
            min-width: 160px;
            padding: 4px;
            background: rgba(18, 18, 21, 0.9);
            -webkit-backdrop-filter: blur(14px);
            backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 0.5rem;
            box-shadow: 0 4px 16px rgba(0,0,0,0.3);
            opacity: 0;
            visibility: hidden;
            transform: translateY(-4px);
            transition: opacity 0.15s ease, transform 0.15s ease, visibility 0.15s;
        }
        html.light .lang-menu {
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid rgba(0, 0, 0, 0.08);
            box-shadow: 0 4px 16px rgba(0,0,0,0.08);
        }
        .lang-dd.open .lang-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        .lang-opt {
            display: flex;
            align-items: center;
            gap: 10px;
            width: 100%;
            background: transparent;
            border: 0;
            border-radius: 0.375rem;
            color: var(--muted-foreground);
            font-family: 'Inter', sans-serif;
            font-size: 0.85rem;
            font-weight: 500;
            padding: 6px 8px;
            cursor: pointer;
            text-align: left;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .lang-opt:hover {
            background: var(--secondary);
            color: var(--foreground);
        }
        .lang-opt.selected {
            color: var(--foreground);
            font-weight: 600;
            background: var(--secondary);
        }

        /* Ocultar interfaz de Google Translate */
        iframe.goog-te-banner-frame, .goog-te-banner-frame, .skiptranslate,
        #goog-gt-tt, .goog-te-balloon-frame, .goog-te-ftab {
            display: none !important;
            visibility: hidden !important;
            height: 0 !important;
            overflow: hidden !important;
            border: none !important;
        }
        body { top: 0 !important; margin-top: 0 !important; }
        .goog-text-highlight { background-color: transparent !important; box-shadow: none !important; }

        /* Tipografía idéntica a Notesh (prose prose-neutral dark:prose-invert lg:prose-lg) */
        .prose {
            color: var(--p-body);
            width: 100%;
            max-width: 100%;
            min-width: 0;
            font-family: 'Inter', sans-serif;
            font-size: 1rem;
            line-height: 1.75;
            word-break: break-word;
            overflow-wrap: break-word;
            box-sizing: border-box;
        }
        @media (min-width: 1024px) {
            .prose {
                font-size: 1.125rem;
                line-height: 1.77778;
            }
        }

        .prose h1, .prose h2, .prose h3, .prose h4, .prose h5, .prose h6 {
            font-family: 'Poppins', sans-serif;
            color: var(--p-headings);
            scroll-margin-top: 90px;
        }

        /* Título Principal (H1) idéntico a Notesh */
        .prose h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 2.25rem;
            font-weight: 800;
            margin-top: 0;
            margin-bottom: 0.83333em;
            line-height: 1.08;
            letter-spacing: -0.035em;
            color: var(--p-headings);
        }
        @media (min-width: 768px) {
            .prose h1 {
                font-size: 2.85rem;
                line-height: 1.05;
                letter-spacing: -0.035em;
            }
        }
        @media (min-width: 1024px) {
            .prose h1 {
                font-size: 3rem;
                line-height: 1.04;
                letter-spacing: -0.04em;
            }
        }
        .prose h1 code {
            font-family: 'Fira Code', ui-monospace, monospace !important;
            font-size: 0.78em !important;
            font-weight: 700 !important;
            background-color: var(--secondary) !important;
            color: var(--foreground) !important;
            padding: 0.12em 0.45em !important;
            border-radius: 0.5rem !important;
            border: none !important;
            box-shadow: none !important;
            vertical-align: 0.04em !important;
            display: inline-block !important;
            white-space: nowrap !important;
            line-height: 1.1 !important;
        }

        /* Subtítulos (H2, H3, H4) */
        .prose h2 {
            font-size: 1.5rem;
            font-weight: 800;
            margin-top: 2.2em;
            margin-bottom: 0.9em;
            line-height: 1.3;
            letter-spacing: -0.025em;
            color: var(--p-headings);
        }
        @media (min-width: 1024px) {
            .prose h2 {
                font-size: 1.75rem;
                margin-top: 2.2em;
                margin-bottom: 0.9em;
            }
        }
        .prose h2 code {
            font-family: 'Fira Code', monospace;
            font-size: 0.82em;
            font-weight: 600;
            background-color: var(--secondary);
            color: var(--foreground);
            padding: 0.1em 0.35em;
            border-radius: 0.375rem;
            vertical-align: middle;
        }

        .prose h3 {
            font-size: 1.25rem;
            font-weight: 700;
            margin-top: 1.7em;
            margin-bottom: 0.6em;
            line-height: 1.4;
            letter-spacing: -0.02em;
            color: var(--p-headings);
        }
        @media (min-width: 1024px) {
            .prose h3 {
                font-size: 1.35rem;
            }
        }

        .prose h4 {
            font-size: 1.05rem;
            font-weight: 600;
            margin-top: 1.5em;
            margin-bottom: 0.5em;
            line-height: 1.5;
            color: var(--p-headings);
        }

        .prose p {
            margin-top: 1.25em;
            margin-bottom: 1.25em;
            color: var(--p-body);
        }
        @media (min-width: 1024px) {
            .prose p {
                margin-top: 1.33333em;
                margin-bottom: 1.33333em;
            }
        }

        .prose strong {
            color: var(--p-bold);
            font-weight: 700;
        }
        .prose em {
            font-style: italic;
        }

        .prose a {
            color: var(--foreground);
            font-weight: 500;
            text-decoration: underline;
            text-underline-offset: 3px;
            transition: color 0.15s ease;
        }
        .prose a:hover {
            color: var(--primary);
        }

        .prose ul, .prose ol {
            margin-top: 1.25em;
            margin-bottom: 1.25em;
            padding-inline-start: 1.625em;
        }
        @media (min-width: 1024px) {
            .prose ul, .prose ol {
                margin-top: 1.33333em;
                margin-bottom: 1.33333em;
                padding-inline-start: 1.77778em;
            }
        }
        .prose ul { list-style-type: disc; }
        .prose ol { list-style-type: decimal; }
        .prose li {
            margin-top: 0.5em;
            margin-bottom: 0.5em;
            color: var(--p-body);
        }
        .prose li::marker {
            color: var(--p-bullets);
        }

        .prose blockquote {
            color: var(--p-quote);
            border-inline-start-width: 0.25rem;
            border-inline-start-style: solid;
            border-inline-start-color: var(--p-quote-border);
            margin-top: 1.6em;
            margin-bottom: 1.6em;
            padding-inline-start: 1em;
            font-style: italic;
            font-weight: 450;
        }

        .prose hr {
            border: 0;
            border-top: 1px solid var(--p-hr);
            margin-top: 2.5em;
            margin-bottom: 2.5em;
        }

        /* Código inline limpio idéntico a Notesh */
        .prose code:not(pre code) {
            font-family: 'Fira Code', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace !important;
            font-size: 0.875em !important;
            font-weight: 450 !important;
            background-color: rgba(255, 255, 255, 0.08) !important;
            color: #ffffff !important;
            padding: 0.12em 0.38em !important;
            border-radius: 0.375rem !important;
            border: none !important;
            box-shadow: none !important;
            cursor: pointer;
            word-break: break-word;
            overflow-wrap: anywhere;
            transition: background-color 0.15s ease;
            vertical-align: baseline;
        }
        .prose code:not(pre code):hover {
            background-color: rgba(255, 255, 255, 0.14) !important;
        }
        .prose code:not(pre code).flash {
            background-color: rgba(255, 255, 255, 0.2) !important;
            outline: 1px solid var(--ring);
        }
        html.light .prose code:not(pre code) {
            background-color: rgba(0, 0, 0, 0.06) !important;
            color: #09090b !important;
        }
        html.light .prose code:not(pre code):hover {
            background-color: rgba(0, 0, 0, 0.1) !important;
        }
        html.light .prose h1 code {
            background-color: rgba(0, 0, 0, 0.06) !important;
            color: #09090b !important;
        }

        /* Bloques de código con desplazamiento horizontal garantizado en cualquier orientación */
        .code-shell {
            position: relative;
            margin: 1.25em 0;
            width: 100% !important;
            max-width: 100% !important;
            min-width: 0 !important;
            box-sizing: border-box !important;
        }
        .code-shell pre {
            background-color: var(--code-bg) !important;
            color: var(--code-fg) !important;
            border-radius: 0.5rem;
            padding: 1rem 1.15rem !important;
            margin: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            box-sizing: border-box !important;
            overflow-x: auto !important;
            overflow-y: hidden !important;
            -webkit-overflow-scrolling: touch;
            white-space: pre !important;
            word-wrap: normal !important;
            word-break: normal !important;
            font-family: 'Fira Code', monospace;
            font-size: 0.85rem;
            line-height: 1.6;
            border: 1px solid var(--border);
        }
        .code-shell pre::-webkit-scrollbar {
            height: 6px;
        }
        .code-shell pre::-webkit-scrollbar-track {
            background: transparent;
        }
        .code-shell pre::-webkit-scrollbar-thumb {
            background: var(--secondary);
            border-radius: 9999px;
        }
        .code-shell pre::-webkit-scrollbar-thumb:hover {
            background: var(--ring);
        }

        .code-shell pre code {
            display: inline-block;
            min-width: 100%;
            background: transparent !important;
            color: inherit !important;
            padding: 0 !important;
            border-radius: 0 !important;
            cursor: text !important;
            font-size: inherit !important;
            box-shadow: none !important;
            border: none !important;
            white-space: pre !important;
            word-wrap: normal !important;
            word-break: normal !important;
            font-family: inherit !important;
        }

        /* Botón copiar código limpio */
        .copy-code-btn {
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            padding: 0.3rem 0.5rem;
            border-radius: 0.375rem;
            border: 1px solid var(--border);
            background: var(--card);
            color: var(--muted-foreground);
            font-family: 'Inter', sans-serif;
            font-size: 0.72rem;
            font-weight: 500;
            cursor: pointer;
            opacity: 1;
            transition: opacity 0.15s ease, color 0.15s ease, border-color 0.15s ease, background 0.15s ease;
            z-index: 10;
        }
        @media (min-width: 768px) {
            .copy-code-btn { opacity: 0; }
            .code-shell:hover .copy-code-btn { opacity: 1; }
        }
        .copy-code-btn:hover {
            color: var(--foreground);
            border-color: var(--ring);
            background: var(--secondary);
        }
        .copy-code-btn.ok {
            color: var(--foreground);
            border-color: var(--ring);
        }
        .copy-code-btn svg {
            width: 13px;
            height: 13px;
            stroke: currentColor;
            fill: none;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        /* Resaltado de sintaxis */
        .hljs-keyword, .hljs-selector-tag, .hljs-tag, .hljs-name, .hljs-section { color: #569cd6; }
        .hljs-string, .hljs-regexp { color: #ce9178; }
        .hljs-comment, .hljs-quote { color: #6a9955; font-style: italic; }
        .hljs-number, .hljs-literal { color: #b5cea8; }
        .hljs-title, .hljs-title.function_ { color: #dcdcaa; }
        .hljs-type, .hljs-class .hljs-title, .hljs-built_in { color: #4ec9b0; }
        .hljs-attr, .hljs-attribute, .hljs-variable, .hljs-template-variable, .hljs-property, .hljs-params { color: #9cdcfe; }
        .hljs-symbol, .hljs-bullet, .hljs-selector-id, .hljs-selector-class { color: #d7ba7d; }
        .hljs-meta, .hljs-doctag { color: #569cd6; }
        .hljs-deletion { color: #f48771; }
        .hljs-addition { color: #4ec9b0; }
        .hljs-emphasis { font-style: italic; }
        .hljs-strong { font-weight: 700; }

        /* Resaltado de sintaxis en Modo Claro (alto contraste y nitidez) */
        html.light .hljs-keyword, html.light .hljs-selector-tag, html.light .hljs-tag, html.light .hljs-name, html.light .hljs-section { color: #d73a49; font-weight: 600; }
        html.light .hljs-string, html.light .hljs-regexp { color: #032f62; }
        html.light .hljs-comment, html.light .hljs-quote { color: #6a737d; font-style: italic; }
        html.light .hljs-number, html.light .hljs-literal { color: #005cc5; }
        html.light .hljs-title, html.light .hljs-title.function_ { color: #6f42c1; font-weight: 600; }
        html.light .hljs-type, html.light .hljs-class .hljs-title, html.light .hljs-built_in { color: #e36209; }
        html.light .hljs-attr, html.light .hljs-attribute, html.light .hljs-variable, html.light .hljs-template-variable, html.light .hljs-property, html.light .hljs-params { color: #24292e; }
        html.light .hljs-symbol, html.light .hljs-bullet, html.light .hljs-selector-id, html.light .hljs-selector-class { color: #22863a; }
        html.light .hljs-meta, html.light .hljs-doctag { color: #d73a49; }
        html.light .hljs-deletion { color: #b31d28; background-color: #ffeef0; }
        html.light .hljs-addition { color: #22863a; background-color: #f0fff4; }

        /* Tablas con scroll horizontal suave y sin corte de texto/código */
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-top: 1.5em;
            margin-bottom: 1.5em;
            width: 100%;
            max-width: 100%;
            min-width: 0;
            box-sizing: border-box;
            border-radius: var(--radius);
        }
        .table-responsive::-webkit-scrollbar {
            height: 6px;
        }
        .table-responsive::-webkit-scrollbar-track {
            background: transparent;
        }
        .table-responsive::-webkit-scrollbar-thumb {
            background: var(--secondary);
            border-radius: 9999px;
        }
        .table-responsive::-webkit-scrollbar-thumb:hover {
            background: var(--ring);
        }
        .prose table {
            width: max-content;
            min-width: 100%;
            border-collapse: collapse;
            font-size: 0.875em;
            line-height: 1.6;
            text-align: left;
        }
        .prose th {
            color: var(--p-headings);
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            padding: 0.55em 0.85em;
            border-bottom: 1px solid var(--p-th-border);
            white-space: nowrap;
        }
        .prose td {
            padding: 0.55em 0.85em;
            border-bottom: 1px solid var(--p-td-border);
            vertical-align: middle;
            white-space: nowrap;
        }
        .prose td code, .prose th code {
            white-space: nowrap !important;
            word-break: keep-all !important;
            overflow-wrap: normal !important;
        }
        .prose tbody tr:last-child td { border-bottom: none; }

        /* KaTeX Fórmulas */
        .katex-display {
            overflow-x: auto;
            overflow-y: hidden;
            padding: 0.4em 0;
            margin: 1.1em 0;
        }

        /* Botón texto uam.lol inferior derecho (sin fondo, sin borde, enlace puro) */
        .bottom-badge {
            position: fixed;
            bottom: 1rem;
            right: 1rem;
            z-index: 20;
            display: inline-block;
            font-size: 0.75rem;
            font-weight: 500;
            color: var(--muted-foreground);
            text-decoration: none;
            background: transparent !important;
            border: none !important;
            box-shadow: none !important;
            padding: 0;
            transition: color 0.15s ease;
        }
        .bottom-badge:hover {
            color: var(--foreground);
            text-decoration: underline;
        }

        /* Navegación anterior/siguiente inferior */
        .post-nav {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-top: 3.5rem;
        }
        .post-nav a {
            display: flex;
            flex-direction: column;
            gap: 4px;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 0.5rem;
            padding: 14px 16px;
            text-decoration: none;
            min-width: 0;
            transition: border-color 0.15s ease, background 0.15s ease;
        }
        .post-nav a:hover {
            background: var(--secondary);
            border-color: var(--ring);
        }
        .post-nav a.next {
            text-align: right;
            align-items: flex-end;
        }
        .nav-label {
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--muted-foreground);
        }
        .nav-title {
            font-size: 0.88rem;
            font-weight: 500;
            color: var(--foreground);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }

        /* 404 */
        .notfound { text-align:center; padding:90px 20px 70px; }
        .notfound .glyph { font-size:2.2rem; opacity:.85; margin-bottom:12px; }
        .notfound h1 { font-family:'Poppins',sans-serif; font-size:1.5rem; font-weight:600; margin-bottom:8px; }
        .notfound p { color:var(--muted-foreground); font-size:.9rem; margin-bottom:24px; }
        .btn-primary {
            display:inline-flex; align-items:center; gap:8px;
            background:var(--primary); color:var(--primary-foreground);
            border-radius:9999px; padding:8px 20px;
            font-size:.85rem; font-weight:550; text-decoration:none;
            transition:opacity .15s ease;
        }
        .btn-primary:hover { opacity:.85; }

        /* Footer */
        footer {
            border-top: 1px solid var(--border);
            padding: 20px 0 24px;
            margin-top: 3.5rem;
        }
        .foot-inner {
            max-width: 48rem;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }
        .foot-home {
            display: inline-flex;
            align-items: center;
            color: var(--muted-foreground);
            font-size: 0.8rem;
            font-weight: 500;
            text-decoration: none;
            transition: color 0.15s ease;
        }
        .foot-home:hover { color: var(--foreground); text-decoration: underline; }

        @media (max-width: 640px) {
            .toolbar-wrap { top: 0.65rem; }
            .post-nav { grid-template-columns: 1fr; }
            .post-nav a.next { text-align: left; align-items: flex-start; }
            .code-shell pre { font-size: 0.8rem; }
        }
    </style>
</head>
<body>

    <!-- Símbolos de banderas para el selector de idioma -->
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

    <!-- Barra de progreso superior -->
    <div id="progress" aria-hidden="true"></div>

    <div id="public-note-scroll-area">
        <!-- Texto limpio uam.lol inferior derecho -->
        <a class="bottom-badge" href="/" title="Ir a uam.lol">uam.lol</a>

        <div class="main-layout">
            <div class="content-box">
                <!-- Barra superior flotante estilo pill Notesh -->
                <div class="toolbar-wrap">
                    <div class="toolbar-pill">
                        <!-- Idioma -->
                        <div class="lang-dd" id="langDd">
                            <button type="button" class="tool-btn" id="langBtn" aria-haspopup="listbox" aria-expanded="false" onclick="toggleLangMenu(event)" aria-label="Idioma" title="Seleccionar idioma">
                                <svg viewBox="0 0 24 24"><path d="m5 8 6 6"/><path d="m4 14 6-6 2-3"/><path d="M2 5h12"/><path d="M7 2h1"/><path d="m22 22-5-10-5 10"/><path d="M14 18h6"/></svg>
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

                        <!-- Volver al Blog -->
                        <a class="tool-btn" href="/blog" aria-label="Volver al blog" title="Volver al blog">
                            <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/></svg>
                        </a>

                        <!-- Compartir publicación / Copiar enlace -->
                        <button class="tool-btn" id="copyLinkBtn" onclick="sharePost()" aria-label="Compartir publicación" title="Compartir publicación">
                            <svg viewBox="0 0 24 24"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"></line><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"></line></svg>
                        </button>

                        <!-- Cambiar tema Claro / Oscuro -->
                        <button class="tool-btn" onclick="toggleTheme()" aria-label="Cambiar tema" title="Cambiar tema">
                            <svg id="iconMoon" viewBox="0 0 24 24"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
                            <svg id="iconSun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>
                        </button>
                    </div>
                </div>

            <?php if ($post === null): ?>
                <div class="notfound">
                    <div class="glyph">✎</div>
                    <h1>Publicación no encontrada</h1>
                    <p>El artículo que buscas no existe o fue retirado.</p>
                    <a href="/blog" class="btn-primary">Ver todas las publicaciones</a>
                </div>
            <?php else: ?>

                <!-- Artículo con tipografía exacta Notesh prose -->
                <article class="prose" id="mdBody">
                    <?= $html ?>
                </article>

                <?php if ($prev !== null || $next !== null): ?>
                <nav class="post-nav">
                    <?php if ($prev !== null): ?>
                    <a href="/p/<?= e($prev['slug']) ?>">
                        <span class="nav-label">← Más reciente</span>
                        <span class="nav-title"><?= e($prev['title']) ?></span>
                    </a>
                    <?php else: ?><span></span><?php endif; ?>
                    <?php if ($next !== null): ?>
                    <a href="/p/<?= e($next['slug']) ?>" class="next">
                        <span class="nav-label">Más antiguo →</span>
                        <span class="nav-title"><?= e($next['title']) ?></span>
                    </a>
                    <?php endif; ?>
                </nav>
                <?php endif; ?>

            <?php endif; ?>

                <footer>
                    <div class="foot-inner">
                        <a href="/blog" class="foot-home">
                            <span>uam.lol/blog</span>
                        </a>
                    </div>
                </footer>

            </div>
        </div>
    </div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>
<script>
function toggleTheme() {
    var root = document.documentElement;
    var light = root.classList.contains('light');
    root.classList.toggle('light', !light);
    root.classList.toggle('dark', light);
    try { localStorage.setItem('lp-theme', light ? 'dark' : 'light'); } catch (e) {}
    var m = document.querySelector('meta[name="theme-color"]');
    if (m) m.setAttribute('content', light ? '#09090b' : '#ffffff');
}

function copyText(text, done) {
    var ok = false;
    function fallback() {
        try {
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.top = '-9999px';
            ta.style.left = '-9999px';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.focus();
            ta.select();
            ta.setSelectionRange(0, 99999);
            ok = document.execCommand('copy');
            document.body.removeChild(ta);
        } catch (e) {
            ok = false;
        }
        if (done) done(ok);
    }

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(function () {
            if (done) done(true);
        }).catch(function () {
            fallback();
        });
    } else {
        fallback();
    }
}

function sharePost() {
    var btn = document.getElementById('copyLinkBtn');
    var url = window.location.href;
    var title = document.title || 'uam.lol';

    function showSuccessFeedback() {
        if (!btn) return;
        var orig = btn.innerHTML;
        btn.innerHTML = '<svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg>';
        btn.setAttribute('title', '¡Enlace copiado!');
        setTimeout(function () {
            btn.innerHTML = orig;
            btn.setAttribute('title', 'Compartir publicación');
        }, 1800);
    }

    if (navigator.share) {
        navigator.share({
            title: title,
            url: url
        }).catch(function (err) {
            if (!err || err.name !== 'AbortError') {
                copyText(url, showSuccessFeedback);
            }
        });
    } else {
        copyText(url, showSuccessFeedback);
    }
}

function copyPostLink() {
    sharePost();
}

(function () {
    "use strict";

    // Barra de progreso de lectura
    var progress = document.getElementById('progress');
    if (progress) {
        window.addEventListener('scroll', function () {
            var doc = document.documentElement;
            var total = doc.scrollHeight - window.innerHeight;
            progress.style.width = (total > 0 ? Math.min(100, (window.scrollY / total) * 100) : 0) + '%';
        }, { passive: true });
    }

    var body = document.getElementById('mdBody');
    if (!body) return;

    // Configuración de bloques de código con botón flotante de copiar
    body.querySelectorAll('pre').forEach(function (pre) {
        var code = pre.querySelector('code');
        if (!code) return;

        var shell = document.createElement('div');
        shell.className = 'code-shell';

        var btn = document.createElement('button');
        btn.className = 'copy-code-btn';
        btn.type = 'button';
        btn.title = 'Copiar código';
        btn.innerHTML = '<svg viewBox="0 0 24 24"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg><span>Copiar</span>';
        
        btn.addEventListener('click', function () {
            copyText(code.innerText, function () {
                btn.classList.add('ok');
                btn.innerHTML = '<svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg><span>Copiado</span>';
                setTimeout(function () {
                    btn.classList.remove('ok');
                    btn.innerHTML = '<svg viewBox="0 0 24 24"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg><span>Copiar</span>';
                }, 1600);
            });
        });

        pre.parentNode.insertBefore(shell, pre);
        shell.appendChild(pre);
        shell.appendChild(btn);

        if (window.hljs) {
            try { hljs.highlightElement(code); } catch (e) {}
        }
    });

    // Código inline: click para copiar con efecto visual limpio
    body.addEventListener('click', function (ev) {
        var el = ev.target;
        if (!el || el.tagName !== 'CODE') return;
        if (el.closest('pre')) return;
        var text = el.innerText;
        copyText(text, function () {
            el.classList.add('flash');
            setTimeout(function () { el.classList.remove('flash'); }, 400);
        });
    });

    // Enlaces externos en nueva pestaña
    body.querySelectorAll('a[href^="http"]').forEach(function (a) {
        if (a.host !== window.location.host) {
            a.target = '_blank';
            a.rel = 'noopener noreferrer';
        }
    });

    // Renderizado de fórmulas KaTeX
    function initKatex() {
        if (window.renderMathInElement) {
            renderMathInElement(body, {
                delimiters: [
                    {left: '$$', right: '$$', display: true},
                    {left: '$', right: '$', display: false},
                    {left: '\\(', right: '\\)', display: false},
                    {left: '\\[', right: '\\]', display: true}
                ],
                throwOnError: false
            });
        } else {
            setTimeout(initKatex, 80);
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initKatex);
    } else {
        initKatex();
    }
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
