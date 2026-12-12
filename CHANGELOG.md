# Historial técnico de Lúmina

## V7.0 · Diseño de navegación y perfiles (Claude)

- La barra compartida usa iconos SVG, contadores independientes que se ocultan en cero y un aviso con movimiento breve solo ante novedades. Incluye selector de tema, avatar o foto y un menú de perfil con configuración, seguridad y cierre de sesión. Las secciones pasan al menú hamburguesa. La barra se extiende a las vistas profesionales de cuestionarios y plantillas.
- El fondo se elige con muestras circulares, intensidad y vista previa en tiempo real. Usa un degradado de centro claro y permite restablecer. En tema oscuro se informa que el color se conserva.
- Panel del tutor: contador real, buscador, tarjetas compactas con el avatar de cada estudiante y seis portadas informativas sin enlaces. Panel profesional: identidad con foto, ID copiable, buscador por tutor y acciones de progreso, asignación y mensajes.
- Mejorado el contraste de Asignable y de Permitir nuevas asignaciones en ambos temas. El panel estudiantil muestra siempre saldo disponible, puntos ganados y racha.

## V7.0 · Navegación y preferencias

- Barra compartida, contadores reales y búsqueda de perfiles dentro del alcance autorizado.
- Perfil de cuenta, fondo con seis colores y prioridad del modo oscuro. Se conserva la configuración anterior de recompensas.
- Estados de cuestionarios basados en publicación y audiencia. Las portadas del panel familiar son informativas.
- Activada la migración de preferencias en desarrollo y en la demo tras el respaldo y la restauración aislada. Incorporado el plan maestro con el contacto institucional pendiente de publicación.

## V6.5.1 · Diálogos del panel estudiantil

- Los diálogos cerrados quedan fuera del renderizado. El estilo flex solo se aplica a un diálogo abierto.
- El gestor de Vite cierra los demás diálogos antes de abrir uno, coordina X, Escape, fondo y foco, y minimiza Foxy durante la apertura.

## V6.5 · Consolidación

- Un solo diálogo del panel estudiantil queda abierto a la vez. Al cerrarlo, el foco vuelve a su control de apertura.
- La paginación conserva abierto el historial. Los guardados y los errores abren únicamente el diálogo que corresponde.

## Panel estudiantil · Foxy y tema global

- Foxy acepta texto por Enter o con el botón de envío en modo supervisado. Responde con ayudas preparadas para la etapa y conserva en sesión los últimos tres intercambios válidos del perfil.
- La mascota flotante usa el recurso transparente del perfil. Al abrirla queda visible su retrato en la cabecera y el panel se expande hacia arriba y hacia la derecha dentro de la ventana.
- El tema de la barra superior se aplica también al chat, los diálogos, el historial y la tienda. La tienda conserva la opción de quitar el vestuario y volver al Foxy original.

## V6.4.1 · Consolidación para entrega

- Conserva la bienvenida ilustrada de cada etapa, las seis portadas y los modales del panel estudiantil de `f5e9264`.
- El tirador superior derecho de Foxy cambia el ancho y el alto desde su anclaje inferior izquierdo y respeta los límites de la ventana.
- El canje vuelve a la tienda y muestra la confirmación en el modal correspondiente. La edición del perfil confirma el guardado dentro de su propio modal.
- A 360 px, la barra supervisada mantiene accesible el botón Salir. Los enlaces a los mapas recuperan contraste en el tema oscuro.

## V6.4 · Corrección funcional de Foxy

- El widget serializa el formulario con el texto y el token CSRF antes de actualizar el campo. El chat completo comparte el envío asíncrono, las respuestas JSON y los avisos de sesión, validación, límite de tasa y conexión.
- El estado de pensamiento se oculta al finalizar cada solicitud. Los saludos y las preguntas sobre Lúmina, juegos y puntos tienen respuesta local. Las consultas educativas generales de adultos mantienen la conexión con Ollama.
- Ambas vistas recuperan los tres últimos intercambios válidos de la sesión cifrada y del perfil correspondiente. Las ayudas supervisadas siguen limitadas al catálogo por etapa.

