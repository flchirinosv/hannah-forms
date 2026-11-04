# Plan — Actualizador web (2026-11-03)

Estado: **cerrado** (2026-11-03).

## Objetivo

Añadir a VanillaForms un flujo de actualización self-hosted parecido al de
WordPress: detectar si hay código/BD nuevos y aplicar las migraciones sin perder
datos. El código se despliega por git/SFTP; el actualizador web **solo aplica
migraciones de base de datos**.

## Decisiones

- `VERSION` en la raíz, empezando por `1.0.0`.
- `storage/installed.lock` guarda `app_version`, `schema_version` y `updated_at`,
  además de `installed_at`, `admin_email` y `php_version`.
- `/update.php` es un entrypoint propio, solo para el **rol `admin` del sistema**.
  Es una excepción break-glass: no usa `Auth::user()` ni el layout principal,
  porque el código nuevo puede esperar columnas que la BD todavía no tiene.
- Antes de migrar se pregunta «Realizar copia de seguridad de la base de datos»
  con **Sí por defecto**. Si se elige Sí se ejecuta `mysqldump`; si falla, no se
  migra y se muestra un botón de reintento que vuelve a enseñar la pregunta.
- Nunca se ejecuta `schema.sql` ni `seed.sql` en una actualización.
- Se elimina el bypass público `?force` del instalador.
- La actualización se hace con modo mantenimiento y un lock de proceso.

## Fases

### Fase 1 — Versión y lock

- [x] `VERSION` raíz.
- [x] `App\Core\Version`.
- [x] `InstallGuard` con lock ampliado, lectura/escritura atómica y soporte legacy.
- [x] `Installer` registra versión de app y esquema al terminar.

### Fase 2 — Runner único de migraciones

- [x] Extraer `App\Services\MigrationRunner`.
- [x] Usarlo desde `Installer`, `database/migrate.php` y el actualizador.
- [x] Corregir el comentario obsoleto sobre transacciones.

### Fase 3 — Backup

- [x] `App\Services\DatabaseBackup` con `mysqldump`/`mariadb-dump`.
- [x] Fichero temporal de credenciales `0600`; sin contraseña en la línea de comandos.
- [x] Backup en `storage/backups/`, archivo `0600`, salida directa a disco.
- [x] Detección de fallo, limpieza de archivo parcial y mensaje reintentable.

### Fase 4 — Mantenimiento y Updater

- [x] `App\Core\Maintenance` con caducidad y liberación en error.
- [x] `App\Services\Updater`: estado, bloqueos, backup opcional, migraciones y lock.
- [x] Lock de proceso para evitar actualizaciones simultáneas.

### Fase 5 — Entrada web y retirada de `?force`

- [x] `public/update.php` con auth mínima de `admin` del sistema y CSRF.
- [x] `views/update/index.php` y layout propio.
- [x] Aviso de actualización para administradores.
- [x] `public/install.php`: fuera `?force` y fuera la excepción de `$datos`.
- [x] `views/install/installed.php` actualizado.

### Fase 6 — Tests

- [x] Tests unitarios de versión, lock, runner, backup, updater y mantenimiento.
- [x] `tests/browser/block_aj.py` sin `?force` y con actualización real.
- [x] Suite completa: `1426 tests, 0 fallidos, 0 errores`.

### Fase 7 — Documentación

- [x] `AGENTS.md`.
- [x] `docs/decisiones.md`.
- [x] `docs/manual-usuario.md`.
- [x] `docs/pruebas-funcionales.md`.
- [x] `docs/technical-document.md`.
- [x] `.gitignore`.

## Criterios de aceptación

- Una instalación nueva guarda versión de app y esquema.
- Un lock antiguo sin versión se detecta como legacy y se puede regularizar.
- `/update.php` exige el rol `admin` del sistema y CSRF.
- El backup se hace con `mysqldump` si se elige Sí; si falla, no se migra.
- Si se elige No, se actualiza sin backup.
- Un fallo de migración no actualiza el lock ni borra datos.
- `.env` y `APP_KEY` no se tocan.
- `?force` ya no reabre el instalador.
- La app responde 503 durante la migración y se recupera después.
- No se ejecuta `schema.sql` ni `seed.sql` en una actualización.

## Verificación

- `php scripts/test.php` → **1426 tests, 0 fallidos, 0 errores** (~12 min).
- `php -l` limpio en los servicios, entrypoints, layouts y vistas nuevas.
- Backup real con `DatabaseBackup`: `mysqldump` disponible y volcado `0600` de ~6 MB
  (fichero de prueba borrado después).
- Lock legacy temporal: estado `legacy`, `regularizar=true`; `aplicar(false)`
  registra `app_version`/`schema_version` sin tocar `installed_at` ni el email.
- `python3 -m py_compile tests/browser/block_aj.py` limpio.
- `python3 tests/browser/block_aj.py` **ejecutado**: AJ1–AJ21 en `OK` sobre la
  copia aislada y las bases descartables. No necesita CDP porque el bloque habla
  HTTP contra un PHP propio; el informe global conserva los fallos previos de
  otras tandas manuales, ninguno de este bloque.
- `UpdaterTest` aísla ahora el lock de proceso con
  `Updater::setLockPathForTesting()` y no deja `storage/update.lock`.
