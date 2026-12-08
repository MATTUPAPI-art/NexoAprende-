# Recursos visuales de Lúmina

Usa recursos públicos propios o con licencia compatible. Los componentes consultan `public/assets/lumina/manifest.json` por `id` y `variant`. Conserva los identificadores existentes al actualizar un archivo y usa rutas relativas a `public`. Si falta el archivo, la aplicación usa la alternativa visual actual.

| Ruta relativa a la carpeta de recursos | Contenido y contrato |
| --- | --- |
| `foxy/foxy-book.png` y `foxy/foxy-chat.png` | Ilustraciones activas de Foxy. Identificador `foxy`, variantes `book` y `chat`. |
| `foxy/accesorios/distintivo.webp` | Distintivo que `<x-foxy>` muestra al equiparlo. |
| `avatars/` | Ilustraciones WebP. Los IDs coinciden con el catálogo de avatares y el manifiesto. La variante `full` se usa al mostrar el perfil y `thumb` queda disponible para la galería. El selector usa los SVG existentes cuando falta el archivo. |
| `backgrounds/`, `themes/` | Escenas y temas. Usa `data-student-theme` y `data-student-palette`. Los fondos actuales usan colores CSS. |
| `worlds/` | Iconografía y mundos ilustrados. Conserva las anclas por código de juego. |
| `rewards/` | Marcos, insignias y decoraciones. Conserva los IDs y categorías de `LearningRewards::REWARDS`. |
| `videos/` | Clips decorativos breves con pausa, alternativa estática y respeto por movimiento reducido. |