## V6.2 · Consolidación final

- Foxy se abre sin superponerse al contenido y se muestra inicialmente minimizado en juegos móviles, con recuperación tras ocultarlo.
- Continuar aventura reanuda la partida vigente del perfil y conserva el acceso al mapa desde el historial.
- Validación del tablero 4:3 de Diferencias, corrección de contrastes detectados y demo reproducible de cuestionarios publicados, Ollama y su alternativa local.

## V6.1 · Consolidación y entrega

- Se conserva la integración visual de `9bfb35d`, con logo, seis portadas y navegación superior estudiantil.
- El chat de Foxy recupera el enlace directo a la conversación. Su retrato conserva la expresión del estado devuelto por el servidor y respeta el tema compartido.
- Mejora el contraste en los niveles bloqueados y en el aviso del chat bajo tema oscuro.
- El recorrido ficticio de entrega comprueba las tres etapas, los cuatro roles, la persistencia del vestuario y la independencia de los puntos del universo.

## V6.1 · Integración funcional Vol. 4

- Registro aditivo de 23 recursos, con el fondo espacial y el sprite de Flojera conectados al universo.
- Expresiones de Foxy por estado y seis vestuarios canjeables, persistidos por perfil con cobro único y equipamiento repetible.
- Selección táctil de Diferencias con captura de puntero y cancelación del gesto de arrastre. Se mantiene la comparación accesible por texto.

## V5.9.1 · Estabilización

- La búsqueda por identificador y las solicitudes nuevas comparten la comprobación de disponibilidad y fotografía. Se mantienen las vinculaciones y la mensajería autorizadas.
- El selector de tema usa el mismo valor persistente en Inicio, los paneles y los formularios. Se corrigieron contrastes en autenticación, cuestionarios y seguimiento sin alterar el diseño de V5.9.
- El gráfico profesional identifica el total como sesiones registradas, que incluye los intentos incompletos.

## V5.9 · Ajustes funcionales

- Universo recreativo unificado con tres categorías, Flojera, puntos por lanzamiento, pausa, modalidad por turnos y récord local.
- Presentaciones profesionales vinculadas con foto privada y autorización expresa, acceso directo al chat vigente y retirada parcial de permisos.
- Acceso a respuestas versionadas desde el editor y el listado. Series de seguimiento por fecha, actividad y nivel, y conteo independiente de hilos sin leer.

## V5.7 · Diferencias ilustradas

- Tres pares WebP por etapa, selección ajustada al tamaño de pantalla y validación privada de polígonos.
- Comparación por texto con distractores y progreso compartido. Se conservan los niveles y tableros de V5.6.
- Consolidación previa a validación final con recorrido de cuatro roles, capturas de Chrome y demo ficticia reproducible. El selector permite canjear recompensas asequibles y conserva lo equipado al cambiar solo el tema. Los videos decorativos respetan movimiento reducido durante la reproducción.

## V5.6 · Motor interactivo de juegos

- Tableros validados en servidor, partida parcial persistente, teclado y tacto, y versión de intento independiente del historial.
- Objetivos interactivos para los seis juegos, cronómetro opcional y recompensas existentes por nivel.

## V5.5 · Consolidación

- Activación verificada del lote V5.4 en PostgreSQL y actualización repetible de la demo ficticia.
- Salida recuperable y autenticada desde las pantallas restringidas de supervisión.
- Manifiesto central de imágenes, ayuda de Foxy basada en flujos reales y recompensas vinculadas a objetivos educativos.

## V5.4 · Integración funcional del rediseño local

- Saldo real en el perfil estudiantil y contratos comunes para temas y recursos. Se conserva el rediseño local de Claude.
- Avisos de chat privados con lectura persistente y revocación compartida, enlace al hilo desde Seguimiento y filtros por nivel con comparativas equivalentes.

## V5.4 · Juegos, motivación y comunicación

