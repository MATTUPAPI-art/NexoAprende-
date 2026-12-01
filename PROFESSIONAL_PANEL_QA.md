# Lúmina · Validación agrupada del Bloque 03

## Revisión focalizada tras la estabilización

El informe manual anterior registró 21 aprobadas, 2 fallidas y 8 pendientes. Para la siguiente revisión repetir solo estas comprobaciones y las mejoras nuevas. Usar un tutor, un profesional propietario, otro profesional y perfiles ficticios en sesiones separadas.

| Resultado anterior | Repetir | Resultado esperado |
| --- | --- | --- |
| Fallida · Asignación de cuestionario publicado | Desde el editor, publicar como privado y abrir Gestionar asignaciones. Entrar por Abrir configuración de publicación, seleccionar Personalizada o asignada, habilitar asignaciones, esperar guardado, publicar y asignar al perfil vinculado. Repetir desde una pestaña anterior a la publicación. | Se explica el bloqueo privado. La versión vigente asignada aparece en el formulario. Una pestaña con la versión anterior recibe 409 y el formulario nuevo asigna la versión indicada. |
| Fallida · Bloquear acceso tras revocación | Dejar abiertas progresos, resultados, una imagen y una actividad asignada. Revocar desde la sesión del tutor. Regresar a las pestañas, usar Atrás y probar las URLs directas y enviar desde un formulario previo. | La vista se comprueba al regresar y durante el uso. Se actualiza cuando cambian los permisos. Las consultas y envíos revocados se rechazan. El perfil desaparece de las cifras del profesional. |
| Pendientes · Acceso autorizado, validación, persistencia y duplicados | El tutor abre el cuestionario desde Cuestionarios asignados. Envía con una obligatoria vacía, corrige, envía y recarga. Reenvía desde una segunda pestaña y luego intenta cambiar una respuesta ya enviada. | Accede al cuestionario correcto, los errores señalan el campo, se conserva una sola entrega y el cambio posterior da 409. |
| Pendientes · Consulta y protección de resultados privados, accesos no autorizados | El profesional propietario abre Ver respuestas con consentimiento. Abrir la URL de resultados y de un medio privado como otro profesional, otro tutor e invitado. | El propietario autorizado ve solo ese resultado. La cuenta ajena se bloquea y el invitado va a inicio de sesión. |
| Pendiente · Gráficos | Completar una actividad ficticia y contrastar la barra, la etiqueta y el valor con el historial. Revocar y revisar el gráfico sin otros perfiles autorizados. | Los datos concuerdan con el historial y se muestra un estado vacío explicativo. |
| Mejoras visuales | Copiar ID y pegarlo en un campo local. Bloquear el portapapeles y repetir. Revisar perfil, estado de verificación, campos, navegación y gráficos a 360 px, tablet, escritorio y con teclado. | El valor permanece igual, se anuncia cada resultado y el fallo permite copiar manualmente. Etiquetas, foco y cifras siguen visibles y legibles. |

## Guía integral de referencia

Ejecutar en un entorno autorizado que tenga las tres migraciones del bloque. Usar un tutor, dos profesionales y perfiles de estudiantes ficticios. Cada profesional debe tener correo verificado. Revisar en escritorio, tablet, móvil de 360 px y con teclado. Registrar aprobado, fallido o pendiente para cada paso.

