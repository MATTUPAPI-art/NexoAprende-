# Demo universitaria y comprobación integral

## V7.0 · Navegación y preferencias

Tras `npm.cmd run build`, el recorrido `LUMINA_QA_NAV_V7=1` de `node tests/Browser/student-demo.mjs` usa una base y almacenamiento temporales con 33 migraciones. Admite `LUMINA_QA_WIDTH=360|768|1440` y `LUMINA_QA_THEME=light|dark`. Comprueba los contadores del tutor, filtros, apodo de cuenta, fondo del estudiante en juegos, salida supervisada y búsqueda profesional después de MFA. La demo local y PostgreSQL de desarrollo ya tienen activadas esas 33 migraciones. Con `LUMINA_QA_CAPTURE=1` guarda en `storage/app/qa/lumina-v70/<ancho>/<tema>` las capturas de los paneles, del menú de perfil, del perfil adulto, del fondo estudiantil, del perfil profesional y del listado de cuestionarios.

## V6.5 · Modales y Foxy supervisado

Después de compilar Vite, ejecuta el recorrido con perfiles y resultados ficticios en Chrome.

```powershell
$env:LUMINA_QA_SUPERVISED_FOXY = '1'
foreach ($qaWidth in '360','768','1440') {
    $env:LUMINA_QA_WIDTH = $qaWidth
    node tests/Browser/student-demo.mjs
    if ($LASTEXITCODE -ne 0) { throw "Falló Chrome a $qaWidth px" }
}
```

El recorrido requiere la compilación real de Vite. Comprueba que Chrome carga el módulo de diálogos del manifiesto y repite dos veces por ancho el guardado, la paginación, el cierre, la edición, el cambio de tema, la recarga y las aperturas rápidas. Contrasta los diálogos visibles y su estado nativo. También verifica el regreso del foco, el desplazamiento después de cerrar, el movimiento reducido y el vestuario de Foxy.

## Entrega V6.4.1 · Panel estudiantil y Foxy

Ejecuta este recorrido desde PowerShell. Usa Chrome al 100 % con una base SQLite temporal y perfiles ficticios de 7, 9 y 16 años. Para las respuestas generadas, comprueba primero que Ollama esté activo y que `ollama list` incluya `llama3.2:3b`.

```powershell
npm.cmd run build
$env:LUMINA_QA_DELIVERY = '1'
$env:LUMINA_QA_CAPTURE = '1'
foreach ($qaTheme in 'light','dark') {
    $env:LUMINA_QA_THEME = $qaTheme
    $env:LUMINA_CHROME_OLLAMA = if ($qaTheme -eq 'light') { '1' } else { '0' }
    foreach ($qaWidth in '360','768','1440') {
        $env:LUMINA_QA_WIDTH = $qaWidth
        node tests/Browser/student-demo.mjs
        if ($LASTEXITCODE -ne 0) { throw "Falló Chrome $qaWidth $qaTheme" }
    }
}
```

Las capturas quedan en `storage/app/qa/lumina-v641/<ancho>/<tema>`. Para presentar, inicia sesión con el tutor ficticio, entra al perfil, abre **Editar perfil** y luego **Personalización** para canjear un vestuario. Vuelve con **Salir** y la contraseña del tutor. En el panel familiar, abre Foxy y arrastra su tirador superior derecho hacia arriba y hacia la derecha. Haz una pregunta educativa general para mostrar Ollama y una pregunta sobre Lúmina para mostrar la guía local.

## Entrega V6.2 · Recorrido reproducible en Chrome

Ejecuta `npm run build` antes de abrir Chrome. Cada ejecución visual utiliza las migraciones de la rama actual en un SQLite temporal, tres perfiles ficticios de 7, 9 y 16 años y cuentas de tutor, profesional y administración. El perfil de 9 años tiene saldo educativo ficticio, un vínculo autorizado para mensajería y un cuestionario publicado y asignado. Las capturas y el inventario `routes.json` van a `storage/app/qa/lumina-v62/<ancho>/<tema>`.

```powershell
$env:LUMINA_QA_CAPTURE = '1'
$env:LUMINA_QA_VISUAL = '1'
foreach ($qaWidth in '360','768','1440') {
    $env:LUMINA_QA_TOUCH_DIFFERENCES = if ($qaWidth -eq '360') { '1' } else { '0' }
    foreach ($qaTheme in 'light','dark') {
        $env:LUMINA_QA_WIDTH = $qaWidth
        $env:LUMINA_QA_THEME = $qaTheme
        node tests/Browser/student-demo.mjs
        if ($LASTEXITCODE -ne 0) { throw "Falló Chrome $qaWidth $qaTheme" }
    }
}
```

