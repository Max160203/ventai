# InventIA

## Requisitos

- PHP 8.4.1 o superior (requisito efectivo de `composer.lock`)
- Composer 2
- Node.js 22.12 o superior
- PostgreSQL/Supabase

## Guía para compañeros

Para comprimir el proyecto, preparar una computadora nueva, configurar una conexión Supabase segura e iniciar los servidores, sigue la [Guía para compartir y ejecutar InventIA](./GUIA_COMPARTIR_Y_EJECUTAR.md).

## Backend

```powershell
cd backend
php artisan serve
```

El backend estará disponible en `http://localhost:8000`.

## Frontend

```powershell
cd frontend
npm install
npm run dev
```

El frontend estará disponible en `http://localhost:5173`.

## Operaciones comerciales

La API autenticada incluye clientes, proveedores, ventas y compras:

- `GET|POST /api/clientes` y `GET|PUT|DELETE /api/clientes/{id}` (permisos `ventas.ver` y `ventas.crear`)
- `GET|POST /api/proveedores` y `GET|PUT|DELETE /api/proveedores/{id}`
- `GET|POST /api/ventas`, `GET /api/ventas/{id}`, `POST /api/ventas/{id}/anular` y `GET /api/ventas/{id}/comprobante`
- `GET|POST /api/compras`, `GET /api/compras/{id}`, `PATCH /api/compras/{id}/recibir`, `PATCH /api/compras/{id}/anular` y `GET /api/compras/{id}/comprobante`
- `GET|POST /api/transferencias`, `GET /api/transferencias/{id}` y `PATCH /api/transferencias/{id}/{autorizar|despachar|recibir|rechazar|cancelar}`

Ventas calculan precios y totales en el servidor y descuentan existencias dentro de la misma transacción. Las compras no afectan existencias hasta su recepción; su anulación retira del stock recibido y falla si lo dejaría negativo. Toda modificación de stock usa `InventarioService`. Comprobantes imprimibles se identifican como documentos internos sin valor fiscal.

El alcance de ventas y compras se deriva de la sucursal del usuario; `ADMIN_GENERAL` puede seleccionar cualquiera de las cinco sucursales. Las rutas requieren los códigos canónicos de permisos indicados en el middleware, por lo que las asignaciones antiguas no habilitan estas operaciones por sí solas. No se requieren migraciones para esta fase.

Las transferencias siguen `SOLICITADA → AUTORIZADA → ENVIADA → RECIBIDA`. La autorización y el rechazo corresponden a la sucursal destino; la solicitud, cancelación y despacho corresponden a la sucursal origen; la recepción se registra en destino. El despacho descuenta stock en origen y la recepción ingresa la cantidad real en destino mediante `InventarioService`. Solo se permite solicitar entre sucursales distintas y con almacenes pertenecientes a cada una; cualquier diferencia recibida/enviada exige observación por línea.

## Panel, alertas, reportes y auditoría

- `GET /api/panel` entrega indicadores y ventas de los últimos siete días según el alcance de sucursal del usuario.
- `GET /api/alertas` lista alertas de stock mínimo y baja rotación; requiere `reportes.ver`.
- `GET /api/reportes/{existencias|stock-bajo|ventas|compras|transferencias}` y su variante `/csv` requieren `reportes.ver` y respetan el alcance por sucursal.
- `GET /api/bitacora` consulta el historial con filtros de sucursal, usuario, tabla, acción y fechas; requiere `bitacora.ver`.

La generación de alertas se programa diariamente a las 02:00 en `America/La_Paz`. En producción debe ejecutarse el scheduler de Laravel cada minuto. El periodo para baja rotación se configura con `INVENTIA_DIAS_BAJA_ROTACION` (30 días por defecto). Esta fase no requiere migraciones ni cambios a Supabase.

## Chatbot de solo consulta

`POST /api/chatbot/consultar` requiere autenticación JWT y el permiso `chatbot.usar`. El intérprete usa reglas locales para reconocer consultas de stock de un producto, disponibilidad por sucursal y productos bajo el mínimo; no genera ni ejecuta SQL a partir del mensaje. Las respuestas se obtienen exclusivamente de `inventia.vw_producto_busqueda`, `inventia.vw_stock_sucursal` e `inventia.vw_alertas_stock`, usando la conexión `pgsql_readonly`.

Configura `DB_READONLY_USERNAME` y `DB_READONLY_PASSWORD` en el `.env` del backend con credenciales de un rol PostgreSQL realmente limitado a lectura. El historial de mensajes se guarda mediante la conexión normal en `conversaciones_ia` y `mensajes_ia`. No se agregan migraciones ni se modifican las tablas existentes.
