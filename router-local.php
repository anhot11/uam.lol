<?php
/**
 * ROUTER SOLO PARA PRUEBAS LOCALES (php -S)
 * Imita las reglas de .htaccess de producción. No hace falta subirlo al hosting.
 */
$uri = urldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

if ($uri === '' || $uri === '/') {
    return false;
}

// Lector bonito: /p/mi-articulo (también acepta el antiguo /post/)
if (preg_match('#^/(?:p|post)/([a-z0-9][a-z0-9_-]{0,79})/?$#', $uri, $m)) {
    $_GET['p'] = $m[1];
    require __DIR__ . '/post.php';
    return true;
}

// Bloquear acceso a los .md crudos y carpetas internas (igual que en producción)
if (preg_match('/\.(md|markdown)$/i', $uri) || preg_match('#^/(md|lib)(/|$)#', $uri)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo '403 Forbidden';
    return true;
}

// Sitemap dinámico
if ($uri === '/sitemap.xml') {
    require __DIR__ . '/sitemap.php';
    return true;
}

// Archivos estáticos reales (css, js, imágenes...) los sirve el servidor
$file = __DIR__ . $uri;
if (is_file($file)) {
    return false;
}

// Mapeo sin extensión: /blog → blog.php · /admin-md → admin-md.php
if (is_file($file . '.php')) {
    require $file . '.php';
    return true;
}
if (is_file($file . '.html')) {
    require $file . '.html';
    return true;
}

http_response_code(404);
echo '404 Not Found';
return true;
