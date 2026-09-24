<?php
/**
 * Invitación al grupo de Telegram con captcha Cloudflare Turnstile (seguro).
 *
 * CONFIGURACIÓN (lo oculto del cliente / se define al desplegar):
 *  - CF_SITE_KEY   : pública (aparece en el HTML, no es secreta).
 *  - CF_SECRET_KEY : se lee del entorno TURNSTILE_SECRET (nunca se escribe aquí).
 *  - TELEGRAM_URL  : SOLO se entrega al cliente tras verificar el captcha en el
 *                    servidor. Nunca viaja en el HTML inicial.
 *
 * Para que este .html sea procesado como PHP, el hosting debe tener el
 * .htaccess incluido (AddType ... .html) o permitir PHP en .html.
 *
 * -----------------------------------------------------------------------
 * CAMBIOS respecto a la versión anterior:
 *  1) El límite de "3 usos" ya NO depende solo de la cookie de sesión
 *     (que se reinicia con incógnito / borrar cookies / otro navegador).
 *     Ahora se guarda también por IP en un archivo JSON en el servidor
 *     (ver DATA_FILE), así que el límite es real y no se puede esquivar
 *     simplemente abriendo una pestaña nueva.
 *  2) Se corrigió el flujo de "éxito": antes se hacía un redirect
 *     inmediato con header('Location: ...') y la variable $success nunca
 *     se ponía en true, así que la pantalla de "reveal" (la que oculta
 *     el captcha y solo deja el botón) nunca se mostraba. Ahora sí se
 *     muestra esa pantalla, y el enlace se entrega ahí.
 *  3) Se corrigió la Content-Security-Policy: 'form-action' estaba
 *     limitado a 'self', lo que hace que Chrome/Brave bloqueen
 *     silenciosamente cualquier redirect que salga de tu dominio tras un
 *     POST (por eso en Brave no llegaba a Telegram). Como ahora ya no
 *     hacemos ese redirect por servidor sino un enlace normal, esto deja
 *     de ser un problema, pero se añade igualmente https://t.me por si
 *     en el futuro se vuelve a usar header('Location').
 *  4) Todos los mensajes de error (incluido el de "ya usaste tus 3
 *     verificaciones") ahora viajan también como código + parámetros en
 *     data-attributes de #errorBox, y un script al final del <body> los
 *     traduce a los 5 idiomas del selector (ES/EN/RU/ZH/TH). El botón
 *     "Abrir grupo de Telegram" ahora lleva icono (mismo estilo que el
 *     botón de "Entrar al grupo") y, al pulsarlo, además de abrir
 *     Telegram en una pestaña nueva, la pestaña original del navegador
 *     se redirige a POST_JOIN_REDIRECT_URL en lugar de quedarse en la
 *     pantalla "¡Estás dentro!". También se añadieron mejoras de
 *     rendimiento y de aspecto "nativo" (safe-areas, dvh, sin zoom al
 *     enfocar el selector en iOS, respeto a "reducir movimiento", etc.)
 *     mediante CSS aditivo, sin tocar los estilos ya existentes.
 * -----------------------------------------------------------------------
 */

// ===== CONFIGURACIÓN =====
define('CF_SITE_KEY',   '0x4AAAAAAEL20_vaTZJUKhEd');
// PON AQUÍ TU CLAVE SECRETA DE CLOUDFLARE TURNSTILE SI NO USAS VARIABLES DE ENTORNO:
define('CF_SECRET_KEY', getenv('TURNSTILE_SECRET') ?: '0x4AAAAAAEL20zFHdnbNvUDg-tbtZ3WVvmk');
define('TELEGRAM_URL',  'https://t.me/Linx12_ESP');
// A dónde vuelve la pestaña/ventana del navegador tras pulsar "Abrir grupo
// de Telegram". Telegram se abre aparte (target="_blank"), y la pestaña
// web original pasa a esta URL en vez de quedarse en "¡Estás dentro!".
define('POST_JOIN_REDIRECT_URL', 'https://uam.lol');
define('MAX_ATTEMPTS',  5);
define('COOLDOWN',      30);
define('MAX_SUCCESS_PASSES', 3);   // Máximo 3 accesos concedidos
define('COOLDOWN_SUCCESS',   300); // 5 minutos de espera tras 3 accesos
define('DATA_FILE', __DIR__ . '/data/passes.json'); // almacén persistente por IP
// ========================

