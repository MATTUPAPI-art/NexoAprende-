import { spawn, spawnSync } from 'node:child_process';
import { randomBytes, randomInt } from 'node:crypto';
import { closeSync, existsSync, mkdirSync, mkdtempSync, openSync, readFileSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { setTimeout as pause } from 'node:timers/promises';
import { checkDelivery, checkSupervisedFoxy } from './delivery.mjs';

const differencesPath = 'resources/lumina/differences';
if (!['solutions.json', 'comparisons.json'].every(name => existsSync(join(differencesPath, name)))) {
    throw new Error('Provisiona los archivos privados de Diferencias según CLAUDE_FRONTEND_HANDOFF.md antes de ejecutar Chrome.');
}
const configuredPairs = JSON.parse(readFileSync(join(differencesPath, 'solutions.json'), 'utf8'));
const root = mkdtempSync(join(tmpdir(), 'lumina-browser-qa-'));
const db = join(root, 'smoke.sqlite');
closeSync(openSync(db, 'wx'));
const web = randomInt(48000, 51000);
const chromeProfile = join(root, 'chrome');
const viewCache = join(root, 'views');
mkdirSync(viewCache);
const url = `http://127.0.0.1:${web}`;
const width = Number(process.env.LUMINA_QA_WIDTH ?? 360);
if (![360, 768, 1440].includes(width)) throw new Error('Ancho de QA no admitido.');
const height = width === 360 ? 800 : 1000;
const theme = process.env.LUMINA_QA_THEME ?? 'light';
if (!['light', 'dark'].includes(theme)) throw new Error('Tema de QA no admitido.');
const touchDifferences = process.env.LUMINA_QA_TOUCH_DIFFERENCES === '1';
const visualOnly = process.env.LUMINA_QA_VISUAL === '1';
const foxyOnly = process.env.LUMINA_QA_FOXY_ONLY === '1';
const delivery = process.env.LUMINA_QA_DELIVERY === '1';
const navigationV7 = process.env.LUMINA_QA_NAV_V7 === '1';
const supervisedFoxy = process.env.LUMINA_QA_SUPERVISED_FOXY === '1';
const studentDialogsAsset = supervisedFoxy
    ? JSON.parse(readFileSync('public/build/manifest.json', 'utf8'))['resources/js/student-dialogs.js']?.file
    : null;
if (supervisedFoxy && (!studentDialogsAsset || existsSync('public/hot'))) {
    throw new Error('La regresión de diálogos requiere npm run build y los recursos de Vite compilados.');
}
const output = process.env.LUMINA_QA_CAPTURE === '1'
    ? resolve('storage/app/qa', delivery ? 'lumina-v641' : navigationV7 ? 'lumina-v70' : 'lumina-v62', String(width), theme)
    : null;
const pages = [];
const contrastReports = [];
const axeSource = process.env.LUMINA_QA_AXE ? readFileSync(process.env.LUMINA_QA_AXE, 'utf8') : null;
if (output) mkdirSync(output, { recursive: true });
const password = randomBytes(16).toString('hex');
const recovery = randomBytes(12).toString('hex');
const adminRecovery = randomBytes(12).toString('hex');
const env = { ...process.env, APP_ENV: 'demo', APP_URL: url, APP_DEBUG: 'false', APP_KEY: `base64:${randomBytes(32).toString('base64')}`,
    APP_CONFIG_CACHE: join(root, 'isolated-config.php'), VIEW_COMPILED_PATH: viewCache,
    LARAVEL_STORAGE_PATH: join(root, 'storage'),
    DB_CONNECTION: 'sqlite', DB_DATABASE: db, DB_URL: '', SESSION_DRIVER: 'database', SESSION_CONNECTION: 'sqlite',
    SESSION_COOKIE: 'lumina_browser_qa', SESSION_SECURE_COOKIE: 'false', SESSION_DOMAIN: '',
    CACHE_STORE: foxyOnly ? 'database' : 'array', DB_CACHE_CONNECTION: 'sqlite', DB_CACHE_LOCK_CONNECTION: 'sqlite', MAIL_MAILER: 'array',
    HASH_DRIVER: 'bcrypt', BCRYPT_ROUNDS: '4',
    FOXY_OLLAMA_ENABLED: process.env.LUMINA_CHROME_OLLAMA === '1' ? 'true' : 'false',
    FOXY_OLLAMA_MODEL: process.env.LUMINA_CHROME_OLLAMA_MODEL ?? 'llama3.2:3b', LUMINA_SMOKE_PASSWORD: password,
    LUMINA_SMOKE_RECOVERY: recovery, LUMINA_SMOKE_ADMIN_RECOVERY: adminRecovery };
const setup = spawnSync('php', [], { env, encoding: 'utf8', input: `<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
$db = Illuminate\\Support\\Facades\\DB::connection();
if (!$app->environment('demo') || $db->getDriverName() !== 'sqlite' || realpath($db->getDatabaseName()) !== realpath(getenv('DB_DATABASE'))) exit(10);
if (Illuminate\\Support\\Facades\\Artisan::call('migrate', ['--force' => true]) !== 0) exit(11);
if ($db->table('migrations')->count() !== 33) exit(12);
$tutor = App\\Models\\User::factory()->create(['name' => 'Tutor ficticio de QA', 'email' => 'browser@lumina.example', 'password' => getenv('LUMINA_SMOKE_PASSWORD')]);
$profile = $tutor->childProfiles()->create(['name' => 'Perfil Chrome Ficticio', 'age' => 9]);
$tutor->childProfiles()->create(['name' => 'Exploración ficticia', 'age' => 7]);
$tutor->childProfiles()->create(['name' => 'Desafío ficticio', 'age' => 16]);
${visualOnly ? `$profile->activityResults()->create(['activity_code' => 'attention-dogs', 'correct_answers' => 4, 'errors' => 1,
    'attempts' => 5, 'duration_seconds' => 20, 'level' => 1, 'completed' => true]);
App\\Services\\LearningRewards::earn($profile->id, 'qa:objetivo-ficticio', 35);` : ''}
${delivery ? `App\\Services\\LearningRewards::earn($profile->id, 'qa:demo-entrega', 35);` : ''}
${supervisedFoxy ? `App\\Services\\LearningRewards::earn($profile->id, 'qa:foxy-supervisado', 35);
App\\Services\\LearningRewards::customize($profile, 'night', 'bosque');
for ($attempt = 0; $attempt < 14; $attempt++) {
    $profile->activityResults()->create(['activity_code' => 'attention-dogs', 'correct_answers' => 4, 'errors' => 1,
        'attempts' => 5, 'duration_seconds' => 20, 'level' => 1, 'completed' => true]);
}` : ''}
${foxyOnly ? `$adult = $tutor->childProfiles()->create(['name' => 'Perfil adulto ficticio', 'age' => 18]);
$adult->forceFill(['autonomous_at' => now()])->save();
App\\Services\\LearningRewards::earn($profile->id, 'qa:vestuario', 15);
App\\Services\\LearningRewards::customize($profile, 'system', 'foxy-outfit-astronaut');
App\\Services\\LearningRewards::earn($adult->id, 'qa:vestuario', 15);
App\\Services\\LearningRewards::customize($adult, 'system', 'foxy-outfit-scholar');` : ''}
$professional = App\\Models\\User::factory()->professional()->create(['name' => 'Profesional ficticio de QA', 'email' => 'professional-browser@lumina.example', 'password' => getenv('LUMINA_SMOKE_PASSWORD')]);
$professional->forceFill(['two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'), 'two_factor_confirmed_at' => now(),
    'two_factor_recovery_codes' => encrypt(json_encode([getenv('LUMINA_SMOKE_RECOVERY')]))])->save();
$admin = App\\Models\\User::factory()->create(['name' => 'Administrador ficticio de QA', 'role' => 'admin', 'email' => 'admin-browser@lumina.example', 'password' => getenv('LUMINA_SMOKE_PASSWORD')]);
$admin->forceFill(['two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'), 'two_factor_confirmed_at' => now(),
    'two_factor_recovery_codes' => encrypt(json_encode([getenv('LUMINA_SMOKE_ADMIN_RECOVERY')]))])->save();
$identity = $professional->professionalProfile()->create(['specialty'=>'Educación de muestra','license_number'=>'DEMO-CHROME-1']);
$identity->forceFill(['verified' => true])->save();
$profile->professionals()->attach($identity->id, ['allow_progress'=>true,'allow_questionnaires'=>true]);
$consent = App\\Models\\ProfessionalConsent::create(['child_profile_id'=>$profile->id,'professional_profile_id'=>$identity->id,
    'allow_progress'=>true,'allow_questionnaires'=>true,'status'=>'active','accepted_at'=>now()]);
$db->table('educational_conversations')->insert(['child_profile_id'=>$profile->id,'professional_profile_id'=>$identity->id,
    'owner_id'=>$tutor->id,'consent_id'=>$consent->id,'created_at'=>now(),'updated_at'=>now()]);
${navigationV7 ? `$db->table('educational_messages')->insert([
    'educational_conversation_id'=>$db->table('educational_conversations')->value('id'),
    'sender_id'=>$professional->id,'kind'=>'message','body'=>encrypt('Mensaje ficticio de QA'),'created_at'=>now(),'updated_at'=>now()
]);` : ''}
App\\Models\\ActivityAssignment::create(['child_profile_id'=>$profile->id,'professional_profile_id'=>$identity->id,'activity_code'=>'memory-pairs']);
$draft = $identity->questionnaires()->create(['title'=>'Plantilla ficticia de Chrome']);
$draft->questions()->create(['question_text'=>'¿Qué aprendiste de la historia?', 'question_type'=>'written', 'position'=>1]);
$publishing = $app->make(App\\Services\\QuestionnairePublishing::class);
$app->make(App\\Services\\ProfessionalTemplates::class)->publish($identity,$draft->id,$publishing->fingerprint($draft->fresh()->load('questions.options')),false);
$delivered = $identity->questionnaires()->create(['title'=>'Cuestionario ficticio publicado','visibility'=>'assigned','is_active'=>true]);
$delivered->questions()->create(['question_text'=>'¿Qué parte de la lectura recuerdas?', 'question_type'=>'written','position'=>1,'is_required'=>true]);
$delivered->load('questions.options');
[$version] = $publishing->publish($delivered, $professional->id, $delivered->draftManifest(), $delivered->publicationRevision(null));
$delivered->assignments()->create(['child_profile_id'=>$profile->id,'questionnaire_version_id'=>$version->id,'assigned_at'=>now()]);
` });
if (setup.status !== 0) throw new Error(`Base ficticia no preparada (${setup.status}).`);
const server = spawn('php', ['-S', `127.0.0.1:${web}`, resolve('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')],
    { cwd: resolve('public'), env, windowsHide: true, stdio: 'ignore' });
const chrome = process.env.LUMINA_CHROME_BINARY ?? 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const browser = spawn(chrome, ['--headless=new', '--disable-gpu', '--no-first-run',
    '--disable-background-networking', '--window-size=' + width + ',' + height, '--user-data-dir=' + chromeProfile,
    '--remote-debugging-port=0', 'about:blank'], { windowsHide: true, stdio: 'ignore' });

async function until(probe, label, attempts = 100) {
    for (let i = 0; i < attempts; i++) {
        try { const result = await probe(); if (result) return result; } catch { /* transient navigation */ }
        await pause(150);
    }
    throw new Error(label);
}

let socket;
try {
    await until(async () => (await fetch(`${url}/login`)).ok, 'Servidor de demostración no disponible.');
    const devtools = await until(() => Number(readFileSync(join(chromeProfile, 'DevToolsActivePort'), 'utf8').split('\n')[0]),
        'Chrome no abrió su puerto de depuración.');
    const target = await until(async () => (await (await fetch(`http://127.0.0.1:${devtools}/json/list`)).json()).find(item => item.type === 'page'),
        'Chrome sin objetivo de depuración.');
    socket = new WebSocket(target.webSocketDebuggerUrl);
    await new Promise((ok, fail) => { socket.addEventListener('open', ok, { once: true }); socket.addEventListener('error', fail, { once: true }); });
    let seq = 0;
    const responses = new Map();
    socket.addEventListener('message', ({ data }) => {
        const msg = JSON.parse(data);
        if (responses.has(msg.id)) { responses.get(msg.id)(msg.result); responses.delete(msg.id); }
    });
    const cdp = (method, params = {}) => new Promise(ok => {
        const id = ++seq;
        responses.set(id, ok);
        socket.send(JSON.stringify({ id, method, params }));
    });
    const evaluate = async expression => (await cdp('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true }))?.result?.value;
    async function startProfile(id, stage) {
        const form = JSON.stringify(`form[action$="/perfiles/${id}/modo-supervisado"]`);
        await until(() => evaluate(`!!document.querySelector(${form})`), 'No apareció el perfil ficticio ' + stage);
        await evaluate(`document.querySelector(${form}).requestSubmit()`);
        await until(() => evaluate(`document.readyState === "complete" && document.body.dataset.stage === ${JSON.stringify(stage)}`), 'No se abrió el perfil ' + stage);
    }
    async function leaveProfile() {
        await until(() => evaluate('document.body.hasAttribute("data-dialogs-managed")'), 'El gestor de la salida supervisada no terminó de cargar.');
        await evaluate('document.querySelector("[data-exit-modal]").click()');
        await until(() => evaluate('!!document.querySelector("dialog[open] input[name=password]")'), 'No se abrió la salida supervisada desde la barra superior.');
        await evaluate(`const input = document.querySelector('dialog[open] input[name=password]'); input.value=${JSON.stringify(password)}; input.form.requestSubmit();`);
        await until(() => evaluate('location.pathname === "/panel" && !!document.querySelector("form[action$=modo-supervisado]")'), 'La salida no regresó al panel familiar.');
    }
    async function loginTutor() {
        await cdp('Page.navigate', { url: `${url}/login` });
        await until(() => evaluate('!!document.querySelector("input[name=email]")'), 'No se abrió el acceso del tutor ficticio.');
        await evaluate(`document.querySelector('input[name=email]').value='browser@lumina.example'; document.querySelector('input[name=password]').value=${JSON.stringify(password)}; document.querySelector('input[name=email]').form.requestSubmit();`);
        await until(() => evaluate('location.pathname === "/panel" && !!document.querySelector("form[action$=modo-supervisado]")'), 'El tutor ficticio no regresó al panel.');
    }
    async function reloadPage() {
        const started = await evaluate('performance.timeOrigin');
        await cdp('Page.reload');
        await until(() => evaluate('performance.timeOrigin !== ' + started), 'La recarga no abrió un documento nuevo.');
    }
    async function capture(name, anchor = null) {
        await until(() => evaluate('document.documentElement.dataset.colorMode === ' + JSON.stringify(theme)), 'No se conservó el tema en ' + name);
        const header = { '03-tutor': '[data-dashboard-nav]', '04-estudiante': '.sp-topbar', '09-profesional': '[data-dashboard-nav]', '13-administracion': '.admin-bar' }[name];
        if (header) {
            await until(() => evaluate(`(async () => {
                const bar = document.querySelector(${JSON.stringify(header)});
                if (!bar) return false;
                scrollTo({top: 240, behavior: 'instant'});
                await new Promise(resolve => requestAnimationFrame(resolve));
                const top = bar.getBoundingClientRect().top;
                const visible = scrollY > 0 && top >= 0 && top < 2 && bar.getBoundingClientRect().bottom > 0;
                scrollTo({top: 0, behavior: 'instant'});
                return visible;
            })()`), 'La navegación superior dejó de estar visible en ' + name);
        }
        if (!output) return;
        if (axeSource) {
            if (!await evaluate('typeof axe !== "undefined"')) await cdp('Runtime.evaluate', { expression: axeSource });
            const result = await evaluate(`axe.run({ runOnly: ['color-contrast'], resultTypes: ['violations', 'incomplete'] }).then(result => ({
                violations: result.violations.flatMap(rule => rule.nodes.map(node => ({ target: node.target, summary: node.failureSummary }))),
                incomplete: result.incomplete.flatMap(rule => rule.nodes.map(node => node.target))
            }))`);
            if (!result) throw new Error('axe no produjo un resultado para ' + name);
            contrastReports.push({ name, ...result });
            writeFileSync(join(output, 'contrast.json'), JSON.stringify(contrastReports, null, 2));
        }
        await evaluate('Promise.race([document.fonts.ready, new Promise(resolve => setTimeout(resolve, 1500))]).then(() => true)');
        const frame = await until(() => evaluate(`(async () => {
            const anchor = ${JSON.stringify(anchor)};
            const target = anchor ? document.querySelector(anchor) : document.body;
            if (!target) return null;
            const top = anchor ? scrollY + target.getBoundingClientRect().top - 80 : 0;
            window.scrollTo({top, behavior: 'instant'});
            await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
            const rect = target.getBoundingClientRect();
            return anchor ? rect.top < innerHeight / 2 && rect.bottom > 75 && { scrollY, anchorTop: rect.top } : scrollY < 1 && { scrollY };
        })()`), 'La captura no encuadró la sección de ' + name);
        const { data } = await cdp('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false, fromSurface: true });
        const png = Buffer.from(data, 'base64');
        if (png.readUInt32BE(16) !== width || png.readUInt32BE(20) !== height) {
            throw new Error('Tamaño de captura inesperado en ' + name + ': ' + png.readUInt32BE(16) + '×' + png.readUInt32BE(20));
        }
        writeFileSync(join(output, name + '.png'), png);
        pages.push({ name, ...frame, ...(await evaluate(`(() => ({
            route: location.pathname, title: document.title, color: getComputedStyle(document.body).color,
            background: getComputedStyle(document.body).backgroundColor,
            overflow: document.documentElement.scrollWidth - document.documentElement.clientWidth,
            edges: [...document.querySelectorAll('body *')].filter(element => element.getBoundingClientRect().right > document.documentElement.clientWidth + 2)
                .slice(0, 12).map(element => element.id || element.getAttribute('class') || element.tagName),
            topLinks: [...document.querySelectorAll('header a, nav a')].filter(a => a.getClientRects().length).map(a => a.pathname)
        }))()`)) });
        writeFileSync(join(output, 'routes.json'), JSON.stringify(pages, null, 2));
    }
    const setMotion = value => cdp('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value }] });
    async function checkVideo(id) {
        const selector = JSON.stringify('#' + id);
        const control = JSON.stringify('#' + id.replace('-bg', '') + '-pause-btn');
        await until(() => evaluate('document.querySelector(' + selector + ')?.paused && document.querySelector(' + control + ')?.hidden'),
            'Movimiento reducido no ocultó el control y pausó ' + id);
        await setMotion('no-preference');
        await until(() => evaluate('(() => { const v = document.querySelector(' + selector
            + '); return v?.videoWidth === 1280 && v.videoHeight === 720 && v.duration >= 8 && v.duration <= 12.1 && v.muted && !v.paused; })()'),
        'Video no reprodujo el MP4 local 1280 × 720 en el intervalo previsto: ' + id);
        await evaluate('document.querySelector(' + control + ').click()');
        await until(() => evaluate('document.querySelector(' + selector + ').paused'), 'El control no pausó ' + id);
        await evaluate('document.querySelector(' + control + ').click()');
        await until(() => evaluate('!document.querySelector(' + selector + ').paused'), 'El control no reanudó ' + id);
        await setMotion('reduce');
        await until(() => evaluate('document.querySelector(' + selector + ').paused'), 'El video siguió con movimiento reducido.');
    }
    await cdp('Emulation.setDeviceMetricsOverride', { width, height, screenWidth: width, screenHeight: height, deviceScaleFactor: 1, mobile: width < 900 });
    if (navigationV7) {
        await checkNavigationV7();
    } else if (supervisedFoxy) {
        await checkSupervisedFoxy({ cdp, evaluate, until, loginTutor, startProfile, leaveProfile, reloadPage, setMotion, width, studentDialogsAsset });
    } else if (delivery) {
        await checkDelivery({ cdp, evaluate, until, loginTutor, startProfile, leaveProfile, reloadPage, capture,
            setMotion, url, width, theme, ollama: env.FOXY_OLLAMA_ENABLED === 'true' });
    } else if (foxyOnly) {
        await checkFoxy();
    } else {
        await runDemo();
    }

    async function checkNavigationV7() {
        const click = selector => evaluate(`document.querySelector(${JSON.stringify(selector)}).click()`);
        const fit = () => evaluate(`innerWidth === ${width} && visualViewport.scale === 1 && document.documentElement.scrollWidth <= ${width} + 1`);
        await cdp('Emulation.setPageScaleFactor', { pageScaleFactor: 1 });
        await setMotion('reduce');
        await loginTutor();
        await evaluate(`luminaTheme.set(${JSON.stringify(theme)})`);
        await until(() => evaluate(`document.querySelector('[data-unread-message-threads]')?.textContent === '1'
            && +document.querySelector('[data-unread-notifications]').textContent > 0
            && document.querySelectorAll('.game-card img').length === 6
            && !document.querySelector('.profile-actions a[href*="/juegos"]')`), 'Faltan indicadores o portadas informativas.');
        await until(fit, 'Desborda el panel familiar.');
        await capture('03-tutor');
        await capture('03b-tutor-perfiles', '#profiles-title');
        if (width < 1440) await capture('03c-tutor-juegos', '#games-title');
        await click('[aria-label="Menú de perfil"]');
        await capture('03d-menu-perfil');
        await click('a[href$="/cuenta/perfil"]');
        await until(() => evaluate('!!document.querySelector("input[name=nickname]")'), 'No abrió el perfil del tutor.');
        await capture('03e-perfil-adulto');
        await capture('03f-perfil-fondo', '[data-background-fields]');
        await evaluate(`(() => {
            const name = document.querySelector('input[name=nickname]');
            name.value = 'Apodo ficticio V7';
            name.form.elements.background.value = 'orange';
            name.form.elements.intensity.value = 75;
            name.form.requestSubmit();
        })()`);
        await until(() => evaluate('document.querySelector(".adult-profile [role=status]")?.textContent.includes("Perfil guardado")'), 'No se guardó el fondo del tutor.');
        await click('[aria-label="Volver al panel"]');
        await until(() => evaluate(`document.querySelector('main h1')?.textContent.includes('Apodo ficticio V7')
            && getComputedStyle(document.body).backgroundImage.includes('radial-gradient') === ${theme === 'light'}`),
            'El fondo del tutor no respetó el tema.');
        await evaluate(`(() => {
            const search = document.querySelector('input[name=name]');
            search.value = 'perfil chrome'; search.form.elements.age.value = 9; search.form.requestSubmit();
        })()`);
        await until(() => evaluate('location.search.includes("age=9") && document.querySelectorAll(".profile-card").length === 1'), 'No filtró estudiantes por nombre y edad.');
        await startProfile(1, 'preadolescente');
        await evaluate(`(() => {
            const fields = document.querySelector('[data-background-fields]');
            fields.closest('details').open = true;
            fields.querySelector('input[name=background][value=pink]').checked = true;
            fields.closest('form').requestSubmit();
        })()`);
        await until(() => evaluate('document.readyState === "complete" && document.body.innerText.includes("Fondo guardado.")'), 'El fondo del estudiante no se guardó.');
        await capture('04-estudiante');
        await capture('04b-estudiante-fondo', '.sp-bg-panel');
        const mapUrl = await evaluate('document.querySelector(".sp-game-card")?.href');
        if (!mapUrl) throw new Error('No se encontró la portada del estudiante.');
        await cdp('Page.navigate', {url: mapUrl});
        await until(() => evaluate(`location.pathname === ${JSON.stringify(new URL(mapUrl).pathname)} && document.readyState === "complete"`), 'No abrió el mapa del estudiante.');
        const gameTheme = await evaluate(`({ mode: document.documentElement.dataset.colorMode, fill: getComputedStyle(document.body).backgroundImage })`);
        if (gameTheme.mode !== theme || gameTheme.fill.includes('50% 30%') !== (theme === 'light')) {
            throw new Error('El fondo del perfil no llegó a juegos: ' + JSON.stringify(gameTheme));
        }
        await cdp('Page.navigate', {url: url + '/modo-supervisado'});
        await leaveProfile();

        await evaluate('document.querySelector("form[action$=logout]").requestSubmit()');
        await until(() => evaluate('!!document.querySelector("a[href$=login]")'), 'No cerró sesión el tutor.');
        await cdp('Page.navigate', {url: url + '/login'});
        await until(() => evaluate('!!document.querySelector("input[name=email]")'), 'No abrió el acceso profesional.');
        await evaluate(`const field = document.querySelector('input[name=email]'); field.value='professional-browser@lumina.example';
            field.form.elements.password.value=${JSON.stringify(password)}; field.form.requestSubmit();`);
        await until(() => evaluate('!!document.querySelector("#recovery-code")'), 'Faltó MFA profesional.');
        await evaluate(`const field = document.querySelector('#recovery-code'); field.value=${JSON.stringify(recovery)}; field.form.requestSubmit();`);
        await until(() => evaluate('location.pathname === "/panel-profesional" && document.readyState === "complete" && !!document.querySelector("[data-dashboard-nav] input[name=tutor], main input[name=tutor]")'), 'No abrió el panel profesional compartido.');
        await until(fit, 'Desborda el panel profesional.');
        await capture('09-profesional');
        await capture('09b-profesional-estudiantes', '#students-title');
        await evaluate(`const field = document.querySelector('input[name=tutor]'); field.value='tutor ficticio'; field.form.requestSubmit();`);
        await until(() => evaluate(`location.search.includes('tutor=') && document.querySelectorAll('.cp-card').length === 1
            && !!document.querySelector('.cp-card a[href$="/mensajes-educativos/1"]')`),
            'La búsqueda profesional no conservó el vínculo y su chat autorizado.');
        for (const [path, name] of [['/panel-profesional/perfil', '10-perfil-profesional'], ['/panel-profesional/cuestionarios', '11-cuestionarios']]) {
            await cdp('Page.navigate', {url: url + path});
            await until(() => evaluate(`location.pathname === ${JSON.stringify(path)} && document.readyState === 'complete' && !!document.querySelector('[data-dashboard-nav]')`), 'No abrió ' + path + ' con la barra compartida.');
            await until(fit, 'Desborda ' + path);
            await capture(name);
        }
        console.log(`Chrome V7.0 ${width}px ${theme}: tutor y profesional, filtros, contadores, fondos por perfil y salida supervisada.`);
    }

    async function checkFoxy() {
        await loginTutor();
        await until(() => evaluate(`document.readyState === 'complete' && !!document.querySelector('[data-foxy-transport]')`), 'El widget no terminó de cargar.');
        const openWidget = () => evaluate("document.querySelector('[data-foxy-widget]').open = true");
        const guideHistory = 'document.querySelector("#foxy-history")?.textContent';
        const widgetHistory = 'document.querySelector("[data-fw-chat]")?.textContent';
        const idleGuide = 'getComputedStyle(document.querySelector("[data-foxy-progress]")).display === "none"';
        async function send(selector, question, expectedStatus) {
            const pending = await evaluate(`(() => {
                const field = document.querySelector(${JSON.stringify(selector)});
                field.value = ${JSON.stringify(question)};
                field.form.requestSubmit();
                return field.form.hasAttribute('aria-busy') && (
                    !!document.querySelector('[data-msg-status="thinking"]') ||
                    document.querySelector('[data-foxy-progress]')?.hidden === false
                );
            })()`);
            if (!pending) throw new Error('No apareció el estado pendiente: ' + question);
            const answer = await until(() => evaluate(`(() => {
                if (document.querySelector('[data-foxy-transport][aria-busy], [data-msg-status="thinking"]')) return;
                const messages = document.querySelectorAll('[data-msg-status], [data-foxy-response]');
                const last = messages[messages.length - 1];
                return last && { status: last.dataset.msgStatus ?? last.dataset.foxyResponse, text: last.textContent.trim() };
            })()`), 'Foxy no completó: ' + question, 285);
            if (answer.status !== expectedStatus || !answer.text) {
                throw new Error(question + ': se esperaba ' + expectedStatus + ', se obtuvo ' + JSON.stringify(answer));
            }
            console.log('Foxy ' + expectedStatus + ': ' + question + ' → ' + answer.text);
        }

        await openWidget();
        const csrf = await fetch(url + '/ayuda/conversacion', { method: 'POST', headers: { Accept: 'application/json', 'Sec-Fetch-Site': 'cross-site' } });
        if (csrf.status !== 419) throw new Error('CSRF devolvió ' + csrf.status);
        await send('[data-fw-input]', 'Hola', 'guide');
        await send('[data-fw-input]', '¿Qué juegos hay?', 'guide');
        await evaluate("document.querySelector('.fw-hist-link').click()");
        await until(() => evaluate(guideHistory + '?.includes("¿Qué juegos hay?")'), 'El chat completo no recuperó el mensaje del widget.');
        await until(() => evaluate("document.readyState === 'complete'"), 'El chat completo no terminó de cargar.');
        if (!await evaluate(idleGuide)) throw new Error('El chat muestra pensamiento sin solicitud.');
        await send('#foxy-question', 'Qué es Lúmina', 'guide');
        await send('#foxy-question', '¿Cómo funcionan los puntos?', 'guide');
        const modelStatus = env.FOXY_OLLAMA_ENABLED === 'true' ? 'generated' : 'offline';
        await send('#foxy-question', 'Propón dos pasos para practicar la fluidez lectora con un texto breve.', modelStatus);
        if (!await evaluate(idleGuide)) throw new Error('El chat mantuvo pensamiento tras responder.');
        await evaluate("document.querySelector('.fc-back').click()");
        await until(() => evaluate(widgetHistory + '?.includes("¿Cómo funcionan los puntos?")'), 'El widget no recuperó el mensaje del chat completo.');
        await until(() => evaluate("document.readyState === 'complete'"), 'El widget no terminó de cargar al regresar.');
        await openWidget();
        await send('[data-fw-input]', 'Sugiere un ejercicio corto para ampliar el vocabulario.', modelStatus);
        await send('[data-fw-input]', 'Hola Foxy', 'error');
        if (!await evaluate(`document.querySelector('[data-fw-input]').value === 'Hola Foxy' && ${widgetHistory}.includes('límite de mensajes')`)) {
            throw new Error('La interfaz no conservó el mensaje limitado.');
        }

        await cdp('Page.navigate', { url: url + '/mi-perfil/4' });
        await until(() => evaluate(`document.querySelector('[data-foxy-widget] [data-foxy-outfit]')?.getAttribute('src').includes('/scholar.png')`), 'El widget del perfil autónomo no mostró su vestuario.');
        await evaluate("document.querySelector('.fw-hist-link').click()");
        await until(() => evaluate(`location.search === '?student_profile=4' && document.querySelector('.fc-title [data-foxy-outfit]')?.getAttribute('src').includes('/scholar.png')`), 'El chat completo no mostró el vestuario propio.');
        if (await evaluate(guideHistory + '?.includes("¿Cómo funcionan los puntos?")')) throw new Error('El perfil autónomo recibió historial del tutor.');

        await cdp('Page.navigate', { url: url + '/panel' });
        await startProfile(1, 'preadolescente');
        await until(() => evaluate(`document.querySelector('[data-foxy-widget] [data-foxy-outfit]')?.getAttribute('src').includes('/astronaut.png')`), 'El perfil supervisado no mostró su vestuario.');
        await openWidget();
        await evaluate(`document.querySelector('.fw-quick-wrap').open = true; document.querySelector('[data-fw-topic="rest"]').click()`);
        await until(() => evaluate(`!!document.querySelector('[data-fw-chat] [data-msg-status="guide"]')`), 'No llegó la ayuda controlada.');
        const protection = await evaluate(`(async () => {
            const form = document.querySelector('[data-fw-form]');
            const body = new FormData(form);
            body.set('question', 'Texto ficticio'); body.set('topic', 'rest');
            const options = { method: 'POST', headers: { Accept: 'application/json' }, body };
            const [student, adult, guide] = await Promise.all([
                fetch(form.action, options),
                fetch('/ayuda/conversacion', options),
                fetch('/ayuda', { headers: { Accept: 'application/json' } }),
            ]);
            return [!!document.querySelector('[data-fw-input]'), student.status, adult.ok, guide.status];
        })()`);
        if (JSON.stringify(protection) !== '[true,422,false,403]') throw new Error('Protecciones en supervisión: ' + protection);
        await leaveProfile();
        await startProfile(3, 'adolescente');
        if (await evaluate(`!!document.querySelector('[data-foxy-widget] [data-foxy-outfit]')`)) {
            throw new Error('El perfil hermano heredó el vestuario.');
        }
        console.log('Chrome ' + width + ' px: ambos chats, CSRF 419, límite 429, aislamiento, ayudas 422/403 y vestuario en SQLite ficticia.');
    }

    async function runDemo() {
    await setMotion('reduce');
    await cdp('Page.navigate', { url: `${url}/` });
    await until(() => evaluate('document.querySelector("[data-pg-static]:checked")?.disabled && document.querySelector("#lumina-playground").hidden && !document.querySelector("[data-pg-alternative]").hidden'), 'La exploración pública no respetó el movimiento reducido.');
    await until(() => evaluate(`(async () => {
        const sprite = JSON.parse(document.querySelector('[data-pg-assets]').textContent).find(asset => asset.id === 'flojera');
        const image = new Image(); image.src = sprite.src;
        await image.decode(); return image.naturalWidth === 256;
    })()`), 'No cargó el recurso ilustrado de Flojera.');
    await until(() => evaluate(`(() => {
        const logo = document.querySelector('header img[src$="lumina-logo.png"]');
        return logo?.naturalWidth === 1024 && getComputedStyle(document.querySelector('[data-playground]')).backgroundImage.includes('space.webp');
    })()`), 'No se integraron el logo o el fondo espacial.');
    await evaluate(`const picker = document.querySelector('#lumina-color-mode'); picker.value = ${JSON.stringify(theme)}; picker.dispatchEvent(new Event('change'));`);
    await reloadPage();
    await until(() => evaluate(`document.querySelector('#lumina-color-mode')?.value === ${JSON.stringify(theme)} && document.querySelector('[data-pg-static]:checked')?.disabled`), 'El tema elegido o el universo no se restauraron al recargar.');
    await evaluate(`document.querySelector('#pg-category').value = 'animals';
        document.querySelector('#pg-category').dispatchEvent(new Event('change'));
        document.querySelector('[data-pg-launch]').click(); document.querySelector('[data-pg-launch]').click();
        document.querySelector('[data-pg-catch]').click();`);
    await until(() => evaluate('document.querySelector("[data-pg-score]").value === "7" && localStorage.getItem("lumina.playground.record") === "7"'), 'El universo no registró los puntos recreativos y el récord.');
    await evaluate(`document.querySelector('[data-pg-reset]').click();
        for (let turn = 0; turn < 8; turn++) document.querySelector('[data-pg-launch]').click();`);
    await until(() => evaluate('document.querySelector("[data-pg-rules]").open && document.querySelector("[data-pg-launch]").disabled'), 'La ronda no terminó tras seis rebotes de Flojera.');
    await capture('00-universo', '[data-playground]');
    const record = await evaluate('localStorage.getItem("lumina.playground.record")');
    await reloadPage();
    await until(() => evaluate(`document.querySelector('[data-pg-record]')?.value === ${JSON.stringify(record)}`), 'El récord no persistió al recargar.');
    if (process.env.LUMINA_QA_ANIMATED === '1') {
        await setMotion('no-preference');
        await until(() => evaluate('!document.querySelector("#lumina-playground").hidden && !document.querySelector("[data-pg-alternative]").getClientRects().length'), 'La alternativa por turnos quedó visible en el modo animado.');
        const target = await evaluate(`(async () => {
            const canvas = document.querySelector('#lumina-playground');
            canvas.scrollIntoView({block: 'center', behavior: 'instant'});
            document.querySelector('[data-pg-reset]').click();
            await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
            const box = canvas.getBoundingClientRect();
            return { x: box.left + box.width * .75, y: box.top + box.height / 2 };
        })()`);
        await cdp('Input.dispatchMouseEvent', { type: 'mousePressed', ...target, button: 'left', buttons: 1, clickCount: 1 });
        const moved = { x: target.x + 120, y: target.y };
        await cdp('Input.dispatchMouseEvent', { type: 'mouseMoved', ...moved, button: 'left', buttons: 1 });
        await cdp('Input.dispatchMouseEvent', { type: 'mouseReleased', ...moved, button: 'left', clickCount: 1 });
        await until(() => evaluate('Number(document.querySelector("[data-pg-score]").value) >= 1'), 'El lanzamiento animado no registró un rebote.');
        await capture('00b-universo-animado', '#lumina-playground');
        await setMotion('reduce');
    }
    if (width <= 900) {
        await until(() => evaluate('document.querySelector("#nav-hamburger").getBoundingClientRect().right <= screen.width'), 'El menú móvil quedó recortado.');
        await evaluate('document.querySelector("#nav-hamburger").click()');
        await until(() => evaluate('!!document.querySelector(\'#nav-mobile-panel a[href$="/register"]\')?.getClientRects().length'), 'No se encuentra el registro dentro del menú móvil.');
        await evaluate('document.querySelector("#nav-hamburger").click()');
    }
    await checkVideo('hero-bg-video');
    await capture('01-inicio');
    await evaluate(`document.querySelector('[data-example-answer=true]').click()`);
    await until(() => evaluate('document.querySelector("[data-public-practice]").innerText.includes("¡Correcto!")'), 'La muestra pública no respondió.');
    await cdp('Page.navigate', { url: `${url}/login` });
    await until(() => evaluate('!!document.querySelector("input[name=email]")'), 'No se mostró el formulario de acceso.');
    await checkVideo('login-bg-video');
    await capture('02-ingreso');
    await evaluate(`document.querySelector('input[name=email]').value='browser@lumina.example'; document.querySelector('input[name=password]').value=${JSON.stringify(password)}; document.querySelector('input[name=email]').form.requestSubmit();`);
    try {
        await until(() => evaluate('!!document.querySelector("form[action$=modo-supervisado]")'), 'No se abrió el panel familiar.');
    } catch (error) {
        console.error(await evaluate('JSON.stringify({ path: location.pathname, title: document.title, messages: [...document.querySelectorAll("[role=alert]")].map(element => element.textContent.trim()) })'));
        throw error;
    }
    await capture('03-tutor');
    await evaluate(`document.querySelector('a[href$="/notificaciones"]').click()`);
    await until(() => evaluate('document.body.innerText.includes("Actividad asignada")'), 'La bandeja familiar no mostró la actividad.');
    await evaluate(`document.querySelector('form[action$="/leer-todas"]').requestSubmit()`);
    await until(() => evaluate('document.body.innerText.includes("0 sin leer.")'), 'La bandeja no conservó la lectura.');
    await evaluate('document.querySelector("a[href$=panel]").click()');
    await until(() => evaluate(`!!document.querySelector('a[href$="/juegos#attention-dogs"]')`), 'No se pudo volver al panel familiar.');
    await evaluate(`document.querySelector('a[href$="/perfiles/1/juegos#attention-dogs"]').click()`);
    await until(() => evaluate(`document.querySelector('.gm-back')?.pathname === '/panel'`), 'Volver desde el mapa familiar no apunta al panel.');
    await evaluate('document.querySelector(".gm-back").click()');
    await until(() => evaluate('!!document.querySelector("form[action$=modo-supervisado]")'), 'El retorno familiar no abrió el panel.');
    await startProfile(1, 'preadolescente');
    if (visualOnly) {
        const balance = await evaluate('Number(document.querySelector("#recompensas .sr-stat-value").textContent.trim())');
        if (balance !== 35) throw new Error('El saldo educativo cambió tras jugar en el universo público.');
    }
    await evaluate('document.querySelector("[data-foxy-widget] summary").click(); document.querySelector("[data-foxy-call]").click()');
    await until(() => evaluate('!!document.querySelector("[data-foxy-call-status]").textContent && document.querySelector("[data-foxy-expression]").src.endsWith("surprised.png") && !document.querySelector("#widget-foxy-question")'),
        'Foxy debe mostrar ayuda controlada durante la supervisión.');
    await evaluate('for (let call = 0; call < 4; call++) document.querySelector("[data-foxy-call]").click()');
    await until(() => evaluate('document.querySelector("[data-foxy-expression]").src.endsWith("sleepy.png") && document.querySelector("[data-foxy-call-status]").textContent.includes("cuando te apetezca")'), 'Foxy no mostró el estado de descanso.');
    const studentScreen = await evaluate(`JSON.stringify({ width: screen.width, stage: document.querySelector('.sp-stage')?.textContent.trim(), foxy: !!document.querySelector('[data-foxy-state=welcome]') })`);
    const student = JSON.parse(studentScreen);
    if (student.width !== width || student.stage !== 'Aventureros' || !student.foxy) {
        throw new Error(`Etapa, ancho o Foxy inesperado: ${studentScreen}`);
    }
    await evaluate('const foxy = document.querySelector("[data-foxy-widget]"); if (foxy.open) foxy.querySelector("summary").click()');
    await capture('04-estudiante');
    await evaluate('document.querySelector(".sp-hamburger").click()');
    await until(() => evaluate('document.querySelector("#sp-nav a[href$=juegos]").getClientRects().length > 0'), 'No se abrió la navegación del estudiante.');
    await evaluate('document.querySelector("#sp-nav a[href$=juegos]").click()');
    await until(() => evaluate('document.querySelectorAll("[data-level]").length === 300'), 'El catálogo no mostró los 300 niveles.');
    if (!await evaluate(`document.querySelector('.gm-back')?.pathname === '/modo-supervisado'`)) throw new Error('Volver desde supervisión apunta fuera del modo.');
    await until(() => evaluate(`(async () => {
        const covers = [...document.querySelectorAll('.gm-world-banner')];
        if (covers.length !== 6) return false;
        const paths = covers.map(cover => getComputedStyle(cover).backgroundImage.split('"')[1]);
        await Promise.all(paths.map(async path => { const image = new Image(); image.src = path; await image.decode(); if (image.naturalWidth !== 800) throw new Error(); }));
        return paths.every(path => path.includes('/games/covers/')) && new Set(paths).size === 6;
    })()`), 'El mapa no cargó las seis portadas Vol. 4.');
    await capture('05-mapa');
    async function startRound(game, selector) {
        await until(() => evaluate('!!document.querySelector(' + JSON.stringify('#' + game + ' form') + ')'), 'No apareció el juego ' + game);
        await evaluate('document.querySelector(' + JSON.stringify('#' + game + ' form') + ').requestSubmit()');
        await until(() => evaluate('!!document.querySelector(' + JSON.stringify(selector) + ')'), 'No se abrió el tablero de ' + game);
    }
    async function returnToMap() {
        await evaluate('document.querySelector(".gp-back").click()');
        await until(() => evaluate('document.querySelectorAll("[data-level]").length === 300'), 'No se volvi? al mapa.');
    }
    if (!visualOnly) {
        await startRound('attention-dogs', '.gi-field');
        for (let level = 1; level <= 4; level++) {
            for (let step = 0; step < 4; step++) {
                await until(() => evaluate('document.querySelector("[data-game-progress]")?.textContent.trim().endsWith("' + (step + 1) + ' de 4")'), 'El servidor no avanzó el desafío.');
                while (!await evaluate('!!document.querySelector(\'[data-game-key="next"]\')')) {
                    const moved = await evaluate('(() => { const clue = document.querySelector(".gi p [role=img]")?.getAttribute("aria-label"); const target = [...document.querySelectorAll(".gi-field button:not(:disabled)")].find(button => button.getAttribute("aria-label").startsWith(clue + " en")); if (!target) return false; target.click(); return true; })()');
                    if (!moved) throw new Error('No se encontró el estímulo visible.');
                    await until(() => evaluate('!document.querySelector("[data-game-board]").hasAttribute("aria-busy")'), 'No respondió la acción de atención.');
                }
                await evaluate('document.querySelector(\'[data-game-key="next"]\').click()');
            }
            await until(() => evaluate('document.body.innerText.includes("Nivel completado")'), 'No se registr? un nivel completo.');
            if (level < 4) {
                await evaluate('document.querySelector(\'input[name="level"][value="' + (level + 1) + '"]\').form.requestSubmit()');
                await until(() => evaluate('!!document.querySelector(".gi-field")'), 'No abrió el siguiente nivel.');
            }
        }
        await returnToMap();
        await until(() => evaluate('!!document.querySelector(\'#attention-dogs [data-level="3"][data-level-state="Completado"]\')'), 'El mapa no reflej? el progreso.');
        await startRound('memory-pairs', '.gi-field--memory button');
        await evaluate('document.querySelector(".gi-field--memory button").click()');
        await until(() => evaluate('document.querySelector(".gi-field--memory button").dataset.pending === "true"'), 'La tarjeta no se volteó.');
        await reloadPage();
        await until(() => evaluate('document.querySelector(".gi-field--memory button")?.dataset.pending === "true"'), 'No se conservó la tarjeta volteada al recargar.');
        await returnToMap();
        await startRound('word-search', '.gi-field--search button');
        async function remainingWord() {
            const pair = await evaluate('(() => { const grid = document.querySelector(".gi-field--search"); const cells = [...grid.children]; const n = Math.sqrt(cells.length); const word = [...document.querySelectorAll(".gi ul li")].find(item => !item.textContent.startsWith("Encontrada"))?.textContent; if (!word) return null; for (let row = 0; row < n; row++) {const line = cells.slice(row*n, (row+1)*n).map(cell => cell.textContent).join(""); const at = line.indexOf(word); if (at >= 0) return [row*n+at,row*n+at+[...word].length-1];} return null; })()');
            if (!pair) throw new Error('No se encontró una palabra horizontal del primer nivel.');
            return pair;
        }
        async function positions(pair) {
            return evaluate('(() => { const grid = document.querySelector(".gi-field--search"); grid.scrollIntoView({block:"center"}); return ' + JSON.stringify(pair) + '.map(index => { const r = grid.children[index].getBoundingClientRect(); return { x:r.x+r.width/2,y:r.y+r.height/2 }; }); })()');
        }
        const points = await positions(await remainingWord());
        await cdp('Input.dispatchMouseEvent', { type: 'mousePressed', button: 'left', buttons: 1, clickCount: 1, ...points[0] });
        await cdp('Input.dispatchMouseEvent', { type: 'mouseMoved', button: 'left', buttons: 1, ...points[1] });
        await cdp('Input.dispatchMouseEvent', { type: 'mouseReleased', button: 'left', clickCount: 1, ...points[1] });
        await until(() => evaluate('!!document.querySelector(\'.gi-field--search [data-mark="true"]\') && document.querySelector(".gi ul").innerText.includes("Encontrada")'), 'Arrastrar no marcó la palabra.');
        await reloadPage();
        await until(() => evaluate('!!document.querySelector(\'.gi-field--search [data-mark="true"]\')'), 'El tablero no mantuvo la palabra al recargar.');
        const words = await until(() => evaluate('document.querySelectorAll(".gi ul li").length || null'), 'No se cargó la lista de palabras.');
        for (let count = 2; count <= words; count++) {
            for (const index of await remainingWord()) {
                await evaluate('document.querySelectorAll(".gi-field--search button")[' + index + '].focus()');
                await cdp('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13 });
                await cdp('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13 });
            }
            await until(() => evaluate('[...document.querySelectorAll(".gi ul li")].filter(item => item.textContent.startsWith("Encontrada")).length === ' + count), 'El teclado no marcó la palabra.');
        }
        await until(() => evaluate('!!document.querySelector(\'[data-game-key="next"]\')'), 'El teclado no completó el tablero.');
        await evaluate('document.querySelector(\'[data-game-key="next"]\').click()');
        await until(() => evaluate('document.querySelector("[data-game-progress]")?.textContent.endsWith("2 de 2")'), 'No se abrió el siguiente tablero.');
        await cdp('Emulation.setTouchEmulationEnabled', { enabled: true, maxTouchPoints: 1 });
        const touch = await positions(await remainingWord());
        await cdp('Input.dispatchTouchEvent', { type: 'touchStart', touchPoints: [touch[0]] });
        await cdp('Input.dispatchTouchEvent', { type: 'touchMove', touchPoints: [touch[1]] });
        await cdp('Input.dispatchTouchEvent', { type: 'touchEnd', touchPoints: [] });
        await until(() => evaluate('!!document.querySelector(\'.gi-field--search [data-mark="true"]\')'), 'El arrastre táctil no marcó la palabra.');
        await cdp('Emulation.setTouchEmulationEnabled', { enabled: false });
        await returnToMap();
    }
    await startRound('spot-differences', '[data-differences-scene]');
    await until(() => evaluate('document.querySelectorAll("[data-differences-scene]").length === 2 && [...document.querySelectorAll("[data-differences-scene]")].every(image => image.naturalWidth === 1200)'), 'Diferencias debe cargar los dos WebP.');
    const adventure = await evaluate('location.pathname');
    await returnToMap();
    await evaluate('document.querySelector(".gm-back").click()');
    await until(() => evaluate(`document.querySelector('.sp-card--continue a')?.pathname === ${JSON.stringify(adventure)} && document.querySelector('.sp-main > .sp-card')?.classList.contains('sp-card--continue')`), 'Continuar aventura no ofrece el intento vigente como primera sección.');
    const orderedSections = await evaluate(`(() => {
        const cards = [...document.querySelectorAll('.sp-main > .sp-card')];
        const order = ['continue', 'games', 'tasks', 'history', 'preferences', 'rewards', 'leave'];
        const positions = order.map(name => cards.findIndex(card => card.classList.contains('sp-card--' + name)));
        return positions.every((value, index) => value >= 0 && (index === 0 || value > positions[index - 1]));
    })()`);
    if (!orderedSections) throw new Error('El panel estudiantil perdió el orden de sus secciones.');
    await evaluate(`document.querySelector('.sp-card--continue a').click()`);
    await until(() => evaluate(`location.pathname === ${JSON.stringify(adventure)} && !!document.querySelector('[data-differences-scene]')`), 'Continuar aventura no restauró la partida.');
    const unobstructed = `document.querySelector('[data-foxy-widget]').getBoundingClientRect().bottom <= document.querySelector('[data-game-board]').getBoundingClientRect().top`;
    await until(() => evaluate(`${unobstructed} && !document.querySelector('[data-foxy-widget]').open && (innerWidth > 768 || getComputedStyle(document.querySelector('[data-foxy-widget] summary img')).display === 'none')`), 'Foxy tapó el tablero o no se minimizó en móvil.');
    await evaluate(`document.querySelector('[data-foxy-widget] summary').click()`);
    await until(() => evaluate(unobstructed), 'Foxy abierto tapó el tablero.');
    await evaluate(`document.querySelector('[data-foxy-dismiss]').click(); document.querySelector('[data-foxy-restore]').click(); document.querySelector('.foxy-close-btn').click()`);
    await until(() => evaluate(`Array.from(document.querySelectorAll('[data-differences-scene]')).every(image => {
        const box = image.getBoundingClientRect(); const overlay = image.nextElementSibling.getScreenCTM(); const scale = box.width / image.naturalWidth;
        return Math.abs(box.width / box.height - 4 / 3) < .01 && getComputedStyle(image).objectFit === 'contain'
            && Math.abs(overlay.a - scale) < .005 && Math.abs(overlay.d - scale) < .005 && Math.abs(overlay.e - box.left) < 1
            && Math.abs(overlay.f - (box.top + (box.height - image.naturalHeight * scale) / 2)) < 1;
    })`), 'La imagen 4:3 y su capa SVG no están alineadas.');
    await capture('06-diferencias', '.gi-differences-gallery');
    if (!visualOnly || touchDifferences) {
        const laboratory = configuredPairs.find(pair => pair.stage === 'preadolescente');
        const [mouseTarget, keyboardTarget, touchTarget] = laboratory.changes;
        async function picturePosition(scene, region) {
            const polygon = region['polygon_' + scene];
            const x = polygon.reduce((sum, point) => sum + point[0], 0) / polygon.length;
            const y = polygon.reduce((sum, point) => sum + point[1], 0) / polygon.length;
            return evaluate('(async () => { const image = document.querySelector(\'[data-differences-scene="' + scene + '"]\'); image.scrollIntoView({block:"center",behavior:"instant"}); await new Promise(r => requestAnimationFrame(() => requestAnimationFrame(r))); const b = image.getBoundingClientRect(); const scale = Math.min(b.width / 1200, b.height / 750); const x = b.left + (b.width-1200*scale)/2 + ' + x + '*1200*scale; const y = b.top + (b.height-750*scale)/2 + ' + y + '*750*scale; return {x,y,hit: document.elementFromPoint(x,y) === image}; })()');
        }
        const mouseHit = await picturePosition('b', mouseTarget);
        if (!mouseHit?.hit) throw new Error('La escena B quedó cubierta en la ubicación de prueba.');
        delete mouseHit.hit;
        await cdp('Input.dispatchMouseEvent', { type: 'mousePressed', button: 'left', buttons: 1, clickCount: 1, ...mouseHit });
        await cdp('Input.dispatchMouseEvent', { type: 'mouseReleased', button: 'left', clickCount: 1, ...mouseHit });
        await until(() => evaluate('document.querySelectorAll("[data-differences-marker]").length === 2'), 'El ratón debe marcar ambas imágenes.');
        await reloadPage();
        await until(() => evaluate('document.querySelectorAll("[data-differences-marker]").length === 2'), 'La marca de la diferencia no persistió.');
        if (touchDifferences) {
            await cdp('Emulation.setTouchEmulationEnabled', { enabled: true, maxTouchPoints: 1 });
            const { x, y } = await picturePosition('a', touchTarget);
            await cdp('Input.dispatchTouchEvent', { type: 'touchStart', touchPoints: [{ x, y }] });
            await cdp('Input.dispatchTouchEvent', { type: 'touchMove', touchPoints: [{ x, y: y - 35 }] });
            await cdp('Input.dispatchTouchEvent', { type: 'touchMove', touchPoints: [{ x, y: y - 70 }] });
            await cdp('Input.dispatchTouchEvent', { type: 'touchEnd', touchPoints: [] });
            if (!await evaluate('document.querySelectorAll("[data-differences-marker]").length === 2 && !document.querySelector("[data-game-board]").hasAttribute("aria-busy")')) {
                throw new Error('Desplazar la escena no debe enviar una selección.');
            }
            await until(() => evaluate(`new Promise(resolve => {
                const offset = scrollY;
                setTimeout(() => resolve(Math.abs(scrollY - offset) < 1), 200);
            })`), 'El desplazamiento táctil no se estabilizó.');
        }
        const touchHit = await picturePosition('a', touchTarget);
        if (!touchHit?.hit) throw new Error('La escena A quedó cubierta en la ubicación de prueba.');
        delete touchHit.hit;
        if (touchDifferences) {
            await cdp('Input.dispatchTouchEvent', { type: 'touchStart', touchPoints: [touchHit] });
            await pause(100);
            await cdp('Input.dispatchTouchEvent', { type: 'touchEnd', touchPoints: [] });
        } else {
            await cdp('Input.dispatchMouseEvent', { type: 'mousePressed', button: 'left', buttons: 1, clickCount: 1, ...touchHit });
            await cdp('Input.dispatchMouseEvent', { type: 'mouseReleased', button: 'left', clickCount: 1, ...touchHit });
        }
        await until(() => evaluate('document.querySelectorAll("[data-differences-marker]").length === 4'), 'La selección debe marcar la segunda diferencia.');
        if (touchDifferences) {
            await cdp('Emulation.setTouchEmulationEnabled', { enabled: false });
            await reloadPage();
            await until(() => evaluate('document.querySelectorAll("[data-differences-marker]").length === 4'), 'El hallazgo táctil no persistió al recargar.');
        }
        async function activateFocused() {
            await cdp('Input.dispatchKeyEvent', { type: 'rawKeyDown', key: ' ', code: 'Space', windowsVirtualKeyCode: 32 });
            await cdp('Input.dispatchKeyEvent', { type: 'keyUp', key: ' ', code: 'Space', windowsVirtualKeyCode: 32 });
        }
        await cdp('Page.bringToFront');
        await evaluate('document.querySelector(".gi-differences-comparison summary").focus()');
        await until(() => evaluate('document.activeElement.matches(".gi-differences-comparison summary")'), 'El resumen no recibió el foco.');
        await activateFocused();
        await until(() => evaluate('document.querySelector(".gi-differences-comparison").open'), 'La comparación por texto no abrió con teclado.');
        await evaluate('Array.from(document.querySelectorAll(".gi-differences-comparison button")).find(button => button.textContent === ' + JSON.stringify(keyboardTarget.accessible_name) + ').focus()');
        await activateFocused();
        await until(() => evaluate('document.activeElement.dataset.gameKey === "comparison-heading" && !!document.querySelector("#gi-comparison-b")'), 'El foco debe anunciar la comparación solicitada.');
        await cdp('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9 });
        await cdp('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9 });
        await until(() => evaluate('document.activeElement.dataset.gameKey === "compare-confirm"'), 'El teclado no alcanzó la acción de marcar.');
        await activateFocused();
        await until(() => evaluate('document.querySelector("[data-differences-progress]").textContent.startsWith("3 de 3")'), 'La comparación por texto debe completar el tablero.');
        await evaluate('document.querySelector(\'[data-game-key="next"]\').click()');
        await until(() => evaluate('document.querySelectorAll(".gi-scene").length === 2'), 'La siguiente ronda debe conservar las escenas anteriores.');
        await evaluate('document.querySelector("[data-game-stopwatch] summary").click()');
        await until(() => evaluate('!!document.querySelector("[data-game-time]").textContent'), 'No arrancó el cronómetro opcional.');
        await evaluate('document.querySelector("[data-game-pause]").click()');
        await until(() => evaluate('document.querySelector("[data-game-board]").hidden && !document.querySelector("[data-game-stopwatch]").open'), 'La pausa no ocult? el desaf?o.');
        await returnToMap();
    }
    if (!visualOnly) {
        await startRound('word-guess', '.gi-keys button');
        await evaluate('document.querySelector(\'[data-game-key="key-Q"]\').click()');
        await until(() => evaluate('document.querySelector(\'[data-game-key="key-Q"]\')?.disabled'), 'No se persistió la letra probada.');
        await returnToMap();
        await startRound('reading-story', '.gi-tiles button');
        await evaluate('document.querySelector(".gi-tiles button").click()');
        await until(() => evaluate('document.querySelectorAll("[data-game-board] ol li").length === 1'), 'No se conservó la pieza de lectura elegida.');
    }
    await cdp('Page.navigate', { url: `${url}/modo-supervisado` });
    await until(() => evaluate('!!document.querySelector(\'input[name="student_avatar"]\')'), 'No se mostraron preferencias.');
    await evaluate('const robot = document.querySelector(\'input[name="student_avatar"][value="robot"]\'); robot.checked = true; robot.form.requestSubmit()');
    await until(() => evaluate('document.body.innerText.includes("Preferencias guardadas") && document.querySelector(\'input[name="student_avatar"]:checked\')?.value === "robot"'),
        'No se conservó el avatar seleccionado.');
    await until(() => evaluate('!!document.querySelector(\'input[name=reward][value=explorador]:not(:disabled)\')'), 'La recompensa asequible no se pudo seleccionar.');
    await evaluate('const reward = document.querySelector(\'input[name=reward][value=explorador]\'); reward.checked = true; reward.form.requestSubmit()');
    await until(() => evaluate('document.querySelector(\'input[name=reward][value=explorador]\').closest("label").innerText.includes("Equipada")'),
        'No se guardó el canje.');
    if (visualOnly) {
        await evaluate(`const reward = document.querySelector('input[name=reward][value="foxy-outfit-astronaut"]'); reward.checked = true; reward.form.requestSubmit()`);
        await until(() => evaluate(`!!document.querySelector('.foxy-widget img[src$="astronaut.png"]')`), 'El canje no se reflejó en el Foxy del perfil.');
    }
    await capture('07-personalizacion', '#recompensas');
    await evaluate(`document.querySelector('.sp-hamburger').click(); document.querySelector('#sp-nav a[href$="/cuestionarios"]').click()`);
    await until(() => evaluate(`!!document.querySelector('a[href$="/asignaciones/cuestionarios/1"]') && document.body.innerText.includes('Cuestionario ficticio publicado')`), 'No llegó el cuestionario publicado al perfil autorizado.');
    await evaluate(`document.querySelector('a[href$="/asignaciones/cuestionarios/1"]').click()`);
    await until(() => evaluate(`!!document.querySelector('input[name^="answers"]')`), 'No abrió el cuestionario asignado.');
    await evaluate(`const answer = document.querySelector('input[name^="answers"]'); answer.value = 'Respuesta ficticia de validación'; answer.form.requestSubmit()`);
    await until(() => evaluate(`document.body.innerText.includes('Respuesta ficticia de validación') && !document.querySelector('input[name^="answers"]')`), 'No persistió la respuesta al cuestionario.');
    await capture('07d-cuestionario-respondido');
    await cdp('Page.navigate', { url: `${url}/autonomia` });
    await until(() => evaluate('!!document.querySelector("a[href$=\\"/modo-supervisado/salida\\"]")'), 'La sección restringida no mostró la recuperación.');
    await evaluate('document.querySelector("a[href$=\\"/modo-supervisado/salida\\"]").click()');
    await until(() => evaluate('!!document.querySelector("#tutor-password")'), 'No se mostró la salida supervisada.');
    await evaluate('const exit = document.querySelector("#tutor-password"); exit.value = "incorrecta-ficticia"; exit.form.requestSubmit()');
    await until(() => evaluate('!!document.querySelector("#tutor-password[aria-invalid=true]") && location.pathname === "/modo-supervisado/salida"'), 'Una contraseña incorrecta no debe sacar de supervisión.');
    await evaluate(`document.querySelector('#tutor-password').value=${JSON.stringify(password)}; document.querySelector('#tutor-password').form.requestSubmit();`);
    await until(() => evaluate('!!document.querySelector("form[action$=modo-supervisado]")'), 'No se volvió al panel familiar.');
    await evaluate('document.querySelector("a[href$=ayuda]").click()');
    await until(() => evaluate('!!document.querySelector("#foxy-question")'), 'No se encontró el campo de conversación.');
    await evaluate('document.querySelector("#foxy-question").value="Propón dos pasos para practicar la fluidez lectora con un texto breve."; document.querySelector("#foxy-question").form.requestSubmit()');
    if (env.FOXY_OLLAMA_ENABLED === 'true') {
        await until(() => evaluate('!!document.querySelector("[data-foxy-generated]")'), 'No llegó la respuesta generada con Ollama.', 240);
        await capture('08-foxy', '#conversation');
        await evaluate('document.querySelector("form input[name=_method][value=DELETE]").form.requestSubmit()');
        await until(() => evaluate('!!document.querySelector("#foxy-question") && !document.querySelector("[data-foxy-generated]")'), 'No se reinició la conversación.');
    } else {
        await until(() => evaluate(`!!document.querySelector('[data-foxy-response="offline"]') && document.querySelector('[data-foxy-expression="guide"]').src.endsWith('sleepy.png')`), 'No apareció la alternativa sin Ollama con la expresión de descanso.');
        await capture('08-foxy', '#conversation');
    }
    await evaluate('document.querySelector("a[href$=panel]").click()');
    await until(() => evaluate('!!document.querySelector("form[action$=logout]")'), 'No se mostró el cierre de sesión familiar.');
    await evaluate('document.querySelector(\'a[href$="/mensajes-educativos"]\').click()');
    await until(() => evaluate('!!document.querySelector(\'[data-private-messaging] a[href*="/mensajes-educativos/"]\')'), 'No apareció la conversación del tutor.');
    await evaluate('document.querySelector(\'[data-private-messaging] a[href*="/mensajes-educativos/"]\').click()');
    await until(() => evaluate('!!document.querySelector("#educational-message")'), 'No abrió el chat del tutor.');
    await evaluate('const message = document.querySelector("#educational-message"); message.value = "Mensaje ficticio de tutoría"; message.form.requestSubmit()');
    await until(() => evaluate('document.body.innerText.includes("Mensaje ficticio de tutoría")'), 'No se guardó el mensaje.');
    await cdp('Page.navigate', { url: `${url}/panel` });
    await until(() => evaluate('!!document.querySelector("form[action$=logout]")'), 'No volvió al panel familiar.');
    await evaluate('document.querySelector("form[action$=logout]").requestSubmit()');
    await until(() => evaluate('!!document.querySelector("a[href$=login]")'), 'No se volvió a la entrada pública.');
    if (visualOnly) {
        await loginTutor();
        await startProfile(1, 'preadolescente');
        await until(() => evaluate(`!!document.querySelector('.sp-hero .foxy img[src$="astronaut.png"]')
            && document.querySelector('input[value="foxy-outfit-astronaut"]').closest('label').innerText.includes('Equipado')
            && Number(document.querySelector('#recompensas .sr-stat-value').textContent.trim()) === 12`), 'El vestuario, su canje o el saldo se perdieron al volver a entrar.');
        await leaveProfile();
        await startProfile(2, 'infantil');
        await capture('07b-infantil');
        await leaveProfile();
        await startProfile(3, 'adolescente');
        await capture('07c-adolescente');
        await leaveProfile();
        await evaluate('document.querySelector("form[action$=logout]").requestSubmit()');
        await until(() => evaluate('!!document.querySelector("a[href$=login]")'), 'No se cerró la segunda sesión ficticia del tutor.');
    }
    await evaluate('document.querySelector("a[href$=login]").click()');
    await until(() => evaluate('!!document.querySelector("input[name=email]")'), 'No se abrió el segundo inicio de sesión.');
    await evaluate(`document.querySelector('input[name=email]').value='professional-browser@lumina.example'; document.querySelector('input[name=password]').value=${JSON.stringify(password)}; document.querySelector('input[name=email]').form.requestSubmit();`);
    await until(() => evaluate('!!document.querySelector("#recovery-code")'), 'No se exigió MFA al profesional.');
    await evaluate(`const recoveryInput = document.querySelector('#recovery-code'); recoveryInput.closest('details').open = true; recoveryInput.value=${JSON.stringify(recovery)}; recoveryInput.form.requestSubmit();`);
    try {
        await until(() => evaluate('document.querySelector(".cp-name")?.textContent.includes("Perfil Chrome Ficticio") && !!document.querySelector(".profile-link")'), 'No abrió el panel profesional autorizado.');
    } catch (error) {
        console.error(await evaluate('JSON.stringify({ path: location.pathname, cards: document.querySelectorAll(".cp-name").length, profileLinks: document.querySelectorAll(".profile-link").length, error: document.querySelector("#recovery-error, #otp-error")?.textContent })'));
        throw error;
    }
    if (width <= 900) {
        await until(() => evaluate('document.querySelector(".dash-sections summary")?.getBoundingClientRect().right <= document.documentElement.clientWidth'), 'El menú profesional salió de la pantalla.');
        await evaluate('document.querySelector(".dash-sections summary").click()');
        await until(() => evaluate('!!document.querySelector(".dash-sections[open]")'), 'No se abrió el menú profesional.');
        await evaluate('document.querySelector(".dash-sections summary").click()');
    }
    await capture('09-profesional');
    await evaluate('document.querySelector(\'a[href$="/notificaciones"]\').click()');
    await until(() => evaluate('document.body.innerText.includes("Nuevo mensaje educativo · Sin leer")'), 'No apareció el aviso de chat profesional.');
    await evaluate('const button = [...document.querySelectorAll("button")].find(button => button.textContent.includes("Abrir nuevo mensaje educativo")); button.click()');
    await until(() => evaluate('document.body.innerText.includes("Mensaje ficticio de tutoría") && !!document.querySelector("#message-kind")'), 'El profesional no abrió el hilo autorizado.');
    await capture('10-mensajeria');
    await cdp('Page.navigate', { url: `${url}/panel-profesional` });
    await until(() => evaluate('!!document.querySelector(".profile-link")'), 'No volvió el panel profesional.');
    await evaluate('document.querySelector(".btn-progress").click()');
    await until(() => evaluate('!!document.querySelector("#filter-level") && document.body.innerText.includes("Perfil Chrome Ficticio")'), 'No se abrió el seguimiento profesional consentido.');
    await until(() => evaluate('[...document.querySelectorAll(".bar-chart-bar[data-value]")].some(bar => Number(bar.dataset.value) > 0) && document.body.innerText.includes("Sesiones registradas")'), 'El gráfico no mostró las sesiones guardadas durante el recorrido.');
    await capture('11-seguimiento');
    await cdp('Page.navigate', { url: `${url}/panel-profesional` });
    await until(() => evaluate('!!document.querySelector(".profile-link")'), 'No volvió el panel profesional desde seguimiento.');
    await evaluate('document.querySelector(".profile-link").click()');
    await until(() => evaluate('!!document.querySelector("#profile-photo") && document.body.innerText.includes("Identificador y verificación")'), 'No se encontró el formulario de fotografía en el perfil profesional.');
    await capture('11b-perfil-profesional');
    await evaluate('document.querySelector("a[href$=panel-profesional]").click()');
    await until(() => evaluate(`!!document.querySelector('a[href$="/panel-profesional/plantillas"]')`), 'No se encontró el catálogo profesional.');
    await evaluate(`document.querySelector('a[href$="/panel-profesional/plantillas"]').click()`);
    await until(() => evaluate('document.body.innerText.includes("Plantilla ficticia de Chrome")'), 'El catálogo no mostró la plantilla compartida.');
    await evaluate(`document.querySelector('a[href$="/panel-profesional"]').click()`);
    await until(() => evaluate(`!!document.querySelector('a[href$="/panel-profesional/cuestionarios"]')`), 'No se encontró la entrada a cuestionarios.');
    await evaluate(`document.querySelector('a[href$="/panel-profesional/cuestionarios"]').click()`);
    await until(() => evaluate(`!!document.querySelector('a[href$="/cuestionarios/crear"]')`), 'El panel de cuestionarios no permitió acceder a la creación.');
    await evaluate(`document.querySelector('a[href$="/cuestionarios/2/respuestas"]').click()`);
    await until(() => evaluate(`!!document.querySelector('a[href$="/panel-profesional/respuestas/1"]')`), 'El profesional no encontró la entrega publicada.');
    await evaluate(`document.querySelector('a[href$="/panel-profesional/respuestas/1"]').click()`);
    await until(() => evaluate(`document.body.innerText.includes('Respuesta ficticia de validación') && document.body.innerText.includes('Cuestionario ficticio publicado')`), 'El profesional autorizado no pudo consultar la respuesta.');
    await capture('12c-resultado-publicado');
    await cdp('Page.navigate', { url: url + '/panel-profesional/cuestionarios' });
    await until(() => evaluate(`!!document.querySelector('a[href$="/cuestionarios/crear"]')`), 'No se volvió al panel de cuestionarios.');
    await evaluate(`document.querySelector('a[href$="/cuestionarios/crear"]').click()`);
    await until(() => evaluate(`!!document.querySelector('input[name=title]')`), 'No se mostró el formulario de cuestionario.');
    await evaluate(`document.querySelector('input[name=title]').value = 'Cuestionario ficticio en Chrome'; document.querySelector('input[name=title]').form.requestSubmit()`);
    await until(() => evaluate(`!!document.querySelector('a[href$="/editor"]')`), 'El cuestionario no condujo al editor visual.');
    await evaluate(`document.querySelector('a[href$="/editor"]').click()`);
    await until(() => evaluate('!!document.querySelector("#questionnaire-builder")'), 'No se abrió el editor visual.');
    await capture('12-editor');
    await evaluate(`document.querySelector('a[href$="/respuestas"]').click()`);
    await until(() => evaluate('document.body.innerText.includes("El cuestionario sigue como borrador")'), 'El editor no abrió el estado de respuestas del borrador.');
    await capture('12b-respuestas');
    await cdp('Page.navigate', { url: `${url}/panel-profesional` });
    await until(() => evaluate('!!document.querySelector("form[action$=logout]")'), 'No se mostró el cierre de sesión profesional.');
    await evaluate('document.querySelector("form[action$=logout]").requestSubmit()');
    await until(() => evaluate('!!document.querySelector("a[href$=login]")'), 'No volvió a la entrada tras salir de profesional.');
    await cdp('Page.navigate', { url: `${url}/login` });
    await until(() => evaluate('!!document.querySelector("input[name=email]")'), 'No se abrió el acceso administrativo.');
    await evaluate(`document.querySelector('input[name=email]').value='admin-browser@lumina.example'; document.querySelector('input[name=password]').value=${JSON.stringify(password)}; document.querySelector('input[name=email]').form.requestSubmit();`);
    await until(() => evaluate('!!document.querySelector("#recovery-code")'), 'No se exigió MFA a administración.');
    await evaluate(`const input = document.querySelector('#recovery-code'); input.closest('details').open = true; input.value=${JSON.stringify(adminRecovery)}; input.form.requestSubmit();`);
    await until(() => evaluate('location.pathname === "/administracion" && document.body.innerText.includes("Verificación profesional") && !!document.querySelector(\'a[href$="/administracion/niveles"]\')'), 'No abrió el panel de administración.');
    await capture('13-administracion');
    await evaluate('document.querySelector(\'a[href$="/administracion/niveles"]\').click()');
    await until(() => evaluate('!!document.querySelector(\'select[name="game"]\') && location.pathname === "/administracion/niveles"'), 'No abrió la gestión de niveles.');
    await capture('14-niveles');
    await evaluate(`document.querySelector('a[href$="/administracion"]').click()`);
    await until(() => evaluate(`location.pathname === '/administracion' && !!document.querySelector('.admin-bar')`), 'No se volvió al panel administrativo.');
    await cdp('Page.navigate', { url: `${url}/panel-profesional/perfiles/1/progreso` });
    await until(() => evaluate('document.body.innerText.includes("403") || document.body.innerText.includes("Acceso no permitido")'), 'Administración accedió al progreso profesional.');
    console.log(`Chrome ${width} px ${theme}: ${visualOnly ? 'recorrido visual con datos ficticios' : 'regresión de juegos'}, cuatro roles, universo, persistencia del tema, seguimiento, mensajería, MFA, editor, respuestas, niveles y Foxy (${env.FOXY_OLLAMA_ENABLED === 'true' ? 'respuesta real' : 'alternativa local'}).`);
    }
} finally {
    socket?.close();
    browser.kill();
    server.kill();
}
