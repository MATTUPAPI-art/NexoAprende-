# Sistema visual de Lúmina

Lúmina es el nombre comercial definitivo. NexoAprende identifica el proyecto histórico. Experience será la referencia independiente para un frontend más limpio, natural y profesional. La dirección provisional usa verde petróleo, crema cálido, ámbar y carbón. El rediseño integral pertenece a la fase 7.

Foxy es el zorro oficial. Su estilo será 3D estilizado, animado, expresivo, amigable y cinematográfico, lejos del anime o del dibujo plano genérico. La identidad se desarrollará en la fase 8 a partir de la referencia original que proporcionará el propietario.

## Estándar visual permanente

Cada pantalla nueva o modificada debe ser funcional, intuitiva, moderna, consistente, accesible, adaptable y visualmente agradable. Define una acción principal, usa tarjetas solo para agrupar contenido relacionado y limita el ancho según la tarea. Alinea etiquetas, campos y acciones, evita controles sin estilo cuando puedan conservar su semántica y usa iconos con un nombre accesible. Prioriza verde petróleo, crema, carbón y ámbar como acento en superficies nuevas.

Verifica en navegador a 360 px, tablet y escritorio. Recorre los controles con teclado, revisa foco visible, contraste, desplazamiento y movimiento reducido. Comprueba los estados de carga, error, éxito y recuperación según el comportamiento real. Los estados necesitan texto además de color. Las interfaces de autenticación usan campos de un ancho acotado, un control de visibilidad dentro de la contraseña y un campo único para pegar el código temporal.

La fase 7 conserva el rediseño integral de identidad, experiencia, animaciones y personalización. Siguen planificadas la foto profesional opcional, los avatares infantiles, los paneles por edades, los juegos educativos, Foxy y Llama local en sus fases del Plan V2.

Reutiliza primero los colores y la tipografía, botones, campos, tarjetas, alertas, indicadores, confirmaciones, navegación y estados de carga o vacío del área correspondiente. Consolida variantes al modificar pantallas del alcance autorizado.

## Identidad actual del editor (verificada en código/captura antes del paso 46)
Primario #5747e8, oscuro #4031bd, suave #efedff, fondo editor #f2f1f9, superficie #ffffff, texto #182235, secundario #68758a, borde #dfe3ec, éxito #16865d, error #b42318. Layout anterior usa fondo #f5f7fc y borde #dfe5ef. Inter si disponible, fallback system-ui/Segoe UI; no asumir fuente instalada ni descargar assets sin necesidad. Mantener coherencia; comprobar contraste real.

Editor profesional inspirado en Google Forms, sin copiar identidad de Google: encabezado NexoAprende, estado guardado, vista previa/publicar, pestañas Preguntas/Respuestas/Configuración; tarjeta de título/descripción/instrucciones; tarjetas verticales con selector, texto, imágenes, opciones, required y herramientas; barra lateral sticky, inferior en móvil; controles habilitados solo si implementados. Revisar espacios, iconos y marcas visuales extrañas de captura. Diseño limpio, sin exceso de gradientes ni emojis, no plantilla genérica.

## Etapas educativas (requisito original)
- 5–8: ilustraciones/personajes, formas grandes, botones grandes, lenguaje sencillo, instrucciones breves, feedback inmediato, apoyo visual y juego.
- 9–13: estética intermedia, retos, tarjetas, iconografía moderna, progreso estructurado, gamificación moderada, no infantilizar.
- 14–18: aspecto juvenil moderno, menos caricaturas, dashboard limpio, gráficos legibles, tipografía madura, lenguaje respetuoso.
Diferenciar composición, ilustraciones, mensajes, navegación y presentación de actividades; no solo color. Proponer tokens/stageTheme reutilizables después de inspeccionar estructura. Reconciliar límites de edad con modelo real y pruebas. No inventar assets ni afirmar que existen; documentar ruta, formato, tamaño y licencia si se requieren.

## Accesibilidad y estados
Labels visibles o accesibles, focus visible, navegación teclado, contraste, texto y símbolos además del color, controles táctiles cómodos, reduced motion, sin dependencia del hover, mensajes claros, imágenes con alt pertinente. Evitar animación que distraiga. No usar rojo/verde como única señal. Validar a 360px, tablet y escritorio (anchos propuestos, no pruebas realizadas). Editor debe indicar guardando/pendiente/error/guardado real y ofrecer reintento seguro. Mantener datos durante errores. Probar escalas, 10 opciones, textos largos, imágenes y barra móvil sin solapamientos.

