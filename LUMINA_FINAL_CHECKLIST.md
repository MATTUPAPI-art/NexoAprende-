# Lúmina V5 · Matriz funcional y evidencias

| V5.9.1 | Evidencia |
| --- | --- |
| Disponibilidad profesional | Profesionales sin foto quedan fuera de la búsqueda y de solicitudes nuevas. La suite cubre la subida real con imagen ficticia, vinculación, visibilidad opcional, chat y revocación. |
| Respuestas y seguimiento | La suite cubre las respuestas de versiones publicadas, sus permisos y la revocación. Los gráficos leen resultados persistidos. |
| Tema | El valor persistente se comparte entre las vistas y se conservan las preferencias explícitas del estudiante. La guía indica cómo reproducir la matriz visual. |

| V5.9 | Estado |
| --- | --- |
| Universo recreativo | Tres categorías, física en Canvas y modalidad accesible por turnos. Récord local separado de los premios educativos. Queda por comprobar el lanzamiento animado en pantallas táctiles físicas. |
| Profesionales | Presentación vinculada, foto privada con permiso explícito y acceso al chat autorizado. Retirada parcial y desvinculación. |
| Cuestionarios | Respuestas de versiones asignadas con permiso vigente, accesibles desde editor y listado. Estados de borrador, sin entregas y restringido. |
| Seguimiento | Serie por fecha, actividad y nivel para tutor y profesional. Se conservan las comparaciones equivalentes. Hay datos para los contadores de notificaciones e hilos sin leer. |

| V5.7 · Diferencias | Estado |
| --- | --- |
| Ilustraciones por etapa | Bosque, Laboratorio y Ciudad integrados en el primer desafío del nivel 1, con 2, 3 y 4 cambios. Se conservan los tableros de niveles posteriores. |
| Validación y persistencia | El servidor valida polígonos y bandas. Las pruebas PHP cubren hallazgos, errores, pistas, recarga, desbloqueo y premio único. |
| Comparación accesible | Chrome comprobó selección, foco, lectura de la comparación y confirmación por teclado en Laboratorio. Queda pendiente la revisión manual con lectores de pantalla. |
| Publicación y provisión | El manifiesto, las imágenes y el motor son públicos. Las definiciones de polígonos y distractores se provisionan en el servidor. La aplicación usa los tableros compuestos si faltan estos archivos. |

| V5.6 · Motor interactivo | Estado |
| --- | --- |
| Memoria y diferencias | Volteo de parejas y selección directa entre dos escenas. Estado parcial guardado. |
| Sopa de letras | Varias palabras por tablero, selección por arrastre o extremos y curiosidades al encontrar cada palabra. La dificultad habilita vertical y diagonal. |
| Ahorcado, atención y lectura | Teclado y revelado de palabras, búsqueda visual, secuencias, historias y vocabulario por etapa. |
| Progresión, puntuación, privacidad e historial | Seis juegos con 50 niveles cada uno. La API valida por perfil, consentimiento, paso y turno. El servidor guarda un resultado por intento y premia una vez cada objetivo. Las versiones históricas siguen disponibles. |
| Revisión humana y recursos | Pendientes la adecuación pedagógica y el recorrido con lectores de pantalla. Los pares de Diferencias están integrados en V5.7. La escritura libre se valida contra variantes previstas. |

Base `feat/lumina-frontend`, con el rediseño local de Claude y los recursos incorporados en `d2f66d2`. PostgreSQL de desarrollo y la demo ficticia SQLite tienen 32 migraciones. Las pruebas funcionales usan bases aisladas y perfiles ficticios.

| Cierre V5.5 | Estado |
| --- | --- |
| Supervisión | Recuperación desde páginas restringidas y desde un perfil indisponible. El panel familiar requiere la contraseña del tutor. |
| Recursos | El manifiesto resuelve los avatares, Foxy y las recompensas por identificador. Los componentes conservan alternativas cuando falta un archivo. Los recursos finales y su revisión visual corresponden a Claude. |
| Foxy y motivación | Base local verificada, chat adulto y ayudas supervisadas. Repetir un nivel aprobado conserva la racha sin duplicar su premio. El reconocimiento opcional de Foxy se concede una vez tras un objetivo. |
| Integridad y demo | Migración exclusiva aplicada tras restauración aislada. Datos, permisos y archivos anteriores cotejados. La demo fue actualizada de forma repetible y mantiene su conversación ficticia. |

