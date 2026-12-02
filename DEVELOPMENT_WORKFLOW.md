# Metodología V3 de Lúmina

[AGENTS.md](AGENTS.md) contiene las reglas permanentes de trabajo y seguridad. El [Plan V2](NEXOAPRENDE_PLAN_V2.md) define el alcance funcional. Este documento organiza la ejecución por bloques.

## Inicio del bloque

La autorización agrupa subfases relacionadas e identifica el objetivo, los límites, los criterios de aceptación, las comprobaciones manuales y los checkpoints permitidos. Al comenzar, verificar la rama y el estado local y consultar el último hito en [PROJECT_STATUS.md](PROJECT_STATUS.md). Dentro del bloque se implementa, prueba y corrige con autonomía.

Las migraciones reales, los cambios delicados de arquitectura y el tratamiento de datos privados requieren autorización independiente y explícita. Un checkpoint queda preautorizado cuando se indica su alcance, la rama, el destino y si la autorización incluye commit y push.

## Desarrollo, verificación y cierre

Ejecutar pruebas específicas durante el desarrollo y actualizar PROJECT_STATUS.md en cada hito con evidencia, archivos o componentes afectados y pendientes. Al terminar el bloque, confirmar el aislamiento, ejecutar la suite completa, revisar sintaxis, build y diff y agrupar la comprobación manual de los flujos relacionados. Registrar por separado los resultados automatizados, las verificaciones manuales realizadas y las pendientes.

Antes de un checkpoint autorizado, revisar el estado de Git y el contenido exacto del índice. Tras el push autorizado, comprobar que el SHA remoto coincide con el local. Si falla una verificación o aparece material privado, corregir o detener el checkpoint según el alcance aprobado. El informe final recoge resultados, cambios, riesgos, estado Git y decisiones que requieren intervención.

## Calidad visual desde cada bloque

Cada pantalla nueva o modificada debe cumplir el [estándar visual](DESIGN_SYSTEM.md#estándar-visual-permanente). Comprueba jerarquía, alineación, espaciado, controles consistentes, foco visible, teclado, contraste, ancho de 360 px, tablet y escritorio, y movimiento reducido. Revisa los estados de carga, error, éxito y recuperación con datos ficticios. Registra por separado la evidencia automatizada y la revisión manual en navegador. La fase 7 conserva su alcance integral.

## Recuperación tras una interrupción

Conservar el árbol y el índice. Registrar cuando sea posible el último hito comprobado, la rama y el SHA, los cambios locales, los resultados disponibles y la próxima comprobación. Al reanudar, contrastar esas notas con el estado real y continuar desde el primer pendiente dentro de la autorización vigente. Recuperar resultados incompletos mediante pruebas específicas y repetir la suite completa al cerrar el bloque.
