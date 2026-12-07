# Hoja de ruta de Lúmina

Numeración oficial aprobada el 30/11/2026. El [Plan V2](NEXOAPRENDE_PLAN_V2.md) amplía el alcance funcional. Cada subfase requiere evidencia, revisión y autorización para avanzar. El respaldo en GitHub se comprueba por SHA tras el commit y push expresamente autorizados.

| Fase | Trabajo | Criterio de aceptación |
|---|---|---|
| 0 | Auditoría y respaldo | Auditoría aprobada y baseline reproducido. Respaldo del builder pendiente. |
| 1 | Panel profesional completo | Validado y respaldado en `9b1316e`. Pendiente revisión visual de la presentación añadida al cierre. |
| 2 | Autenticación y seguridad de cuentas | Ocho verificaciones manuales aprobadas. Renovación de Turnstile, MFA obligatorio para roles privilegiados y desafío adaptativo listos para repetir en navegador. [Guía de validación](ACCOUNT_SECURITY_QA.md). |
| 3 | Panel del padre o tutor | Implementados consentimiento por alcance, aceptación y revocación, avisos, rutinas y acceso supervisado. Esquema activo en desarrollo. Pendientes revisión manual y checkpoint. |
| 4 | Panel del estudiante | Panel, acceso supervisado, etapas, progreso, logros, avatares y traspaso de titularidad implementados. Pendientes activación del esquema en desarrollo y revisión manual final. |
| 5 | Juegos y motor de niveles | 150 niveles base de atención, memoria y lectura, con variantes por etapa, logros y resultados persistentes. |
| 6 | Estadísticas y seguimiento | Gráficos, filtros, historial, informes descriptivos y notificaciones autorizadas. |
| 7 | Rediseño integral | Referencia Experience evaluada, landing accesible, temas claro, oscuro y de sistema y paneles profesional, tutor y estudiante con navegación clara y accesos rápidos. Propuesta de foto profesional opcional y avatar de respaldo. |
| 8 | Foxy e IA | Zorro animado a partir de la referencia aprobada, Llama mediante Ollama local y alternativa funcional sin IA. |
| 9 | Administración | Gestión de usuarios, verificación profesional, contenidos y mínimo privilegio. |
| 10 | Seguridad avanzada y rendimiento | Auditoría adicional, privacidad, sesiones, backups/restauración, rendimiento y accesibilidad. |
| 11 | Entrega final | QA integral, manuales, demo ficticia, defensa y versión estable respaldada. |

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
Cerrar la validación manual del esquema activo antes de habilitar respuestas reales. Mantener las restricciones de seguridad durante todas las fases. La IA queda planificada para la fase 8 con Llama mediante Ollama local, orientación educativa para adultos y ayuda infantil controlada. El runtime se comprobará al llegar a esa fase. Usar Kanban con estados pendiente, en curso, en revisión y verificado.

## Matriz a completar con evidencia
Comparar autenticación, roles, perfiles, actividades, resultados, historial, cuestionarios, UI por edad, IA, persistencia y seguridad: columnas Experience / Laravel / objetivo final / evidencia. No afirmar equivalencia sin inspección.