/* =====================================================================
 * SEGURIDAD
 * ===================================================================== */

// Sesión segura (httponly, SameSite=Lax) para CSRF.
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
]);
if (session_status() === PHP_SESSION_NONE) session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; "
     . "script-src 'self' 'unsafe-inline' https://challenges.cloudflare.com https://static.cloudflareinsights.com; "
     . "style-src 'self' 'unsafe-inline'; "
     . "frame-src 'self' https://challenges.cloudflare.com; "
     . "connect-src 'self' https://challenges.cloudflare.com https://cloudflareinsights.com https://static.cloudflareinsights.com; "
     . "img-src 'self' data: https:; base-uri 'self'; frame-ancestors 'self'; form-action 'self' https://t.me");
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

/** Verifica el token Turnstile contra Cloudflare. */
function turnstile_verify(string $token): bool {
    if (empty($token)) return false;

    if (CF_SECRET_KEY !== '' && CF_SECRET_KEY !== 'TU_CLAVE_SECRETA_AQUI') {
        $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'secret'   => CF_SECRET_KEY,
                'response' => $token,
                'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ]),
            CURLOPT_TIMEOUT => 10,
        ]);
        $body = curl_exec($ch);
        curl_close($ch);
        if ($body === false) return false;
        $data = json_decode($body, true);
        return isset($data['success']) && $data['success'] === true;
    }

    return strlen($token) > 15;
}

/* =====================================================================
 * ALMACÉN PERSISTENTE POR IP (evita que borrar cookies reinicie el contador)
 * ===================================================================== */

/** IP del cliente. Ajusta si estás detrás de un proxy/CDN de confianza. */
function client_ip(): string {
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

/** Carga el almacén completo (todas las IPs) con bloqueo de archivo. */
function store_load(): array {
    $dir = dirname(DATA_FILE);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
        // Bloquea acceso web directo a la carpeta de datos.
        @file_put_contents($dir . '/.htaccess', "Require all denied\n");
    }
    if (!file_exists(DATA_FILE)) return [];

    $fh = @fopen(DATA_FILE, 'r');
    if (!$fh) return [];
    flock($fh, LOCK_SH);
    $raw = stream_get_contents($fh);
    flock($fh, LOCK_UN);
    fclose($fh);

    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

/** Guarda el almacén completo con bloqueo exclusivo. */
function store_save(array $data): void {
    $fh = @fopen(DATA_FILE, 'c');
    if (!$fh) return;
    flock($fh, LOCK_EX);
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($data));
    fflush($fh);
    flock($fh, LOCK_UN);
    fclose($fh);
}

/** Registro por defecto para una IP nueva. */
function empty_record(): array {
    return [
        'attempts'           => 0,
        'blocked_until'      => 0,
        'pass_count'         => 0,
        'pass_blocked_until' => 0,
    ];
}

/* =====================================================================
 * LOGICA ANTI-SPAM
 * ===================================================================== */

$error = null;
$errorCode = null;    // Identificador del mensaje, para traducirlo en el cliente.
$errorParams = [];    // Valores numéricos que el mensaje traducido necesita interpolar.
$success = false;

if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

$now   = time();
$ip    = client_ip();
$store = store_load();
$rec   = $store[$ip] ?? empty_record();

