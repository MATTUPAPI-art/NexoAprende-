# Traspaso de frontend para Lúmina

## Contratos V7.0

- `partials.dashboard-nav` se reutiliza en tutor, profesional y perfil de cuenta. `data-unread-notifications` y `data-unread-message-threads` provienen de `EducationalInbox`; este último cuenta hilos con novedades. El indicador breve usa el último identificador visible por cuenta y sesión de navegador. Los menús usan `details`, Escape y el formulario de cierre de sesión POST con CSRF.
- `GET /panel` filtra por `name` y `age`. `GET /panel-profesional` admite también `tutor` dentro de los perfiles con alcance de progreso. Las tarjetas conservan los enlaces existentes. Las conversaciones abiertas se obtienen de `EducationalMessaging::conversations`. Las asignaciones de actividad se abren en `#asignar-actividad` del seguimiento autorizado.
- `GET/PUT /cuenta/perfil` administra apodo separado, avatar predeterminado, descripción, un enlace HTTPS y fondo. La presentación opcional del profesional se comparte únicamente con tutores de perfiles vinculados con consentimiento activo cuando el profesional lo habilita. La fotografía usa sus rutas privadas y su permiso independiente. El tutor conserva su descripción y enlace en el perfil privado.
- `PUT /modo-supervisado/fondo` usa el perfil de la sesión. `PUT /mi-perfil/{childProfile}/fondo` exige titularidad y perfil autónomo. Ambos reciben `background` e `intensity` de 0 a 100. El valor vacío vuelve al fondo predeterminado. Los seis colores se definen en `DashboardPreferences`. El fondo se aplica a paneles propios y juegos del estudiante. El modo oscuro prevalece y el color sigue guardado.
- Se mantiene el gestor de modales `resources/js/student-dialogs.js` de V6.5.1. Las preferencias de fondo del estudiante usan un formulario independiente. El estado de los cuestionarios depende de la última versión publicada, su audiencia, el archivo y la pausa de nuevas asignaciones.

### Ganchos visuales V7.0

- La barra conserva `[data-dashboard-nav]`, `.dash-sections`, `.dash-menu`, `[aria-label="Menú de perfil"]`, `[aria-label="Volver al panel"]` y `[data-inbox-news]`. Los contadores llevan `data-count` para ocultarse en cero. El aviso de novedad añade `data-ring` a `[data-nav-bell]` durante dos segundos. El tema usa `luminaTheme.set` y `current`, sin `bindToggle`, para mantener los iconos SVG.
- `partials/background-fields` usa radios `name="background"` (valor vacío para el predeterminado) e `intensity`. La intensidad se desactiva sin color y se reactiva al enviar. La vista previa replica el degradado de `partials/dashboard-background` (`ellipse at 50% 30%`).
- Las tarjetas mantienen `.profile-card`, `.profile-actions`, `.game-card img`, `.cp-card` y `.btn-progress`, que usa el recorrido de Chrome.

### Preparación de la transición de autonomía

Se conserva el flujo actual hasta decidir la fecha de corte y disponer de una alternativa autorizada. El perfil registra edad declarada en años y carece de la fecha necesaria para automatizar un cumpleaños verificable. Antes de retirar el acceso visible, falta decidir el corte, el tratamiento de transferencias iniciadas y el mecanismo de acceso o exportación por la persona legitimada. El cambio deberá conservar resultados y versiones, revocar sesiones y permisos incompatibles en la transición y verificar que el usuario previo no recupere acceso. No se modifica el historial ni se amplían consentimientos.

### Inventario público de Diferencias

| Etapa | Escenas únicas | Reutilización |
|---|---|---|
| 5–8 | `forest-a.webp`, `forest-b.webp` | Mundo 1, nivel 1, primera ronda en los reintentos nuevos de esta etapa |
| 9–13 | `laboratory-a.webp`, `laboratory-b.webp` | Mundo 1, nivel 1, primera ronda en los reintentos nuevos de esta etapa |
| 14–18 | `city-a.webp`, `city-b.webp` | Mundo 1, nivel 1, primera ronda en los reintentos nuevos de esta etapa |

