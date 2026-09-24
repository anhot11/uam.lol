<?php
/**
 * PANEL PRIVADO DE PUBLICACIÓN — uam.lol/admin-md
 * Solo el propietario (con contraseña) puede publicar, editar o borrar.
 */

// =====================================================================
// RESTRICCIÓN ESTRICTA DE USER-AGENT (solo navegadores autorizados)
// =====================================================================
$allowedUserAgents = [
    'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:153.0) Gecko/20100101 Firefox/153.0',
    'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Mobile Safari/537.36',
];
$currentUserAgent = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');

$isAllowedUa = in_array($currentUserAgent, $allowedUserAgents, true)
    || (stripos($currentUserAgent, 'Windows') !== false && (stripos($currentUserAgent, 'Firefox') !== false || stripos($currentUserAgent, 'Gecko') !== false))
    || (stripos($currentUserAgent, 'Android') !== false && (stripos($currentUserAgent, 'Chrome') !== false || stripos($currentUserAgent, 'Safari') !== false));

if (!$isAllowedUa) {
    header('Location: https://www.waterfox.com/support/server-not-found-connection-problem', true, 302);
    exit;
}

require_once __DIR__ . '/lib/md_common.php';
require_once __DIR__ . '/md-config8374920194726194821.php';

// Si está bloqueado y no hay sesión activa, responder 401 ultraligero (0 consumo de recursos)
list($isBlocked) = md_login_blocked();
if ($isBlocked && !md_admin_logged()) {
    http_response_code(401);
    header('Status: 401 Unauthorized');
    header('Content-Type: text/plain; charset=UTF-8');
    echo '401 Unauthorized';
    exit;
}

$selfFile = basename(__FILE__);
$selfUrl  = strtok((string) ($_SERVER['REQUEST_URI'] ?? $selfFile), '?');

define('MD_SESSION_TTL', 14400); // 4 horas de sesión
define('MD_UPLOAD_MAX_BYTES', 409600);
define('MD_DEFAULT_PASS', 'uamlol-CAMBIA-ESTO-2026');

md_session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

$error = '';
$notice = '';

