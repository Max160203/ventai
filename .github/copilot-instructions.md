# InventIA

- Laravel 13 / PHP 8.3+, API REST en `/api`, Vue 3 / Vite / TypeScript.
- Base de datos PostgreSQL en Supabase, esquema `inventia`; no usar Supabase Auth ni SDK frontend.
- Prohibidos migrations, migrate:fresh, migrate:refresh, db:wipe y db:seed.
- Los modelos usan `$timestamps = false`, el `table` y `primaryKey` reales.
- Interfaz en español, moneda Bs, zona `America/La_Paz`.
- Controladores delgados, Form Requests, Resources y Servicios para reglas/transacciones.
- JWT para autenticación y Scramble para OpenAPI.
- Inventario actualizado solo por `InventarioService`; nunca stock negativo.
- En pruebas, nunca RefreshDatabase ni DatabaseMigrations.