Los seis WebP de `public/assets/lumina/games/differences` tienen hashes distintos. Son tres pares sin reutilización cruzada entre etapas en el generador base. Las rondas restantes y los niveles 2–50 componen tableros con símbolos de un catálogo compartido de 12 objetos. La portada del catálogo es independiente. La integración proviene de la colección descrita en `LEEME_DIFERENCIAS.md`. La verificación documental de derechos para publicación externa sigue pendiente. Este inventario abarca el código y activos de la rama. Las partidas históricas conservan su configuración y no se han consultado perfiles reales.

## V6.5.1

`resources/js/student-dialogs.js` es el único gestor de los elementos `dialog[data-student-dialog]`. `data-initial-dialog` recibe una sola apertura de Laravel y el fragmento del historial se evalúa como alternativa. Conserva la regla que oculta diálogos sin `open` y aplica flex solo a `.sp-modal[open]`. El gestor usa el ciclo nativo de los diálogos para cerrar, liberar el fondo y devolver el foco.

## Diálogos estudiantiles V6.5

Los botones `data-open-modal` y `data-close-modal` comparten el control de diálogos del panel estudiantil, incluida la salida supervisada. El foco vuelve al botón de apertura al cerrar. La paginación conserva `#sp-history-modal` para reabrir solo el historial y el cierre retira ese fragmento. El servidor mantiene `student_modal` para confirmar guardados en el diálogo correspondiente.

## Panel estudiantil V6.4.1

El panel conserva tres tratamientos de bienvenida y seis portadas enlazadas a sus mapas. Los diálogos `sp-profile-modal` y `sp-rewards-modal` usan los formularios de preferencias y recompensas. El servidor devuelve `student_modal` para mostrar la confirmación en el diálogo que originó la solicitud. El botón Salir permanece visible a 360 px y su diálogo valida la contraseña del tutor.

El tirador `[data-fw-resize]` conserva el anclaje inferior izquierdo y captura el puntero al arrastrar. El crecimiento hacia arriba cambia la altura efectiva del panel y el crecimiento hacia la derecha queda acotado a la ventana. Conserva `touch-action: none` en el tirador.

## Contrato del chat Foxy V6.4

`resources/js/foxy-chat.js` enlaza ambos formularios con `[data-foxy-transport]`. Conserva `@csrf`, `question` para adultos, `topic` para ayudas supervisadas y `bonus_profile` en el chat completo. `foxy:pending` inicia el indicador y `foxy:settled` aporta el estado y texto JSON para retirarlo. En `/ayuda`, `[data-foxy-progress][hidden]` debe permanecer invisible. `[data-foxy-generated]` identifica respuestas de Ollama y `[data-foxy-outfit]` identifica el recurso cosmético del perfil activo.

El historial proviene de la sesión cifrada del servidor. Conserva el parámetro `student_profile` en el enlace y formulario del contexto autónomo. En supervisión, `POST /ayuda/estudiante` recibe `question` desde el cuadro de texto o `topic` desde una ayuda rápida. El servidor reconoce preguntas del catálogo por etapa y conserva solo el texto canónico de los intercambios válidos.

## Validación V6.2

Mantén la caja de Diferencias a 4:3 con `object-fit: contain`. La transformación SVG debe coincidir con la imagen 8:5 a escala uniforme y centrada. No uses las bandas de la caja como coordenadas del tablero. El widget Foxy ocupa espacio en el flujo y se abre por encima del tablero solo en el orden de lectura, sin superposición. Conserva el control `[data-foxy-restore]` y el marcador `[data-foxy-generated]`, que identifica únicamente respuestas generadas conservadas en el historial de adultos.

## Recursos y estados Vol. 4

El manifiesto conserva las variantes `book` y `chat` de `foxy`. El widget usa `data-foxy-state` y actualiza `data-foxy-expression`. Las imágenes de los vestuarios se identifican por `foxy-outfit-*`. El formulario existente usa `student.rewards` o `student.own.rewards` y el valor `foxy-outfit-none` para quitar el vestuario sin perderlo. La categoría cosmética persistente es `foxy_outfit`.

