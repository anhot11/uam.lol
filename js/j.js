(function () {
    // ===== 0. IDIOMAS Y TRADUCCIONES =====
    var i18n = {
        es: {
            title: "Únete a nuestro grupo",
            sub: "Verifica que no eres un robot y entra al grupo de Telegram.",
            submit: "Entrar al grupo",
            trust: "Verificado por Cloudflare",
            successTitle: "¡Estás dentro!",
            successSub: "Tu acceso es válido. Toca el botón para entrar al grupo.",
            openBtn: "Abrir grupo de Telegram →"
        },
        en: {
            title: "Join Our Group",
            sub: "Verify you are human to join our Telegram group.",
            submit: "Enter Group",
            trust: "Verified by Cloudflare",
            successTitle: "You're in!",
            successSub: "Access granted. Tap the button to enter.",
            openBtn: "Open Telegram Group →"
        },
        ru: {
            title: "Присоединяйтесь к нашей группе",
            sub: "Подтвердите, что вы человек, чтобы войти в группу Telegram.",
            submit: "Войти в группу",
            trust: "Проверено Cloudflare",
            successTitle: "Вы вошли!",
            successSub: "Доступ разрешен. Нажмите кнопку, чтобы войти в группу.",
            openBtn: "Открыть группу Telegram →",
            modalTitle: "💬 Сообщение сообщества",
            modalQuote: "«Возможно, мы не говорим на одном языке, но вместе мы могли бы проанализировать любую libUE.»",
            modalBtn: "Понятно"
        },
        zh: {
            title: "加入我们的群组",
            sub: "请验证您是人类以加入 Telegram 群组。",
            submit: "进入群组",
            trust: "经 Cloudflare 验证",
            successTitle: "您已进入！",
            successSub: "访问有效。点击按钮进入群组。",
            openBtn: "打开 Telegram 群组 →",
            modalTitle: "💬 社区消息",
            modalQuote: "“也许我们说不同的语言，但在一起我们可以分析任何 libUE。”",
            modalBtn: "明白"
        },
        th: {
            title: "เข้าร่วมกลุ่มของเรา",
            sub: "ยืนยันว่าคุณเป็นมนุษย์เพื่อเข้าร่วมกลุ่ม Telegram",
            submit: "เข้าสู่กลุ่ม",
            trust: "ยืนยันโดย Cloudflare",
            successTitle: "คุณเข้าแล้ว!",
            successSub: "อนุญาตการเข้าถึง แตะปุ่มเพื่อเข้าสู่กลุ่ม",
            openBtn: "เปิดกลุ่ม Telegram →"
        }
    };

    function detectLanguage() {
        var saved = localStorage.getItem('user_lang');
        if (saved && i18n[saved]) return saved;

        var navLang = (navigator.language || navigator.userLanguage || 'es').toLowerCase();
        if (navLang.indexOf('ru') === 0) return 'ru';
        if (navLang.indexOf('zh') === 0) return 'zh';
        if (navLang.indexOf('th') === 0) return 'th';
        if (navLang.indexOf('es') === 0) return 'es';
        if (navLang.indexOf('en') === 0) return 'en';
        return 'es';
    }

    function applyLanguage(lang) {
        if (!i18n[lang]) lang = 'es';
        var t = i18n[lang];

        var titleEl = document.getElementById('cardTitle');
        var subEl = document.getElementById('cardSub');
        var submitLabel = document.getElementById('submitLabel');
        var trustEl = document.getElementById('trustText');
        var successTitle = document.getElementById('successTitle');
        var successSub = document.getElementById('successSub');
        var openBtn = document.getElementById('openBtn');

        if (titleEl) titleEl.textContent = t.title;
        if (subEl) subEl.textContent = t.sub;
        if (submitLabel) submitLabel.textContent = t.submit;
        if (trustEl) trustEl.textContent = t.trust;
        if (successTitle) successTitle.textContent = t.successTitle;
        if (successSub) successSub.textContent = t.successSub;
        if (openBtn) openBtn.textContent = t.openBtn;

        var langSelect = document.getElementById('langSelect');
        if (langSelect) langSelect.value = lang;

        // Mostrar modal especial SOLO para Ruso y Chino
        var backdrop = document.getElementById('communityModal');
        if (backdrop) {
            if ((lang === 'ru' || lang === 'zh') && !sessionStorage.getItem('modal_shown_' + lang)) {
                var modalTitle = document.getElementById('modalTitle');
                var modalQuote = document.getElementById('modalQuote');
                var modalBtn = document.getElementById('modalBtn');

                if (modalTitle) modalTitle.textContent = t.modalTitle;
                if (modalQuote) modalQuote.textContent = t.modalQuote;
                if (modalBtn) modalBtn.textContent = t.modalBtn;

                backdrop.style.display = 'flex';
                setTimeout(function () { backdrop.classList.add('active'); }, 10);
            } else {
                backdrop.classList.remove('active');
                backdrop.style.display = 'none';
            }
        }
    }

    // Inicializar idioma al cargar el DOM
    document.addEventListener('DOMContentLoaded', function () {
        var currentLang = detectLanguage();
        applyLanguage(currentLang);

        var langSelect = document.getElementById('langSelect');
        if (langSelect) {
            langSelect.addEventListener('change', function () {
                var selected = langSelect.value;
                localStorage.setItem('user_lang', selected);
                applyLanguage(selected);
            });
        }

        var modalBtn = document.getElementById('modalBtn');
        var backdrop = document.getElementById('communityModal');
        if (modalBtn && backdrop) {
            modalBtn.addEventListener('click', function () {
                var currentLang = langSelect ? langSelect.value : 'es';
                sessionStorage.setItem('modal_shown_' + currentLang, 'true');
                backdrop.classList.remove('active');
                setTimeout(function () { backdrop.style.display = 'none'; }, 350);
            });
        }
    });

    // ===== 1. MANEJO DE BOTÓN Y CAPTCHA =====
    var btn = document.getElementById('submitBtn');
    var form = document.querySelector('form');

    function setEnabled(on) {
        if (!btn) return;
        btn.disabled = !on;
        btn.classList.toggle('enabled', on);
    }

    window.onCaptchaDone = function () { setEnabled(true); };
    window.onCaptchaError = function () { setEnabled(false); };
    window.onCaptchaExpired = function () { setEnabled(false); };

    if (form && btn) {
        form.addEventListener('submit', function () {
            btn.classList.add('loading');
        });
    }

    // ===== 2. SIMULADOR ESP PRO TÁCTICO ULTRARRÁPIDO (MAX QUALITY & FPS) =====
    var canvas = document.getElementById('espCanvas');
    if (!canvas) return;
    var ctx = canvas.getContext('2d', { alpha: true });
    if (!ctx) return;

    var width = 0, height = 0, cx = 0, cy = 0;

    function resize() {
        var dpr = Math.min(window.devicePixelRatio || 1, 2);
        width = canvas.width = window.innerWidth * dpr;
        height = canvas.height = window.innerHeight * dpr;
        cx = width / 2;
        cy = height / 2;
    }
    window.addEventListener('resize', resize);
    resize();

    // Reutilización de objetivos para cero Garbage Collection (Zero Lag)
    var targets = [
        { x: width * 0.18, y: height * 0.28, vx: 0.9, vy: 0.45, w: 54, h: 108, name: "TARGET #01", weapon: "AK-47 [CHROMA]", hp: 100, armor: 100, dist: 14.2, isHostile: false, animTime: 0 },
        { x: width * 0.78, y: height * 0.22, vx: -0.7, vy: 0.55, w: 48, h: 96, name: "ENEMY [HOSTILE]", weapon: "AWM [SNIPER]", hp: 35, armor: 40, dist: 42.8, isHostile: true, animTime: 1.2 },
        { x: width * 0.82, y: height * 0.68, vx: -0.85, vy: -0.4, w: 58, h: 116, name: "PLAYER #03", weapon: "M4A1-S", hp: 92, armor: 85, dist: 18.5, isHostile: false, animTime: 2.4 },
        { x: width * 0.14, y: height * 0.62, vx: 0.65, vy: -0.75, w: 50, h: 100, name: "BOT_X86", weapon: "MP5-SD", hp: 60, armor: 70, dist: 31.0, isHostile: true, animTime: 3.6 }
    ];

    var radarAngle = 0;
    var lastTime = performance.now();

    // Dibujado ultra-optimizado de esquinas 3D de caja ESP
    function draw3DBoxCorners(bx, by, w, h, isHostile) {
        var color = isHostile ? '#ff4655' : '#00f0ff';
        var cornerLen = Math.min(w, h) * 0.22;
        ctx.strokeStyle = color;
        ctx.lineWidth = 1.8;
        ctx.shadowColor = color;
        ctx.shadowBlur = 8;

        // Esquina Sup Izq
        ctx.beginPath(); ctx.moveTo(bx, by + cornerLen); ctx.lineTo(bx, by); ctx.lineTo(bx + cornerLen, by); ctx.stroke();
        // Esquina Sup Der
        ctx.beginPath(); ctx.moveTo(bx + w - cornerLen, by); ctx.lineTo(bx + w, by); ctx.lineTo(bx + w, by + cornerLen); ctx.stroke();
        // Esquina Inf Izq
        ctx.beginPath(); ctx.moveTo(bx, by + h - cornerLen); ctx.lineTo(bx, by + h); ctx.lineTo(bx + cornerLen, by + h); ctx.stroke();
        // Esquina Inf Der
        ctx.beginPath(); ctx.moveTo(bx + w - cornerLen, by + h); ctx.lineTo(bx + w, by + h); ctx.lineTo(bx + w, by + h - cornerLen); ctx.stroke();

        ctx.shadowBlur = 0; // Desactivar glow para máximo rendimiento en los demás elementos
    }

    // Esqueleto táctico anatómico animado (Skeleton ESP)
    function drawSkeleton(t, bx, by, w, h, isHostile) {
        var color = isHostile ? 'rgba(255, 70, 85, 0.75)' : 'rgba(0, 240, 255, 0.75)';
        var headX = t.x;
        var headY = by + h * 0.14;
        var neckY = by + h * 0.22;
        var pelvisY = by + h * 0.55;
        var swing = Math.sin(t.animTime * 3) * 6;

        ctx.strokeStyle = color;
        ctx.lineWidth = 1.4;

        // Cabeza (Head Circle)
        ctx.fillStyle = isHostile ? 'rgba(255, 70, 85, 0.25)' : 'rgba(0, 240, 255, 0.25)';
        ctx.beginPath(); ctx.arc(headX, headY, h * 0.08, 0, Math.PI * 2); ctx.fill(); ctx.stroke();

        // Columna vertebral
        ctx.beginPath(); ctx.moveTo(headX, neckY); ctx.lineTo(headX, pelvisY); ctx.stroke();

        // Hombros y Brazos
        ctx.beginPath();
        ctx.moveTo(headX - w * 0.35, neckY + 4); ctx.lineTo(headX + w * 0.35, neckY + 4);
        ctx.lineTo(headX + w * 0.4, pelvisY - 6 + swing);
        ctx.moveTo(headX - w * 0.35, neckY + 4); ctx.lineTo(headX - w * 0.4, pelvisY - 6 - swing);
        ctx.stroke();

        // Caderas y Piernas
        ctx.beginPath();
        ctx.moveTo(headX, pelvisY); ctx.lineTo(headX - w * 0.3, by + h * 0.95 + swing);
        ctx.moveTo(headX, pelvisY); ctx.lineTo(headX + w * 0.3, by + h * 0.95 - swing);
        ctx.stroke();
    }

    // Bucle Principal de Renderizado Táctico (High FPS Interpolation)
    function render(now) {
        var dt = Math.min((now - lastTime) / 1000, 0.1);
        lastTime = now;

        ctx.clearRect(0, 0, width, height);

        // 1. Radar HUD Circular de Fondo
        radarAngle += dt * 0.75;
        ctx.strokeStyle = 'rgba(0, 240, 255, 0.05)';
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.arc(cx, cy, height * 0.25, 0, Math.PI * 2);
        ctx.arc(cx, cy, height * 0.42, 0, Math.PI * 2);
        ctx.moveTo(cx - width, cy); ctx.lineTo(cx + width, cy);
        ctx.moveTo(cx, cy - height); ctx.lineTo(cx, cy + height);
        ctx.stroke();

        // Línea de barrido de radar animada
        ctx.strokeStyle = 'rgba(0, 240, 255, 0.12)';
        ctx.lineWidth = 1.5;
        ctx.beginPath();
        ctx.moveTo(cx, cy);
        ctx.lineTo(cx + Math.cos(radarAngle) * height * 0.42, cy + Math.sin(radarAngle) * height * 0.42);
        ctx.stroke();

        // 2. Renderizado de Objetivos ESP
        for (var i = 0; i < targets.length; i++) {
            var t = targets[i];
            t.animTime += dt;

            // Movimiento suave con rebote suave
            t.x += t.vx * 60 * dt;
            t.y += t.vy * 60 * dt;
            if (t.x < 80 || t.x > width - 120) t.vx *= -1;
            if (t.y < 80 || t.y > height - 140) t.vy *= -1;

            var bx = t.x - t.w / 2;
            var by = t.y - t.h / 2;
            var isHostile = t.isHostile;

            // A. Snapline desde el centro inferior con gradiente
            var snapGrad = ctx.createLinearGradient(cx, height, t.x, by + t.h);
            snapGrad.addColorStop(0, isHostile ? 'rgba(255, 70, 85, 0.35)' : 'rgba(0, 240, 255, 0.35)');
            snapGrad.addColorStop(1, 'rgba(0, 0, 0, 0)');
            ctx.strokeStyle = snapGrad;
            ctx.lineWidth = 1.2;
            ctx.beginPath();
            ctx.moveTo(cx, height);
            ctx.lineTo(t.x, by + t.h);
            ctx.stroke();

            // B. Dibujar Esqueleto y Caja 3D
            drawSkeleton(t, bx, by, t.w, t.h, isHostile);
            draw3DBoxCorners(bx, by, t.w, t.h, isHostile);

            // C. Barra de Salud (Health Bar) Táctica Lateral
            var barX = bx - 8;
            var barH = t.h;
            var hpHeight = barH * (t.hp / 100);
            ctx.fillStyle = 'rgba(5, 10, 20, 0.75)';
            ctx.fillRect(barX, by, 4, barH);
            ctx.fillStyle = isHostile ? '#ff4655' : '#00f0ff';
            ctx.fillRect(barX, by + (barH - hpHeight), 4, hpHeight);

            // D. Barra de Escudo (Armor Bar)
            var armorX = bx - 14;
            var armorHeight = barH * (t.armor / 100);
            ctx.fillStyle = 'rgba(5, 10, 20, 0.75)';
            ctx.fillRect(armorX, by, 3, barH);
            ctx.fillStyle = '#7c6cff';
            ctx.fillRect(armorX, by + (barH - armorHeight), 3, armorHeight);

            // E. Etiquetas de Texto Táctico (High Contrast Monospace)
            ctx.font = 'bold 11px monospace';
            ctx.fillStyle = isHostile ? '#ff4655' : '#00f0ff';
            ctx.fillText(t.name + ' [' + t.dist.toFixed(1) + 'm]', bx, by - 18);

            ctx.font = '10px monospace';
            ctx.fillStyle = '#d0e0f5';
            ctx.fillText(t.weapon, bx, by - 5);

            ctx.fillStyle = 'rgba(200, 220, 245, 0.85)';
            ctx.fillText('HP:' + t.hp + '% | AP:' + t.armor + '%', bx, by + t.h + 14);
        }

        // 3. Mini Retícula Central Crosshair con indicador de puntería
        ctx.strokeStyle = 'rgba(0, 240, 255, 0.6)';
        ctx.lineWidth = 1.2;
        ctx.beginPath();
        ctx.moveTo(cx - 12, cy); ctx.lineTo(cx - 4, cy);
        ctx.moveTo(cx + 4, cy); ctx.lineTo(cx + 12, cy);
        ctx.moveTo(cx, cy - 12); ctx.lineTo(cx, cy - 4);
        ctx.moveTo(cx, cy + 4); ctx.lineTo(cx, cy + 12);
        ctx.stroke();

        ctx.fillStyle = '#00f0ff';
        ctx.fillRect(cx - 1, cy - 1, 2, 2);

        requestAnimationFrame(render);
    }

    requestAnimationFrame(render);
})();