- Seis juegos, cronómetro opcional, personalización con puntos y rachas, y Foxy contextual con ayuda según sesión.
- Conversaciones cifradas con autorización explícita. Seguimiento por área y comparación temporal de sesiones equivalentes.
- Demo ficticia ampliada a 32 migraciones. Activación pendiente en desarrollo.

## V5.3 · Plantillas, notificaciones y administración de niveles

- Retorno contextual del mapa, biblioteca profesional con publicación explícita y copia privada, avisos persistentes y administración por etapa y nivel con revisiones fijadas en cada intento. Se conserva el rediseño de Claude.
- Activación respaldada del lote 18 y demostración SQLite ampliada con los nuevos módulos mediante datos ficticios.

## V5 · Auditoría y correcciones funcionales

- Mapas completos, accesos principales corregidos, progreso compatible con partidas anteriores y catálogo con más tipos de ejercicios. Foxy conversa con adultos mediante el modelo local. La ayuda fija de supervisión conserva su separación.
- Fotografía profesional privada con vista previa local, traspaso de titularidad desde Administración, exploración pública, juguete decorativo pausado y selector de tema en la landing de Claude. Matriz funcional, guía de demostración y evidencia en `LUMINA_FINAL_CHECKLIST.md`.

## Bloque 11 · Entrega funcional

- Activación autorizada en desarrollo del lote 17 con cuatro migraciones, tras cotejar respaldo y restauración aislada. Se mantuvieron consentimientos, permisos y 15 archivos privados. Regresión de 251 pruebas y selección local de Foxy correctas. Demo SQLite preparada y comprobada por HTTP local con cuenta ficticia.
- Demo ficticia aislada, traspaso de frontend, guía de validación integral y propuesta conservadora de retención y recuperación de medios. La revisión visual integral queda para Claude.
- Regresión final de 251 pruebas PHP, 10950 aserciones, 33 JavaScript y 76 módulos Vite. PostgreSQL aislado comprobó 28 migraciones y 22 carreras. Chrome a 360 px aprobó el recorrido automatizado estudiantil. Las cuatro migraciones nuevas de desarrollo y la revisión manual integral siguen pendientes.

## Bloque 10 · Fases 9–10

- Administración con MFA, contraseña reciente para escrituras, revisión profesional, control del catálogo, estados de cuentas e incidencias con auditoría. Las transiciones de acceso invalidan sesiones previas. Se preparó una migración y pasaron 35 pruebas dirigidas.

## Bloque 09 · Fase 8

- Foxy ofrece bienvenida y pistas por etapa. Para adultos, Llama local selecciona orientación de un catálogo cerrado, con ayuda revisada disponible cuando el servicio no responde. Se comprobó la selección local con `llama3.2:3b` y se probaron el aislamiento y la degradación.

## Bloque 08 · Fase 6

- Seguimiento con filtros, paginación, barras y tendencia de sesiones comparables, avisos derivados de asignaciones y acceso a entregas según perfil y consentimiento. Suite dirigida de 20 pruebas aprobada.

## Bloque 07 · Fase 5

- Motor compartido para atención, memoria y lectura con 150 niveles base y 450 configuraciones por etapa. Incluye validación en servidor, intentos, ayudas, progreso, repetición, historial y asignaciones con nivel opcional. Migración aislada y 15 pruebas dirigidas aprobadas.

## Bloque 06 · Fase 4

- Panel estudiantil con historial, logros descriptivos, rutinas, tres etapas educativas y preferencias de avatar y presentación.
- Traspaso explícito de titularidad a una cuenta verificada desde los 18 años, con confirmación de ambas partes, retiro de permisos anteriores y conservación del historial. Se prepararon dos migraciones y pasaron 35 pruebas dirigidas con 284 aserciones. Activación del esquema de desarrollo y revisión manual pendientes.

## Bloque 05 · Fase 3