/* =====================================================================
 * ACCIONES POST
 * ===================================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    /* ---------- LOGIN ---------- */
    if ($action === 'login') {
        $rawPass = isset($_POST['password']) ? (string) $_POST['password'] : '';
        $pass    = trim(preg_replace('/^[\s\p{Z}\p{C}]+|[\s\p{Z}\p{C}]+$/u', '', $rawPass));
        $stored  = defined('ADMIN_PASSWORD') ? (string) ADMIN_PASSWORD : '';

        if ($pass === '') {
            $error = 'Por favor, introduce tu contraseña.';
        } else {
            $ok = false;
            if ($stored !== '') {
                if (preg_match('/^\$2[aby]\$/', $stored)) {
                    $ok = password_verify($pass, $stored);
                }
                if (!$ok && strlen($stored) === 64 && ctype_xdigit($stored)) {
                    $ok = hash_equals($stored, hash('sha256', $pass));
                }
                if (!$ok) {
                    $ok = hash_equals($stored, $pass);
                }
            }

            if ($ok) {
                md_login_reset();
                md_admin_login();
                header('Location: ' . $selfUrl . '?msg=welcome');
                exit;
            }
            list($nowBlocked, $left) = md_login_fail();
            if ($nowBlocked) {
                http_response_code(401);
                header('Status: 401 Unauthorized');
                header('Content-Type: text/plain; charset=UTF-8');
                echo '401 Unauthorized';
                exit;
            }
            header('Location: ' . $selfUrl . '?error=badpass&left=' . (int)$left);
            exit;
        }
    }

    /* ---------- LOGOUT ---------- */
    elseif ($action === 'logout') {
        if (md_csrf_check($_POST['csrf'] ?? null)) {
            md_admin_logout();
        }
        header('Location: ' . $selfUrl . '?msg=bye');
        exit;
    }

    /* Resto de acciones requieren sesión válida */
    elseif (!md_admin_logged()) {
        $error = 'Tu sesión expiró. Vuelve a iniciar sesión.';
    } elseif (!md_csrf_check($_POST['csrf'] ?? null)) {
        $error = 'Token CSRF inválido. Recarga la página.';
    } else {

        /* ---------- GUARDAR ---------- */
        if ($action === 'save') {
            $titleInput  = trim((string) ($_POST['title'] ?? ''));
            $title       = $titleInput;
            $description = trim(preg_replace('/\s+/u', ' ', (string) ($_POST['description'] ?? '')));
            $icon        = trim((string) ($_POST['icon'] ?? ''));
            $dateRaw     = trim((string) ($_POST['date'] ?? ''));
            $tagsRaw     = trim((string) ($_POST['tags'] ?? ''));
            $content     = (string) ($_POST['content'] ?? '');
            $slugInput   = strtolower(trim((string) ($_POST['slug'] ?? '')));
            $originalSlug= trim((string) ($_POST['original_slug'] ?? ''));

            // Sin título manual: derivarlo del primer encabezado o primera línea del Markdown
            if ($title === '') {
                $probe = ltrim($content);
                if (preg_match('/^---\r?\n.*?\r?\n---\r?\n?(.*)$/s', $probe, $stripFm)) {
                    $probe = ltrim($stripFm[1]);
                }
                if (preg_match('/^\s{0,3}#{1,6}\s+(.+)$/m', $probe, $h)) {
                    $title = trim((string) preg_replace('/[#*_`]/', '', $h[1]));
                } elseif (preg_match('/^(.+)$/m', $probe, $l)) {
                    $title = trim((string) preg_replace('/[#*_`]/', '', trim($l[1])));
                }
                $title = function_exists('mb_substr') ? mb_substr($title, 0, 200) : substr($title, 0, 200);
            }

            if ($title === '') {
                $error = 'Escribe un título, o pon un encabezado # como primera línea del contenido.';
            } elseif (strpos($content, "\0") !== false) {
                $error = 'El contenido contiene caracteres no válidos.';
            } else {
                $slug = $slugInput !== '' ? preg_replace('/[^a-z0-9_-]/', '', $slugInput) : md_to_slug($title);
                if (substr($slug, -1) === '-') $slug = rtrim($slug, '-');
                if (!md_slug_valid($slug)) {
                    $error = 'El identificador (slug) solo admite minúsculas, números, guiones y guiones bajos.';
                } else {
                    // Reglas anti-sobrescritura accidental
                    $exists = is_file(MD_DIR . '/' . $slug . '.md');
                    if ($exists && $slug !== $originalSlug) {
                        $error = 'Ya existe una publicación con ese identificador. Elige otro.';
                    } else {
                        // ¿Es una edición de una publicación ya existente?
                        $isEdit = $originalSlug !== '' && is_file(MD_DIR . '/' . $originalSlug . '.md');

                        // Fecha: si es nuevo post o no se especifica, toma automáticamente la fecha y hora actual
                        $date = '';
                        if ($dateRaw !== '') {
                            $dateNorm = str_replace('T', ' ', $dateRaw);
                            if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}/', $dateNorm)) {
                                $ts = strtotime($dateNorm);
                                $date = $ts !== false ? date('Y-m-d H:i', $ts) : '';
                            }
                        }
                        if ($date === '' || !$isEdit) {
                            $date = date('Y-m-d H:i');
                        }

                        $tagsClean = implode(', ', array_values(array_filter(array_map('trim', explode(',', $tagsRaw)))));

                        // El front-matter siempre lo genera el panel a partir de los campos.
                        // Si el cuerpo pegado trae su propia cabecera ---, se descarta para evitar duplicados.
                        $bodyContent = ltrim($content);
                        if (preg_match('/^---\r?\n.*?\r?\n---\r?\n?(.*)$/s', $bodyContent, $fmStrip)) {
                            $bodyContent = ltrim($fmStrip[1]);
                        }

                        // Si no hay título manual, no se escribe en el front-matter:
                        // el blog usará automáticamente el primer encabezado del Markdown,
                        // así editar el # cambia el título sin tocar más nada.
                        $fm  = "---\n";
                        if ($titleInput !== '') $fm .= "title: " . str_replace(["\r", "\n"], ' ', $title) . "\n";
                        if ($description !== '') $fm .= "description: " . str_replace(["\r", "\n"], ' ', $description) . "\n";
                        if ($icon !== '') $fm .= "icon: " . str_replace(["\r", "\n"], ' ', $icon) . "\n";
                        $fm .= "date: " . $date . "\n";
                        if ($isEdit) $fm .= "updated: " . date('Y-m-d H:i') . "\n";
                        if ($tagsClean !== '') $fm .= "tags: " . str_replace(["\r", "\n"], ' ', $tagsClean) . "\n";
                        $fm .= "---\n\n";

                        $final = $fm . $bodyContent;

                        if (md_write_post($slug, $final)) {
                            // Guardar las etiquetas usadas en el pool global para reutilizarlas
                            if ($tagsClean !== '') {
                                md_tags_pool_add(explode(',', $tagsClean));
                            }
                            // Si se renombró, borrar el archivo antiguo
                            if ($originalSlug !== '' && $originalSlug !== $slug) {
                                md_delete_post($originalSlug);
                            }
                            header('Location: ' . $selfUrl . '?edit=' . urlencode($slug) . '&msg=saved');
                            exit;
                        }
                        $error = 'No se pudo escribir el archivo en el servidor (revisa permisos de la carpeta md/).';
                    }
                }
            }

            // Rehidratar formulario si hubo error
            $form = [
                'title' => $title, 'description' => $description, 'icon' => $icon, 'tags' => $tagsRaw,
                'content' => $content, 'slug' => $slugInput, 'original_slug' => $originalSlug,
                'date_raw' => $dateRaw,
            ];
        }

        /* ---------- BORRAR ---------- */
        if ($action === 'delete') {
            $slug = trim((string) ($_POST['slug'] ?? ''));
            if (md_delete_post($slug)) {
                header('Location: ' . $selfUrl . '?msg=deleted');
                exit;
            }
            $error = 'No se pudo eliminar la publicación.';
        }

        /* ---------- SUBIR ARCHIVO .MD ---------- */
        if ($action === 'upload') {
            $f = $_FILES['mdfile'] ?? null;
            if (!$f || !is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                $error = 'No se recibió ningún archivo válido.';
            } elseif ($f['size'] > MD_UPLOAD_MAX_BYTES) {
                $error = 'El archivo supera el límite de 400 KB.';
            } else {
                $origName = basename((string) $f['name']);
                $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                if (!in_array($ext, ['md', 'markdown'], true)) {
                    $error = 'Solo se admiten archivos .md o .markdown.';
                } else {
                    $contentUp = (string) file_get_contents($f['tmp_name']);
                    if (strpos($contentUp, "\0") !== false) {
                        $error = 'El archivo parece binario, no markdown válido.';
                    } else {
                        $baseSlug = md_to_slug(pathinfo($origName, PATHINFO_FILENAME));
                        $slug = $baseSlug;
                        $n = 2;
                        while (is_file(MD_DIR . '/' . $slug . '.md')) {
                            $slug = $baseSlug . '-' . $n;
                            $n++;
                        }
                        if (md_write_post($slug, $contentUp)) {
                            header('Location: ' . $selfUrl . '?edit=' . urlencode($slug) . '&msg=uploaded');
                            exit;
                        }
                        $error = 'No se pudo guardar el archivo subido (permisos).';
                    }
                }
            }
        }
    }
}

/* =====================================================================
 * ESTADO DE LA PÁGINA
 * ===================================================================== */

