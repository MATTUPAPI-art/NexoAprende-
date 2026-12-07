# Hoja de ruta de Lúmina

Numeración oficial aprobada el 30/11/2026. El [Plan V2](NEXOAPRENDE_PLAN_V2.md) define el alcance funcional. La [metodología V4](DEVELOPMENT_WORKFLOW.md) organiza el avance por bloques con evidencia y respaldo comprobado por SHA.

| Fase | Trabajo | Criterio de aceptación |
|---|---|---|
| 0 | Auditoría y respaldo | Baseline reproducido y checkpoints de la rama confirmados. |
| 1 | Panel profesional completo | Validado y respaldado en `9b1316e`. Pendiente revisión visual de la presentación añadida al cierre. |
| 2 | Autenticación y seguridad de cuentas | Ocho verificaciones manuales aprobadas. Renovación de Turnstile, MFA obligatorio para roles privilegiados y desafío adaptativo listos para repetir en navegador. [Guía de validación](ACCOUNT_SECURITY_QA.md). |
| 3 | Panel del padre o tutor | Esquema activo y checkpoint `2a494c9` confirmado. Revisión manual pendiente. |
| 4 | Panel del estudiante | Panel, acceso supervisado, etapas, progreso, logros, avatares y traspaso de titularidad implementados. Pendientes activación del esquema en desarrollo y revisión manual final. |
| 5 | Juegos y motor de niveles | 150 niveles base y 450 configuraciones evaluadas en automatización. Motor respaldado en `05473f3`. Pendientes activación y revisión pedagógica. |
| 6 | Estadísticas y seguimiento | Historial, gráficos, filtros, niveles y avisos según consentimiento respaldados en `8891a09`. Pendiente revisión manual. |
| 7 | Rediseño integral | Pendiente para Claude. [Traspaso de frontend](CLAUDE_FRONTEND_HANDOFF.md) disponible. Se conserva el alcance de Experience, landing, temas, paneles e identidad visual. |
| 8 | Foxy e IA | Guía fija para menores y orientación adulta con Llama local comprobada. Checkpoint `b23f485`. Animaciones pendientes para el rediseño. |
| 9 | Administración | Controles de cuentas, verificación, catálogo e incidencias con auditoría respaldados en `56a37c2`. Pendientes esquema en desarrollo y revisión manual. |
| 10 | Seguridad avanzada y rendimiento | Controles de sesiones, roles, consentimiento y concurrencia probados en aislado. Propuesta de retención preparada. Restan aprobación operativa, pruebas en entorno de despliegue y revisión de privacidad. |
| 11 | Entrega final | Regresión integral y prueba automatizada de Chrome aprobadas. [Demo y QA](DEMO_Y_QA_FINAL.md) disponibles. Pendientes activación local, revisión manual integral y rediseño. |

## Subfases del panel profesional

| Subfase | Entrega |
|---|---|
| 1.1 | Estabilización y verificación del paso 46. Evidencia en [estado del proyecto](PROJECT_STATUS.md). |
| 1.2 | Imágenes privadas en preguntas y opciones. Pruebas automatizadas, 20 comprobaciones manuales y respaldo `cd4a32c` confirmados. |
| 1.3 | Encabezado editable y configuración de audiencia prevista y disponibilidad de asignaciones. Pruebas, 20 comprobaciones manuales y respaldo `36bcc0b` confirmados. |
| 1.4 | Duplicación, eliminación y reordenamiento. 23 comprobaciones manuales aprobadas y respaldo en GitHub verificado. |
| 1.5 | Vista previa, versiones inmutables, publicación y archivo implementados. Migración activa y checkpoint `584769c` confirmado. Una comprobación manual de vista previa quedó pendiente y pasó en automatización. |
| 1.6 | Respuestas, resultados y asignaciones autorizadas implementados y verificados. Esquema activo en desarrollo. Pendiente revisión manual. |
| 1.7 | Identificador, búsqueda exacta, consentimiento y perfil profesional verificados en SQLite. Revisión administrativa web reservada para la fase 9. |
| 1.8 | Dashboard, gráficos descriptivos, seguimiento, asignación de actividades e indicaciones y avisos dentro del panel. Esquema activo en desarrollo. Pendiente revisión manual. |
| 1.9 | Validación técnica, migraciones y checkpoint de fase confirmados. La captura posterior confirma acceso al cuestionario. Quedan por confirmar 15 comprobaciones individuales y la presentación de resolución. |

## Reglas de priorización
Completar la validación manual en un entorno ficticio antes de habilitar uso real. Mantener las restricciones de seguridad y registrar la evidencia verificable. Usar Kanban con estados pendiente, en curso, en revisión y verificado.

## Matriz a completar con evidencia
Comparar autenticación, roles, perfiles, actividades, resultados, historial, cuestionarios, UI por edad, IA, persistencia y seguridad: columnas Experience / Laravel / objetivo final / evidencia. No afirmar equivalencia sin inspección.