- Consentimiento explícito por perfil, con permisos independientes, aceptación profesional, revocación e historial. Las consultas de progreso, actividades, cuestionarios, respuestas e imágenes respetan el alcance efectivo.
- El panel familiar muestra tareas pendientes y permite organizar una rutina semanal. El modo supervisado permite usar las actividades y tareas de un solo perfil y exige la contraseña del tutor para volver a administrar la cuenta.
- El 07/12/2026 se aplicaron en desarrollo las dos migraciones de consentimiento y rutinas en el lote 16, tras comprobar el respaldo protegido y su restauración aislada. Se conservaron los permisos efectivos anteriores, las secuencias de aplicación y los 15 archivos privados. Queda pendiente la comprobación en Chrome.
- Verificación de 240 pruebas PHP, 1828 aserciones, 33 JavaScript y build de 76 módulos. PostgreSQL 18.6 aislado comprobó 24 migraciones y 20 carreras.
- Tras activar el esquema se reprodujeron las 240 pruebas PHP, 1828 aserciones, 33 JavaScript y 76 módulos. La guía de Chrome reúne el cierre familiar y los pendientes de seguridad del Bloque 04.

## Bloque 04 · Fase 2

- Renovación manual de Turnstile en el formulario con invalidación inmediata del token anterior. MFA obligatorio para roles privilegiados y Turnstile adaptativo ante fallos de contraseña. Suite de cierre de 236 pruebas PHP, 1761 aserciones y 33 JavaScript. Renovación y política pendientes de revisión en navegador.

- Siteverify conserva el motivo de rechazos HTTP 4xx y reintenta fallos de transporte y 5xx con una clave de idempotencia estable. El diagnóstico local registra únicamente resultados y metadatos filtrados. La sonda real confirmó que Cloudflare rechaza la clave secreta configurada.

- El registro tradicional y el de Google esperan el callback de Cloudflare para montar Turnstile. Se controla la carga duplicada y se conservan la renovación y la validación del servidor. Los mensajes distinguen los errores de carga, dominio y desafío.

- El alta distingue una configuración no apta de Turnstile de un desafío vencido o de un rechazo por dominio o acción. Los inicios OAuth y el formulario tienen límites independientes. Un callback antiguo conserva el estado del intento vigente y los cambios de cuenta descartan desafíos anteriores.
- Se unificó la presentación de autenticación y seguridad con la paleta provisional de Lúmina. Seguridad incorpora guía de MFA, cancelación, QR, clave manual plegada y tarjetas por función. Se documentó el estándar visual permanente.
- Regresión de estabilización con 230 pruebas PHP, 1696 aserciones en SQLite aislado, 28 pruebas JavaScript y build Vite de 76 módulos. Quedan pendientes navegador y servicios externos reales.

- Aplicada la migración MFA después de comprobar respaldo y restauración aislada. Se verificaron la redirección local de Google y la configuración de SMTP y Turnstile sin registrar valores sensibles. Las sesiones de archivo antiguas sin huella deben iniciar sesión de nuevo.

- Selección de cuenta Google y vinculación explícita. Recuperación neutral con cierre de sesiones y controles de abuso. Turnstile verifica dominio y acción. Controles accesibles para contraseña y MFA opcional con Fortify. Migración de MFA pendiente en desarrollo.

## Bloque 03 · Subfase 1.9

- La resolución y la vista previa comparten presentación y progreso local por pregunta. La última captura confirma acceso al cuestionario. Quedan pendientes la revisión visual y la confirmación individual de 15 comprobaciones.

- Tras la revisión manual de 21 aprobadas, 2 fallidas y 8 pendientes, se aclaró la disponibilidad de asignaciones y se exige confirmar la versión publicada. Se añadió revalidación del consentimiento en vistas privadas y copia del identificador profesional con alternativa manual. Se ajustaron el perfil y los gráficos. Pendiente repetir los casos manuales seleccionados.
- Validación integrada del panel y guía manual única. Ensayo aislado de 21 migraciones y 19 carreras en PostgreSQL. Se serializan cambios de consentimiento por perfil. Aplicadas las tres migraciones de desarrollo tras restauración aislada del respaldo emparejado. Checkpoint final pendiente de validación manual.