Usa `LUMINA_QA_VISUAL=0` para la regresión interactiva extensa. `LUMINA_QA_ANIMATED=1` añade el lanzamiento con ratón en el universo. `LUMINA_QA_TOUCH_DIFFERENCES=1` prueba el toque emulado en Diferencias.

Para revisar contraste establece `LUMINA_QA_AXE` con la ruta de `axe.min.js` de axe-core y activa las capturas. El informe `contrast.json` separa infracciones de texto y casos que requieren inspección manual. Para comprobar la generación real, ejecuta `ollama list`, confirma `llama3.2:3b` y usa `LUMINA_CHROME_OLLAMA=1`. Sin esa variable, el recorrido comprueba la alternativa local de Foxy. En ambos casos el script usa una pregunta educativa ficticia.

Para probar solo los dos chats y el vestuario de Foxy en Chrome, ejecuta lo siguiente desde PowerShell. Laravel debe servir los recursos de Vite, ya sea con el servidor de Vite activo o con la compilación disponible y sin un registro de desarrollo obsoleto.

```powershell
npm.cmd run build
$env:LUMINA_QA_FOXY_ONLY='1'
$env:LUMINA_CHROME_OLLAMA='1'
node tests/Browser/student-demo.mjs
```

Repite con `$env:LUMINA_CHROME_OLLAMA='0'` para probar la respuesta alternativa. El script genera una base SQLite temporal con perfiles ficticios y comprueba el historial en ambos sentidos, el estado durante el envío, las ayudas supervisadas y el vestuario de perfiles distintos.

Para la defensa, empieza por el universo público, entra como tutor y abre el perfil Aventureros. En **Personalización**, canjea un vestuario, sal del modo supervisado con la contraseña del tutor y cierra sesión. Vuelve a entrar para comprobar el vestuario equipado y el saldo. Abre el mapa para revisar las seis portadas y el regreso al panel. Repite la entrada con Exploradores y Desafíos. En la parte profesional y administrativa, demuestra el acceso con MFA y el aislamiento de la información por rol.

## Recorrido V5.9 con datos ficticios

1. En Inicio, abre **Explora, arrastra y lanza**. Recorre las tres categorías, pausa una ronda y prueba **Jugar sin animación**. Lanza dos veces y atrapa a Flojera para comprobar los 7 puntos y el récord. Reinicia y deja que Flojera llegue a seis rebotes para abrir las reglas. Comprueba que el panel estudiantil conserva sus puntos educativos.
2. Como profesional, sube una foto ficticia y actívala para perfiles vinculados. Como tutor, abre **Profesionales → Presentación profesional**. Comprueba que el chat vigente se abre directamente. En modo supervisado, confirma que la presentación sigue disponible en el perfil vinculado y que las acciones del tutor están ocultas.
3. Completa un cuestionario de una asignación ficticia. Abre **Ver respuestas** como profesional y confirma el título de la versión respondida. Repite con un borrador y con una asignación cuyo permiso fue revocado. En Seguimiento revisa los datos por fecha, actividad y nivel.

## Recorrido V5.7 · Diferencias

En la demo ficticia abre Diferencias nivel 1 desde cada etapa. La primera ronda presenta Bosque, Laboratorio o Ciudad. Pulsa un cambio en cualquiera de las dos imágenes, prueba una banda y recarga para confirmar que las marcas se conservan. Con Tab e Intro abre **Comparar por texto**, inspecciona un objeto y marca el cambio. La ronda siguiente usa el tablero compuesto anterior. Completa el nivel y confirma que se desbloquea el segundo y que repetir el primero no duplica el premio.

## Guía manual de los cuatro roles

Provisiona la configuración privada de Diferencias según [el traspaso](CLAUDE_FRONTEND_HANDOFF.md) y ejecuta `php artisan lumina:demo-v57 --env=demo` para preparar las tres partidas ilustradas en el SQLite ficticio. Arranca con `php artisan serve --env=demo --host=127.0.0.1 --port=8088` y usa cuentas de demostración en sesiones separadas de Chrome.