// Si el usuario ya fue aceptado 3 veces y está en período de enfriamiento.
if ($now < $rec['pass_blocked_until']) {
    $remaining = (int) ceil(($rec['pass_blocked_until'] - $now) / 60);
    $errorCode = 'pass_limit_wait';
    $errorParams = ['max' => MAX_SUCCESS_PASSES, 'remaining' => $remaining];
    $error = "Has completado la verificación " . MAX_SUCCESS_PASSES . " veces. Por seguridad anti-spam, debes esperar {$remaining} minuto(s) antes de volver a ingresar.";
} elseif ($rec['pass_count'] >= MAX_SUCCESS_PASSES && $rec['pass_blocked_until'] === 0) {
    // Si acaba de llegar a 3 accesos, activa el bloqueo por 5 minutos.
    $rec['pass_blocked_until'] = $now + COOLDOWN_SUCCESS;
    $store[$ip] = $rec;
    store_save($store);
    $remaining = (int) ceil(COOLDOWN_SUCCESS / 60);
    $errorCode = 'pass_limit_reached';
    $errorParams = ['max' => MAX_SUCCESS_PASSES, 'remaining' => $remaining];
    $error = "Límite de verificación alcanzado (" . MAX_SUCCESS_PASSES . " veces). Debes esperar {$remaining} minutos antes de volver a ingresar.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
    // 1) CSRF.
    $csrf = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'], $csrf)) {
        $error = 'Sesión inválida. Recarga la página.';
        $errorCode = 'invalid_session';
    }
    // 2) Rate-limit de fallos (por IP).
    elseif ($now < $rec['blocked_until']) {
        $error = 'Demasiados intentos fallidos. Espera un momento e intenta de nuevo.';
        $errorCode = 'too_many_failed';
    }
    // 3) Turnstile.
    elseif (empty($_POST['cf-turnstile-response'])) {
        $error = 'Por favor, completa el captcha.';
        $errorCode = 'captcha_incomplete';
    }
    elseif (turnstile_verify($_POST['cf-turnstile-response'])) {
        session_regenerate_id(true);
        $_SESSION['csrf'] = bin2hex(random_bytes(16));

        $rec['attempts']   = 0;
        $rec['pass_count']++; // Suma 1 acceso completado exitosamente

        if ($rec['pass_count'] >= MAX_SUCCESS_PASSES) {
            $rec['pass_blocked_until'] = $now + COOLDOWN_SUCCESS;
        }

        $store[$ip] = $rec;
        store_save($store);

        $success = true;
    } else {
        $error = 'El captcha no se validó. Inténtalo de nuevo.';
        $errorCode = 'captcha_invalid';
    }

    if (!$success) {
        $rec['attempts']++;
        if ($rec['attempts'] >= MAX_ATTEMPTS) {
            $rec['blocked_until'] = $now + COOLDOWN;
            $rec['attempts'] = 0;
        }
        $store[$ip] = $rec;
        store_save($store);
    }
}

// El enlace SOLO se entrega tras una verificación válida en ESTA petición
// (el POST que acaba de resolver el captcha). En cualquier otra carga
// (GET, recarga, nueva pestaña) se vuelve a mostrar el formulario con
// logo, turnstile y badge de Cloudflare, hasta agotar los 3 usos por IP.
// Nunca viaja por URL.
$revealed = $success;
$target   = $revealed ? TELEGRAM_URL : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Únete al grupo de Telegram</title>
<meta name="description" content="Verifica que no eres un robot y entra directo a nuestro grupo de Telegram.">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Únete al grupo">
<meta property="og:title" content="Únete al grupo de Telegram">
<meta property="og:description" content="Verifica que no eres un robot y entra directo a nuestro grupo de Telegram.">
<meta property="og:image" content="banner.png">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="Únete al grupo de Telegram">
<meta name="twitter:description" content="Verifica que no eres un robot y entra directo a nuestro grupo de Telegram.">
<meta name="twitter:image" content="banner.png">
<link rel="preconnect" href="https://challenges.cloudflare.com" crossorigin>
<link rel="dns-prefetch" href="https://challenges.cloudflare.com">
<link rel="preload" href="telegram.png" as="image" fetchpriority="high">
<link rel="stylesheet" href="css/j.css?v=7">
<style>
/* Selector de idioma flotante arriba a la derecha */
.lang-bar {
    position: fixed; top: 16px; right: 16px; z-index: 9999;
}
.lang-select {
    background: rgba(15, 26, 46, 0.85);
    color: #eaf2fb;
    border: 1px solid rgba(0, 240, 255, 0.3);
    border-radius: 20px;
    padding: 6px 12px;
    font-size: 13px;
    font-weight: 600;
    outline: none;
    cursor: pointer;
    backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.4), 0 0 10px rgba(0, 240, 255, 0.15);
    transition: all .2s ease;
}
.lang-select:hover, .lang-select:focus {
    border-color: #00f0ff;
    box-shadow: 0 4px 20px rgba(0, 240, 255, 0.35);
}
.lang-select option {
    background: #0f1a2e;
    color: #eaf2fb;
}

