# Lúmina — recursos visuales v1

En V5.5 los archivos existentes ya están integrados. Para nuevos archivos actualiza el manifiesto central y sigue los contratos de `CLAUDE_FRONTEND_HANDOFF.md`.

Copia la carpeta `public` dentro de la raíz del proyecto Laravel. Combina carpetas; no elimines archivos existentes. Los nombres del manifiesto son propuestas de integración, no contratos ya comprobados del repositorio.

Incluye 7 ilustraciones aprobadas y 5 miniaturas, transparentes, optimizadas, sin Nexito ni escenas de NexoAprende. Los personajes mantienen sus colores originales; la interfaz debe conservar verde #176B5B, crema #F7F6F0, texto #25342F, dorado #D99A45 y oscuro #172522.

## Videos reales pendientes de descarga

No fue posible recuperar los binarios de Pexels desde este entorno. Descárgalos desde sus páginas oficiales (botón Free download) y guarda los archivos en `public/assets/lumina/videos/` con los nombres siguientes:

- `login-classroom.mp4`: https://www.pexels.com/video/children-studying-in-the-classroom-8342353/ (18 s, 16:9 original).
- `home-learning.mp4`: https://www.pexels.com/video/children-writing-in-class-5734713/ (23 s, panorámico original).

Autor de ambos: Pavel Danilyuk. Licencia: https://www.pexels.com/license/ . Usar como ambiente ilustrativo, no afirmar que los menores representados tienen TDAH ni que utilizan o avalan Lúmina. Revisar condiciones antes de publicación; no redistribuir archivos originales como banco de stock.

Objetivo: MP4 H.264, 1280×720, 8–12 segundos, sin sonido, con imagen fija alternativa. Si FFmpeg está instalado, ejemplo (desde la carpeta de videos, conservando el original con otro nombre):

```powershell
ffmpeg -i original.mp4 -t 10 -vf "scale=1280:720:force_original_aspect_ratio=increase,crop=1280:720" -an -c:v libx264 -crf 24 -pix_fmt yuv420p -movflags +faststart login-classroom.mp4
```

## Integración Claude

Leer `public/assets/lumina/manifest.json`. Vincular identificadores existentes a archivos reales, sin modificar permisos, puntuación, rutas ni datos. No inventar archivos. Foxy-book: esquina inferior izquierda, ancho 100–150 px escritorio, animación suave de flotación CSS; Foxy-chat: chat. Miniaturas para galería de avatares, ilustraciones completas para perfil. Evitar que cubra controles y permitir minimizar/pausar.

Videos: autoplay muted loop playsinline únicamente cuando estén presentes; botón de pausa, imagen estática para movimiento reducido, contraste del formulario, sin depender de Internet. No reproducir durante ejercicios por defecto.

Explora/arrastra/lanza: reutilizar el motor del proyecto Experience si está disponible, no convertirlo en un GIF. Cada objeto requiere su propio sprite transparente (256×256 recomendado) y física independiente, teclado, pausa, reinicio. Carpetas preparadas para planetas, pelotas y animales; estos sprites, mundos y fondos nuevos aún no están incluidos. No usar emojis como sustitución.

Las carpetas vacías son destinos reservados, no recursos terminados. Revisar el manifiesto real de Codex antes de incorporar nuevos identificadores.
