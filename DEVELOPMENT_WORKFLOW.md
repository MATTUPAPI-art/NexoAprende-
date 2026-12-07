# Metodología V4 de Lúmina

[AGENTS.md](AGENTS.md) contiene las reglas permanentes de trabajo y seguridad. El [Plan V2](NEXOAPRENDE_PLAN_V2.md) define el alcance funcional. Este documento organiza la ejecución por bloques.

## Inicio del bloque

Verificar rama, estado local y último hito en [PROJECT_STATUS.md](PROJECT_STATUS.md). Trabajar en bloques funcionales consecutivos con autonomía para cambios rutinarios. Reutilizar componentes, servicios y estructuras. Priorizar código funcional, verificaciones enfocadas y notas breves de continuidad.

Las migraciones reales, los cambios delicados de arquitectura y el tratamiento de datos privados requieren autorización independiente y explícita. Un checkpoint queda preautorizado cuando se indica su alcance, la rama, el destino y si la autorización incluye commit y push.

## Desarrollo, verificación y cierre

Ejecutar solo las comprobaciones automatizadas esenciales por bloque. Confirmar el aislamiento y mantener las verificaciones críticas de seguridad, privacidad e integridad. Revisar sintaxis, compilación y diff según el cambio. Reservar la suite integral y las comprobaciones manuales para el cierre del sistema. Registrar cada comprobación pospuesta como pendiente.

Actualizar PROJECT_STATUS.md y CHANGELOG.md con funcionalidades, archivos relevantes, migraciones, comprobaciones, checkpoint, pendientes y siguiente acción exacta. Conservar checkpoints funcionales en la rama autorizada y continuar con el bloque siguiente tras verificar el SHA remoto.

Antes de un checkpoint autorizado, revisar el estado de Git y el contenido exacto del índice. Tras el push autorizado, comprobar que el SHA remoto coincide con el local. Si falla una verificación o aparece material privado, corregir o detener el checkpoint según el alcance aprobado. El informe final recoge resultados, cambios, riesgos, estado Git y decisiones que requieren intervención.

## Calidad visual desde cada bloque

Codex prepara vistas Blade funcionales, responsive, accesibles y reutilizables según el [sistema visual](DESIGN_SYSTEM.md), con estados comprensibles y controles utilizables por teclado. Claude asume posteriormente el rediseño integral. El traspaso documenta los contratos funcionales y de seguridad que debe preservar.

## Recuperación tras una interrupción

Conservar el árbol y el índice. Al reanudar, contrastar el último hito documentado con el estado local y continuar desde la acción pendiente. Recuperar resultados incompletos con pruebas específicas. Solicitar autorización agrupada antes de aplicar migraciones a desarrollo y comprobar respaldo y restauración antes de ejecutarlas.