| Rol | Recorrido de validación |
| --- | --- |
| Tutor | Entra con `tutor@lumina.example`. Abre un perfil, revisa su progreso y mensajes, prueba un envío y entra en modo supervisado. Intenta salir con una contraseña inválida y luego usa la correcta. |
| Estudiante | Desde el panel supervisado juega los seis títulos y retoma uno tras recargar. Comprueba los temas y canjea una recompensa cuando el saldo lo permita. En la cuenta de autonomía ficticia `estudiante@lumina.example`, abre el perfil juvenil y prueba Ciudad en Diferencias. |
| Profesional | Entra con `profesional@lumina.example` y completa MFA. Consulta un perfil consentido, filtra el seguimiento, abre la mensajería y revisa el catálogo y un cuestionario. |
| Administrador | Entra con `administracion@lumina.example` y completa MFA. Abre cuentas, catálogo y editor de niveles. Comprueba que la ruta de seguimiento profesional devuelve acceso denegado. |

Para repetir una captura automatizada, elige 360, 768 o 1440 en `LUMINA_QA_WIDTH`, activa `LUMINA_QA_CAPTURE=1` y ejecuta `node tests/Browser/student-demo.mjs`. El script crea una base SQLite temporal con cuentas ficticias y guarda los PNG en `storage/app/qa/lumina-v62/`. La carpeta permanece local.

La consolidación verificó los tres anchos en Chrome y guardó 14 capturas por ancho. El ensayo usó tacto emulado. Completa la validación manual en un dispositivo táctil y con lector de pantalla, además de los recorridos con los proveedores externos del despliegue.

## Recorrido V5.6

1. Ejecuta `npm.cmd run build` y `php artisan serve --env=demo --host=127.0.0.1 --port=8088`. Entra con el tutor ficticio y abre **Ingresar al perfil**. Inicia una partida nueva para usar los tableros interactivos. Un intento anterior abierto conserva sus reglas y presentación.
2. En Memoria, voltea una tarjeta, recarga y busca la pareja. En Sopa, arrastra sobre una palabra y usa los extremos con el teclado para otra. Recarga y comprueba que el resaltado y la curiosidad permanezcan. En Diferencias, pulsa un objeto modificado y comprueba su marca en ambas escenas.
3. Prueba el teclado de Ahorcado, la búsqueda de Atención y la reconstrucción en Lectura. Pausa y retoma. Comprueba que el cronómetro está inicialmente oculto y que repetir un nivel completado conserva el saldo.
4. Para recorrer los principales flujos automatizados con SQLite temporal, ejecuta `node tests/Browser/student-demo.mjs`. La revisión pedagógica y la validación manual con tecnologías de asistencia siguen pendientes.

## Recorrido V5.5

La demo de este workspace ya está actualizada. Para repetir la actualización sobre una demo existente con 32 migraciones, ejecuta `php artisan lumina:demo-v55 --env=demo` después de verificar que usa el SQLite ficticio. El comando conserva los datos anteriores.

1. En modo supervisado, abre una sección de cuenta restringida desde la barra del navegador, como `/autonomia`. En la pantalla de recuperación usa «Volver al perfil» o «Salir del modo supervisado con contraseña». Prueba una contraseña incorrecta y luego la correcta.
2. Desde el perfil ficticio revisa Sopa de letras nivel 2 y el saldo real. Completa nuevamente un nivel aprobado y verifica que el premio del nivel no se duplica.
3. En Foxy adulto pregunta «¿Cuántos juegos hay en Lúmina?» para probar la base local y haz una pregunta educativa general para probar Ollama o su respuesta alternativa. Abre Mensajes educativos para revisar la conversación ficticia.

## Recorrido V5.4

La demo de este workspace ya tiene 32 migraciones. Inicia con `php artisan serve --env=demo --host=127.0.0.1 --port=8088` y abre `http://127.0.0.1:8088/login`. Para actualizar otra demo, verifica la conexión al SQLite ficticio según esta guía. Ejecuta `php artisan migrate --env=demo --path=database/migrations/2026_12_08_100001_add_learning_rewards_and_messaging.php` y después `php artisan lumina:demo-v54 --env=demo`. El comando puede repetirse sin duplicar partidas ni conversaciones.

1. Como tutor abre **Ingresar al perfil**. Revisa puntos, racha y avatares. Prueba los tres juegos nuevos, el cronómetro y la llamada simulada de Foxy. Vuelve con la contraseña del tutor.
2. En **Mensajes educativos**, responde al reconocimiento ficticio. Abre otra sesión como profesional con MFA y consulta el hilo. Revoca la mensajería desde la sesión del tutor y comprueba que los enlaces directos queden bloqueados.
3. En **Seguimiento**, compara fechas y revisa los cuestionarios visibles. En el chat adulto, pregunta por una rutina educativa y comprueba la ayuda sin modelo.

