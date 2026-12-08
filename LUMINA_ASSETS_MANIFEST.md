# LUMINA_ASSETS_MANIFEST — Recursos gráficos pendientes

Documento vivo. Actualizar al añadir archivos a `public/assets/lumina/`.
Formato de ruta: relativa a `public/`.

---

## Avatares pendientes

| ID en manifest | Ruta esperada | Dimensiones | Formato | Finalidad |
|---|---|---|---|---|
| `guardian` | `assets/lumina/avatars/heroes/guardian.webp` | 512×512 | WebP | Avatar héroe guardián con armadura ligera, estilo caricatura |
| `explorer` | `assets/lumina/avatars/animals/explorer.webp` | 512×512 | WebP | Avatar explorador con sombrero de aventura |
| `skater` | `assets/lumina/avatars/heroes/skater.webp` | 512×512 | WebP | Avatar joven con patineta, estilo urbano |
| `musician` | `assets/lumina/avatars/heroes/musician.webp` | 512×512 | WebP | Avatar músico con instrumento (guitarra o teclado) |

Los avatares deben tener fondo transparente, estilo ilustración plana coherente con `fox.webp`, `owl.webp` y `robot.webp`.

---

## Recompensas pendientes

| ID en manifest | Ruta esperada | Dimensiones | Formato | Finalidad |
|---|---|---|---|---|
| `explorador` | `assets/lumina/rewards/explorador.webp` | 256×256 | WebP | Insignia de explorador — badge circular, fondo transparente |
| `bosque` | `assets/lumina/rewards/bosque.webp` | 1280×720 | WebP | Fondo de pantalla bosque — paisaje forestal suave |
| `cielo` | `assets/lumina/rewards/cielo.webp` | 1280×720 | WebP | Fondo de pantalla cielo estrellado — noche con estrellas |
| `distintivo` | `assets/lumina/rewards/distintivo.webp` | 256×256 | WebP | Distintivo de honor — badge decorativo con sello dorado |
| `marco-dorado` | `assets/lumina/rewards/marco-dorado.webp` | 256×256 | WebP | Marco dorado para avatar — solo el borde, transparente al centro |

Crear directorio `public/assets/lumina/rewards/` antes de añadir los archivos.

---

## Playground / Física pendientes

| Ruta esperada | Dimensiones | Formato | Finalidad |
|---|---|---|---|
| `assets/lumina/playground/animals/cat.webp` | 128×128 | WebP | Gato animado para el área de física |
| `assets/lumina/playground/animals/rabbit.webp` | 128×128 | WebP | Conejo animado |
| `assets/lumina/playground/animals/bear.webp` | 128×128 | WebP | Oso animado |
| `assets/lumina/playground/balls/ball-red.webp` | 128×128 | WebP | Pelota roja |
| `assets/lumina/playground/balls/ball-blue.webp` | 128×128 | WebP | Pelota azul |
| `assets/lumina/playground/balls/ball-yellow.webp` | 128×128 | WebP | Pelota amarilla |
| `assets/lumina/playground/planets/planet-green.webp` | 128×128 | WebP | Planeta verde con anillos |
| `assets/lumina/playground/planets/planet-purple.webp` | 128×128 | WebP | Planeta morado |
| `assets/lumina/playground/planets/planet-orange.webp` | 128×128 | WebP | Planeta naranja |

El playground usa fondo oscuro (`#172522`). Objetos con fondo transparente, estilo caricatura redondeada.
Dimensiones exactas no críticas — el canvas los escala al radio asignado (40–64 px).

---

## Videos ambientales pendientes

| ID | Ruta esperada | Dimensiones | Duración | Finalidad |
|---|---|---|---|---|
| `login-bg` | `assets/lumina/videos/login-classroom.mp4` | 1280×720 | 8–12 s | Aula infantil cálida, sin audio, bucle silencioso en la pantalla de login |
| `home-bg` | `assets/lumina/videos/home-learning.mp4` | 1280×720 | 8–12 s | Niños aprendiendo con libros/tablets, sin audio, bucle en la landing page |

Codec recomendado: H.264 baseline, sin pista de audio. Crear directorio `public/assets/lumina/videos/` antes de añadir.

---

## Mapas e ilustraciones de mundos pendientes

Usados en `games/index.blade.php` y posible vista futura de mapa global:

| Ruta esperada | Dimensiones | Formato | Finalidad |
|---|---|---|---|
| `assets/lumina/worlds/world-attention.webp` | 800×500 | WebP | Ilustración del "Jardín de la Atención" — pradera con lupas y flores |
| `assets/lumina/worlds/world-memory.webp` | 800×500 | WebP | Ilustración de la "Torre de los Recuerdos" — castillo con tarjetas flotantes |
| `assets/lumina/worlds/world-reading.webp` | 800×500 | WebP | Ilustración del "Bosque de las Palabras" — bosque con letras y libros |

---

## Recursos disponibles (referencia rápida)

| ID | Variante | Archivo | Estado |
|---|---|---|---|
| `foxy` | `book` | `assets/lumina/foxy/foxy-book.png` | ✅ Listo |
| `foxy` | `chat` | `assets/lumina/foxy/foxy-chat.png` | ✅ Listo |
| `fox` | `full` | `assets/lumina/avatars/animals/fox.webp` | ✅ Listo |
| `fox` | `thumb` | `assets/lumina/avatars/animals/fox-explorer-thumb.webp` | ✅ Listo |
| `owl` | `full` | `assets/lumina/avatars/animals/owl.webp` | ✅ Listo |
| `owl` | `thumb` | `assets/lumina/avatars/animals/owl-thumb.webp` | ✅ Listo |
| `robot` | `full` | `assets/lumina/avatars/heroes/robot.webp` | ✅ Listo |
| `robot` | `thumb` | `assets/lumina/avatars/heroes/robot-thumb.webp` | ✅ Listo |
| `dragon` | `full` | `assets/lumina/avatars/fantasy/dragon.webp` | ✅ Listo |
| `dragon` | `thumb` | `assets/lumina/avatars/fantasy/dragon-thumb.webp` | ✅ Listo |
| `moon-princess` | `full` | `assets/lumina/avatars/fantasy/moon-princess.webp` | ✅ Listo |
| `moon-princess` | `thumb` | `assets/lumina/avatars/fantasy/moon-princess-thumb.webp` | ✅ Listo |
| `princess` | `full` | `assets/lumina/avatars/princess/princess.webp` | ✅ Listo |
| `ilustracion-lunar` | `full` | `assets/lumina/avatars/nature/lunar.webp` | ✅ Listo |