| Requisito V5.4 | Estado y evidencia |
| --- | --- |
| Seis mapas, 300 niveles y 900 configuraciones | PHP recorre los 50 niveles de cada juego en las tres etapas mediante peticiones HTTP. Revisión pedagógica y visual pendiente. |
| Foxy global y privacidad | Asistente contextual, chat adulto, ayudas controladas en supervisión y llamada simulada. PNG de libro y chat disponibles en el manifiesto. |
| Personalización y motivación | Insignias, fondo, marco, modo día/noche, avatar y accesorio. Pruebas de saldo, canje, repetición y control del perfil. Recursos finales pendientes. |
| Mensajería privada | Prueba de habilitación explícita, contraseña, cifrado, control por perfil y revocación. Recorrido manual con dos sesiones pendiente. |
| Seguimiento | Resumen por área, duración, errores acumulados, cuestionarios, racha y comparación por juego, nivel, etapa y revisión. Los registros anteriores permiten conteos agregados de errores. |
| Demo y PostgreSQL | La demo incluye partidas, puntos y una conversación ficticia. PostgreSQL tiene 32 migraciones activas. |

Las filas siguientes conservan las evidencias de V5 a V5.3.

Fuentes de alcance: `NEXOAPRENDE_MASTER.md` preserva el requisito original, `NEXOAPRENDE_PLAN_V2.md` lo amplía y `CLAUDE_FRONTEND_HANDOFF.md` describe las interfaces. Los históricos señalan [NexoAprende Experience](https://github.com/MATTUPAPI-art/NexoAprende-Experience) como prototipo Angular/Express independiente. Su comparación visual directa requiere inspección separada. Este trabajo se hizo en Laravel y no alteró Experience.

| Requisito | Estado | Evidencia o brecha concreta |
| --- | --- | --- |
| Mapas de Atención, Memoria y Lectura | COMPLETO Y COMPROBADO | Chrome a 360 px encontró 150 niveles desde el menú familiar. Cada mapa diferencia disponible, completado y bloqueado. La vista anterior solo iteraba hasta el primer nivel disponible. Una cuenta nueva empieza en 1 en cada área. |
| Progresión, persistencia y repetición | COMPLETO Y COMPROBADO | Chrome jugó Atención 1 → 2 → 3 mediante los formularios y el mapa reflejó los tres resultados. La prueba HTTP reproduce cierre de sesión, reingreso y repetición. El servidor conserva logros de la versión anterior. Las pistas y la duración se registran sin limitar el avance. |
| 450 configuraciones, solvencia y calificación | COMPLETO Y COMPROBADO | `EducationalGameTest` comprueba las opciones de las 450 combinaciones y recorre los 50 niveles de cada área en cada etapa con peticiones reales al controlador, corrección y guardado en SQLite. Esta cobertura no evalúa calidad pedagógica. |
| Variedad de Atención | PENDIENTE DE VALIDACIÓN HUMANA | Objetos, búsqueda, patrones de dos y tres, discriminación de distractores y objetivos simultáneos. Pendiente evaluar carga visual, adecuación y calidad en las tres etapas. |
| Variedad de Memoria | PENDIENTE DE VALIDACIÓN HUMANA | Parejas, orden, casillas, reconocimiento y recuperación. Pendiente una revisión pedagógica de ayudas, símbolos y dificultad. |
| Variedad de Lectura | PENDIENTE DE VALIDACIÓN HUMANA | Letras, sílabas, objetos y palabras, formación, textos e inferencias. Las lecturas reutilizan un banco acotado. Pendiente ampliar y validar la variedad con un profesional. |
| Panel propio, acceso supervisado y aislamiento | COMPLETO Y COMPROBADO | Chrome entró al modo Aventureros, guardó avatar, rechazó la ruta de autonomía y volvió al panel familiar con contraseña. Las pruebas HTTP comprueban edad, otro perfil, tareas privadas y salida. |
| Tres etapas, avatares, mundos, navegación | PARCIAL | Claude añadió panel de aventura, nueve avatares SVG, mapa visual e insignias. El retorno del mapa distingue origen familiar, supervisado y propio. Faltan los mundos ilustrados con caminos, la navegación superior definitiva y la revisión visual humana. |
| Objetivos semanales, logros e historial | COMPLETO Y COMPROBADO | Pruebas HTTP de rutina por perfil, hitos derivados de resultados, historial y seguimiento filtrado. Los logros son descriptivos y no competitivos. |
| Traspaso explícito a los 18 | COMPLETO Y COMPROBADO | Enlace Autonomía restaurado en el panel familiar. Operador autorizado inicia desde Administración con verificación expresa, MFA y contraseña reciente. Pruebas HTTP del alta auditada, doble confirmación, transferencia y retiro de permisos. Se debe verificar identidad presencialmente o por proceso institucional. |
| Foxy y preguntas escritas para adultos | COMPLETO Y COMPROBADO | Chrome envió una pregunta propia y recibió texto generado por `llama3.2:3b`. El botón Nueva conversación vació el historial. PHP verifica contexto, máximo de turnos, negativa, falta de servicio y bloqueo bajo supervisión. |
| Foxy infantil y privacidad | PARCIAL | Pistas y mensajes por etapa sin llamada al chat. El chat adulto tiene contexto cifrado y temporal, límite de entrada, filtro local de patrones y negativa clínica. La detección de datos personales y la calidad de una respuesta generada requieren revisión humana adicional. |
| Registro, verificación de cuenta, recuperación y Google | PENDIENTE DE VALIDACIÓN HUMANA | Regresión HTTP con credenciales y servicios simulados. La entrega SMTP, OAuth y Turnstile reales requieren un hostname y cuentas de prueba autorizados. Protocolo en `ACCOUNT_SECURITY_QA.md`. |
| MFA, sesiones, separación de roles y CSRF | COMPLETO Y COMPROBADO | Pruebas PHP de desafío, suspensión, sesiones, permisos, CSRF y MFA obligatorio según rol. La revisión de Chrome con proveedores externos sigue en la fila anterior. |
| Registro, perfil, identificador y verificación profesional | COMPLETO Y COMPROBADO | Rutas enlazadas desde entrada y panel profesional. Pruebas HTTP del registro, revisión administrativa mediante huella, cambios de credenciales y acceso por rol. |
| Foto profesional opcional | COMPLETO Y COMPROBADO | Vista previa local, recodificación WebP, reemplazo y retiro. Pruebas HTTP de fichero válido, rechazo de SVG, persistencia y exclusión de otros profesionales y tutores. La foto sirve al propietario desde una ruta privada. |
| Constructor de diez tipos e imágenes de pregunta y opción | PENDIENTE DE VALIDACIÓN HUMANA | Chrome pasó el MFA profesional, creó un borrador y abrió el editor mediante enlaces. PHP y JavaScript cubren tipos, guardado, duplicación, orden, errores, concurrencia e imágenes privadas. La revisión visual y el recorrido de navegador con los diez tipos quedan en `PROFESSIONAL_PANEL_QA.md`. |
| Vista previa, publicación privada/asignada y versiones | COMPLETO Y COMPROBADO | Cobertura de versión inmutable, preview sin escribir, archivo, rechazo de versión obsoleta y publicación asignable. El editor y la gestión de asignaciones están enlazados desde Cuestionarios. |
| Plantillas entre profesionales verificados | COMPLETO Y COMPROBADO | Catálogo separado de los cuestionarios privados/asignados, confirmación, opt-in de imágenes, copia independiente y retiro. Pruebas HTTP de aislamiento y revocación. Queda revisar humanamente el contenido de cada plantilla real. |
| Envío asignado, resultados y revocación | COMPLETO Y COMPROBADO | `ProfessionalPanelWorkflowTest` y `QuestionnaireResponseTest` recorren asignación, respuesta, consulta, medios y revocación. El acceso de cuestionarios e imágenes exige permiso efectivo, asignación y perfil correctos. |
| Creación y edición de varios perfiles, vinculación granular | COMPLETO Y COMPROBADO | Panel y tarjetas enlazados. Pruebas HTTP de CRUD por titular, búsqueda exacta, solicitud, aceptación por destinatario, revocación e historial. |
| Actividades profesionales, tareas, filtros, gráficos y estadísticas | COMPLETO Y COMPROBADO | Pruebas HTTP de asignar nivel, bloquear el endpoint legado, guardar resultados y progreso, filtrar por actividad y fecha y bloquear sesiones revocadas. Solo se comparan actividad, nivel, versión y etapa equivalentes. |
| Avisos internos | COMPLETO Y COMPROBADO | Bandeja de 30 días y lectura persistente. Proyecta eventos para la cuenta actual y revalida el permiso al abrir. La prueba HTTP comprueba lectura, aislamiento y revocación. |
| Landing, exploración sin registro y juguete de bolitas | COMPLETO Y COMPROBADO | Conserva la landing de Claude y añade tres ejercicios sin datos y juguete pausado al cargar. Chrome verifica una respuesta pública y modo de movimiento reducido. Colisiones, teclado, toque y pausa implementados. |
| Tema claro, oscuro y del sistema | PARCIAL | Disponible en la landing y persistido en el navegador, probado en Chrome. Falta extender el tema a los paneles sin romper estilos del rediseño y verificar contraste global. |
| Presentación cinematográfica, Foxy animado, transiciones | PARCIAL | Ilustración de Foxy, animaciones de la landing de Claude y control del nuevo juguete. La revisión de animaciones, rendimiento y accesibilidad visual integral requiere una sesión humana. |
| Administración de cuentas y catálogo | COMPLETO Y COMPROBADO | Pruebas HTTP de MFA, suspensión, revisión de acceso, gestión de roles permitidos, pausa de actividad y auditoría. No permite abrir perfiles de estudiantes desde administración. |
| Gestión de cada nivel desde administración | COMPLETO Y COMPROBADO | Edita actividad, etapa, nivel, instrucciones, disponibilidad, contenido y dificultad. La prueba HTTP pausa un nivel y cambia su criterio, finaliza la partida previa con la regla original y deniega un nuevo inicio. |
| Incidencias, recuperación y retención | PARCIAL | Incidencias y metadatos en administración. Existe respaldo restaurado y `DATA_RETENTION.md` propone revisar medios, cuarentena y recuperación. Los plazos, responsables y política de producción necesitan aprobación. |
| Protección de infraestructura y despliegue | BLOQUEADO | WAF/TLS público y restauración del entorno de producción requieren dominio y autorización. No se usaron sistemas ajenos ni datos reales en pruebas. |
| PIN opcional del estudiante | NO IMPLEMENTADO | Autenticación adulta, modo supervisado y salida con contraseña cubren el recorrido principal. Un PIN no podrá abrir el panel adulto ni sustituir MFA o titularidad. |
| Integración de elementos de Experience | PENDIENTE DE VALIDACIÓN HUMANA | La referencia histórica identifica el prototipo y sus tecnologías. La comparación del repositorio separado, licencias y pruebas visuales lado a lado queda pendiente. |

Regresión V5 aprobada: 265 pruebas PHP con 15 988 aserciones, 33 pruebas JavaScript y build de 76 módulos. PostgreSQL 18.6 aislado aplicó 28 migraciones y pasó 22 carreras. Chrome móvil usó SQLite aislado y datos ficticios. El navegador verificó por separado el recorrido con Ollama y la alternativa sin el servicio.

V5.3: 270 pruebas PHP en regresión integral, 11 pruebas dirigidas finales, 33 JavaScript, 76 módulos de Vite y 31 migraciones verificadas en copia PostgreSQL antes de activarlas. Chrome a 360 px comprobó avisos, retorno según contexto, niveles 1 → 2 → 3, Foxy generativo, MFA y catálogo. La historia de revisiones y la independencia de copias se probaron mediante HTTP. La adecuación pedagógica sigue pendiente de revisión humana.

## Acceso para la defensa

En el workspace preparado, ejecuta `npm.cmd run build` y `php artisan serve --env=demo --host=127.0.0.1 --port=8088`. Abre `/login` y usa el acceso local de [DEMO_Y_QA_FINAL.md](DEMO_Y_QA_FINAL.md). Navegación principal:

- Invitado: Inicio → Explorar → ejercicio sin cuenta. Tema en el pie de página.
- Tutor: Mi panel → tarjeta del perfil → Atención, Memoria o Lectura por niveles. Para el aislamiento, abre Modo supervisado. Desde la tarjeta también se accede a Rutina, Profesionales, actividades, cuestionarios y progreso.
- Adultos: menú Foxy → Conversar con Foxy → enviar con botón o Enter. `Shift+Enter` añade una línea. Nueva conversación limpia el contexto.
- Profesional: Panel profesional → Perfil o Cuestionarios. Usa Solicitudes para aceptar consentimientos y abre el progreso del perfil autorizado para asignar actividades y revisar resultados.
- Administración: el panel de cuenta abre Administración tras MFA. Usa Cuentas, Verificación profesional, Catálogo, Autonomía, Incidencias y Auditoría. Las escrituras piden contraseña reciente.

`node tests/Browser/student-demo.mjs` verifica la alternativa local. Con `$env:LUMINA_CHROME_OLLAMA='1'` verifica una respuesta generada con el modelo instalado. Se crea un SQLite temporal. La demo persistente mantiene su progreso real y conserva separados los resultados de PostgreSQL de desarrollo.