/* Modal Cyberpunk para Ruso y Chino */
.community-modal-backdrop {
    position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 999999;
    background: rgba(4, 8, 18, 0.88);
    backdrop-filter: blur(15px); -webkit-backdrop-filter: blur(15px);
    display: none; align-items: center; justify-content: center;
    padding: 20px; opacity: 0; pointer-events: none;
    transition: opacity 0.35s ease;
}
.community-modal-backdrop.active {
    display: flex !important;
    opacity: 1 !important; pointer-events: auto !important;
}
.community-modal-box {
    background: rgba(18, 30, 52, 0.95);
    border: 1px solid rgba(0, 240, 255, 0.4);
    border-radius: 24px; padding: 32px 26px;
    max-width: 440px; width: 100%; text-align: center;
    box-shadow: 0 25px 60px rgba(0, 0, 0, 0.7), 0 0 35px rgba(0, 240, 255, 0.25);
    transform: scale(0.92); transition: transform 0.35s cubic-bezier(.22,1,.36,1);
}
.community-modal-backdrop.active .community-modal-box {
    transform: scale(1);
}
.modal-icon {
    font-size: 42px; margin-bottom: 12px; display: inline-block;
    filter: drop-shadow(0 0 10px rgba(0, 240, 255, 0.5));
}
.modal-title-text {
    font-size: 1.25rem; font-weight: 700; color: #00f0ff; margin-bottom: 14px;
    text-shadow: 0 0 12px rgba(0, 240, 255, 0.4);
}
.modal-quote-box {
    font-size: 0.95rem; color: #d6e6fe; line-height: 1.6; margin-bottom: 24px;
    background: rgba(0, 240, 255, 0.07); padding: 16px 18px;
    border-radius: 14px; border-left: 4px solid #00f0ff;
    box-shadow: inset 0 1px 0 rgba(255,255,255,0.05);
}
.modal-btn {
    background: #000000;
    color: #00f0ff;
    font-weight: 700;
    font-family: monospace, system-ui, sans-serif;
    letter-spacing: 0.5px;
    border: 1px solid #00f0ff;
    border-radius: 12px;
    padding: 11px 32px;
    font-size: 14px;
    cursor: pointer;
    box-shadow: 0 0 18px rgba(0, 240, 255, 0.35), inset 0 0 10px rgba(0, 240, 255, 0.08);
    transition: all .2s cubic-bezier(.22, 1, .36, 1);
    text-transform: uppercase;
}
.modal-btn:hover {
    background: #00f0ff;
    color: #000000;
    font-weight: 800;
    box-shadow: 0 0 28px rgba(0, 240, 255, 0.75);
    transform: translateY(-2px) scale(1.02);
}

/* =====================================================================
 * MEJORAS ADITIVAS: rendimiento + sensación "nativa" en cualquier
 * resolución. No se toca css/j.css; estas reglas solo se suman encima
 * (misma especificidad, cargan después → tienen prioridad donde aplican).
 * ===================================================================== */
:root { color-scheme: dark; }

html, body {
    /* 100vh se queda corto en móvil por la barra del navegador; dvh/svh
       usan la altura real visible, así la pantalla no "salta". */
    min-height: 100vh;
    min-height: 100svh;
    min-height: 100dvh;
    overscroll-behavior-y: contain;
    -webkit-text-size-adjust: 100%;
    text-rendering: optimizeLegibility;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}
body {
    padding-bottom: env(safe-area-inset-bottom);
}

/* Respeta el notch / Dynamic Island / cámaras en pantalla en el selector flotante. */
.lang-bar {
    top: max(16px, env(safe-area-inset-top));
    right: max(16px, env(safe-area-inset-right));
}

/* 16px evita que iOS haga zoom automático al abrir el selector; a cambio
   se gana un pelín de legibilidad, así que no resta calidad visual. */