`flojera/full` se carga en el Canvas y `space/full` se dibuja como fondo del universo. Mantén los controles de pausa y el modo sin animación. `lumina-logo/full` se integra en las cabeceras y las seis portadas `game-cover-*` se muestran en el panel estudiantil y el mapa. Conserva los títulos de los juegos en el HTML y comprueba el contraste y los bordes de los recortes en ambos temas.

En Diferencias conserva `object-fit: contain`, `touch-action: pan-y pinch-zoom` y las marcas SVG sin eventos de puntero. La selección accesible por texto y la validación servidor de `locate` siguen siendo parte del mismo intento.

## Tema y navegación V5.9.1

`partials/color-mode` restaura `lumina.colorMode` al cargar y al volver a una página. Los valores persistentes son `system`, `day` y `night`. `data-color-mode` contiene `light` o `dark` en el documento. `luminaTheme.bindToggle(id)` conecta los controles superiores existentes. El panel estudiantil, los modales y Foxy usan el tema global de la barra superior. La tienda solo conserva la personalización de recompensas y vestuario.

## Contratos de V5.9

- El universo se monta en `[data-playground]` en `home.blade.php`. Conserva el Canvas, los controles `data-pg-*`, el área de estado accesible y la modalidad por turnos para movimiento reducido. El récord `lumina.playground.record` vive en el navegador y solo mide el juego recreativo.
- `child-profiles.professionals.presentation` entrega `$professional`, `$childProfile`, `$supervised`, `$shared` y `$thread`. Conserva la ruta autorizada `child-profiles.professionals.photo` para la imagen y los formularios con CSRF de restricción `PATCH` y desvinculación `DELETE`. El enlace a mensajes y las acciones del tutor quedan fuera de la supervisión.
- `professional.questionnaires.responses.index` entrega `$questionnaire`, `$assignments` y `$state` (`draft`, `empty`, `restricted`, `available`). Vincula cada entrega a `professional.questionnaires.results.show`. Las versiones y los permisos se resuelven en el servidor.
- `partials/educational-tracking` recibe `$tracking['timeline']` con `day`, `activity_code`, `level`, `sessions`, `correct`, `errors` y `seconds` (promedio), hasta 180 agregados sujetos a los filtros. Conserva `comparable` y `periods`. En la navegación, `data-unread-message-threads` cuenta conversaciones con mensajes sin leer.

## Motor interactivo V5.6

El tablero activo se monta en `games/interactive.blade.php` y `resources/js/interactive-games.js`. Conserva las imágenes y el mapa de Fase 7. Mantén `data-interactive-game`, `data-game-board`, `data-game-status`, la etiqueta del control de pausa, las marcas visibles y los controles nativos de teclado.

`POST student.games.step` usa CSRF y un cuerpo JSON con `step`, `turn`, `action` y, según la acción, `cell`, `start`/`end`, `letter` o `text`. La proyección `round` contiene solo los estímulos, pistas solicitadas y avances visibles. La respuesta de cierre puede traer `redirect`. Un turno obsoleto recibe 409. Los intentos 1 y 2 conservan los formularios y los resultados históricos. No incluyas las soluciones ni la instantánea privada del intento en el marcado.

La reanudación conserva la ventana de 24 horas del motor. El tiempo total incluye pausas y se muestra solo si se abre el cronómetro. Las pausas, las pistas y la duración quedan fuera de la aprobación.

**Diferencias ilustradas V5.7.** Bosque, Laboratorio y Ciudad están registrados por `id` y variantes `a` y `b`. Mantén `object-fit: contain` centrado y la capa SVG de marcas alineada con su lienzo. `locate` recibe `scene`, `x` e `y` normalizados sobre el WebP completo. La modalidad por texto usa `inspect` e `identify` con el índice público del objeto. Conserva el foco de la comparación y sus descripciones asociadas. El contenido inicial recibe imágenes y nombres de objetos con distractores. El servidor entrega una sola comparación A/B al abrir un objeto y las marcas de los puntos ya acertados.