$logged = md_admin_logged();
$csrf = md_csrf_token();
$msg = $_GET['msg'] ?? '';
$editingSlug = isset($_GET['edit']) ? trim((string) $_GET['edit']) : '';
$isNew = ($editingSlug === '' || $editingSlug === 'new');

$form = [
    'title' => '', 'description' => '', 'icon' => '', 'tags' => '', 'content' => '',
    'slug' => '', 'original_slug' => '', 'date_raw' => date('Y-m-d\TH:i'),
];

if ($logged && !$isNew && $editingSlug !== '') {
    $existing = md_find_post($editingSlug);
    if ($existing !== null) {
        $form['title'] = $existing['title'];
        $form['description'] = $existing['description'];
        $form['icon'] = $existing['icon'] ?? '';
        $form['tags'] = implode(', ', $existing['tags']);
        $form['slug'] = $existing['slug'];
        $form['original_slug'] = $existing['slug'];
        $form['date_raw'] = date('Y-m-d\TH:i', $existing['timestamp']);
        $form['content'] = $existing['body'];
    } else {
        $notice = 'La publicación solicitada no existe.';
        $isNew = true;
    }
}

$errCode = $_GET['error'] ?? '';
if ($errCode === 'badpass') {
    $left = max(1, (int)($_GET['left'] ?? 1));
    $error = 'Contraseña incorrecta. Te quedan ' . $left . ' intento(s) antes del bloqueo permanente.';
}

if ($msg === 'welcome') $notice = 'Sesión iniciada. ¡Bienvenido!';
elseif ($msg === 'bye') $notice = 'Sesión cerrada correctamente.';
elseif ($msg === 'saved') $notice = 'Publicación guardada correctamente.';
elseif ($msg === 'deleted') $notice = 'Publicación eliminada.';
elseif ($msg === 'uploaded') $notice = 'Archivo subido y cargado en el editor.';

