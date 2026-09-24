<?php
/**
 * Funciones compartidas del sistema de publicaciones Markdown de uam.lol
 * Usado por: blog.php, post.php, admin-md.php
 */

if (!defined('MD_DIR')) {
    define('MD_DIR', __DIR__ . '/../md');
    define('MD_DATA', __DIR__ . '/../data');
    define('MD_ATTEMPTS_FILE', MD_DATA . '/md_login_attempts.json');
    define('MD_TAGS_FILE', MD_DATA . '/md_tags_pool.json');
    define('MD_MAX_LOGIN_FAILS', 3);
    define('MD_LOGIN_BLOCK_SECONDS', 1800); // 30 minutos de bloqueo tras 3 intentos fallidos
}

/* =====================================================================
 * ALMACÉN DE PUBLICACIONES
 * ===================================================================== */

/** Valida un slug seguro (nombre de archivo sin extensión). */
function md_slug_valid(string $slug): bool {
    return (bool) preg_match('/^[a-z0-9][a-z0-9_-]{0,79}$/', $slug);
}

/** Convierte texto libre a slug seguro (minúsculas, sin acentos, guiones). */
function md_to_slug(string $text): string {
    $t = function_exists('iconv')
        ? @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text)
        : $text;
    if ($t === false || $t === null) $t = $text;
    $t = strtolower($t);
    $t = preg_replace('/[^a-z0-9]+/', '-', $t);
    $t = trim($t, '-');
    $t = substr($t, 0, 80);
    return $t === '' ? 'post-' . time() : $t;
}

/**
 * Parsea un archivo .md con front-matter opcional.
 * Formato soportado:
 *   ---
 *   title: Mi título
 *   description: Texto corto
 *   date: 2026-08-22 20:30
 *   tags: guia, tutorial
 *   ---
 *   cuerpo en markdown...
 */
function md_parse_post(string $path): ?array {
    $raw = @file_get_contents($path);
    if ($raw === false) return null;

    $title = '';
    $description = '';
    $date = '';
    $updatedRaw = '';
    $tagsRaw = '';
    $body = $raw;

    $icon = '';

    if (preg_match('/^---\r?\n(.*?)\r?\n---\r?\n?(.*)$/s', $raw, $m)) {
        foreach (explode("\n", $m[1]) as $line) {
            if (preg_match('/^([A-Za-z_-]+)\s*:\s*(.*)$/', trim($line), $k)) {
                $key = strtolower($k[1]);
                $val = trim($k[2]);
                if ($key === 'title') $title = $val;
                elseif ($key === 'description') $description = $val;
                elseif ($key === 'date') $date = $val;
                elseif ($key === 'updated') $updatedRaw = $val;
                elseif ($key === 'tags') $tagsRaw = $val;
                elseif ($key === 'icon') $icon = $val;
            }
        }
        $body = $m[2];
    }

    // Título por defecto: primer encabezado H1 del cuerpo o nombre del archivo
    if ($title === '' && preg_match('/^#\s+(.+)$/m', $body, $h)) {
        $title = trim(strip_tags(preg_replace('/[#*_`]/', '', $h[1])));
    }
    if ($title === '') {
        $title = ucfirst(basename($path, '.md'));
    }

    $tags = array_values(array_filter(array_map(function ($t) {
        return trim($t);
    }, explode(',', $tagsRaw))));

    $mtime = @filemtime($path) ?: time();
    $ts = $date !== '' ? strtotime($date) : false;
    $sortKey = $ts !== false ? $ts : $mtime;
    $updTs = $updatedRaw !== '' ? strtotime($updatedRaw) : false;

    return [
        'file'         => basename($path),
        'slug'         => basename($path, '.md'),
        'title'        => $title,
        'description'  => $description,
        'icon'         => $icon,
        'date'         => $date,
        'updated'      => $updatedRaw,
        'updated_ts'   => $updTs !== false ? $updTs : 0,
        'is_updated'   => $updTs !== false,
        'timestamp'    => $sortKey,
        'tags'         => $tags,
        'body'         => $body,
        'raw'          => $raw,
        'mtime'        => $mtime,
    ];
}

/** Lista todas las publicaciones ordenadas de más nueva a más vieja. */
function md_all_posts(): array {
    $posts = [];
    if (!is_dir(MD_DIR)) return $posts;
    foreach (glob(MD_DIR . '/*.md') as $f) {
        $p = md_parse_post($f);
        if ($p !== null && !isset($posts[$p['slug']])) $posts[$p['slug']] = $p;
    }
    usort($posts, function ($a, $b) {
        return $b['timestamp'] <=> $a['timestamp'];
    });
    return $posts;
}

/** Busca una publicación por slug. Devuelve null si no existe. */
function md_find_post(string $slug): ?array {
    if (!md_slug_valid($slug)) return null;
    $path = MD_DIR . '/' . $slug . '.md';
    if (!is_file($path)) return null;
    return md_parse_post($path);
}

