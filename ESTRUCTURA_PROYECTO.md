# Estructura del proyecto InventIA

InventIA es una aplicación web de inventario formada por un backend REST desarrollado con Laravel y un frontend desarrollado con Vue 3, TypeScript y Vite.

```text
IventIA/
|
+- README.md                         Documentacion general del proyecto
+- GUIA_COMPARTIR_Y_EJECUTAR.md      Preparacion, configuracion y ejecucion
+- ESTRUCTURA_PROYECTO.md            Estructura detallada del repositorio
+- .gitignore
+- .github/
|  +- copilot-instructions.md
+- .vscode/
|  +- settings.json
|
+- backend/                          API REST Laravel
|  +- app/
|  |  +- Console/Commands/           Comandos artisan
|  |  |  +- CrearAdminInventia.php
|  |  |  +- GenerarAlertasInventia.php
|  |  +- Enums/                      Estados y tipos del dominio
|  |  +- Http/
|  |  |  +- Controllers/Api/         Controladores delgados de la API
|  |  |  +- Middleware/              Permisos, roles y alcance de sucursal
|  |  |  +- Requests/                Validacion de entrada
|  |  |  +- Resources/               Formato de respuestas JSON
|  |  +- Models/                     Modelos Eloquent
|  |  +- Providers/                  Registro de servicios de Laravel
|  |  +- Services/                   Logica de negocio y transacciones
|  |  |  +- Chatbot/                 Intenciones e interpretes del chatbot
|  |  +- Support/                    Reglas y utilidades compartidas
|  +- bootstrap/
|  |  +- app.php
|  |  +- providers.php
|  |  +- cache/
|  +- config/                        Configuracion de Laravel e integraciones
|  +- database/
|  |  +- factories/
|  |  +- migrations/                 No contiene cambios activos para esta etapa
|  |  +- seeders/
|  +- public/                        Punto de entrada HTTP publico
|  +- resources/
|  |  +- css/
|  |  +- js/
|  |  +- views/
|  +- routes/
|  |  +- api.php                     Endpoints REST bajo /api
|  |  +- console.php
|  |  +- web.php
|  +- storage/
|  |  +- app/
|  |  +- framework/
|  |  +- logs/
|  +- tests/
|  |  +- Feature/                    Pruebas de endpoints y middleware
|  |  +- Unit/                       Pruebas de servicios y reglas
|  |  +- TestCase.php
|  +- .env.example
|  +- artisan
|  +- composer.json
|  +- composer.lock
|  +- package.json
|  +- phpunit.xml
|  +- vite.config.js
|
+- frontend/                         Aplicacion Vue
|  +- public/                        Recursos publicos de Vite
|  +- src/
|  |  +- assets/                     Imagenes y recursos graficos
|  |  +- components/                 Componentes reutilizables
|  |  +- layouts/                    Estructura visual de las pantallas
|  |  +- router/                     Rutas y guardias de navegacion
|  |  +- services/                   Cliente HTTP y acceso a la API
|  |  +- stores/                     Estado reactivo con Pinia
|  |  +- views/                      Paginas principales
|  |  +- App.vue                     Componente raiz
|  |  +- main.ts                     Arranque de Vue
|  |  +- style.css                   Estilos globales
|  +- .env.example
|  +- index.html
|  +- package.json
|  +- package-lock.json
|  +- tsconfig.app.json
|  +- tsconfig.json
|  +- tsconfig.node.json
|  +- vite.config.ts
```

Las carpetas `backend/vendor/`, `frontend/node_modules/`, `frontend/dist/` y los archivos de entorno local no se muestran porque son dependencias o artefactos generados.

## Backend

El backend esta construido con Laravel 13 y expone la API REST bajo `/api`.

### Componentes principales

- `routes/api.php`: define autenticacion, permisos, catalogos, inventario, ventas, compras, transferencias, reportes, alertas, bitacora y chatbot.
- `app/Http/Controllers/Api/`: contiene los controladores de los recursos y operaciones expuestos por la API.
- `app/Http/Requests/`: valida los datos recibidos antes de ejecutar la operacion.
- `app/Http/Resources/`: transforma modelos y colecciones a estructuras JSON consistentes.
- `app/Http/Middleware/`: aplica JWT, roles, permisos y alcance por sucursal.
- `app/Models/`: representa las tablas del esquema `inventia` de PostgreSQL/Supabase.
- `app/Services/`: concentra las reglas de negocio. Los servicios destacados son:
  - `InventarioService`: unica via para modificar existencias.
  - `OperacionComercialService`: reglas compartidas de ventas y compras.
  - `TransferenciaService`: ciclo de solicitudes de transferencia.
  - `PanelService`, `ReportesService` y `AlertasService`: indicadores y reportes.
  - `ChatbotService`: consultas controladas mediante reglas locales.
  - `SucursalScopeService`: aplica el alcance de sucursal del usuario.
- `app/Enums/`: estados y tipos usados por el dominio.
- `app/Support/`: utilidades de operaciones monetarias y reglas de transferencia.
- `tests/Feature/`: pruebas de endpoints, alcances y permisos.
- `tests/Unit/`: pruebas de servicios, reglas, importes y chatbot.

## Frontend

El frontend usa Vue 3, TypeScript, Vuetify, Pinia, Vue Router, Axios y Chart.js.

### Componentes principales

- `src/main.ts`: crea la aplicacion Vue y registra Pinia, Router y Vuetify.
- `src/App.vue`: componente raiz.
- `src/layouts/AppLayout.vue`: distribucion principal, navegacion y barra lateral.
- `src/router/index.ts`: declara las vistas y protege rutas por autenticacion, permisos y roles.
- `src/stores/session.ts`: administra el token JWT y los datos del usuario autenticado.
- `src/services/api.ts`: configura la comunicacion Axios con el backend.
- `src/views/`: contiene las pantallas de panel, inventario, ventas, compras, contactos, transferencias, reportes, alertas, bitacora, chatbot y administracion.

## Flujo entre capas

```text
Router Vue
    |
    v
Vista / Store Pinia
    |
    v
Cliente API (Axios)
    |
    v
Ruta Laravel (/api)
    |
    v
Middleware (JWT, rol, permiso, sucursal)
    |
    v
Form Request + Controller
    |
    v
Service
    |
    v
Modelo Eloquent / PostgreSQL
    |
    v
API Resource -> Respuesta JSON
```

## Convenciones del proyecto

- Interfaz en español y moneda en bolivianos (`Bs`).
- Zona horaria: `America/La_Paz`.
- Base de datos PostgreSQL en Supabase, con el esquema `inventia`.
- El proyecto no usa Supabase Auth ni SDK de Supabase en el frontend.
- Autenticacion mediante JWT.
- Documentacion OpenAPI mediante Scramble.
- Controladores delgados: validacion en Form Requests, formato en Resources y reglas/transacciones en Services.
- Los modelos usan su tabla y clave primaria reales y no emplean timestamps automaticos.
- Las modificaciones de stock deben pasar exclusivamente por `InventarioService`; no se permite stock negativo.
- No se usan migraciones, `migrate:fresh`, `migrate:refresh`, `db:wipe` ni `db:seed`.
- Las pruebas no usan `RefreshDatabase` ni `DatabaseMigrations`.