$allPosts = $logged ? md_all_posts() : [];
$tagsPool = [];
if ($logged) {
    md_tags_sync_from_posts();
    $tagsPool = md_tags_pool();
}
$usingDefaultPass = (defined('ADMIN_PASSWORD') && ADMIN_PASSWORD === MD_DEFAULT_PASS);
$isBlocked = false;
$blockWait = 0;
if (!$logged) {
    list($isBlocked, $blockWait, $bType) = md_login_blocked();
    if ($isBlocked && $error === '') {
        $error = "Acceso bloqueado permanentemente tras 3 intentos fallidos. Se requiere desbloqueo manual desde el servidor.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>Panel de Publicación | uam.lol</title>
    <meta name="theme-color" content="#04070c">
    <meta name="color-scheme" content="dark">
    <link rel="icon" type="image/x-icon" href="favicon.ico?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&family=Space+Grotesk:wght@600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-base: #04070c;
            --bg-card: rgba(11, 18, 30, 0.85);
            --border-subtle: rgba(255, 255, 255, 0.08);
            --text-primary: #f8fafc;
            --text-secondary: #94a3b8;
            --text-tertiary: #64748b;
            --cyan: #00f0ff;
            --purple: #a855f7;
            --emerald: #10b981;
            --red: #ef4444;
            --font-head: 'Space Grotesk', sans-serif;
            --font-main: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            --font-mono: 'Fira Code', monospace;
            --radius-lg: 18px;
            --radius-md: 12px;
            --radius-sm: 8px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background-color: var(--bg-base);
            color: var(--text-primary);
            font-family: var(--font-main);
            line-height: 1.6;
            min-height: 100vh;
            background-image:
                radial-gradient(ellipse 90% 55% at 50% -12%, rgba(0, 240, 255, 0.09), transparent 65%),
                radial-gradient(ellipse 55% 45% at 105% 18%, rgba(168, 85, 247, 0.07), transparent 60%),
                linear-gradient(rgba(255, 255, 255, 0.018) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.018) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 42px 42px, 42px 42px;
        }

        ::selection { background: rgba(0, 240, 255, 0.28); color: #fff; }
        ::-webkit-scrollbar { width: 10px; height: 10px; }
        ::-webkit-scrollbar-track { background: #04070c; }
        ::-webkit-scrollbar-thumb { background: linear-gradient(180deg, #0e7490, #7c3aed); border-radius: 8px; border: 2px solid #04070c; }
        :focus-visible { outline: 2px solid var(--cyan); outline-offset: 2px; border-radius: 4px; }

        .container { max-width: 1240px; margin: 0 auto; padding: 0 24px; }

        /* Header */
        .topbar {
            position: sticky; top: 0; z-index: 100;
            background: rgba(4, 7, 12, 0.92);
            -webkit-backdrop-filter: blur(20px);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border-subtle);
        }
        .topbar-inner { display: flex; align-items: center; justify-content: space-between; padding: 14px 0; gap: 14px; flex-wrap: wrap; }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--text-primary); }
        .brand-icon-box {
            width: 32px; height: 32px;
            background: linear-gradient(135deg, rgba(0, 240, 255, 0.25), rgba(168, 85, 247, 0.25));
            border: 1px solid var(--cyan);
            border-radius: var(--radius-sm);
            display: flex; align-items: center; justify-content: center;
            overflow: hidden;
        }
        .brand-icon-box img { width: 100%; height: 100%; object-fit: cover; }
        .brand-text { font-family: var(--font-head); font-size: 1.05rem; font-weight: 800; letter-spacing: -0.5px; }
        .brand-text span { color: #a855f7; }
        .badge-admin {
            font-size: 0.62rem; font-weight: 800; letter-spacing: 1.5px;
            text-transform: uppercase; color: var(--emerald);
            border: 1px solid rgba(16, 185, 129, 0.4);
            background: rgba(16, 185, 129, 0.08);
            padding: 3px 9px; border-radius: 999px;
        }
        .topbar-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }

        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 7px;
            padding: 9px 18px;
            border-radius: var(--radius-sm);
            font-family: var(--font-main);
            font-size: 0.84rem;
            font-weight: 800;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
            border: 1px solid var(--border-subtle);
            background: rgba(255, 255, 255, 0.04);
            color: var(--text-secondary);
        }
        .btn:hover { color: var(--cyan); border-color: var(--cyan); box-shadow: 0 0 12px rgba(0, 240, 255, 0.25); transform: translateY(-1px); }
        .btn.primary {
            background: linear-gradient(135deg, rgba(0, 240, 255, 0.2), rgba(168, 85, 247, 0.2));
            border-color: var(--cyan);
            color: var(--cyan);
        }
        .btn.primary:hover { box-shadow: 0 0 22px rgba(0, 240, 255, 0.4); }
        .btn.danger { border-color: rgba(239, 68, 68, 0.5); color: var(--red); }
        .btn.danger:hover { background: rgba(239, 68, 68, 0.12); box-shadow: 0 0 14px rgba(239, 68, 68, 0.3); }
        .btn.small { padding: 5px 12px; font-size: 0.74rem; }

        /* Login */
        .login-wrap { min-height: calc(100vh - 61px); display: flex; align-items: center; justify-content: center; padding: 30px 16px; }
        .login-card {
            width: 100%; max-width: 400px;
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-lg);
            padding: 38px 32px;
            text-align: center;
            position: relative;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5), 0 0 30px rgba(0, 240, 255, 0.05);
        }
        .login-logo {
            width: 64px; height: 64px;
            margin: 0 auto 18px;
            border-radius: 16px;
            object-fit: cover;
            border: 1px solid var(--cyan);
            box-shadow: 0 0 22px rgba(0, 240, 255, 0.35);
            display: block;
        }
        .login-card h1 { font-family: var(--font-head); font-size: 1.35rem; font-weight: 900; color: #fff; margin-bottom: 6px; }
        .login-card p.sub { color: var(--text-secondary); font-size: 0.86rem; margin-bottom: 24px; }

        label.field-label {
            display: block;
            text-align: left;
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            color: var(--cyan);
            font-family: var(--font-head);
            margin-bottom: 6px;
        }
        input[type="password"], input[type="text"], input[type="url"], input[type="datetime-local"], textarea, select {
            width: 100%;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-sm);
            color: var(--text-primary);
            padding: 11px 13px;
            font-family: var(--font-main);
            font-size: 0.92rem;
            outline: none;
            transition: all 0.2s;
        }
        input:focus, textarea:focus {
            border-color: var(--cyan);
            box-shadow: 0 0 0 3px rgba(0, 240, 255, 0.1);
        }
        .login-card input[type="password"] { text-align: center; letter-spacing: 3px; font-size: 1rem; margin-bottom: 18px; }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.45);
            color: #fca5a5;
            padding: 10px 14px;
            border-radius: var(--radius-sm);
            font-size: 0.84rem;
            margin-bottom: 16px;
            text-align: left;
        }
        .alert-ok {
            background: rgba(16, 185, 129, 0.09);
            border: 1px solid rgba(16, 185, 129, 0.4);
            color: #6ee7b7;
            padding: 10px 14px;
            border-radius: var(--radius-sm);
            font-size: 0.84rem;
            margin-bottom: 16px;
            text-align: left;
        }
        .warn-banner {
            background: rgba(245, 158, 11, 0.09);
            border: 1px solid rgba(245, 158, 11, 0.45);
            color: #fcd34d;
            padding: 10px 14px;
            border-radius: var(--radius-sm);
            font-size: 0.8rem;
            margin-bottom: 20px;
        }
        .hint { color: var(--text-tertiary); font-size: 0.72rem; margin-top: 16px; line-height: 1.5; }
        .hint code { font-family: var(--font-mono); color: var(--text-secondary); background: rgba(255,255,255,0.05); padding: 1px 5px; border-radius: 4px; }

        /* Panel layout */
        .panel-layout {
            display: grid;
            grid-template-columns: 320px minmax(0, 1fr);
            gap: 22px;
            padding: 26px 0 70px;
            align-items: start;
        }

        .side-col { display: flex; flex-direction: column; gap: 16px; }

        .panel-card {
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-md);
            padding: 18px;
        }
        .side-title {
            font-size: 0.7rem; font-weight: 800;
            text-transform: uppercase; letter-spacing: 1.5px;
            color: var(--cyan); font-family: var(--font-head);
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 12px;
        }
        .side-title .count {
            background: rgba(0, 240, 255, 0.1);
            border: 1px solid rgba(0, 240, 255, 0.35);
            color: var(--cyan);
            padding: 1px 8px; border-radius: 999px; font-size: 0.66rem;
        }

        .post-list { list-style: none; display: flex; flex-direction: column; gap: 6px; max-height: 420px; overflow-y: auto; }
        .post-item {
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
            padding: 9px 11px;
            border-radius: var(--radius-sm);
            border: 1px solid transparent;
            transition: all 0.15s;
        }
        .post-item:hover { background: rgba(0, 240, 255, 0.06); }
        .post-item.active { background: rgba(0, 240, 255, 0.1); border-color: rgba(0, 240, 255, 0.35); }
        .post-item .pi-info { min-width: 0; flex: 1; text-decoration: none; color: inherit; }
        .post-item .pi-title {
            display: block;
            font-size: 0.82rem; font-weight: 700; color: var(--text-primary);
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .post-item:hover .pi-title { color: var(--cyan); }
        .post-item .pi-date { font-size: 0.66rem; color: var(--text-tertiary); font-weight: 600; }
        .post-item form { flex-shrink: 0; }

        .dropzone {
            border: 1.5px dashed rgba(0, 240, 255, 0.35);
            border-radius: var(--radius-md);
            padding: 18px 12px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
            color: var(--text-secondary);
            font-size: 0.8rem;
            display: block;
        }
        .dropzone:hover, .dropzone.dragover {
            border-color: var(--cyan);
            background: rgba(0, 240, 255, 0.05);
            color: var(--cyan);
        }
        .dropzone strong { color: var(--cyan); }
        .dropzone input[type="file"] { display: none; }

        /* Editor */
        .editor-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .editor-field { display: flex; flex-direction: column; gap: 6px; }
        .editor-field.full { grid-column: 1 / -1; }
        .field-hint { font-size: 0.68rem; color: var(--text-tertiary); }
        .input-row { display: flex; gap: 8px; }
        .input-row input { flex: 1; min-width: 0; }

        #contentArea {
            font-family: var(--font-mono);
            font-size: 0.85rem;
            line-height: 1.65;
            min-height: 52vh;
            resize: vertical;
            tab-size: 4;
        }

        .editor-toolbar {
            display: flex; align-items: center; justify-content: space-between;
            flex-wrap: wrap; gap: 10px;
            margin-top: 16px;
        }
        .char-count { font-size: 0.72rem; color: var(--text-tertiary); font-family: var(--font-mono); }
        .toolbar-actions { display: flex; gap: 8px; flex-wrap: wrap; }

        /* Pool de etiquetas preguardadas */
        .tag-pool { display:flex; flex-wrap:wrap; gap:6px; margin-top:8px; }
        .tag-pool:empty { display:none; }
        .tag-chip {
            font-family: var(--font-main);
            font-size:0.7rem; font-weight:700; cursor:pointer;
            padding:3px 11px; border-radius:999px;
            border:1px solid var(--border-subtle);
            background:rgba(255,255,255,0.04); color:var(--text-secondary);
            transition:all 0.15s; user-select:none; line-height:1.5;
        }
        .tag-chip:hover { border-color:var(--cyan); color:var(--cyan); transform:translateY(-1px); }
        .tag-chip.active { background:rgba(0,240,255,0.14); border-color:var(--cyan); color:var(--cyan); }
        .pool-empty { font-size:0.68rem; color:var(--text-tertiary); }

        /* Toast */
        .toast-msg {
            position: fixed;
            bottom: 24px; left: 50%;
            transform: translate(-50%, 120px);
            background: var(--cyan);
            color: #000;
            padding: 11px 22px;
            border-radius: var(--radius-sm);
            font-weight: 800;
            font-size: 0.84rem;
            box-shadow: 0 0 24px rgba(0, 240, 255, 0.55);
            opacity: 0;
            transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
            z-index: 1000;
            pointer-events: none;
        }
        .toast-msg.visible { transform: translate(-50%, 0); opacity: 1; }

        /* Responsive Mobile Layout & Touch Experience */
        .md-tools-bar {
            display: flex;
            align-items: center;
            gap: 4px;
            overflow-x: auto;
            padding: 6px 6px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-sm) var(--radius-sm) 0 0;
            border-bottom: none;
            -webkit-overflow-scrolling: touch;
        }
        .md-tools-bar::-webkit-scrollbar { height: 3px; }
        .md-tools-bar::-webkit-scrollbar-thumb { background: rgba(0, 240, 255, 0.3); border-radius: 4px; }
        .md-tool-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 5px 10px;
            min-height: 30px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 6px;
            color: var(--text-secondary);
            font-family: var(--font-mono);
            font-size: 0.76rem;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            flex-shrink: 0;
            user-select: none;
            transition: all 0.15s;
        }
        .md-tool-btn:hover, .md-tool-btn:active {
            background: rgba(0, 240, 255, 0.15);
            border-color: var(--cyan);
            color: var(--cyan);
        }
        #contentArea {
            border-top-left-radius: 0;
            border-top-right-radius: 0;
        }

        @media (max-width: 900px) {
            .panel-layout {
                display: flex;
                flex-direction: column;
                gap: 18px;
                padding: 16px 0 60px;
            }
            #editorCard { order: 1; width: 100%; }
            .side-col { order: 2; width: 100%; }
            .post-list { max-height: 280px; }
            .editor-grid { grid-template-columns: 1fr; gap: 12px; }
        }
        @media (max-width: 600px) {
            .container { padding: 0 10px; }
            .topbar-inner { padding: 10px 0; gap: 8px; }
            .topbar-actions { gap: 6px; }
            .topbar-actions .btn { padding: 6px 10px; font-size: 0.74rem; min-height: 34px; }
            .badge-admin { display: none; }
            .panel-card { padding: 14px 12px; border-radius: 14px; }
            input[type="text"], input[type="datetime-local"], textarea, select {
                font-size: 16px !important; /* Evita zoom automático en Safari y Android */
                padding: 10px 12px;
            }
            #contentArea {
                min-height: 48vh;
                font-size: 15px !important;
            }
            .btn {
                min-height: 42px;
            }
            .btn.small {
                min-height: 34px;
            }
            .editor-toolbar {
                position: sticky;
                bottom: 0;
                background: rgba(4, 7, 12, 0.96);
                -webkit-backdrop-filter: blur(16px);
                backdrop-filter: blur(16px);
                border-top: 1px solid rgba(0, 240, 255, 0.25);
                box-shadow: 0 -8px 24px rgba(0, 0, 0, 0.45);
                padding: 10px 12px calc(10px + env(safe-area-inset-bottom));
                margin: 16px -12px -14px;
                border-radius: 0 0 14px 14px;
                z-index: 40;
            }
            .toolbar-actions {
                width: 100%;
                display: flex;
                gap: 8px;
            }
            .toolbar-actions .btn.primary {
                flex: 2;
                font-size: 0.92rem;
            }
            .toolbar-actions .btn:not(.primary) {
                flex: 1;
            }
            .toast-msg {
                width: calc(100% - 24px);
                text-align: center;
                bottom: 74px;
            }
        }
    </style>