/** Escribe una publicación de forma segura (atómica). */
function md_write_post(string $slug, string $content): bool {
    if (!md_slug_valid($slug)) return false;
    if (!is_dir(MD_DIR)) @mkdir(MD_DIR, 0755, true);
    $final = MD_DIR . '/' . $slug . '.md';
    $tmp = $final . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($tmp, $content, LOCK_EX) === false) return false;
    return @rename($tmp, $final);
}

/** Elimina una publicación. */
function md_delete_post(string $slug): bool {
    if (!md_slug_valid($slug)) return false;
    $path = MD_DIR . '/' . $slug . '.md';
    if (!is_file($path)) return false;
    return @unlink($path);
}

/* =====================================================================
 * ETIQUETAS PREGUARDADAS (pool global reutilizable)
 * ===================================================================== */

/** Devuelve el pool global de etiquetas guardadas. */
function md_tags_pool(): array {
    if (!file_exists(MD_TAGS_FILE)) return [];
    $data = json_decode((string) @file_get_contents(MD_TAGS_FILE), true);
    if (!is_array($data)) return [];
    return array_values(array_filter($data, 'is_string'));
}

/** Añade etiquetas al pool sin duplicados (insensible a mayúsculas). */
function md_tags_pool_add(array $tags): void {
    $clean = [];
    foreach ($tags as $t) {
        if (!is_string($t)) continue;
        $t = trim((string) preg_replace('/\s+/u', ' ', strip_tags($t)));
        if ($t !== '' && mb_strlen($t) <= 40) $clean[] = $t;
    }
    if (!$clean) return;
    if (!is_dir(MD_DATA)) @mkdir(MD_DATA, 0755, true);
    $pool = md_tags_pool();
    foreach ($clean as $t) {
        $exists = false;
        foreach ($pool as $p) {
            if (md_mb_lower($p) === md_mb_lower($t)) { $exists = true; break; }
        }
        if (!$exists) $pool[] = $t;
    }
    usort($pool, 'strnatcasecmp');
    @file_put_contents(MD_TAGS_FILE, json_encode(array_values($pool), JSON_UNESCAPED_UNICODE), LOCK_EX);
}

/** Sincroniza el pool con las etiquetas ya usadas en las publicaciones. */
function md_tags_sync_from_posts(): void {
    $all = [];
    foreach (glob(MD_DIR . '/*.md') ?: [] as $f) {
        $p = md_parse_post($f);
        if ($p !== null) {
            foreach ($p['tags'] as $t) $all[] = $t;
        }
    }
    if ($all) md_tags_pool_add($all);
}

/** Renderiza markdown a HTML escapando todo HTML crudo (anti-XSS) y protegiendo fórmulas matemáticas. */
function md_render(string $markdown): string {
    require_once __DIR__ . '/parsedown/Parsedown.php';
    static $pd = null;
    if ($pd === null) {
        $pd = new Parsedown();
        $pd->setSafeMode(true);
    }

    // 1. Proteger bloques de código (```...```) e inline code (`...`)
    $codeTokens = [];
    $markdown = preg_replace_callback('/(```[\s\S]*?```|`[^`\r\n]+`)/', function ($m) use (&$codeTokens) {
        $key = '%%CODE_PH_' . count($codeTokens) . '%%';
        $codeTokens[$key] = $m[0];
        return $key;
    }, $markdown);

    // 2. Proteger bloques matemáticos en bloque $$...$$
    $mathTokens = [];
    $markdown = preg_replace_callback('/\$\$([\s\S]*?)\$\$/', function ($m) use (&$mathTokens) {
        $key = '%%MATH_BLOCK_' . count($mathTokens) . '%%';
        $mathTokens[$key] = '$$' . $m[1] . '$$';
        return "\n\n" . $key . "\n\n";
    }, $markdown);

    // 3. Proteger expresiones matemáticas inline $...$
    $markdown = preg_replace_callback('/(?<!\\\\)\$([^\$\r\n]+?)(?<!\\\\)\$/', function ($m) use (&$mathTokens) {
        $key = '%%MATH_INL_' . count($mathTokens) . '%%';
        $mathTokens[$key] = '$' . $m[1] . '$';
        return $key;
    }, $markdown);

    // 4. Restaurar código antes de Parsedown
    if (!empty($codeTokens)) {
        $markdown = strtr($markdown, $codeTokens);
    }

    // 5. Renderizar markdown con Parsedown (SafeMode = true)
    $html = $pd->text($markdown);

    // 6. Restaurar fórmulas matemáticas con escape seguro
    if (!empty($mathTokens)) {
        $escapedMath = [];
        foreach ($mathTokens as $k => $v) {
            $escapedMath[$k] = htmlspecialchars($v, ENT_NOQUOTES, 'UTF-8');
        }
        $html = strtr($html, $escapedMath);
    }

    return $html;
}