Este recorrido manual queda pendiente para la revisión final.

## Arrancar la demo ya preparada en este workspace

Desde la raíz en PowerShell, ejecuta `npm.cmd run build` y después `php artisan serve --env=demo --host=127.0.0.1 --port=8088`. Abre `http://127.0.0.1:8088/login` en Chrome. La demo usa `.env.demo`, SQLite y un directorio privado propios. Para probar la entrada, usa `tutor@lumina.example`. También están preparadas `profesional@lumina.example`, `estudiante@lumina.example` y `administracion@lumina.example`. Profesional y administración configuran MFA en su primer acceso.

En una segunda terminal PowerShell, copia al portapapeles la contraseña ficticia que se guardó cifrada con la clave exclusiva de la demo:

```powershell
$previousAppEnv = $env:APP_ENV
$env:APP_ENV = 'demo'
$demoPassword = @'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (!$app->environment('demo') || $app->environmentFile() !== '.env.demo') exit(4);
echo Illuminate\Support\Facades\Crypt::decryptString(file_get_contents(storage_path('app/demo/demo-access.enc')));
'@ | php
$demoCode = $LASTEXITCODE
$env:APP_ENV = $previousAppEnv
if ($demoCode -ne 0 -or $demoPassword -notmatch '^[a-f0-9]{40}$') { throw 'No se pudo recuperar el acceso de la demo.' }
Set-Clipboard -Value $demoPassword
Remove-Variable demoPassword
```

Pégala en el campo de contraseña y vacía el portapapeles al terminar. Mantén `.env.demo` y `storage/app/demo/` locales. Detén el servidor con `Ctrl+C`. La revisión manual integral comienza después del rediseño.

La demo V5.3 ya contiene una plantilla de lectura, un cuestionario asignado, avisos, una revisión educativa y dos niveles de Atención completados mediante el motor. Abre **Aventurera de muestra → Atención por niveles** para continuar en el nivel 3. Desde el panel familiar también puedes abrir **Notificaciones**. El profesional de muestra tiene verificación institucional ficticia y puede abrir **Plantillas** después de completar su MFA. Administración tiene **Catálogo educativo → Administrar niveles y revisiones**. La cuenta `estudiante@lumina.example` tiene el perfil juvenil transferido mediante el flujo de titularidad.

## Ejecutar el código en el entorno habitual

Usa PHP con `pdo_pgsql`, las dependencias de Composer y Node instaladas, PostgreSQL, `.env` privado y `APP_KEY` válido. `php artisan migrate:status` confirma las 33 migraciones activas. Compila con `npm.cmd run build` desde PowerShell y ejecuta `php artisan serve --host=127.0.0.1` para un servidor local. Si el entorno ya dispone de un servidor, usa su URL. Foxy funciona con ayudas locales cuando Ollama no está disponible. `FOXY_OLLAMA_ENABLED=false` deshabilita el acceso al modelo y `FOXY_OLLAMA_MODEL` identifica un Llama preinstalado.

## Preparar una demo independiente

1. Crea `storage/app/demo` y un archivo SQLite vacío llamado `lumina_demo.sqlite` dentro. Si ya existe, conserva el archivo y usa la demo existente. Crea `.env.demo` local usando `.env.example` como referencia. Configura `APP_ENV=demo`, `APP_URL=http://127.0.0.1:8088`, `DB_CONNECTION=sqlite`, `DB_DATABASE` con la ruta absoluta de ese archivo, `SESSION_COOKIE=lumina_demo_session`, `MAIL_MAILER=array` y `APP_DEBUG=false`. Deja sin configurar credenciales externas y `DB_URL`. Esta demo usa `storage/app/demo/private` para sus archivos privados.
2. Ejecuta `php artisan env --env=demo` y comprueba que indica `demo`. Verifica que la conexión efectiva es SQLite y apunta al archivo dedicado antes de ejecutar `php artisan key:generate --env=demo` y `php artisan migrate --env=demo`. Si el entorno está cacheado o tiene variables de base de datos heredadas que prevalecen, usa una terminal limpia y resuelve la configuración antes de continuar.
3. Ejecuta `php artisan lumina:demo --env=demo`. Introduce la contraseña temporal cuando la terminal la pida. Se crean `tutor@lumina.example`, `profesional@lumina.example`, `estudiante@lumina.example` y `administracion@lumina.example`, con tres perfiles ficticios, una rutina y una actividad pendiente. El seeder rechaza una base no vacía. Las cuentas profesional y administrativa deben configurar MFA en su primer acceso.
4. Ejecuta `php artisan lumina:demo-v53 --env=demo` para incorporar los ejemplos. Solo trabaja en el SQLite de demostración y se puede repetir conservando los ejemplos previos. Los dos resultados iniciales se generan completando partidas ficticias a través del motor. Compila los recursos y arranca `php artisan serve --env=demo --host=127.0.0.1 --port=8088`. Usa perfiles independientes de Chrome para tutor, profesional, estudiante adulto y administración.