</head>
<body>

<header class="topbar">
    <div class="container topbar-inner">
        <div style="display:flex;align-items:center;gap:12px;">
            <a href="blog.php" class="brand">
                <div class="brand-icon-box" style="display:flex;align-items:center;justify-content:center;font-family:'Space Grotesk',sans-serif;font-weight:800;font-size:1rem;color:#fff;">L</div>
                <div class="brand-text">linx posts</div>
            </a>
            <?php if ($logged): ?><span class="badge-admin">Panel privado</span><?php endif; ?>
        </div>
        <?php if ($logged): ?>
        <div class="topbar-actions">
            <a href="blog.php" class="btn small">Ver blog</a>
            <form method="post" action="" style="display:inline;">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="logout">
                <button type="submit" class="btn small danger">Cerrar sesión</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</header>

<?php if (!$logged): ?>

    <!-- ==================== LOGIN ==================== -->
    <div class="login-wrap">
        <div class="login-card glow-panel" style="position:relative;">
            <img src="icono-512.jpg?v=2" alt="Logo" class="login-logo">
            <h1>Panel de Publicación</h1>
            <p class="sub">Área restringida · Introduce tu contraseña para gestionar las publicaciones.</p>

            <?php if ($error): ?><div class="alert-error"><?= e($error) ?></div><?php endif; ?>
            <?php if ($notice): ?><div class="alert-ok"><?= e($notice) ?></div><?php endif; ?>

            <form method="post" action="" autocomplete="off">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="login">
                <label for="password" class="field-label" style="margin-bottom:8px;">Contraseña</label>
                <input type="password" id="password" name="password" autocomplete="new-password" <?= $isBlocked ? 'disabled' : 'required autofocus' ?> placeholder="••••••••••">
                <button type="submit" class="btn primary" style="width:100%;<?= $isBlocked ? 'opacity:0.5;cursor:not-allowed;' : '' ?>" <?= $isBlocked ? 'disabled' : '' ?>><?= $isBlocked ? 'Acceso Bloqueado' : 'Entrar al panel' ?></button>
            </form>

            <p class="hint">Área protegida por cifrado y límite de intentos.</p>
        </div>
    </div>