/* =====================================================================
 * HELPERS DE PRESENTACIÓN
 * ===================================================================== */

/** Extrae un resumen plano del cuerpo markdown. */
function md_excerpt(string $body, int $len = 170): string {
    $t = preg_replace('/```.*?```/s', '', $body);
    $t = preg_replace('/`[^`]*`/', '', $t);
    $t = preg_replace('/^#{1,6}\s.*$/m', '', $t);
    $t = preg_replace('/!\[[^\]]*\]\([^)]*\)/', '', $t);
    $t = str_replace(['*', '_', '#', '>', '`'], '', $t);
    $t = trim((string) preg_replace('/\s+/u', ' ', $t));
    if (function_exists('mb_substr')) {
        return mb_strlen($t) > $len ? mb_substr($t, 0, $len) . '…' : $t;
    }
    return strlen($t) > $len ? substr($t, 0, $len) . '…' : $t;
}

/** Minutos estimados de lectura. */
function md_reading_minutes(string $body): int {
    $words = preg_split('/\s+/u', strip_tags($body), -1, PREG_SPLIT_NO_EMPTY);
    $n = is_array($words) ? count($words) : 0;
    return max(1, (int) ceil($n / 220));
}

/** Fecha en formato legible español. */
function md_fecha_es(int $ts, bool $withTime = true): string {
    $months = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $d = date('j', $ts) . ' de ' . $months[(int) date('n', $ts)] . ' de ' . date('Y', $ts);
    if ($withTime) $d .= ' · ' . date('H:i', $ts);
    return $d;
}

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

/** strtolower seguro con soporte UTF-8 si existe mbstring. */
function md_mb_lower(string $s): string {
    return function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
}

/* =====================================================================
 * SESIÓN / CSRF / AUTENTICACIÓN DEL PANEL
 * ===================================================================== */

function md_session_start(): void {
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
            || (!empty($_SERVER['HTTP_CF_VISITOR']) && strpos($_SERVER['HTTP_CF_VISITOR'], 'https') !== false);
        @session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => $isHttps,
        ]);
        session_name('MDADMIN');
        @session_start();
    }
    if (empty($_SESSION['md_csrf'])) {
        $_SESSION['md_csrf'] = bin2hex(random_bytes(16));
    }
}

function md_csrf_token(): string {
    md_session_start();
    return $_SESSION['md_csrf'];
}

function md_csrf_check(?string $token): bool {
    md_session_start();
    return isset($_SESSION['md_csrf']) && is_string($token) && hash_equals($_SESSION['md_csrf'], $token);
}

function md_admin_logged(): bool {
    md_session_start();
    if (empty($_SESSION['md_admin'])) return false;
    // Expiración de sesión por inactividad
    $ttl = defined('MD_SESSION_TTL') ? MD_SESSION_TTL : 14400;
    if (!isset($_SESSION['md_admin_time']) || (time() - (int) $_SESSION['md_admin_time']) > $ttl) {
        unset($_SESSION['md_admin'], $_SESSION['md_admin_time']);
        return false;
    }
    $_SESSION['md_admin_time'] = time();
    return true;
}

function md_admin_login(): void {
    md_session_start();
    session_regenerate_id(true);
    $_SESSION['md_admin'] = true;
    $_SESSION['md_admin_time'] = time();
}

function md_admin_logout(): void {
    md_session_start();
    unset($_SESSION['md_admin'], $_SESSION['md_admin_time']);
}

/* =====================================================================
 * RATE-LIMIT DE LOGIN POR IP (mismo espíritu que J.php)
 * ===================================================================== */

function md_client_ip(): string {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        return trim((string) $_SERVER['HTTP_CF_CONNECTING_IP']);
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($parts[0]);
    }
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
}

