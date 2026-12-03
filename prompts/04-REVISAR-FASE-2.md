# Auditoría repetible de Fase 2

Audita la implementación actual de FitOS contra `docs/26-CRITERIOS-ACEPTACION-FASE-2.md`, el plan de Fase 2 y los contratos API. Lee README y las evidencias del último cierre; los resultados anteriores son históricos, no pruebas de esta ejecución.

Usa `docker-compose.audit.yml` con proyecto `fitos-audit` y la configuración privada existente para crear una instalación desechable. No publiques sus puertos, no reutilices volúmenes personales y no ejecutes migraciones destructivas contra la base habitual. Los ejemplos de comandos están en `docs/27-CIERRE-FASE-2.md`. Mantén CSRF, Policies y límites de autenticación activos.

Ejecuta backend completo en SQLite y PostgreSQL exclusivo, Pint, ESLint, TypeScript, Vitest, build y todos los E2E de escritorio/móvil. Ejecuta `backend/tests/Support/verify-migrations.php` únicamente con su guardia de entorno/base de pruebas. Revisa las trece migraciones individualmente y su reaplicación.

Reproduce el flujo integrado con dos cuentas y peticiones simultáneas; revisa cada vertical, permisos de recursos anidados, snapshots, nulos/ceros, horarios UTC/DST, unidades, formato de fechas, tablas alternativas, estados de carga/vacío/error y navegación a 360 px. Comprueba consultas N+1 y ausencia de llamadas a servicios externos. Usa archivos y cuentas sintéticos.

Corrige los fallos reproducibles dentro del alcance, añade regresiones útiles y repite los controles afectados. Conserva contratos y datos personales; documenta los endurecimientos de validación. No amplíes a Fase 3 ni incorpores integraciones como parte de esta auditoría.

Entrega un resultado claro, con recuentos reales, comandos, evidencias, cambios, limitaciones y bloqueos si los hubiera. Actualiza el cierre y la checklist solo según lo verificado. No declares producción ni auditoría de accesibilidad completa. Retira los contenedores temporales y verifica que la instalación habitual continúa saludable.