<?php else: ?>

    <!-- ==================== PANEL ==================== -->
    <div class="container">

        <?php if ($usingDefaultPass): ?>
            <div class="warn-banner" style="margin-top:20px;">
                ⚠️ Estás usando la contraseña por defecto.
                <strong>Cámbiala en tu archivo de configuración privado</strong>.
            </div>
        <?php endif; ?>

        <?php if ($error && $logged): ?><div class="alert-error" style="margin-top:20px;">⚠️ <?= e($error) ?></div><?php endif; ?>

        <div class="panel-layout">

            <!-- Columna lateral -->
            <div class="side-col">

                <!-- Subir archivo -->
                <form class="panel-card" method="post" action="" enctype="multipart/form-data" id="uploadForm">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="action" value="upload">
                    <span class="side-title">Subir archivo .md</span>
                    <label class="dropzone" id="dropzone" for="mdfileInput">
                        📄 Arrastra aquí tu <strong>.md</strong><br>o haz clic para seleccionarlo
                        <input type="file" id="mdfileInput" name="mdfile" accept=".md,.markdown,text/markdown,text/plain">
                    </label>
                </form>

                <!-- Lista de publicaciones -->
                <div class="panel-card">
                    <span class="side-title">
                        Publicaciones
                        <span class="count"><?= count($allPosts) ?></span>
                    </span>
                    <?php if (empty($allPosts)): ?>
                        <p style="color:var(--text-tertiary);font-size:0.78rem;">Todavía no hay publicaciones.</p>
                    <?php else: ?>
                    <ul class="post-list">
                        <?php foreach ($allPosts as $p): ?>
                        <li class="post-item <?= $p['slug'] === $form['original_slug'] ? 'active' : '' ?>">
                            <a class="pi-info" href="?edit=<?= e($p['slug']) ?>" title="<?= e($p['title']) ?>">
                                <span class="pi-title"><?= e($p['title']) ?></span>
                                <span class="pi-date"><?= e(md_fecha_es($p['timestamp'], false)) ?> · <?= e($p['slug']) ?></span>
                            </a>
                            <form method="post" action=""
                                  onsubmit="return confirm('¿Seguro que quieres eliminar «<?= e(addslashes($p['title'])) ?>»? Esta acción no se puede deshacer.');">
                                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="slug" value="<?= e($p['slug']) ?>">
                                <button type="submit" class="btn small danger" title="Eliminar">✕</button>
                            </form>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                    <div style="margin-top:14px;">
                        <a href="?" class="btn small primary" style="width:100%;">+ Nueva publicación</a>
                    </div>
                </div>
            </div>

            <!-- Editor -->
            <div class="panel-card" id="editorCard">
                <span class="side-title" style="margin-bottom:16px;">
                    <?= $isNew ? '✍️ Nueva publicación' : '📝 Editando: ' . e($form['original_slug']) ?>
                </span>
                <?php if (!$isNew && !empty($existing) && $existing['is_updated']): ?>
                <p class="field-hint" style="margin:-8px 0 14px;">Última edición: <?= e(md_fecha_es($existing['updated_ts'])) ?> · se mostrará como «Actualizado» en el blog.</p>
                <?php endif; ?>

                <form method="post" action="" id="postForm">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="original_slug" value="<?= e($form['original_slug']) ?>">

                    <div class="editor-grid">
                        <div class="editor-field full">
                            <label class="field-label" for="fTitle">Título <span style="color:var(--text-tertiary);text-transform:none;letter-spacing:0;">· opcional</span></label>
                            <input type="text" id="fTitle" name="title" maxlength="200"
                                   value="<?= e($form['title']) ?>" placeholder="Vacío = usa el primer encabezado del Markdown"
                                   autocomplete="off">
                            <span class="field-hint">Si lo dejas vacío, el título y la URL salen solos del primer # del contenido.</span>
                        </div>

                        <div class="editor-field">
                            <label class="field-label" for="fDate">Fecha y hora <button type="button" class="btn small" style="padding:2px 8px;font-size:0.72rem;margin-left:8px;vertical-align:middle;" onclick="var d=new Date();d.setMinutes(d.getMinutes()-d.getTimezoneOffset());document.getElementById('fDate').value=d.toISOString().slice(0,16);">🕒 Ahora</button></label>
                            <input type="datetime-local" id="fDate" name="date" value="<?= e($form['date_raw']) ?>">
                            <span class="field-hint">Se asigna automáticamente a la hora actual.</span>
                        </div>

                        <div class="editor-field">
                            <label class="field-label" for="fIcon">Icono <span style="color:var(--text-tertiary);text-transform:none;letter-spacing:0;">· opcional</span></label>
                            <input type="text" id="fIcon" name="icon" maxlength="40"
                                   value="<?= e($form['icon']) ?>" placeholder="gamepad, terminal, cpu, shield, book o emoji 🎮"
                                   autocomplete="off">
                            <span class="field-hint">Icono para el blog (si está vacío se deduce por etiquetas).</span>
                        </div>

                        <div class="editor-field full">
                            <label class="field-label" for="fTags">Etiquetas</label>
                            <input type="text" id="fTags" name="tags" maxlength="200"
                                   value="<?= e($form['tags']) ?>" placeholder="guia, tutorial, ue4"
                                   autocomplete="off">
                            <div class="tag-pool" id="tagPool"></div>
                            <span class="field-hint">Separadas por comas · clic en una etiqueta guardada para añadirla o quitarla</span>
                        </div>

                        <div class="editor-field full">
                            <label class="field-label" for="fDesc">Descripción corta</label>
                            <input type="text" id="fDesc" name="description" maxlength="300"
                                   value="<?= e($form['description']) ?>"
                                   placeholder="Se muestra en la tarjeta del blog y en Google. Si la dejas vacía se genera sola.">
                        </div>

                        <div class="editor-field full">
                            <label class="field-label" for="fSlug">Identificador (URL)</label>
                            <div class="input-row">
                                <input type="text" id="fSlug" name="slug" maxlength="80"
                                       value="<?= e($form['slug']) ?>" placeholder="mi-articulo"
                                       pattern="[a-z0-9][a-z0-9_-]{0,79}">
                                <a id="previewBtn" class="btn small" href="#" target="_blank" rel="noopener"
                                   title="Abrir vista previa pública (guarda primero)">👁 Vista previa</a>
                            </div>
                            <span class="field-hint">URL final: uam.lol/<strong>p/</strong><strong id="slugEcho"><?= e($form['slug'] ?: 'mi-articulo') ?></strong></span>
                        </div>

                        <div class="editor-field full">
                            <label class="field-label" for="contentArea">Contenido (Markdown)</label>
                            <div class="md-tools-bar" id="mdToolsBar">
                                <button type="button" class="md-tool-btn" data-insert="# " title="Encabezado 1">H1</button>
                                <button type="button" class="md-tool-btn" data-insert="## " title="Encabezado 2">H2</button>
                                <button type="button" class="md-tool-btn" data-insert="### " title="Encabezado 3">H3</button>
                                <button type="button" class="md-tool-btn" data-wrap="**" title="Negrita"><strong>B</strong></button>
                                <button type="button" class="md-tool-btn" data-wrap="*" title="Cursiva"><em>I</em></button>
                                <button type="button" class="md-tool-btn" data-wrap="`" title="Código">`c`</button>
                                <button type="button" class="md-tool-btn" data-block="code" title="Bloque de código">&lt;/&gt;</button>
                                <button type="button" class="md-tool-btn" data-insert="[texto](https://)" title="Enlace">🔗</button>
                                <button type="button" class="md-tool-btn" data-insert="![desc](https://)" title="Imagen">🖼️</button>
                                <button type="button" class="md-tool-btn" data-insert="- " title="Lista">• Lista</button>
                                <button type="button" class="md-tool-btn" data-insert="> " title="Cita">” Cita</button>
                                <button type="button" class="md-tool-btn" data-insert="| Col 1 | Col 2 |\n|---|---|\n| Val 1 | Val 2 |" title="Tabla">📊 Tabla</button>
                                <button type="button" class="md-tool-btn" data-insert="---" title="Separador">— Línea</button>
                            </div>
                            <textarea id="contentArea" name="content"
                                      placeholder="# Empieza a escribir aquí...&#10;&#10;Puedes usar **negrita**, `código`, listas, tablas, imágenes, etc."><?= e($form['content']) ?></textarea>
                            <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:4px;">
                                <span class="field-hint">Soporta encabezados, listas, tablas GFM, bloques de código con lenguaje, citas, imágenes…</span>
                                <span class="char-count" id="charCount"></span>
                            </div>
                        </div>
                    </div>

                    <div class="editor-toolbar">
                        <div class="toolbar-actions">
                            <button type="submit" class="btn primary">💾 <?= $isNew ? 'Publicar' : 'Guardar cambios' ?></button>
                            <a href="?" class="btn">Cancelar</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

