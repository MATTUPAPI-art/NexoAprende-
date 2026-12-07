# Lúmina · Comprobación manual del Bloque 04

Usa cuentas ficticias y un entorno autorizado con entrega de correo de prueba. Las pruebas automatizadas simulan Google, correo y Cloudflare. Para comprobar sus integraciones reales usa la configuración de prueba existente, sin compartir credenciales ni códigos en capturas.

El propietario aprobó ocho de nueve comprobaciones: alta y reingreso con Google, alta tradicional, recepción del correo de verificación, recuperación por correo, activación de MFA y acceso con código, Google con MFA y cierre de otras sesiones. Falló renovar Turnstile. Quedan por repetir la renovación y las comprobaciones de la nueva política.

- Renueva un desafío resuelto y otro caducado sin recargar. Comprueba que el formulario conserva los datos, rechaza el envío durante la renovación y acepta el nuevo desafío.
- Con un profesional ficticio sin MFA, comprueba el alta inicial y el bloqueo al abrir una ruta privada directa. Confirma la contraseña, configura MFA y entra. Cierra sesión y repite por Google y contraseña. Verifica que una sesión iniciada antes de completar MFA requiere iniciar sesión de nuevo y que el rol privilegiado no puede quitar el factor.
- En acceso por contraseña, falla tres veces para el mismo correo e IP. Comprueba que aparece Turnstile, que el servidor rechaza el intento sin desafío y que un desafío válido permite probar las credenciales dentro del límite. Comprueba que recuperación conserva sus límites.

| Flujo | Comprobación agrupada | Resultado esperado |
| --- | --- | --- |
| Registro y acceso | Registrar tutor y profesional. Completar Turnstile y repetir con desafío vencido. Probar inicio de sesión correcto e incorrecto, Mostrar y Ocultar con teclado, contraste, foco y navegación a 360 px. | Solo se crean cuentas con desafío válido para el formulario y dominio. El control cambia visibilidad sin borrar la contraseña. El acceso incorrecto informa cómo continuar. |
| Verificación de correo | Antes de confirmar, abrir una ruta privada. Reenviar, usar el enlace de prueba y repetir con un enlace modificado o vencido. | Se exige correo verificado. El enlace válido habilita acceso y el inválido lo conserva bloqueado. |
| Google | Abrir acceso con Google y elegir entre dos cuentas de prueba. Probar cancelación y retorno sin estado válido. Probar una cuenta de Lúmina con el mismo correo que aún no esté vinculada. Desde Seguridad, iniciar la vinculación tras confirmar la contraseña y volver a entrar. | Selector oficial de cuentas, rechazo de retornos no válidos y vinculación explícita con el correo local verificado. El correo y rol locales se conservan. Una cuenta nueva con correo externo sin autoridad de Google verifica también por correo de Lúmina. |
| Recuperación y sesiones | Solicitar enlaces para correo existente y ausente. Cambiar contraseña, repetir el mismo enlace y abrir una segunda sesión que ya estaba activa. Después abrir dos sesiones ficticias, cerrar las demás desde Seguridad y comprobar ambas. | Mensaje equivalente en ambos casos. El enlace solo funciona una vez. Recuperación invalida las sesiones de base de datos. Cerrar otras sesiones conserva la actual. |
| Límites | Desde una cuenta ficticia, repetir inicio fallido, recuperación y desafío MFA hasta alcanzar el límite. | El servidor limita cada flujo. Tras la espera puede reintentarse. |
| MFA | En un entorno con la migración autorizada, abrir Seguridad, confirmar la contraseña, configurar el autenticador, confirmar y guardar los códigos de recuperación. Probar acceso con contraseña y con Google, código inválido, recuperación de un solo uso, expiración y desactivación tras confirmar contraseña. | El acceso exige el segundo paso en ambos métodos. Los códigos usados se sustituyen. Restablecer la contraseña conserva MFA. La configuración requiere correo verificado y confirmación reciente. |

Para repetir el incidente del Bloque 04:

1. Configura localmente un par válido del mismo widget Turnstile para el dominio de prueba HTTPS. Mantén los valores en la configuración privada. Las claves de prueba de Cloudflare generan una respuesta sin la acción requerida y con un hostname de ejemplo. [Documentación de Cloudflare](https://developers.cloudflare.com/turnstile/troubleshooting/testing/)
2. Desde un mismo navegador, da de alta dos cuentas Google de prueba, cerrando sesión entre altas. En una deja caducar el desafío, renueva y repite. Usa contraseñas propias de Lúmina. Vuelve a entrar con Google en una cuenta ya vinculada. Un correo con cuenta local sin vínculo debe seguir el flujo de Seguridad y conservar su cuenta y rol.
3. En Seguridad, empieza MFA, abre la clave manual solo en privado y cancela. Inicia de nuevo y comprueba que la configuración es distinta. Confirma con un código vigente, cierra sesión y completa cada entrada con un código vigente. Comprueba tecla Tab, pegar seis dígitos, recuperar una vez, cancelar el desafío y volver a cambiar de cuenta.
4. Revisa las pantallas a 360 px, tablet y escritorio. Comprueba que el widget, el ojo de contraseña y los mensajes no se solapan. Prueba foco, teclado, movimiento reducido y la recuperación tras un fallo de carga.

## Diagnóstico del POST a Siteverify

La prueba manual confirmó que Google retorna y que el widget Managed completa el desafío. Guzzle/cURL y streams alcanzaron Siteverify por HTTPS. En una segunda sonda, Siteverify rechazó la clave secreta que carga Laravel con HTTP 400 y `invalid-input-secret`. El token de esa sonda era ficticio. Sigue pendiente validar un desafío real tras revisar la clave.

1. Revisa en privado que `TURNSTILE_SECRET_KEY` tenga la clave secreta vigente del widget «Lúmina - Desarrollo». Ejecuta `php artisan config:clear` y reinicia el proceso PHP que sirve la aplicación si estaba abierto. Abre un registro nuevo con Google en el hostname autorizado, completa el desafío y pulsa una vez **Crear mi cuenta de tutor**.
2. Si falla, consulta la entrada reciente `Turnstile Siteverify` del canal Laravel en desarrollo. Comparte únicamente `result`, estado HTTP, códigos de error y los campos de hostname y acción. El alta de Google espera `signup_google` y el hostname exacto de la solicitud.
3. Si aparece `invalid-input-secret`, comprueba en privado que la clave secreta vigente corresponda al widget. Si aparece `timeout-or-duplicate`, renueva el desafío. Si aparece `connection_failure`, comprueba el transporte y los certificados CA del PHP que atiende la web. Si aparece `metadata_mismatch`, coteja los metadatos registrados con los esperados.
4. Confirma el resultado con el acceso al panel o el aviso de verificación de correo, según corresponda. Repite en el registro tradicional con una cuenta ficticia distinta.

## Validación del Bloque 05

El esquema de consentimiento y rutinas está activo en desarrollo desde el 07/12/2026. Usa un entorno autorizado y cuentas y perfiles ficticios.

| Flujo | Resultado esperado |
| --- | --- |
| Panel familiar | Crea dos perfiles, edita uno y prueba edades fuera del intervalo. Comprueba que los avisos y la meta de rutina se mantienen por perfil. Completa una actividad y revisa solo el historial y contador del perfil correcto. |
| Consentimiento | Busca por ID exacto. Prueba una solicitud sin aceptación explícita y una con solo permiso de cuestionarios. Antes de aceptar, el profesional no puede abrir el perfil. Intenta responder desde otro profesional. Acepta con el destinatario, asigna un cuestionario y comprueba que progreso sigue bloqueado. |
| Revocación e historial | Abre una tarea e imagen asociadas, revoca desde el tutor y repite enlaces, escrituras y navegación Atrás. Confirma que las consultas protegidas se bloquean y que el historial registra la solicitud, aceptación y retiro. Prueba cancelar una solicitud pendiente antes de que se acepte. |
| Modo supervisado | Entra desde el perfil A. Prueba las actividades, tareas y medios de A y el acceso directo a los de B. Intenta abrir edición, seguridad, rutina y consentimiento. El acceso se bloquea. Prueba salir con contraseña incorrecta y luego con la correcta. |
| Interfaz | Recorre panel, consentimiento, invitaciones, rutina y modo supervisado con teclado, a 360 px y en escritorio. Revisa mensajes, foco, casillas y navegación. |

## Sesión de cierre en Chrome · Bloques 05 y 04

1. En Chrome, usa tres perfiles de navegador para un tutor ficticio, el profesional invitado y otro profesional. Crea dos perfiles de estudiante ficticios desde el tutor. En una sola pasada, completa las cinco filas de la validación del Bloque 05. Conserva una tarea y una imagen abiertas para probar revocación, enlaces directos y el botón Atrás. Si el entorno permite hacer la prueba, acepta una segunda invitación con permiso exclusivo de progreso y confirma que la asignación de cuestionarios queda bloqueada.
2. En el dominio autorizado, abre un registro nuevo y resuelve Turnstile. Pulsa **Renovar desafío**, comprueba que el formulario conserva los campos y que exige resolver el desafío nuevo. Completa el registro con una cuenta de prueba. Para Google, usa una cuenta de pruebas y verifica el retorno si cambió el callback o la configuración del widget.
3. Con el profesional de pruebas, intenta abrir el panel antes de configurar MFA. Completa la configuración, cierra sesión y vuelve a entrar con contraseña y, si está vinculado, con Google. El panel exige MFA en ambos accesos. Si existe un administrador ficticio habilitado, repite el bloqueo al abrir su panel. Comprueba que el tutor sin MFA conserva acceso legítimo. En otra sesión, provoca tres fallos de contraseña para la misma cuenta ficticia y comprueba que aparece Turnstile y que se requiere un desafío válido para continuar.
4. Recorre los formularios con Tab y revisa foco, mensajes y controles a 360 px, tablet y escritorio. Registra cada grupo como aprobado, fallido o pendiente, con el paso exacto si hay un fallo. Omite datos privados, contraseñas, códigos, tokens y capturas que los muestren.

## Revisión pendiente de la fase 1

La última captura del usuario confirmó que el cuestionario era accesible. Las 15 comprobaciones restantes del formulario anterior siguen sin confirmación individual. Hay cobertura automatizada de privacidad, revocación, validación de los diez tipos, persistencia, reintentos y progreso. La presentación y el comportamiento en navegador requieren esta revisión agrupada con perfiles ficticios.

| Escenario | Acción y resultado esperado |
| --- | --- |
| Acceso y respuestas | Como tutor autorizado, abrir un cuestionario asignado. Probar una obligatoria vacía y una opción incorrecta en los controles que lo permitan, corregir y enviar. Recargar, repetir un envío idéntico en otra pestaña y probar un cambio posterior. Debe conservarse una sola respuesta vinculada a la versión asignada. |
| Privacidad | Abrir Ver respuestas e imágenes privadas primero como propietario autorizado. Repetir con otro profesional, otro tutor e invitado. Comprobar acceso en enlaces directos y que no se exponen rutas físicas. |
| Revocación | Dejar abiertas las pantallas de progreso, respuesta e imagen y un formulario. Revocar desde la sesión del tutor y regresar a las pestañas, usar Atrás y volver a pedir la URL. La página debe revalidar. Las nuevas consultas y envíos se bloquean para el vínculo revocado. |
| Presentación y usabilidad | En vista previa y resolución, probar escala con valor 0, varias casillas de una pregunta y reinicio de la vista previa. Revisar progreso, descripción e instrucciones, campos, foco, etiquetas y botones en teclado, móvil de 360 px y escritorio. |

## Migración y operación

- `2026_12_01_140001_add_two_factor_columns_to_users.php` añade campos nullable para clave cifrada, códigos cifrados y confirmación. Está aplicada en desarrollo en el lote 15 tras respaldo y restauración separados. La activación sigue siendo voluntaria.
- En un PostgreSQL dedicado, el ensayo `php tests/PostgreSQL/questionnaire-versioning.php --account-security` aplica la migración adicional sobre usuarios ficticios y comprueba que se conservan sin habilitar MFA automáticamente. Los pasos para la conexión aislada están en la [guía de PostgreSQL](QUESTIONNAIRE_VERSIONING.md#repetir-el-ensayo-en-postgresql).
- La recuperación usa tokens temporales del broker Laravel. Los límites y bloqueos requieren caché compartida si se despliegan varias instancias. Desarrollo usa sesiones de archivo. El siguiente acceso con una huella anterior o ausente exige iniciar sesión de nuevo. El controlador de base de datos también permite retirar de inmediato las sesiones persistidas.
- Confirmar dominios permitidos en Cloudflare y callbacks exactos en Google en el entorno autorizado. Se valida el dominio que contesta Turnstile contra el dominio efectivo de la solicitud. Los widgets de registro usan acciones distintas. Mantener HTTPS y cookies seguras donde corresponda.
- El checkpoint final queda pendiente de la validación manual. Se mantienen las tareas de retención y recuperación de archivos huérfanos.

## Servicios externos que requieren tu prueba

1. **Google.** Completa la fila Google hasta regresar al panel con una cuenta de prueba y verifica MFA si está activada. Se confirmó la salida local HTTPS hacia el selector con estado; el retorno real requiere tu sesión de Google.
2. **SMTP.** Usa un buzón de pruebas bajo tu control. Desde Lúmina solicita el correo de verificación y después un enlace de recuperación. Confirma recepción y que ambos enlaces llevan al dominio esperado.
3. **Turnstile.** En un dominio registrado en el widget, completa desde el navegador un alta ficticia con el desafío y repite con un desafío caducado. Se verificaron por simulación el rechazo, la renovación y el uso de acción y hostname. La aceptación real de Siteverify queda pendiente.