function md_attempts_load(): array {
    if (!is_dir(MD_DATA)) {
        @mkdir(MD_DATA, 0777, true);
    }
    if (!file_exists(MD_ATTEMPTS_FILE)) return [];
    $raw = @file_get_contents(MD_ATTEMPTS_FILE);
    if ($raw === false || trim($raw) === '') return [];
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function md_attempts_save(array $data): bool {
    if (!is_dir(MD_DATA)) {
        @mkdir(MD_DATA, 0777, true);
    }
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return (bool) @file_put_contents(MD_ATTEMPTS_FILE, $json, LOCK_EX);
}

/**
 * Comprueba si el acceso está bloqueado (por IP o globalmente tras 3 intentos).
 * Devuelve [bloqueado(bool), segundos_restantes(int), tipo(string)].
 */
function md_login_blocked(): array {
    $store = md_attempts_load();
    $now = time();

    // 1. Bloqueo Global para todos (permanente hasta borrado manual de md_login_attempts.json)
    $glob = $store['__global__'] ?? null;
    if ($glob && !empty($glob['blocked_until']) && $glob['blocked_until'] > $now) {
        return [true, 0, 'global'];
    }

    // 2. Bloqueo por IP específica
    $ip = md_client_ip();
    $rec = $store[$ip] ?? null;
    if ($rec && !empty($rec['blocked_until']) && $rec['blocked_until'] > $now) {
        return [true, 0, 'ip'];
    }

    return [false, 0, 'none'];
}

/**
 * Registra un intento fallido; bloquea el panel permanentemente para todos si llega a 3 fallos.
 * Devuelve [está_bloqueado_ahora(bool), intentos_restantes(int)].
 */
function md_login_fail(): array {
    $store = md_attempts_load();
    $ip = md_client_ip();

    // Fallos por IP
    $rec = $store[$ip] ?? ['fails' => 0, 'blocked_until' => 0];
    $rec['fails'] = (int) ($rec['fails'] ?? 0) + 1;
    $ipBlocked = false;
    if ($rec['fails'] >= MD_MAX_LOGIN_FAILS) {
        $rec['blocked_until'] = 2147483647; // Bloqueo indefinido hasta borrado manual
        $ipBlocked = true;
    }
    $store[$ip] = $rec;

    // Fallos Globales (bloquea el panel para todos permanentemente)
    $glob = $store['__global__'] ?? ['fails' => 0, 'blocked_until' => 0];
    $glob['fails'] = (int) ($glob['fails'] ?? 0) + 1;
    $globBlocked = false;
    if ($glob['fails'] >= MD_MAX_LOGIN_FAILS) {
        $glob['blocked_until'] = 2147483647; // Bloqueo indefinido hasta borrado manual
        $globBlocked = true;
    }
    $store['__global__'] = $glob;

    md_attempts_save($store);

    $isNowBlocked = ($ipBlocked || $globBlocked);
    $maxFails = max($rec['fails'], $glob['fails']);
    $remaining = max(0, MD_MAX_LOGIN_FAILS - $maxFails);

    return [$isNowBlocked, $remaining];
}

/** Limpia los fallos de la IP y el bloqueo global tras un login correcto. */
function md_login_reset(): void {
    $store = md_attempts_load();
    unset($store[md_client_ip()]);
    unset($store['__global__']);
    md_attempts_save($store);
}

/** Devuelve el icono visual de la publicación (por defecto /ayb-100.png). */
function md_post_icon(array $p): string {
    $icon = trim((string)($p['icon'] ?? ''));
    if ($icon !== '') {
        if (preg_match('/\.(png|jpg|jpeg|svg|webp|gif|ico)$/i', $icon) || strpos($icon, '/') !== false) {
            return '<img src="' . htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') . '" alt="Icon" class="card-icon-img" loading="lazy">';
        }
        if (mb_strlen($icon) <= 2) {
            return '<span>' . htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') . '</span>';
        }
        switch (strtolower($icon)) {
            case 'terminal':
            case 'code':
                return '<svg viewBox="0 0 24 24"><polyline points="4 17 10 11 4 5"/><line x1="12" x2="20" y1="19" y2="19"/></svg>';
            case 'game':
            case 'gamepad':
            case 'ue4':
                return '<svg viewBox="0 0 24 24"><line x1="6" x2="10" y1="12" y2="12"/><line x1="8" x2="8" y1="10" y2="14"/><line x1="15" x2="15.01" y1="13" y2="13"/><line x1="18" x2="18.01" y1="11" y2="11"/><rect width="20" height="12" x="2" y="6" rx="6"/></svg>';
            case 'cpu':
            case 'chip':
            case 'binary':
                return '<svg viewBox="0 0 24 24"><rect width="16" height="16" x="4" y="4" rx="2"/><rect width="6" height="6" x="9" y="9" rx="1"/><path d="M15 2v2"/><path d="M15 20v2"/><path d="M2 15h2"/><path d="M2 9h2"/><path d="M20 15h2"/><path d="M20 9h2"/><path d="M9 2v2"/><path d="M9 20v2"/></svg>';
            case 'shield':
            case 'security':
            case 'lock':
                return '<svg viewBox="0 0 24 24"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>';
            case 'sparkles':
            case 'ai':
            case 'ia':
            case 'star':
                return '<svg viewBox="0 0 24 24"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/></svg>';
            case 'book':
            case 'guide':
            case 'doc':
                return '<svg viewBox="0 0 24 24"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/><path d="M6 6h10"/><path d="M6 10h10"/></svg>';
        }
    }

    // Icono por defecto: /ayb-100.png
    return '<img src="/ayb-100.png" alt="Icon" class="card-icon-img" loading="lazy">';
}