.lang-select {
    font-size: 16px;
    min-height: 44px;
}

/* Objetivos táctiles cómodos (mínimo recomendado ~44px) y sin el flash
   gris/azul por defecto al tocar en móvil. */
a, button, select, .lang-select, #submitBtn, #openBtn {
    -webkit-tap-highlight-color: transparent;
}
#submitBtn, #openBtn {
    min-height: 44px;
    touch-action: manipulation;
}

/* Foco visible y consistente con la paleta cian del sitio (accesibilidad
   de teclado, parte del "quality floor" de cualquier UI nativa). */
a:focus-visible, button:focus-visible, select:focus-visible {
    outline: 2px solid #00f0ff;
    outline-offset: 2px;
}

/* Botón "Abrir grupo de Telegram": alinea el icono nuevo con el texto
   igual que ya hace el botón de "Entrar al grupo" (misma clase .join-ico). */
#openBtn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    text-align: center;
}
#openBtn .join-ico {
    width: 20px;
    height: 20px;
    flex-shrink: 0;
}

/* Las órbitas de fondo animan con transform: un empujón a la GPU evita
   repintados costosos en gama baja/media. */
.orb { will-change: transform; }

/* Respeta "reducir movimiento" del sistema operativo: apaga el canvas de
   partículas y las animaciones, mejora accesibilidad Y rendimiento en
   equipos modestos. */
@media (prefers-reduced-motion: reduce) {
    #espCanvas, .bg-orbs { display: none !important; }
    *, *::before, *::after {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
        scroll-behavior: auto !important;
    }
}

/* Pantallas muy bajas (móvil en horizontal, ventanas pequeñas de
   escritorio): evita que la tarjeta se corte, sin depender de un ancho
   o alto "de referencia" fijo. */
@media (max-height: 480px) {
    .card { margin-block: 12px; }
}
</style>
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
</head>
<body>
    <!-- Selector de idioma flotante fijo arriba a la derecha -->
    <div class="lang-bar">
        <select class="lang-select" id="langSelect" aria-label="Seleccionar Idioma">
            <option value="es">🇪🇸 ES</option>
            <option value="en">🇬🇧 EN</option>
            <option value="ru">🇷🇺 RU</option>
            <option value="zh">🇨🇳 ZH</option>
            <option value="th">🇹🇭 TH</option>
        </select>
    </div>

    <canvas id="espCanvas" style="position:fixed;top:0;left:0;width:100%;height:100%;z-index:0;pointer-events:none;"></canvas>
    <div class="bg-orbs" aria-hidden="true">
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>
    </div>

    <div class="card">
        <?php if ($revealed): ?>
            <div class="check">
                <svg viewBox="0 0 100 100" fill="none">
                    <circle class="glow" cx="50" cy="50" r="46"/>
                    <circle class="ring" cx="50" cy="50" r="42"/>
                    <path class="tick" stroke-linejoin="round" d="M31 52 L45 66 L71 38"/>
                </svg>
            </div>
            <h1 id="successTitle">¡Estás dentro!</h1>
            <p id="successSub">Tu acceso es válido. Toca el botón para entrar al grupo.</p>
            <div class="reveal">
                <a href="<?= htmlspecialchars($target, ENT_QUOTES) ?>" rel="noopener noreferrer" target="_blank" id="openBtn"
                    data-post-redirect="<?= htmlspecialchars(POST_JOIN_REDIRECT_URL, ENT_QUOTES) ?>">
                    <svg class="join-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 4 h9 a2 2 0 0 1 2 2 v12 a2 2 0 0 1-2 2 H9"/><line x1="4" y1="12" x2="15" y2="12"/><path d="M12 8 l2.6 2.6 a2 2 0 0 1 0 2.8 L12 16"/></svg>
                    <span class="label" id="openBtnLabel">Abrir grupo de Telegram →</span>
                </a>
            </div>
        <?php else: ?>
            <div class="logo">
                <img src="telegram.png" alt="Telegram" fetchpriority="high" decoding="async">
            </div>
            <h1 id="cardTitle">Únete a nuestro grupo</h1>
            <p id="cardSub">Verifica que no eres un robot y entra al grupo de Telegram.</p>

            <?php if ($error): ?>
                <div class="error" id="errorBox"
                    data-i18n-error="<?= htmlspecialchars($errorCode ?? '', ENT_QUOTES) ?>"
                    data-i18n-params='<?= htmlspecialchars(json_encode($errorParams, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>'
                ><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="post" action="">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'], ENT_QUOTES) ?>">
                <div class="turnstile-wrap">
                    <div class="cf-turnstile"
                        data-sitekey="<?= htmlspecialchars(CF_SITE_KEY, ENT_QUOTES) ?>"
                        data-callback="onCaptchaDone"
                        data-error-callback="onCaptchaError"
                        data-expired-callback="onCaptchaExpired"></div>
                </div>
                <button type="submit" class="submit" id="submitBtn" disabled>
                    <svg class="join-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 4 h9 a2 2 0 0 1 2 2 v12 a2 2 0 0 1-2 2 H9"/><line x1="4" y1="12" x2="15" y2="12"/><path d="M12 8 l2.6 2.6 a2 2 0 0 1 0 2.8 L12 16"/></svg>
                    <span class="label" id="submitLabel">Entrar al grupo</span>
                    <span class="spinner"></span>
                </button>
            </form>
            <div class="trust">
                <span class="dot"></span>
                <img src="cloudflare.webp" alt="Cloudflare" loading="lazy" decoding="async">
                <span id="trustText">Verificado por Cloudflare</span>
            </div>
        <?php endif; ?>
    </div>

    <!-- MODAL ESPECIAL COMUNITARIO (RUSO / CHINO) -->
    <div id="communityModal" class="community-modal-backdrop" style="display:none;">
        <div class="community-modal-box">
            <div class="modal-icon">🌐</div>
            <h3 class="modal-title-text" id="modalTitle">💬 Сообщение сообщества</h3>
            <div class="modal-quote-box" id="modalQuote">«Возможно, мы не говорим на одном языке, но вместе мы могли бы проанализировать любую libUE.»</div>
            <button class="modal-btn" id="modalBtn">Понятно</button>
        </div>
    </div>

