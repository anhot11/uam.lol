<?php
/**
 * SITEMAP DINÁMICO — https://uam.lol/sitemap.xml
 * Incluye las páginas fijas + cada publicación .md automáticamente.
 * El .htaccess redirige /sitemap.xml aquí y genera el archivo estático.
 */
require_once __DIR__ . '/lib/md_common.php';

function md_build_sitemap_xml(): string {
    $today = date('Y-m-d');

    $staticPages = [
        ['loc' => 'https://uam.lol/',      'priority' => '1.0', 'changefreq' => 'weekly'],
        ['loc' => 'https://uam.lol/mcp',   'priority' => '0.9', 'changefreq' => 'weekly'],
        ['loc' => 'https://uam.lol/docs',  'priority' => '0.8', 'changefreq' => 'monthly'],
        ['loc' => 'https://uam.lol/blog',  'priority' => '0.9', 'changefreq' => 'daily'],
        ['loc' => 'https://uam.lol/china', 'priority' => '0.5', 'changefreq' => 'monthly'],
    ];

    $posts = md_all_posts();

    $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

    foreach ($staticPages as $p) {
        $xml .= "    <url>\n";
        $xml .= '        <loc>' . $p['loc'] . "</loc>\n";
        $xml .= '        <lastmod>' . $today . "</lastmod>\n";
        $xml .= '        <changefreq>' . $p['changefreq'] . "</changefreq>\n";
        $xml .= '        <priority>' . $p['priority'] . "</priority>\n";
        $xml .= "    </url>\n";
    }

    foreach ($posts as $post) {
        $xml .= "    <url>\n";
        $xml .= '        <loc>https://uam.lol/p/' . e($post['slug']) . "</loc>\n";
        $xml .= '        <lastmod>' . date('Y-m-d', $post['timestamp']) . "</lastmod>\n";
        $xml .= '        <changefreq>monthly</changefreq>' . "\n";
        $xml .= "        <priority>0.7</priority>\n";
        $xml .= "    </url>\n";
    }

    $xml .= '</urlset>';
    return $xml;
}

$xmlContent = md_build_sitemap_xml();

// Guardar sitemap.xml estático en disco para Google Search Console
@file_put_contents(__DIR__ . '/sitemap.xml', $xmlContent);

header('Content-Type: application/xml; charset=UTF-8');
echo $xmlContent;