**Configuración del servidor.** Copia por un canal privado `solutions.json` y `comparisons.json` desde `resources/lumina/differences/` de este workspace a la misma ruta de recursos del servidor. Ambos archivos están excluidos del Git público y quedan fuera de la raíz web. El despliegue sin configuración usa los tableros compuestos para nuevas partidas. La actualización `lumina:demo-v57 --env=demo` requiere ambos archivos.

El formulario de recompensas envía un valor vacío cuando se cambia solo el tema. Una recompensa canjeable permanece seleccionable con saldo suficiente. Los videos de Inicio e Ingreso usan `partials/decorative-video` para sincronizar pausa, reproducción y movimiento reducido. Conserva los destinos del manifiesto y los controles al ajustar sus estilos.

Lúmina es una aplicación Laravel con PostgreSQL en desarrollo, Blade renderizado en servidor, Vite y JavaScript sin framework para las interacciones existentes. `routes/web.php` define las rutas de aplicación y Fortify aporta las de autenticación. Los controladores y servicios validan permisos, estado y datos. El rediseño de fase 7 puede modificar HTML, estilos, navegación visual y animación. Modelos, migraciones, controladores, middleware, formularios, permisos y contratos de datos requieren autorización para cambios funcionales.

**Base de trabajo.** `feat/lumina-frontend` conserva los rediseños de Claude, incluidos los recursos de `d2f66d2`. PostgreSQL de desarrollo y la demo SQLite tienen 32 migraciones. [Arranque y acceso local](DEMO_Y_QA_FINAL.md#arrancar-la-demo-ya-preparada-en-este-workspace).

## Contratos V5.4

V5.5 centraliza imágenes en [el manifiesto](public/assets/lumina/manifest.json). Los componentes buscan `id` y `variant` a través de `LuminaAssets::path`. Conserva los IDs ya usados por avatares y recompensas, y las variantes `book` y `chat` de Foxy. Los recursos ilustrados que ya integraste siguen en sus rutas. Usa el manifiesto para incorporar las variantes restantes.

Las nuevas vistas `child-profiles/supervision-blocked` y `child-profiles/supervision-exit` pueden recibir los estilos finales conservando sus enlaces. `GET /modo-supervisado/salida` solo muestra el formulario. `POST /modo-supervisado/salir` exige CSRF y la contraseña actual del tutor. Conserva el código de acceso denegado y la separación de roles.

La barra estudiantil usa `$rewards['balance']` y `$rewards['next_cost']`. Conserva `data-stage-theme` para el tema por etapa y `data-student-theme` para la elección del perfil. La bandeja comparte los permisos del hilo y muestra un aviso genérico. El filtro GET de seguimiento acepta también `level`. `periods.anchor` indica la partida de referencia y `periods.windows` contiene los dos intervalos comparados.

| Interfaz | Contrato que debe conservarse |
| --- | --- |
| `partials/foxy-widget`, `components/foxy-image`, `foxy/guide` | Mantener disponible abajo a la izquierda. Conservar `data-foxy-widget`, `data-foxy-state`, `data-foxy-call` y estados accesibles. El chat adulto envía `POST /ayuda/conversacion` con `question` y `bonus_profile` opcional. Mantener CSRF, confirmación de envío, ayudas cuando falla el modelo y ocultación del formulario bajo supervisión. `foxy.reset` usa DELETE. |
| `child-profiles/supervised`, `partials/student-rewards`, `components/student-avatar` | Conservar `data-stage`, `data-display`, `data-student-theme`, `data-student-palette`, `data-student-frame` y claves de avatares y recompensas. Las preferencias envían `student_avatar` y `student_display`. Recompensas usa PUT sobre `student.rewards` o `student.own.rewards` con `theme` y `reward`. La salida supervisada conserva POST, CSRF y contraseña del tutor. |
| `games/index` y `games/play` | Conservar anclas por código, `data-level`, `data-level-state`, retorno contextual, `game`, `level`, `assignment`, `step`, `action` y `choice` o `letter`. `boards` contiene matrices, `hidden_word` contiene el estado de una ronda que Blade enmascara. Nunca publiques las respuestas del intento en JS. Cronómetro opcional y separado de la calificación. |
| `messaging/index` y `messaging/show` | `GET /mensajes-educativos` y `GET/POST/DELETE /mensajes-educativos/{thread}`. POST recibe `kind` y `message`. La habilitación desde Profesionales envía `permission` vía `educational-messages.enable` con contraseña reciente. Conservar CSRF, exclusión de supervisión y ocultación/revalidación al restaurar páginas. |
| `partials/educational-tracking` | Preservar filtros GET `activity`, `from`, `to` y series comparables por etapa y revisión. `tracking` incluye `areas`, `byLevel`, `periods`, `motivation` y `questionnaireCounts`. |

Claude completa los mundos y caminos ilustrados, los recursos restantes del catálogo, los accesorios de Foxy, la navegación superior, temas y microinteracciones. Las dos ilustraciones existentes de Foxy ya usan el manifiesto. [Rutas de recursos públicos](public/assets/README.md).

## Mapa y contratos de vistas

`php artisan route:list --no-ansi` genera el mapa exacto, incluidos nombres y métodos. `rg --files resources/views` lista las vistas y sus parciales.

| Área y vistas Blade | Entrada y formularios | Datos principales |
| --- | --- | --- |
| `home`, `welcome`, `demo-atencion`, `demo-memoria`, `demo-lectura` | `GET /` sirve `home`. `welcome` es una plantilla heredada sin ruta activa. Las actividades usan `GET /perfiles/{childProfile}/actividades/{atencion,memoria,lectura}` y `POST /resultados-actividad`. | Los nombres `demo-*` identifican vistas de actividades legadas. Las rutas activas requieren perfil y entregan `$childProfile` y `$activityAssignmentId`. |
| `auth/layout`, `auth/{login,register,register-professional,complete-google-registration,forgot-password,reset-password,verify-email,confirm-password,two-factor-challenge,account-security}` | Rutas Fortify, `/registro-profesional`, `/registro/google/completar`, `/auth/google/*`, `/cuenta/seguridad*`. Conservar acciones y métodos de cada formulario. | Errores de sesión, `$requiresChallenge`, `$request` del reset, `$showFactors`, parámetros temporales de verificación y callbacks de Google. |
| `dashboard` y `child-profiles/{create,edit,delete}` | `GET /panel`, `GET /perfiles/crear`, `POST /perfiles`, `GET /perfiles/{childProfile}/{editar,eliminar}`, `PUT/DELETE /perfiles/{childProfile}`. | `$profiles`, contadores de tareas por perfil y disponibilidad de esquemas. Formularios de edición y confirmación reciben `$childProfile`. |
| `child-profiles/{professionals,routine}`, `professional-invitations`, `activities-assigned` | `GET/POST /perfiles/{childProfile}/profesionales`, `DELETE` con profesional al final. `GET/PUT .../rutina`, `GET .../actividades-asignadas`, `GET/POST /panel-profesional/solicitudes` con ID para decidir. | `$profile`, profesionales, alcances, historial y solicitudes; catálogo y meta semanal; invitaciones y asignaciones paginadas. |
| `child-profiles/{supervised,autonomy}` | `POST /perfiles/{childProfile}/modo-supervisado`, `GET /modo-supervisado`, `PUT .../preferencias`, `POST .../salir`, `GET /mi-perfil/{childProfile}` y `PUT .../preferencias`; `GET /autonomia`, `POST /autonomia/{transfer}`. | `$profile`, `$supervised`, indicadores de disponibilidad, `$history`, `$completed`, `$weekly`, `$pendingActivities`, `$pendingQuestionnaires`, `$achievements`; en autonomía `$transfers`, `$user`. |
| `professional-{dashboard,profile}` | `GET /panel-profesional`, `GET/PUT .../perfil`, `POST .../perfil/verificacion`. Asignaciones de actividades con `POST .../perfiles/{childProfile}/actividades` y `DELETE` con asignación al final. | Perfil, estado de credencial, actividad y perfiles consentidos. Conservar la copia del identificador público. |
| `progress` y `partials/educational-tracking` | `GET /perfiles/{childProfile}/progreso` o equivalente profesional. Filtros GET `activity`, `from`, `to`. Profesional asigna nivel opcional con `target_level`. | `$childProfile`, `$results` paginados, `$summary`, `$activitySummaries`, `$insight`, `$tracking` y, en panel profesional, `$activityAssignments`, `$activityCatalog`. |
| `questionnaires/{layout,index,create,edit,builder,preview,history,assigned-list,assigned,reading-intro,reading-progress}` | CRUD en `/panel-profesional/cuestionarios`. Editor `/editor`, preguntas, opciones, imágenes privadas, orden, publicaciones `/versiones`, archivo y asignaciones. Para responder, `GET/POST /asignaciones/cuestionarios/{assignment}`; lectura de archivos en `GET .../medios/{asset}`; resultados profesionales en `/panel-profesional/respuestas/{assignment}`. | Cuestionarios, borradores y revisiones, `$questionnaire`, `$version`, `$assignment`, `$response`, errores y valores devueltos por el servidor. Las vistas de lectura comparten encabezado y progreso. |
| `games/{index,play}` | `GET/POST /perfiles/{childProfile}/juegos`, `GET/POST .../{attempt}`. Inicio envía `game`, `level`, `assignment` opcional; partida envía `step`, `action` y `choice` al responder. | Catálogo, configuraciones y progreso en índice. `$profile`, `$run`, `$card`, `$result`, `$mode` en partida. Mostrar solo la fase actual de memoria y nunca renderizar `answer` ni el conjunto de cartas como JSON. |
| `components/foxy`, `foxy/guide` | Ayudas fijas dentro de vistas. `GET/POST /ayuda` ofrece temas rápidos para adultos. `POST /ayuda/conversacion` envía `question`; `DELETE` en la misma ruta reinicia. | Props `message`, `state`, `guide`; en guía `$situations`, `$answer`, `$scenario`, `$history` y `$chatStatus`. Conserva `data-foxy-state`, `data-foxy-chat` y el indicador de proceso. En modo supervisado solo se muestran ayudas fijas. |
| `admin/dashboard` | `GET /administracion`; `PUT` a cuentas, verificaciones, actividades e incidencias; `POST /administracion/incidencias`. | `$available`, `$counts`, `$users`, `$reviews`, `$catalog`, `$settings`, `$incidents`, `$audit`, `$categories`. Sin perfiles, resultados ni archivos de estudiantes. |
| `templates/{index,review,show,content}` | Catálogo `/panel-profesional/plantillas`, revisión y publicación en `/revisar/{questionnaire}`, detalle `/{template}`, copia `POST /{template}/copia`, retiro `DELETE /{template}` y medios autenticados en `/{template}/medios/{asset}`. | `$catalog`, `$drafts`, `$profile`, `$record`, `$content`, `$revision`. Conserva las confirmaciones independientes `confirmed` e `images`. Nunca renderices rutas de almacenamiento. |
| `notifications/index`, `partials/inbox-link` | `GET /notificaciones`, `POST /notificaciones/{notification}` y `POST /notificaciones/leer-todas`. | `$notifications`, `$events`, `$unread`. Abrir revalida permisos y registra lectura. Conserva los formularios y token CSRF para las mutaciones. |
| `admin/levels` | `GET/POST /administracion/niveles`; selector `game`, `stage`, `level`; al guardar requiere contraseña reciente. | `$key`, `$revision`, `$history`, `$defaults`. Conserva el ID esperado `revision`, disponibilidad, instrucciones, preguntas, opciones, criterio `passing` y tarjetas `content`. Las ediciones generan revisiones nuevas. |

## Estilos, JavaScript y componentes

- `resources/css/app.css` contiene estilos generales. `auth-controls.css` sirve a autenticación y paneles funcionales. `professional-profile.css`, `questionnaire-builder.css` y `questionnaire-reading.css` cubren sus dominios. Varias pantallas históricas aún contienen CSS en Blade. Centraliza estilos gradualmente sin alterar el markup que usa JavaScript. Usa [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md) como referencia.
- `resources/js/app.js` y `bootstrap.js` son entradas generales. Mantén `password-visibility`, `turnstile-form`, `private-panel` y `professional-id` con sus `data-*`, relaciones accesibles y estado. Conserva `partials/consent-guard` y `X-Lumina-Consent` en páginas privadas que revalidan el acceso.
- `questionnaire-builder`, `questionnaire-structure-editor`, `questionnaire-metadata-editor`, `questionnaire-image-editor`, `questionnaire-publication`, `questionnaire-preview` y `questionnaire-progress` usan IDs, revisiones y eventos de la UI. Antes de renombrar selectores, busca cada `data-*` y ejecuta `node --test tests/Unit/*.test.js`. Preserva `@vite`, los métodos, el estado de autosave, los conflictos 409 y la recuperación de red.
- Los componentes `partials/{family-pagination,educational-tracking,public-id,consent-guard}` y `components/foxy` son puntos de reutilización. Conserva `@csrf`, `@method`, nombres de campos, validación, etiquetas, regiones `role="status"` y mensajes de error. Usa enlaces para navegar y botones para acciones.
- Mantén las imágenes privadas detrás de rutas autorizadas. Evita serializar modelos enteros, IDs de otros perfiles o respuestas correctas. Evita añadir analítica externa en paneles privados. La UI no sustituye controles de servidor, MFA, scopes ni el modo supervisado.

## Inventario completo de Blade

Los nombres son relativos a `resources/views` y omiten `.blade.php`. Hay 60 archivos, incluidos layouts, parciales y una plantilla heredada.

| Alcance | Archivos | Total |
| --- | --- | ---: |
| Entrada | `home`, `welcome` (heredada sin ruta activa) | 2 |
| Cuenta y autenticación | `auth/layout`, `auth/login`, `auth/register`, `auth/register-professional`, `auth/complete-google-registration`, `auth/verify-email`, `auth/forgot-password`, `auth/reset-password`, `auth/confirm-password`, `auth/two-factor-challenge`, `auth/account-security`, `auth/partials/turnstile` | 12 |
| Panel familiar y estudiante | `dashboard`, `child-profiles/create`, `child-profiles/edit`, `child-profiles/delete`, `child-profiles/professionals`, `child-profiles/routine`, `child-profiles/supervised`, `child-profiles/autonomy` | 8 |
| Panel profesional | `professional-dashboard`, `professional-profile`, `professional-invitations` | 3 |
| Tareas y seguimiento | `activities-assigned`, `progress` | 2 |
| Cuestionarios | `questionnaires/layout`, `questionnaires/index`, `questionnaires/create`, `questionnaires/edit`, `questionnaires/builder`, `questionnaires/preview`, `questionnaires/history`, `questionnaires/assigned-list`, `questionnaires/assigned`, `questionnaires/reading-intro`, `questionnaires/reading-progress` | 11 |
| Juegos | `games/index`, `games/play`, `demo-atencion`, `demo-memoria`, `demo-lectura` | 5 |
| Foxy, avatares y administración | `components/foxy`, `components/student-avatar`, `foxy/guide`, `admin/dashboard`, `admin/levels` | 5 |
| Plantillas y avisos | `templates/index`, `templates/review`, `templates/show`, `templates/content`, `notifications/index` | 5 |
| Parciales compartidos | `partials/consent-guard`, `partials/educational-tracking`, `partials/family-pagination`, `partials/public-id`, `partials/public-explore`, `partials/public-explore-script`, `partials/inbox-link` | 7 |

## Comportamientos que deben sobrevivir al rediseño

| Flujo | Contrato y estados |
| --- | --- |
| Cuenta | Conserva `email`, `password`, `remember`, `code`, `recovery_code`, `token` y la respuesta Turnstile según el formulario. Conserva el selector Google, la vinculación explícita, el desafío de segundo factor, el reenvío y los mensajes neutrales. `data-security-check`, `data-security-widget`, `data-security-status` y `data-security-retry` controlan carga, caducidad y renovación. |
| Panel privado | Conserva `data-consent-state`, `data-consent-url`, `X-Lumina-Consent`, el guard de revalidación y los estados de carga o acceso retirado. `data-public-id-copy` controla la copia y su alternativa manual. La navegación debe tolerar 403, 404 y sesión vencida. |
| Consentimiento y autonomía | Mantén separados `allow_progress` y `allow_questionnaires`, con consentimiento explícito y aceptación del profesional destinatario. En autonomía conserva `decision`, `consent` y `password`; confirmar, cancelar y aceptar son acciones distintas. El traspaso exige verificación operativa y retira consentimientos previos. |
| Editor de cuestionarios | Conserva `#questionnaire-builder`, `.question-card`, `data-question-id`, `data-revision`, `data-structure-revision`, `data-field`, `data-metadata-field` y `data-structure-action`. Mantén las URLs de cada operación, identidad de opciones, `option_ids`, revisiones, orden, estados de autosave, progreso de imagen y respuesta 409. Publicación y asignación requieren revisión de la versión correspondiente. |
| Lectura de cuestionarios | Conserva `data-questionnaire-reading`, `data-answer-group`, `data-answer-progress`, los nombres de inputs y la separación de vista previa, envío y resultado. La vista previa solo representa contenido, y la asignación real se responde contra su versión publicada. |
| Estudiante y juegos | Conserva `student_avatar`, `student_display`, límites por perfil y el formulario de salida con contraseña. `step` identifica una pregunta ya servida. Las acciones son `ready`, `hint` y `answer`. Evita mostrar soluciones o vista previa de memoria fuera de la fase correspondiente. Mantén las pantallas de repetición, bloqueo por consentimiento y progreso aprobado por servidor. |
| Admin y Foxy | Conserva los controles en servidor para rol, MFA y confirmación de contraseña. Las incidencias usan categorías cerradas y la auditoría guarda solo metadatos operativos. Foxy mantiene `data-foxy-state` y catálogo `scenario` para adultos. En supervisión muestra solamente mensajes preparados. |

Para transferir el trabajo, comparte la rama y el SHA verificado, abre esta guía y entrega a Claude el alcance visual de la fase 7. Pídele trabajar sobre un checkout de la misma revisión con su propia demo ficticia. Comparte el repositorio y los documentos de diseño. Mantén las credenciales, `.env.demo`, la base local y los respaldos en este equipo.

## Propuesta visual por panel

- Profesional. Lista compacta de casos autorizados y navegación persistente entre cuestionarios, solicitudes, perfil y seguimiento. Prioriza estados de publicación, consentimiento y guardado.
- Familiar. Selector de perfil visible, tareas y rutinas por perfil, entrada clara al modo supervisado y revisión de qué se comparte. Conserva confirmaciones de cambios sensibles.
- Estudiantil. Exploradores con acciones breves y concretas, Aventureros con misiones y Desafíos con objetivos e historial. Elección de avatar abierta y opciones de texto amplio y vista sencilla. La edad orienta la presentación. Evita relojes obligatorios, penalizaciones visuales y comparaciones entre estudiantes.
- Administrativo. Densidad operativa con filtros y estados explícitos, acciones de cuenta separadas de verificación e incidencias. Ningún enlace a expedientes infantiles desde este panel.
- Foxy. Mascota original en bienvenida, pista y respuesta. Usa movimiento voluntario o reducido, sin bloquear acciones ni depender de audio. En modo supervisado conserva los mensajes fijos.
- Ilustración y navegación pendientes. Conserva el panel estudiantil y sus SVG actuales como base. Añade mundos y conexiones de niveles, menú hamburguesa persistente, temas globales y salida supervisada en la barra superior. El mapa usa `$returnUrl` determinado por sesión; salir de supervisión requiere el `POST student.leave` y contraseña del tutor. No sustituyas esas decisiones por enlaces incondicionales.

Comprueba teclado, foco, contraste, 360 px, tablet y escritorio. Revisa el recorrido de cada rol en una base ficticia siguiendo [DEMO_Y_QA_FINAL.md](DEMO_Y_QA_FINAL.md).
