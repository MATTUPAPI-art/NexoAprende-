# Historial técnico de Lúmina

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