## Prueba agrupada en Chrome

| Recorrido | Aceptación |
| --- | --- |
| Cuenta y seguridad | Ejecutar [la guía de Chrome](ACCOUNT_SECURITY_QA.md#sesión-de-cierre-en-chrome--bloques-05-y-04). Para Google, Turnstile y SMTP reales, usar el hostname autorizado y cuentas de prueba aparte. Probar cancelación, reinicio de sesión, MFA, renovación y desafíos adaptativos. |
| Tutor y profesional | Crear vínculo con un solo alcance, aceptar desde el destinatario y confirmar que el otro alcance se bloquea. Publicar y asignar un cuestionario, responder y abrir el resultado con el profesional autorizado. Repetir URL, medios y POST tras revocar. Retomar [la revisión focalizada profesional](PROFESSIONAL_PANEL_QA.md). |
| Estudiante | Probar los tres rangos, historial de un solo perfil, tareas, rutina, logros y avatares, teclado y salida del modo supervisado. Intentar una URL de otro perfil y una acción de cuenta. Probar favoritos de navegador después de salir o cambiar de perfil. |
| Autonomía | La demo preparada muestra el resultado del traspaso. Para ensayar todo el proceso, crea otro perfil ficticio de 18 años y una cuenta receptora ficticia verificada. Copia la referencia en Autonomía, registra la revisión desde Administración y confirma desde ambas cuentas. Comprueba que el perfil se conserva y los accesos anteriores quedan retirados. |
| Juegos y seguimiento | Juega los tres tipos y al menos una configuración de cada modo. Prueba pistas, repetición, intento caducado y nivel asignado. Compara el historial y las gráficas con los resultados generados, filtra por actividad y fecha y comprueba que no aparece información del segundo perfil. |
| Foxy y administración | Usa Foxy con Ollama activo y pausado. Verifica la ayuda fija en sesión supervisada. Desde administración, revisa una credencial, suspende y reactiva una cuenta ficticia, pausa un juego, registra una incidencia y consulta auditoría. La cuenta administrativa debe quedar fuera de expedientes de estudiantes. |
| Accesibilidad | Navega con teclado, comprueba foco visible, etiquetas, mensajes y controles a 360 px, tablet y escritorio. Valida contraste y movimiento reducido tras el rediseño. |

Registra fecha, entorno, rol, paso y resultado como aprobado, fallido o pendiente. Para un fallo anota el recorrido y el mensaje visible sin compartir contraseñas, códigos, capturas de cuentas reales ni datos de menores. Antes de producción quedan la revisión pedagógica, de titularidad y privacidad, la validación de servicios externos y el rediseño de Claude.

## Regresión técnica

Con `phpunit.xml` apuntando a SQLite en memoria y sin variables heredadas que cambien esa conexión, ejecuta `php artisan test`, `node --test tests/Unit/*.test.js` y `npm.cmd run build`. `node tests/Browser/student-demo.mjs` comprueba el flujo a 360 px con Chrome y SQLite temporales. Usa `LUMINA_CHROME_BINARY` si Chrome está instalado en otra ruta y `LUMINA_CHROME_OLLAMA=1` para comprobar el Llama local. El ensayo histórico `php tests/PostgreSQL/questionnaire-versioning.php --platform` requiere un clúster separado con base vacía y datos ficticios. Sigue [QUESTIONNAIRE_VERSIONING.md](QUESTIONNAIRE_VERSIONING.md) para configurar la conexión. Consulta [PROJECT_STATUS.md](PROJECT_STATUS.md) para la activación del lote 18.