## Bloque 03 · Subfase 1.8

- Dashboard y seguimiento con datos de perfiles autorizados. Asignación, retiro y finalización integrada con las tres actividades existentes. 211 pruebas PHP y 1441 aserciones. Pendientes validación manual y autorización del esquema en desarrollo.

## Bloque 03 · Subfase 1.7

- Identificador profesional generado por el servidor, búsqueda exacta y consentimiento explícito. Edición de perfil y revisión de credenciales mediante operador autorizado. 208 pruebas PHP y 1396 aserciones. Esquema pendiente de aplicación en desarrollo.

## Bloque 03 · Subfase 1.6

- Cuestionarios asignados y respuestas privadas por versión, validación de diez tipos y protección tras revocación. 206 pruebas PHP, 1362 aserciones y 22 pruebas JavaScript. Esquema nuevo probado en SQLite y pendiente de aplicación en desarrollo.

- Cierre manual de 1.5 informado por el propietario con 33 de 34 comprobaciones aprobadas y cero fallidas. La comprobación de ausencia de registros reales en vista previa quedó pendiente manualmente y se verifica mediante pruebas automatizadas.

## 01/12/2026 · Subfase 1.5

- Vista previa privada del borrador confirmado y de versiones históricas. Incluye los diez tipos, validación local y reinicio de respuestas de prueba.
- Publicación y archivo con revisiones, historial y copias privadas independientes. Las asignaciones nuevas se vinculan a una versión apta. Las anteriores cuentan con una transición explícita.
- Migración nueva probada en SQLite en memoria. 204 pruebas PHP, 1310 aserciones, 22 pruebas JavaScript y Vite con 68 módulos en 586 ms. Queda pendiente la validación de navegador.
- Ensayo reproducible en PostgreSQL 18.6 y `lumina_testing`: esquema, transición de una asignación ficticia, restricciones y nueve carreras con sesiones independientes.
- Respaldo de PostgreSQL de desarrollo y del almacenamiento privado restaurado y cotejado en un clúster separado. Aplicada la migración de versionado en el lote 11 con 18 migraciones totales. Se conservaron los datos existentes y los archivos privados. Cero asignaciones históricas pendientes de transición.
- Metodología V3 en `DEVELOPMENT_WORKFLOW.md` para autorizaciones agrupadas, checkpoints y recuperación por hitos.

## 30/11/2026 · Subfase 1.4

- Duplicación con opciones y copias privadas independientes, eliminación confirmada y reordenamiento con arrastre y controles de teclado.
- Revisión estructural independiente, bloqueo transaccional del contenido asignado y rechazo de órdenes incompletos, ajenos, repetidos u obsoletos. La interfaz espera confirmación antes de cambiar la estructura visible.
- 196 pruebas PHP y 1177 aserciones, 19 pruebas JavaScript, Vite con 66 módulos en 461 ms y sintaxis y diff aprobados. Pendientes la revisión de navegador y el respaldo autorizado.
- El propietario aprobó las 23 comprobaciones manuales de duplicación, borrado, reordenamiento, concurrencia visual, recuperación, asignaciones y accesibilidad. El baseline para respaldo reprodujo 196 pruebas PHP, 1177 aserciones, 19 pruebas JavaScript y 66 módulos en 478 ms.
- Checkpoint remoto verificado en `feat/questionnaire-builder` con SHA `6838189fabe3b25c98257fdc6e55ad6272cb8041`.

## 30/11/2026 · Subfase 1.3

