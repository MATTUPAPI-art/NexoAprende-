import { spawn, spawnSync } from 'node:child_process';
import { randomBytes, randomInt } from 'node:crypto';
import { closeSync, mkdtempSync, openSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { setTimeout as pause } from 'node:timers/promises';

const root = mkdtempSync(join(tmpdir(), 'lumina-browser-qa-'));
const db = join(root, 'smoke.sqlite');
closeSync(openSync(db, 'wx'));
const web = randomInt(48000, 51000);
const devtools = randomInt(51000, 54000);
const url = `http://127.0.0.1:${web}`;
const password = randomBytes(16).toString('hex');
const env = { ...process.env, APP_ENV: 'demo', APP_URL: url, APP_DEBUG: 'false', APP_KEY: `base64:${randomBytes(32).toString('base64')}`,
    APP_CONFIG_CACHE: join(root, 'isolated-config.php'),
    DB_CONNECTION: 'sqlite', DB_DATABASE: db, DB_URL: '', SESSION_DRIVER: 'database', SESSION_CONNECTION: 'sqlite',
    SESSION_COOKIE: 'lumina_browser_qa', SESSION_SECURE_COOKIE: 'false', SESSION_DOMAIN: '', CACHE_STORE: 'array', MAIL_MAILER: 'array',
    FOXY_OLLAMA_ENABLED: 'false', LUMINA_SMOKE_PASSWORD: password };
const setup = spawnSync('php', [], { env, encoding: 'utf8', input: `<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
$db = Illuminate\\Support\\Facades\\DB::connection();
if (!$app->environment('demo') || $db->getDriverName() !== 'sqlite' || realpath($db->getDatabaseName()) !== realpath(getenv('DB_DATABASE'))) exit(10);
if (Illuminate\\Support\\Facades\\Artisan::call('migrate', ['--force' => true]) !== 0) exit(11);
$tutor = App\\Models\\User::factory()->create(['email' => 'browser@lumina.example', 'password' => getenv('LUMINA_SMOKE_PASSWORD')]);
$tutor->childProfiles()->create(['name' => 'Perfil Chrome Ficticio', 'age' => 9]);
` });
if (setup.status !== 0) throw new Error(`Base ficticia no preparada (${setup.status}).`);
const server = spawn('php', ['-S', `127.0.0.1:${web}`, resolve('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')],
    { cwd: resolve('public'), env, windowsHide: true, stdio: 'ignore' });
const chrome = process.env.LUMINA_CHROME_BINARY ?? 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const browser = spawn(chrome, ['--headless=new', '--disable-gpu', '--no-first-run',
    '--disable-background-networking', '--window-size=360,800', `--user-data-dir=${join(root, 'chrome')}`,
    `--remote-debugging-port=${devtools}`, 'about:blank'], { windowsHide: true, stdio: 'ignore' });

async function until(probe, label) {
    for (let i = 0; i < 60; i++) {
        try { const result = await probe(); if (result) return result; } catch { /* transient navigation */ }
        await pause(150);
    }
    throw new Error(label);
}

let socket;
try {
    await until(async () => (await fetch(`${url}/login`)).ok, 'Servidor de demostración no disponible.');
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
    await cdp('Page.navigate', { url: `${url}/login` });
    await until(() => evaluate('!!document.querySelector("input[name=email]")'), 'No se mostró el formulario de acceso.');
    await evaluate(`document.querySelector('input[name=email]').value='browser@lumina.example'; document.querySelector('input[name=password]').value=${JSON.stringify(password)}; document.querySelector('input[name=email]').form.requestSubmit();`);
    await until(() => evaluate('!!document.querySelector("form[action$=modo-supervisado]")'), 'No se abrió el panel familiar.');
    await evaluate('document.querySelector("form[action$=modo-supervisado]").requestSubmit()');
    await until(() => evaluate('!!document.querySelector("[data-stage=preadolescente]")'), 'No se abrió el panel supervisado.');
    if (!await evaluate('innerWidth === 360 && document.body.innerText.includes("Aventureros") && !!document.querySelector("[data-foxy-state=welcome]")')) {
        throw new Error('Etapa, ancho o Foxy inesperado.');
    }
    await evaluate('document.querySelector("a[href$=juegos]").click()');
    await until(() => evaluate('!!document.querySelector("form[action$=juegos]")'), 'No se mostró el catálogo de juegos.');
    await evaluate('document.querySelector("form[action$=juegos]").requestSubmit()');
    await until(() => evaluate('!!document.querySelector("input[name=choice]")'), 'No se abrió el nivel.');
    await evaluate('document.querySelector("input[name=choice]").click(); document.querySelector("button[value=answer]").click()');
    await until(() => evaluate('document.querySelector("input[name=step]")?.value === "1"'), 'El servidor no avanzó la partida.');
    await cdp('Page.navigate', { url: `${url}/modo-supervisado` });
    await until(() => evaluate('!!document.querySelector("#student-avatar")'), 'No se mostraron preferencias.');
    await evaluate('document.querySelector("#student-avatar").value="robot"; document.querySelector("#student-avatar").form.requestSubmit()');
    await until(() => evaluate('document.body.innerText.includes("Preferencias guardadas") && document.querySelector("#student-avatar")?.value === "robot"'),
        'No se conservó el avatar seleccionado.');
    await cdp('Page.navigate', { url: `${url}/autonomia` });
    await until(() => evaluate('document.body.innerText.includes("403")'), 'El modo supervisado pudo abrir autonomía.');
    await cdp('Page.navigate', { url: `${url}/modo-supervisado` });
    await until(() => evaluate('!!document.querySelector("#tutor-password")'), 'No se mostró la salida supervisada.');
    await evaluate(`document.querySelector('#tutor-password').value=${JSON.stringify(password)}; document.querySelector('#tutor-password').form.requestSubmit();`);
    await until(() => evaluate('!!document.querySelector("form[action$=modo-supervisado]")'), 'No se volvió al panel familiar.');
    console.log('Chrome 360 px: acceso ficticio, panel familiar, etapa Aventureros, Foxy, juego, avatar, bloqueo de autonomía y salida supervisada aprobados.');
} finally {
    socket?.close();
    browser.kill();
    server.kill();
}