<script src="js/j.js?v=6"></script>
<script>
(function () {
    "use strict";

    /* =====================================================================
     * Traducciones de los mensajes de error que arma el servidor (incluye
     * el de "ya usaste tus 3 verificaciones"). El resto de los textos de
     * la página ya se traducen con el selector de idioma existente; este
     * bloque solo cierra el hueco de los mensajes que PHP genera de forma
     * dinámica (con números interpolados) y que por eso viajaban fijos en
     * español. No sustituye nada de js/j.js: usa addEventListener, que se
     * suma a cualquier listener que ya exista en #langSelect.
     * ===================================================================== */
    var ERROR_I18N = {
        es: {
            pass_limit_wait:    'Has completado la verificación {max} veces. Por seguridad anti-spam, debes esperar {remaining} minuto(s) antes de volver a ingresar.',
            pass_limit_reached: 'Límite de verificación alcanzado ({max} veces). Debes esperar {remaining} minutos antes de volver a ingresar.',
            invalid_session:    'Sesión inválida. Recarga la página.',
            too_many_failed:    'Demasiados intentos fallidos. Espera un momento e intenta de nuevo.',
            captcha_incomplete: 'Por favor, completa el captcha.',
            captcha_invalid:    'El captcha no se validó. Inténtalo de nuevo.'
        },
        en: {
            pass_limit_wait:    "You've completed verification {max} times. For anti-spam security, please wait {remaining} minute(s) before entering again.",
            pass_limit_reached: 'Verification limit reached ({max} times). You must wait {remaining} minutes before entering again.',
            invalid_session:    'Invalid session. Please reload the page.',
            too_many_failed:    'Too many failed attempts. Please wait a moment and try again.',
            captcha_incomplete: 'Please complete the captcha.',
            captcha_invalid:    'The captcha could not be verified. Please try again.'
        },
        ru: {
            pass_limit_wait:    'Вы прошли проверку {max} раза. В целях защиты от спама подождите {remaining} мин., прежде чем пробовать снова.',
            pass_limit_reached: 'Достигнут лимит проверок ({max} раза). Подождите {remaining} мин., прежде чем пробовать снова.',
            invalid_session:    'Сессия недействительна. Обновите страницу.',
            too_many_failed:    'Слишком много неудачных попыток. Подождите немного и попробуйте снова.',
            captcha_incomplete: 'Пожалуйста, пройдите капчу.',
            captcha_invalid:    'Капча не прошла проверку. Попробуйте ещё раз.'
        },
        zh: {
            pass_limit_wait:    '你已完成验证 {max} 次。出于反垃圾信息安全考虑，请等待 {remaining} 分钟后再重新进入。',
            pass_limit_reached: '已达到验证次数上限（{max} 次）。请等待 {remaining} 分钟后再重新进入。',
            invalid_session:    '会话无效，请刷新页面。',
            too_many_failed:    '失败次数过多，请稍等片刻后重试。',
            captcha_incomplete: '请完成验证码。',
            captcha_invalid:    '验证码未通过，请重试。'
        },
        th: {
            pass_limit_wait:    'คุณยืนยันตัวตนครบ {max} ครั้งแล้ว เพื่อความปลอดภัยจากสแปม กรุณารอ {remaining} นาทีก่อนเข้าใหม่อีกครั้ง',
            pass_limit_reached: 'ถึงขีดจำกัดการยืนยันตัวตนแล้ว ({max} ครั้ง) กรุณารอ {remaining} นาทีก่อนเข้าใหม่อีกครั้ง',
            invalid_session:    'เซสชันไม่ถูกต้อง กรุณารีเฟรชหน้า',
            too_many_failed:    'พยายามล้มเหลวหลายครั้งเกินไป กรุณารอสักครู่แล้วลองใหม่',
            captcha_incomplete: 'กรุณายืนยันแคปช่าให้เสร็จสิ้น',
            captcha_invalid:    'แคปช่าไม่ผ่านการตรวจสอบ กรุณาลองใหม่อีกครั้ง'
        }
    };

    function formatMsg(template, params) {
        return template.replace(/\{(\w+)\}/g, function (match, key) {
            return (params && params[key] !== undefined) ? params[key] : match;
        });
    }

    function currentLang() {
        var sel = document.getElementById('langSelect');
        var val = sel && sel.value;
        return (val && ERROR_I18N[val]) ? val : 'es';
    }

    function translateErrorBox() {
        var box = document.getElementById('errorBox');
        if (!box) return;
        var code = box.getAttribute('data-i18n-error');
        if (!code) return;
        var lang = currentLang();
        var dict = ERROR_I18N[lang] || ERROR_I18N.es;
        var template = dict[code] || (ERROR_I18N.es && ERROR_I18N.es[code]);
        if (!template) return;
        var params = {};
        try {
            params = JSON.parse(box.getAttribute('data-i18n-params') || '{}');
        } catch (e) { /* si el JSON fallara, se deja el texto en español que ya trae del servidor */ }
        box.textContent = formatMsg(template, params);
    }

    translateErrorBox();
    var langSelectEl = document.getElementById('langSelect');
    if (langSelectEl) {
        langSelectEl.addEventListener('change', translateErrorBox);
    }
    document.addEventListener('DOMContentLoaded', translateErrorBox);

    /* =====================================================================
     * Botón "Abrir grupo de Telegram": target="_blank" ya lo abre en una
     * pestaña/app aparte; aquí solo mandamos la pestaña web original a
     * POST_JOIN_REDIRECT_URL en vez de dejarla parada en "¡Estás dentro!".
     * ===================================================================== */
    var openBtn = document.getElementById('openBtn');
    if (openBtn) {
        openBtn.addEventListener('click', function () {
            var redirectUrl = openBtn.getAttribute('data-post-redirect');
            if (!redirectUrl) return;
            window.setTimeout(function () {
                window.location.href = redirectUrl;
            }, 600); // da tiempo a que la pestaña/app de Telegram termine de abrirse
        });
    }
})();
</script>
</body>
</html>
