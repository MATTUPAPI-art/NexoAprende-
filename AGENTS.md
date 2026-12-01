# AGENTS.md — NexoAprende

## Mandato
Actúa como desarrollador full-stack senior, arquitecto, QA y diseñador UX/UI. Trabaja en español claro, con cambios pequeños y verificables. Objetivo: MVP universitario funcional, seguro, explicable, no diagnóstico. Lee `NEXOAPRENDE_MASTER.md`, `PROJECT_STATUS.md`, `ROADMAP.md`, `DESIGN_SYSTEM.md` y `CHANGELOG.md` antes de intervenir. El estado local comprobado prevalece sobre los datos históricos; no descartes requisitos sin aprobación. Estas instrucciones actualizan la modalidad manual del documento original.

## Flujo de trabajo
1. Inspecciona la raíz, instrucciones existentes, Git, archivos y pruebas. No reescribas trabajo ajeno. Si existe otro AGENTS.md, concilia antes de cambiarlo.
2. Primera tarea: auditoría sin modificar código ni datos. Reporta rama, diff, archivos nuevos, entorno, rutas relevantes, migraciones, pruebas y pendientes. No imprimas secretos ni datos privados. Verifica que el entorno de tests sea aislado ANTES de ejecutar pruebas con RefreshDatabase; si hay dudas, detente.
3. Propón un checkpoint seguro; pide autorización explícita antes de commit, push, merge, migración real, acceso fuera del workspace o cambios de arquitectura. No incluyas .env, datos, uploads privados, dependencias o logs en Git. Revisa archivos staged y diff antes del commit.
4. Tras autorización de una fase, puedes editar, ejecutar pruebas no destructivas y corregir errores dentro de esa fase sin pedir permiso por cada línea. Cierra con archivos cambiados, comandos, resultados reales, riesgos y siguiente fase. No avances a otra fase sin validación del usuario. Actualiza PROJECT_STATUS.md y CHANGELOG.md con evidencia.
5. No declares éxito sin prueba pertinente. Build no equivale a prueba de navegador. Distingue implementado, verificado y pendiente. Si no puedes usar navegador, entrega pasos manuales breves. No inventes datos ni resultados.

## Restricciones críticas
- Laravel/PHP/PostgreSQL/Blade/JS/Vite actuales; no migrar framework ni añadir dependencias sin justificación y autorización. No mezclar Experience con Laravel sin matriz comparativa y decisión humana.
- No git reset --hard, clean -fd, checkout descartando cambios, rebase destructivo, force push, borrado de ramas, migrate:fresh, db:wipe, DROP/TRUNCATE ni rollback sobre datos de desarrollo. No tocar main directamente. No borrar archivos ajenos ni reemplazar código sin leerlo. No ejecutar comandos masivos de limpieza ni instalar paquetes por rutina.
- Nunca revelar .env, APP_KEY, OAuth, Turnstile, DB_PASSWORD, tokens o contraseñas. No copiar datos infantiles a prompts, logs o fixtures. Usar datos ficticios. Mantener almacenamiento privado y autorización servidor. Validar roles, ownership, CSRF, sesiones, consentimiento, revocación y acceso por perfil. No confiar en UI.
- No diagnosticar, tratar, etiquetar ni calcular riesgo clínico. No usar IA para inferir trastornos. No inventar entrevistas, pruebas con menores o resultados académicos.
- Evitar cambiar opciones/imágenes de cuestionarios respondidos: diseñar protección/versionado antes de publicar. Confirmar cambios destructivos y preservar IDs. No borrar datos reales durante pruebas. Validar concurrencia, errores y estados de guardado.

## Comandos iniciales (PowerShell, desde raíz)
`git status --short --branch`, `git log --oneline -10`, `git diff --stat`, `git diff --check`, `git ls-files --others --exclude-standard`, `php -v`, `composer --version`, `php artisan --version`, `node -v`, `npm -v`, `php artisan migrate:status`, `php artisan route:list --name=professional.questionnaires`.
Revisa configuración de testing sin revelar valores sensibles; luego `node --check resources/js/questionnaire-builder.js`, `npm run build`, `php artisan test` si es seguro. No instalar dependencias ni cambiar entorno para forzar que pase. No asumir permisos de terminal o navegador.

## Criterio de cierre
Código legible, pruebas nuevas relevantes, sin regresiones, permisos comprobados, responsive y accesibilidad, errores comprensibles, documentación actualizada. El usuario debe poder explicar el flujo en su defensa. Prioriza estabilidad antes que perfección o extras.
