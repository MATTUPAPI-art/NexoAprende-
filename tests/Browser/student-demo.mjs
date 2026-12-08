import { spawn, spawnSync } from 'node:child_process';
import { randomBytes, randomInt } from 'node:crypto';
import { closeSync, mkdtempSync, openSync, readFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { setTimeout as pause } from 'node:timers/promises';

const root = mkdtempSync(join(tmpdir(), 'lumina-browser-qa-'));
const db = join(root, 'smoke.sqlite');
closeSync(openSync(db, 'wx'));
const web = randomInt(48000, 51000);
const chromeProfile = join(root, 'chrome');
const url = `http://127.0.0.1:${web}`;
const password = randomBytes(16).toString('hex');
const recovery = randomBytes(12).toString('hex');
const env = { ...process.env, APP_ENV: 'demo', APP_URL: url, APP_DEBUG: 'false', APP_KEY: `base64:${randomBytes(32).toString('base64')}`,
    APP_CONFIG_CACHE: join(root, 'isolated-config.php'),
    DB_CONNECTION: 'sqlite', DB_DATABASE: db, DB_URL: '', SESSION_DRIVER: 'database', SESSION_CONNECTION: 'sqlite',
    SESSION_COOKIE: 'lumina_browser_qa', SESSION_SECURE_COOKIE: 'false', SESSION_DOMAIN: '', CACHE_STORE: 'array', MAIL_MAILER: 'array',
    FOXY_OLLAMA_ENABLED: process.env.LUMINA_CHROME_OLLAMA === '1' ? 'true' : 'false', LUMINA_SMOKE_PASSWORD: password,
    LUMINA_SMOKE_RECOVERY: recovery };
const setup = spawnSync('php', [], { env, encoding: 'utf8', input: `<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
$db = Illuminate\\Support\\Facades\\DB::connection();
if (!$app->environment('demo') || $db->getDriverName() !== 'sqlite' || realpath($db->getDatabaseName()) !== realpath(getenv('DB_DATABASE'))) exit(10);
if (Illuminate\\Support\\Facades\\Artisan::call('migrate', ['--force' => true]) !== 0) exit(11);
$tutor = App\\Models\\User::factory()->create(['email' => 'browser@lumina.example', 'password' => getenv('LUMINA_SMOKE_PASSWORD')]);
$profile = $tutor->childProfiles()->create(['name' => 'Perfil Chrome Ficticio', 'age' => 9]);
$professional = App\\Models\\User::factory()->professional()->create(['email' => 'professional-browser@lumina.example', 'password' => getenv('LUMINA_SMOKE_PASSWORD')]);
$professional->forceFill(['two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'), 'two_factor_confirmed_at' => now(),
    'two_factor_recovery_codes' => encrypt(json_encode([getenv('LUMINA_SMOKE_RECOVERY')]))])->save();
$identity = $professional->professionalProfile()->create(['specialty'=>'Educación de muestra','license_number'=>'DEMO-CHROME-1']);
$identity->forceFill(['verified' => true])->save();
$profile->professionals()->attach($identity->id, ['allow_progress'=>true,'allow_questionnaires'=>true]);
$consent = App\\Models\\ProfessionalConsent::create(['child_profile_id'=>$profile->id,'professional_profile_id'=>$identity->id,
    'allow_progress'=>true,'allow_questionnaires'=>true,'status'=>'active','accepted_at'=>now()]);
$db->table('educational_conversations')->insert(['child_profile_id'=>$profile->id,'professional_profile_id'=>$identity->id,
    'owner_id'=>$tutor->id,'consent_id'=>$consent->id,'created_at'=>now(),'updated_at'=>now()]);
App\\Models\\ActivityAssignment::create(['child_profile_id'=>$profile->id,'professional_profile_id'=>$identity->id,'activity_code'=>'memory-pairs']);
$draft = $identity->questionnaires()->create(['title'=>'Plantilla ficticia de Chrome']);
$draft->questions()->create(['question_text'=>'¿Qué aprendiste de la historia?', 'question_type'=>'written', 'position'=>1]);
$publishing = $app->make(App\\Services\\QuestionnairePublishing::class);
$app->make(App\\Services\\ProfessionalTemplates::class)->publish($identity,$draft->id,$publishing->fingerprint($draft->fresh()->load('questions.options')),false);
` });
if (setup.status !== 0) throw new Error(`Base ficticia no preparada (${setup.status}).`);
const server = spawn('php', ['-S', `127.0.0.1:${web}`, resolve('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')],
    { cwd: resolve('public'), env, windowsHide: true, stdio: 'ignore' });
const chrome = process.env.LUMINA_CHROME_BINARY ?? 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const browser = spawn(chrome, ['--headless=new', '--disable-gpu', '--no-first-run',
    '--disable-background-networking', '--window-size=360,800', '--user-data-dir=' + chromeProfile,
    '--remote-debugging-port=0', 'about:blank'], { windowsHide: true, stdio: 'ignore' });

async function until(probe, label, attempts = 60) {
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
    const evaluate = async expression => (await cdp('Runtime.evaluate', { expression, returnByValue: true }))?.result?.value;
    await cdp('Emulation.setDeviceMetricsOverride', { width: 360, height: 800, deviceScaleFactor: 1, mobile: true });
    await cdp('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'reduce' }] });
    await cdp('Page.navigate', { url: `${url}/` });
    await until(() => evaluate('document.querySelector("[data-orbit-toggle]")?.disabled && !!document.querySelector("#lumina-color-mode")'), 'La exploración pública no respetó el movimiento reducido.');
    await evaluate(`document.querySelector('[data-example-answer=true]').click();
        const theme = document.querySelector('#lumina-color-mode'); theme.value = 'dark'; theme.dispatchEvent(new Event('change'));`);
    await until(() => evaluate('document.documentElement.dataset.colorMode === "dark" && document.querySelector("[data-public-practice]").innerText.includes("¡Correcto!")'), 'La muestra pública o el selector de tema no respondió.');
    await cdp('Page.navigate', { url: `${url}/login` });
    await until(() => evaluate('!!document.querySelector("input[name=email]")'), 'No se mostró el formulario de acceso.');
    await evaluate(`document.querySelector('input[name=email]').value='browser@lumina.example'; document.querySelector('input[name=password]').value=${JSON.stringify(password)}; document.querySelector('input[name=email]').form.requestSubmit();`);
    await until(() => evaluate('!!document.querySelector("form[action$=modo-supervisado]")'), 'No se abrió el panel familiar.');
    await evaluate(`document.querySelector('a[href$="/notificaciones"]').click()`);
    await until(() => evaluate('document.body.innerText.includes("Actividad asignada")'), 'La bandeja familiar no mostró la actividad.');
    await evaluate(`document.querySelector('form[action$="/leer-todas"]').requestSubmit()`);
    await until(() => evaluate('document.body.innerText.includes("0 sin leer.")'), 'La bandeja no conservó la lectura.');
    await evaluate('document.querySelector("a[href$=panel]").click()');
    await until(() => evaluate(`!!document.querySelector('a[href$="/juegos#attention-dogs"]')`), 'No se pudo volver al panel familiar.');
    await evaluate(`document.querySelector('a[href$="/juegos#attention-dogs"]').click()`);
    await until(() => evaluate(`document.querySelector('.gm-back')?.pathname === '/panel'`), 'Volver desde el mapa familiar no apunta al panel.');
    await evaluate('document.querySelector(".gm-back").click()');
    await until(() => evaluate('!!document.querySelector("form[action$=modo-supervisado]")'), 'El retorno familiar no abrió el panel.');
    await evaluate('document.querySelector("form[action$=modo-supervisado]").requestSubmit()');
    await until(() => evaluate('!!document.querySelector("[data-stage=preadolescente]")'), 'No se abrió el panel supervisado.');
    await evaluate('document.querySelector("[data-foxy-widget] summary").click(); document.querySelector("[data-foxy-call]").click()');
    await until(() => evaluate('!!document.querySelector("[data-foxy-call-status]").textContent && !document.querySelector("#widget-foxy-question")'),
        'Foxy debe mostrar ayuda controlada durante la supervisión.');
    const studentScreen = await evaluate(`JSON.stringify({ width: document.documentElement.clientWidth, stage: document.querySelector('.sp-stage')?.textContent.trim(), foxy: !!document.querySelector('[data-foxy-state=welcome]') })`);
    const student = JSON.parse(studentScreen);
    if (student.width !== 360 || student.stage !== 'Aventureros' || !student.foxy) {
        throw new Error(`Etapa, ancho o Foxy inesperado: ${studentScreen}`);
    }
    await evaluate('document.querySelector("a[href$=juegos]").click()');
    await until(() => evaluate('document.querySelectorAll("[data-level]").length === 300'), 'El catálogo no mostró los 300 niveles.');
    if (!await evaluate(`document.querySelector('.gm-back')?.pathname === '/modo-supervisado'`)) throw new Error('Volver desde supervisión apunta fuera del modo.');
    async function startRound(game, selector) {
        await until(() => evaluate('!!document.querySelector(' + JSON.stringify('#' + game + ' form') + ')'), 'No apareció el juego ' + game);
        await evaluate('document.querySelector(' + JSON.stringify('#' + game + ' form') + ').requestSubmit()');
        await until(() => evaluate('!!document.querySelector(' + JSON.stringify(selector) + ')'), 'No se abrió el tablero de ' + game);
    }
    async function returnToMap() {
        await evaluate('document.querySelector(".gp-back").click()');
        await until(() => evaluate('document.querySelectorAll("[data-level]").length === 300'), 'No se volvi? al mapa.');
    }
    await startRound('attention-dogs', '.gi-field');
    for (let level = 1; level <= 3; level++) {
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
        if (level < 3) {
            await evaluate('document.querySelector(\'input[name="level"][value="' + (level + 1) + '"]\').form.requestSubmit()');
            await until(() => evaluate('!!document.querySelector(".gi-field")'), 'No abrió el siguiente nivel.');
        }
    }
    await returnToMap();
    await until(() => evaluate('!!document.querySelector(\'#attention-dogs [data-level="3"][data-level-state="Completado"]\')'), 'El mapa no reflej? el progreso.');
    await startRound('memory-pairs', '.gi-field--memory button');
    await evaluate('document.querySelector(".gi-field--memory button").click()');
    await until(() => evaluate('document.querySelector(".gi-field--memory button").dataset.pending === "true"'), 'La tarjeta no se volteó.');
    await cdp('Page.reload');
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
    await cdp('Page.reload');
    await until(() => evaluate('!!document.querySelector(\'.gi-field--search [data-mark="true"]\')'), 'El tablero no mantuvo la palabra al recargar.');
    const words = await evaluate('document.querySelectorAll(".gi ul li").length');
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
    await startRound('spot-differences', '.gi-scene button');
    await until(() => evaluate('document.querySelectorAll(".gi-scene").length === 2'), 'Diferencias debe mostrar dos escenas.');
    await evaluate('(() => { const groups = [...document.querySelectorAll(".gi-scene")].map(scene => [...scene.querySelectorAll("button")]); const changed = groups[0].findIndex((b,i) => b.getAttribute("aria-label") !== groups[1][i].getAttribute("aria-label")); groups[1][changed].click(); })()');
    await until(() => evaluate('document.querySelectorAll(\'.gi-scene [data-mark="true"]\').length === 2'), 'La diferencia no quedó marcada en ambas escenas.');
    await evaluate('document.querySelector("[data-game-stopwatch] summary").click()');
    await until(() => evaluate('!!document.querySelector("[data-game-time]").textContent'), 'No arrancó el cronómetro opcional.');
    await evaluate('document.querySelector("[data-game-pause]").click()');
    await until(() => evaluate('document.querySelector("[data-game-board]").hidden && !document.querySelector("[data-game-stopwatch]").open'), 'La pausa no ocult? el desaf?o.');
    await returnToMap();
    await startRound('word-guess', '.gi-keys button');
    await evaluate('document.querySelector(\'[data-game-key="key-Q"]\').click()');
    await until(() => evaluate('document.querySelector(\'[data-game-key="key-Q"]\')?.disabled'), 'No se persistió la letra probada.');
    await returnToMap();
    await startRound('reading-story', '.gi-tiles button');
    await evaluate('document.querySelector(".gi-tiles button").click()');
    await until(() => evaluate('document.querySelectorAll("[data-game-board] ol li").length === 1'), 'No se conservó la pieza de lectura elegida.');
    await cdp('Page.navigate', { url: `${url}/modo-supervisado` });
    await until(() => evaluate('!!document.querySelector(\'input[name="student_avatar"]\')'), 'No se mostraron preferencias.');
    await evaluate('const robot = document.querySelector(\'input[name="student_avatar"][value="robot"]\'); robot.checked = true; robot.form.requestSubmit()');
    await until(() => evaluate('document.body.innerText.includes("Preferencias guardadas") && document.querySelector(\'input[name="student_avatar"]:checked\')?.value === "robot"'),
        'No se conservó el avatar seleccionado.');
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
        await evaluate('document.querySelector("form input[name=_method][value=DELETE]").form.requestSubmit()');
        await until(() => evaluate('!!document.querySelector("#foxy-question") && !document.querySelector(".foxy-transcript")'), 'No se reinició la conversación.');
    } else {
        await until(() => evaluate('!!document.querySelector(\'[data-foxy-response="offline"]\')'), 'No apareció la alternativa sin Ollama.');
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
    await evaluate('document.querySelector(\'a[href$="/notificaciones"]\').click()');
    await until(() => evaluate('document.body.innerText.includes("Nuevo mensaje educativo · Sin leer")'), 'No apareció el aviso de chat profesional.');
    await evaluate('const button = [...document.querySelectorAll("button")].find(button => button.textContent.includes("Abrir nuevo mensaje educativo")); button.click()');
    await until(() => evaluate('document.body.innerText.includes("Mensaje ficticio de tutoría") && !!document.querySelector("#message-kind")'), 'El profesional no abrió el hilo autorizado.');
    await cdp('Page.navigate', { url: `${url}/panel-profesional` });
    await until(() => evaluate('!!document.querySelector(".profile-link")'), 'No volvió el panel profesional.');
    await evaluate('document.querySelector(".profile-link").click()');
    await until(() => evaluate('!!document.querySelector("#profile-photo") && document.body.innerText.includes("Identificador y verificación")'), 'No se encontró el formulario de fotografía en el perfil profesional.');
    await evaluate('document.querySelector("a[href$=panel-profesional]").click()');
    await until(() => evaluate(`!!document.querySelector('a[href$="/panel-profesional/plantillas"]')`), 'No se encontró el catálogo profesional.');
    await evaluate(`document.querySelector('a[href$="/panel-profesional/plantillas"]').click()`);
    await until(() => evaluate('document.body.innerText.includes("Plantilla ficticia de Chrome")'), 'El catálogo no mostró la plantilla compartida.');
    await evaluate(`document.querySelector('a[href$="/panel-profesional"]').click()`);
    await until(() => evaluate(`!!document.querySelector('a[href$="/panel-profesional/cuestionarios"]')`), 'No se encontró la entrada a cuestionarios.');
    await evaluate(`document.querySelector('a[href$="/panel-profesional/cuestionarios"]').click()`);
    await until(() => evaluate(`!!document.querySelector('a[href$="/cuestionarios/crear"]')`), 'El panel de cuestionarios no permitió acceder a la creación.');
    await evaluate(`document.querySelector('a[href$="/cuestionarios/crear"]').click()`);
    await until(() => evaluate(`!!document.querySelector('input[name=title]')`), 'No se mostró el formulario de cuestionario.');
    await evaluate(`document.querySelector('input[name=title]').value = 'Cuestionario ficticio en Chrome'; document.querySelector('input[name=title]').form.requestSubmit()`);
    await until(() => evaluate(`!!document.querySelector('a[href$="/editor"]')`), 'El cuestionario no condujo al editor visual.');
    await evaluate(`document.querySelector('a[href$="/editor"]').click()`);
    await until(() => evaluate('!!document.querySelector("#questionnaire-builder")'), 'No se abrió el editor visual.');
    console.log(`Chrome 360 px: seis juegos, ratón, teclado y tacto en Sopa, progreso persistente, pausa, supervisión, chat privado, Foxy (${env.FOXY_OLLAMA_ENABLED === 'true' ? 'respuesta real' : 'alternativa local'}), MFA, plantillas y editor comprobados.`);
} finally {
    socket?.close();
    browser.kill();
    server.kill();
}