- El builder edita título, descripción e instrucciones con autosave. Configuración guarda audiencia privada o personalizada y permiso para nuevas asignaciones. La publicación y sus estados quedan para 1.5.
- Los metadatos usan su propia revisión. La ruta con formulario anterior y la escritura JSON conservan el bloqueo por asignaciones y rechazan sobrescrituras obsoletas. El cliente conserva el borrador y serializa solicitudes.
- Resultado aislado de 188 pruebas PHP y 983 aserciones, ocho pruebas JavaScript y Vite de 65 módulos en 459 ms. Sintaxis y diff aprobados. Pendientes verificación visual y respaldo autorizado.
- El propietario reportó 18 comprobaciones aprobadas, una fallida al recuperar conexión y una pendiente al editar encabezado y pregunta en dos pestañas. La lista detallada figura en `PROJECT_STATUS.md`.
- Se reprodujo el bloqueo cuando un reintento reenviaba una copia inválida anterior a la corrección del borrador. La recuperación primero confirma el estado del servidor sin escribir y después guarda el último borrador si corresponde. Se mantienen el 409 para cambios incompatibles y el bloqueo por asignaciones.
- Regresión: 189 pruebas PHP, 997 aserciones, 14 pruebas JavaScript, sintaxis y diff correctos y Vite de 65 módulos en 520 ms. Queda la repetición manual de las dos comprobaciones abiertas.
- El propietario aprobó la recuperación de conexión y la edición de encabezado y pregunta en dos pestañas. Quedaron aprobadas las 20 comprobaciones manuales. El baseline para respaldo reprodujo 189 pruebas PHP, 997 aserciones, 14 pruebas JS y 65 módulos en 530 ms.
- Respaldo de 1.3 verificado con SHA local y remoto `36bcc0bed53eef6a5177434cd5d3778c9caa382f`. Árbol limpio al iniciar 1.4.

## 30/11/2026 · Subfase 1.2

- El editor integra previsualización, progreso de transferencia, reemplazo y borrado confirmado de imágenes de preguntas y opciones. La barra flotante abre el selector de la pregunta activa.
- Los endpoints validan la revisión compartida con el autosave. El cliente usa el ID confirmado de la opción y conserva la última imagen confirmada ante fallos. Los resultados ambiguos requieren comprobar el estado antes de reintentar.
- El servicio WebP existente aplica orientación JPEG, rechaza animaciones, elimina escrituras parciales y conserva la imagen activa si falla un reemplazo. La limpieza normal se realiza tras el commit de base de datos y comprueba si el archivo sigue en uso.
- Resultado aislado de 181 pruebas PHP y 896 aserciones, tres pruebas JavaScript de transporte y build de 64 módulos en 417 ms. Sintaxis PHP/JS y diff aprobados. Validación visual y nuevo checkpoint pendientes.
- El propietario reportó 19 de 20 verificaciones manuales aprobadas. Falló el conflicto entre pestañas. La lista completa figura en `PROJECT_STATUS.md`.
- Se reprodujo por HTTP un autosave obsoleto que devolvía 200 al coincidir el texto con el servidor aunque hubiera cambiado la imagen. Ahora responde 409 en el primer intento y reserva la reconciliación para reintentos explícitos de autosaves sin confirmar. El editor ofrece abrir la versión actual en otra pestaña conservando el borrador.
- Regresión de estabilización: 184 pruebas PHP, 927 aserciones, cuatro pruebas JavaScript y build de 64 módulos en 417 ms. Sintaxis y diff correctos. Pendientes repetir el caso visual entre pestañas y la concurrencia real en PostgreSQL aislado.
- El propietario repitió el conflicto y confirmó el rechazo con conservación de la imagen vigente. Aprobadas las 20 comprobaciones manuales de 1.2. Antes del respaldo se reprodujeron 184 pruebas PHP, 927 aserciones, cuatro pruebas JavaScript y 64 módulos en 551 ms. La concurrencia física de PostgreSQL sigue pendiente.
- Checkpoint de 1.2 confirmado en GitHub con SHA local y remoto `cd4a32c0fb8ca24422fdacbbb1674de926820ff9` y árbol limpio antes de iniciar 1.3.

## 30/11/2026 · Subfase 1.1