En la subfase 1.1 se añadieron asociación de errores a controles con `aria-describedby` y `aria-invalid`, foco visible de mayor contraste, devolución de foco al agregar o retirar opciones, bloqueo con texto comprensible y respeto a la preferencia de movimiento reducido al crear preguntas. La revisión de teclado, legibilidad y tamaños de pantalla en navegador sigue pendiente.

## Imágenes del editor

Cada pregunta u opción muestra control de agregar o reemplazar, borrado con confirmación y una previsualización proporcionada. El estado textual distingue transferencia, procesamiento, confirmación y error. El progreso solo muestra porcentaje cuando el navegador conoce los bytes totales. Los controles permanecen bloqueados durante la operación. Las opciones de selección de imágenes usan cuadrícula adaptable y las demás una lista compacta. La revisión visual a 360 px, tablet y escritorio está pendiente.

## Encabezado y configuración del editor

El título destaca sobre la descripción y las instrucciones para el estudiante. Los campos conservan el borrador al mostrar errores asociados. El indicador global refleja el autosave aunque el profesional cambie de pestaña dentro del editor. Preguntas y Configuración admiten flechas, Inicio y Fin. Respuestas permanece deshabilitada. Configuración separa publicación futura, audiencia prevista y disponibilidad para nuevas asignaciones. La revisión visual en escritorio, tablet y 360 px está pendiente.

## Organización de preguntas

La tarjeta seleccionada conserva su indicador visual y ofrece Duplicar, Eliminar, Subir y Bajar. El asa de arrastre tiene texto visible y una marca de destino. Los botones de movimiento sirven como alternativa en móvil y teclado. El orden y el contador cambian después de la confirmación. La navegación al nuevo elemento respeta movimiento reducido. Pendiente verificar foco, controles y tamaños en navegador.

## Vista previa, publicación e historial

La resolución y la vista previa comparten estructura de título, descripción e instrucciones, tarjetas y progreso por pregunta respondida. La resolución adapta escalas y estrellas a opciones de teclado con valores textuales. La revisión visual queda pendiente. Las fases 4 y 7 añadirán personalización por edades, avatares del catálogo, animación controlable y una experiencia educativa diferenciada. La fase 8 integra a Foxy cuando esté disponible la referencia aprobada.

Vista previa abre otra pestaña, avisa que muestra el último borrador confirmado y ofrece regresar al editor. Las preguntas indican obligatoriedad con texto y agrupan opciones con una leyenda. Comprobar y Reiniciar actúan en la página de prueba. El historial abre versiones de solo lectura y distingue una captura de transición de una publicación.

El builder muestra el estado actual por separado de la audiencia elegida. Publicar y Archivar piden confirmación, esperan la respuesta del servidor y ofrecen consultar el estado vigente ante un conflicto o una confirmación incierta. Quedan pendientes las comprobaciones de teclado, foco, contraste y tamaños de escritorio, tablet y 360 px en estas pantallas.

## Perfil profesional y paneles

El identificador existente se presenta como texto de solo lectura, con acción Copiar ID y confirmación textual. Si falla el portapapeles, se enfoca y selecciona el valor. Los campos usan etiquetas y alturas coherentes. La verificación tiene un estado legible. Los gráficos mantienen sus valores textuales y muestran un estado vacío cuando corresponde.

En la fase 7, reorganizar los paneles profesional, tutor y estudiante con navegación visible, accesos rápidos, menos pasos y una identidad común. La ficha profesional debe dar prioridad a identidad, especialidad, experiencia y verificación. La foto será opcional, con avatar predeterminado, previsualización o recorte, sustitución y eliminación. Proponer primero referencia nullable al archivo, procesamiento privado y seguro sin metadatos, autorización de lectura y ciclo de reemplazo y borrado. Someter cualquier migración, dependencia o cambio de acceso a revisión antes de implementar.

## Personalización del estudiante

En la fase 4, diseñar panel propio con acceso supervisado según autenticación y consentimiento, diferenciado para 5–8, 9–13 y 14–18 años. Integrar juegos, etapas, niveles, progreso y logros según las fases 5 y 6. El catálogo de avatares incluye animales, héroes originales, princesas, robots, exploradores, fantasía, deportes y diseños juveniles, elegibles sin restricciones de género. El servidor acepta solo identificadores del catálogo. Los avatares infantiles se eligen del catálogo, que usa recursos originales o de licencia compatible. Incorporar Foxy en la fase 8 según la referencia aprobada y prever el paso a control y consentimiento propios al cumplir 18 años.

## Alcance de lenguaje
Acompañamiento educativo, no diagnóstico. Ejemplo: “Completó 8 aciertos y 2 errores en 94 segundos”. No inferir condiciones, no comparar niños mediante rankings, no prometer tratamiento. Usar ejemplos ficticios y evitar nombres reales en capturas.