| Flujo | Acción | Resultado esperado |
| --- | --- | --- |
| 1. Perfil, identidad y credenciales | Editar presentación y recargar. Copiar el identificador. Solicitar revisión y completarla con el operador. Cambiar la matrícula y probar la huella anterior. | Identificador estable y generado por el servidor. Decisión visible. El cambio de matrícula invalida la aprobación y la huella anteriores. |
| 2. Búsqueda y consentimiento | Como tutor, buscar ese identificador desde el perfil ficticio del estudiante. Probar el acceso del profesional antes y después de pulsar Autorizar. Abrir otro perfil con el mismo profesional. | La búsqueda oculta correo y matrícula. El profesional accede solo al perfil autorizado y el segundo profesional sigue sin acceso. |
| 3. Vista previa, publicación e historial | Crear respuesta corta, larga, única, múltiple, desplegable, imágenes, escala 0–10, estrellas, fecha y hora. Probar campos obligatorios, rellenar y reiniciar. Publicar, reemplazar una imagen y publicar otra versión. Intentar publicar desde una pestaña obsoleta. | La vista previa conserva el borrador. El historial conserva el texto y la imagen anteriores. La publicación obsoleta se rechaza. |
| 4. Asignación, respuestas y privacidad | Publicar para audiencia asignada. Asignar al perfil autorizado. Como tutor, corregir un error y enviar dos veces. Como propietario, abrir Ver respuestas. Archivar e intentar otra asignación. Probar las URLs de respuesta e imagen como invitado y como profesional ajeno. | Una sola entrega vinculada a la versión asignada. Resumen descriptivo y privado. El archivo conserva la asignación anterior e impide otra. |
| 5. Actividades, dashboard y seguimiento | Asignar atención, memoria y lectura desde progreso. Repetir una asignación pendiente y retirar otra. Desde el tutor, abrir una actividad asignada, completarla y repetir el guardado. Revisar dashboard y progreso. | Una sola asignación pendiente por actividad y profesional. La retirada deja de estar disponible. Una sola finalización y barras con los resultados guardados. |
| 6. Revocación, responsive y teclado | Revocar con enlaces ya abiertos. Recargar e intentar enviar. Al repetir los puntos 1 a 5, repartirlos entre escritorio, tablet y 360 px. Probar foco, etiquetas, mensajes y controles con teclado. | El perfil desaparece del panel profesional. Se bloquean rutas, imágenes y envíos revocados. Los controles siguen utilizables y los estados se entienden sin depender del color. |

Para el escenario 1, el operador autorizado consulta `php artisan professional:verification ID`. Tras verificar las credenciales, usa `--decision=approve --expected=HUELLA` o `--decision=reject --expected=HUELLA`. En el escenario 3, probar calificaciones de 3 y 10 estrellas.

## Activación y recuperación

Las tres migraciones del Bloque 03 se aplicaron en PostgreSQL de desarrollo el 01/12/2026 en el orden siguiente.

| Migración | Impacto |
| --- | --- |
| `2026_12_01_130001_create_questionnaire_responses` | Tabla nueva de respuestas y clave compuesta con la asignación y su versión. Las asignaciones existentes conservan sus fechas y referencias. |
| `2026_12_01_130002_add_public_identity_to_professional_profiles` | Genera un identificador único para cada perfil existente y añade los campos de solicitud y revisión. Conserva la verificación anterior y los consentimientos. |
| `2026_12_01_130003_create_activity_assignments` | Tabla nueva de asignaciones educativas y restricción de pendientes duplicadas. Conserva los resultados existentes. |

La ventana confirmó HTTP 503 y bloqueo de escrituras. El respaldo emparejado quedó fuera de Git, con acceso restringido bajo `%LOCALAPPDATA%\LuminaBackups`. Se verificaron los SHA-256 y se restauró en un clúster separado, con almacenamiento privado separado. Se cotejaron datos, secuencias, restricciones, índices, permisos y archivos. Las tres migraciones pasaron primero en la copia. En desarrollo se conservaron las columnas anteriores y se generaron seis identificadores distintos para los perfiles profesionales existentes. El clúster de restauración quedó detenido. La copia operativa se utilizó solo para verificar recuperación y migraciones. [Procedimiento de recuperación](QUESTIONNAIRE_VERSIONING.md)

## Dependencias y pendientes

- El tutor acompaña la entrega del cuestionario. Las experiencias infantiles separadas y la administración web de verificaciones corresponden a fases posteriores.
- Las actividades reutilizan los tres juegos existentes. Sus resultados son registros educativos reportados por los juegos actuales. El motor de niveles y una validación más completa de eventos de juego quedan para la fase 5.
- Quedan pendientes la política de retención y la reconciliación de huérfanos ante averías físicas. El ensayo con datos ficticios comprobó 20 carreras con conexiones independientes, incluida una publicación que invalida una asignación iniciada desde un formulario anterior.
- La revalidación bloquea consultas y escrituras posteriores y oculta vistas antiguas al comprobar el consentimiento. El navegador puede conservar datos que ya se mostraron, se copiaron o se descargaron durante un acceso válido.