- Se retiraron los formularios incompatibles de preguntas del editor anterior. Se mantienen el resumen de preguntas, los metadatos y las asignaciones compatibles.
- Los controladores de cuestionarios, preguntas, asignaciones e imágenes coordinan el bloqueo por cuestionario. El builder muestra el estado de bloqueo. Las escrituras incompatibles se rechazan en el servidor.
- El builder usa una revisión del contenido y conserva los reintentos no confirmados. La UI diferencia guardado, error y conflicto, asocia mensajes a campos y mejora el foco.
- Se añadieron cinco pruebas de integración del builder y se actualizaron las solicitudes legítimas de las pruebas existentes para enviar la revisión. Suite en SQLite aislado: 174 pruebas y 813 aserciones frente a 169 y 649 del baseline. Lint PHP y JS, build Vite (63 módulos) y `git diff --check` aprobados.
- El propietario validó persistencia, imágenes existentes, guardado con conexión lenta, recuperación de red y de sesión, conflictos, bloqueo y gestión de asignaciones, teclado y vistas de 360 px, tablet y escritorio. Quedan pendientes la revisión manual individual de los diez tipos y la prueba concurrente en PostgreSQL exclusivo de testing. No se requirió migración.
- Se documentaron en el estado, la hoja de ruta y el sistema visual la marca Lúmina, Foxy, Experience como referencia y Llama mediante Ollama local.
- Limpieza menor de marca para el checkpoint. Las vistas activas muestran Lúmina, incluida la inicial del builder. Se actualizó el nombre por defecto y el ejemplo de entorno usa debug deshabilitado. La búsqueda del parámetro de origen comunicado no encontró coincidencias en la aplicación. Se conservan Turnstile, la documentación técnica y la plantilla sin ruta pública.
- Verificación del checkpoint: 174 pruebas y 813 aserciones en 7,49 s, sintaxis PHP y JS correcta, 63 módulos en 524 ms y diff sin errores de espacios.

## Historial de NexoAprende

Entradas históricas reconstruidas a partir de conversación y salidas de terminal; no sustituyen Git. Todos los hitos siguientes corresponden a la sesión del 30/11/2026 salvo Experience histórico.

- Asignaciones seguras: carga de perfiles autorizados, alta/retiro pendiente, validaciones e interfaz. 115 tests/415 assertions; commit 9d6179d publicado en feat/questionnaire-assignments.
- Nueva rama feat/questionnaire-builder; GD habilitado, límites de subida. Migraciones de visibility, image_path/settings y opciones; 17/17 migraciones; 115/415.
- Paso 24: modelos y tipos/visibilidad. Paso 25–27: servicio de imágenes privadas y pruebas; 127/435.
- Paso 28–30: controladores revisados, JSON create/update/delete y tests; 133/459.
- Paso 31–32: diez tipos/settings/validación y tests; 141/509.
- Paso 33–34: imágenes de pregunta, rutas y tests; 151/556.
- Paso 35–36: IDs de opciones preservados y pruebas; 156/578.
- Paso 37–38: imágenes de opción y tests; 166/628.
- Paso 39–40: limpieza de imágenes al borrar, protección de eliminación de cuestionario asignado, tests de limpieza; 169/649. Falta prueba dedicada a restricción de asignados.
- Paso 42–43: editor Blade/CSS/JS independiente con Vite, enlace desde index, captura de navegador confirma render. 169/649.
- Paso 44: crear pregunta dinámica JSON, captura confirma tarjeta nueva; botón duplicado corregido luego. Persistencia no documentada.
- Paso 45: texto y required editables, autosave; compilación y tests, errores de estado detectados al leer archivos posteriores.
- Paso 46: reemplazo de JS para corregir estados, selector 10 tipos, opciones y settings, confirmación y retry. Último build 449 ms, 169/649 en 5.99 s. Pendiente QA navegador y nuevo checkpoint.
- Transferencia a Codex: documentación preparada; no se ha ejecutado Codex ni creado commit nuevo desde este chat.

## Formato para nuevas entradas
Fecha, fase, archivos, cambio, motivo, comandos, resultados reales, pruebas manuales, pendientes y commit si existe. Nunca marcar verificado por simple intención.