<?php endif; ?>

<div id="toast" class="toast-msg"><?= e($notice !== '' ? $notice : ($error !== '' ? $error : '')) ?></div>

<script>
(function () {
    "use strict";

    /* Toast automático */
    var toast = document.getElementById('toast');
    if (toast && toast.textContent.trim() !== '') {
        toast.classList.add('visible');
        setTimeout(function () { toast.classList.remove('visible'); }, 3800);
    }

    /* Slug automático desde el título */
    var fTitle = document.getElementById('fTitle');
    var fSlug = document.getElementById('fSlug');
    var slugEcho = document.getElementById('slugEcho');
    var previewBtn = document.getElementById('previewBtn');
    var slugDirty = fSlug.value.trim() !== '';

    function toSlug(s) {
        return s.normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-+|-+$/g, '')
                .slice(0, 80);
    }

    function updateEcho() {
        var v = fSlug.value.trim() || 'mi-articulo';
        if (slugEcho) slugEcho.textContent = v;
        if (previewBtn) previewBtn.href = 'post.php?p=' + encodeURIComponent(v);
    }

    if (fTitle && fSlug) {
        fTitle.addEventListener('input', function () {
            if (!slugDirty) fSlug.value = toSlug(fTitle.value);
            updateEcho();
        });
        fSlug.addEventListener('input', function () {
            slugDirty = true;
            fSlug.value = fSlug.value.toLowerCase().replace(/[^a-z0-9_-]/g, '');
            updateEcho();
        });
        updateEcho();
    }

    /* Contador de caracteres */
    var area = document.getElementById('contentArea');
    var count = document.getElementById('charCount');
    function refreshCount() {
        if (count && area) count.textContent = area.value.length.toLocaleString('es') + ' caracteres';
    }
    if (area) { area.addEventListener('input', refreshCount); refreshCount(); }

    /* Sin título manual: sugerir slug desde el primer encabezado del contenido */
    if (area && fTitle && fSlug) {
        area.addEventListener('input', function () {
            if (!slugDirty && fTitle.value.trim() === '') {
                var m = area.value.match(/^\s{0,3}#{1,6}\s+(.+)$/m) || area.value.match(/^(.+)$/m);
                if (m && m[1].trim() !== '') {
                    fSlug.value = toSlug(m[1].trim());
                    updateEcho();
                }
            }
        });
    }

    /* Etiquetas preguardadas (pool global) */
    var TAGS_POOL = <?= json_encode($tagsPool, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '[]' ?>;
    var fTags = document.getElementById('fTags');
    var poolEl = document.getElementById('tagPool');

    function currentTags() {
        return fTags.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
    }
    function setCurrentTags(arr) {
        var seen = {}, out = [];
        arr.forEach(function (t) {
            var k = t.toLowerCase();
            if (!seen[k]) { seen[k] = 1; out.push(t); }
        });
        fTags.value = out.join(', ');
        renderPool();
    }
    function renderPool() {
        if (!fTags || !poolEl) return;
        var cur = currentTags().map(function (t) { return t.toLowerCase(); });
        poolEl.innerHTML = '';
        TAGS_POOL.forEach(function (tag) {
            tag = String(tag);
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'tag-chip' + (cur.indexOf(tag.toLowerCase()) >= 0 ? ' active' : '');
            b.textContent = tag;
            b.onclick = function () {
                var now = currentTags();
                var k = tag.toLowerCase();
                var idx = -1;
                for (var i = 0; i < now.length; i++) {
                    if (now[i].toLowerCase() === k) { idx = i; break; }
                }
                if (idx >= 0) now.splice(idx, 1); else now.push(tag);
                setCurrentTags(now);
            };
            poolEl.appendChild(b);
        });
        if (!TAGS_POOL.length) poolEl.innerHTML = '<span class="pool-empty">Las etiquetas que uses se guardarán aquí automáticamente.</span>';
    }
    if (fTags && poolEl) {
        fTags.addEventListener('input', renderPool);
        renderPool();
    }

    /* Barra rápida de formateo Markdown para móvil y escritorio */
    var toolsBar = document.getElementById('mdToolsBar');
    if (toolsBar && area) {
        toolsBar.addEventListener('click', function (e) {
            var btn = e.target.closest('.md-tool-btn');
            if (!btn) return;
            e.preventDefault();
            area.focus();
            var start = area.selectionStart;
            var end = area.selectionEnd;
            var sel = area.value.slice(start, end);

            var wrap = btn.getAttribute('data-wrap');
            var ins = btn.getAttribute('data-insert');
            var block = btn.getAttribute('data-block');

            if (wrap) {
                var rep = wrap + (sel || 'texto') + wrap;
                area.setRangeText(rep, start, end, 'select');
            } else if (block === 'code') {
                var rep = "\n```\n" + (sel || 'código') + "\n```\n";
                area.setRangeText(rep, start, end, 'select');
            } else if (ins) {
                var textToIns = ins.replace(/\\n/g, "\n");
                area.setRangeText(textToIns, start, end, 'end');
            }
            refreshCount();
        });
    }

    /* Tab inserta espacios dentro del textarea */
    if (area) {
        area.addEventListener('keydown', function (ev) {
            if (ev.key === 'Tab') {
                ev.preventDefault();
                var start = area.selectionStart, end = area.selectionEnd;
                area.value = area.value.slice(0, start) + '    ' + area.value.slice(end);
                area.selectionStart = area.selectionEnd = start + 4;
            }
        });
    }

    /* Drag & drop para subir .md */
    var dz = document.getElementById('dropzone');
    var fileInput = document.getElementById('mdfileInput');
    var uploadForm = document.getElementById('uploadForm');
    if (dz && fileInput && uploadForm) {
        ['dragenter', 'dragover'].forEach(function (evName) {
            dz.addEventListener(evName, function (e) { e.preventDefault(); dz.classList.add('dragover'); });
        });
        ['dragleave', 'drop'].forEach(function (evName) {
            dz.addEventListener(evName, function (e) { e.preventDefault(); dz.classList.remove('dragover'); });
        });
        dz.addEventListener('drop', function (e) {
            if (e.dataTransfer.files.length) {
                fileInput.files = e.dataTransfer.files;
                uploadForm.submit();
            }
        });
        fileInput.addEventListener('change', function () {
            if (fileInput.files.length) uploadForm.submit();
        });
    }

    /* Aviso al abandonar con cambios sin guardar */
    var form = document.getElementById('postForm');
    if (form && area) {
        var initial = area.value;
        window.addEventListener('beforeunload', function (e) {
            if (area.value !== initial) { e.preventDefault(); e.returnValue = ''; }
        });
        form.addEventListener('submit', function () { window.onbeforeunload = null; });
    }
})();
</script>
</body>
</html>
