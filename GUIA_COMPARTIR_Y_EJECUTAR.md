# Guía para compartir y ejecutar InventIA

Esta guía explica cómo preparar un archivo RAR del proyecto y cómo ponerlo en marcha en una computadora Windows. La aplicación usa Laravel 13 y PostgreSQL en Supabase para el backend, y Vue 3/Vite para el frontend.

> **Importante:** el RAR contiene el código, no la base de datos ni las credenciales. No incluyas `.env`, contraseñas, tokens, `vendor`, `node_modules` ni archivos de respaldo con datos reales.

## 1. Requisitos de cada computadora

Instala y verifica lo siguiente antes de ejecutar el proyecto:

| Herramienta | Requisito recomendado |
|---|---|
| Windows | Windows 10 u 11 de 64 bits |
| PHP CLI | PHP 8.4.1 o superior; se recomienda PHP 8.4.x |
| Composer | Composer 2 |
| Extensiones PHP | `pdo_pgsql`, `pgsql`, `bcmath`, `mbstring`, `openssl`, `curl`, `fileinfo`, `ctype`, `dom`, `xml`, `tokenizer` |
| Node.js | Node 22.12 o superior |
| npm | La versión incluida con Node.js |
| Base de datos | Acceso privado a una base PostgreSQL preparada, preferiblemente un proyecto Supabase de desarrollo |
| Editor | Visual Studio Code es opcional |

Aunque `composer.json` permite PHP 8.3, el `composer.lock` contiene dependencias que requieren PHP **8.4.1 o superior**. Debe prevalecer el requisito del lockfile. No hace falta instalar XAMPP ni iniciar Apache: `php artisan serve` ejecuta el backend localmente.

Comprueba las versiones y extensiones en PowerShell:

```powershell
php -v
where.exe php
composer --version
node -v
npm -v
php -m
```

En `php -m` confirma que aparezcan, como mínimo, `PDO`, `pdo_pgsql`, `pgsql` y `bcmath`. Si hay varias versiones de PHP, `where.exe php` debe mostrar primero la versión 8.4.1 o superior.

## 2. Qué incluir en el RAR

Incluye el código fuente y los archivos de bloqueo de dependencias, especialmente:

- `backend/`, incluyendo `composer.json`, `composer.lock` y `.env.example`.
- `frontend/`, incluyendo `package.json`, `package-lock.json` y `.env.example`.
- `README.md` y esta guía.

**Excluye del RAR:**

- `backend/.env` y cualquier otro `.env` local.
- `backend/vendor/` y `frontend/node_modules/`; cada compañero los instalará desde los archivos lock.
- `frontend/dist/` y otros resultados generados.
- `.git/`, registros, archivos temporales y respaldos con datos reales.
- `auth.json` de Composer, claves, tokens y cualquier archivo con credenciales.
- `.vscode/settings.json` de esta computadora: contiene una ruta local de PHP (`C:\php84`) que probablemente no exista en la computadora de tus compañeros.

Conserva los archivos `.env.example`: contienen nombres de variables y valores de ejemplo, no deben contener contraseñas reales. No es necesario comprimir una base de datos dentro del RAR.

### Crear el archivo con WinRAR

1. Cierra las terminales de desarrollo y, en el Explorador de archivos, revisa la carpeta del proyecto.
2. Para crear el archivo, excluye los elementos de la lista anterior. No borres tus archivos locales: basta con no agregarlos al RAR.
3. Haz clic derecho en la carpeta `IventIA` y selecciona **Añadir al archivo...**.
4. Elige el formato **RAR**, asigna un nombre como `InventIA-fuente.rar` y crea el archivo.
5. Si WinRAR ofrece **Probar archivo**, ejecútalo antes de enviar el RAR.
6. Envía el RAR por el medio que prefieras. Comparte las instrucciones de base de datos y cualquier credencial por separado y de forma segura.

## 3. Extraer el proyecto

1. Extrae el RAR en una carpeta sencilla, por ejemplo `C:\proyectos\IventIA`.
2. No lo ejecutes dentro de `Program Files` ni de una carpeta sincronizada si eso causa problemas de permisos.
3. Abre esa carpeta en Visual Studio Code o PowerShell.
4. No sobrescribas un `.env` existente. Cada computadora debe crear sus propios archivos locales.

## 4. Preparar el backend

Abre una terminal de PowerShell:

```powershell
Set-Location C:\proyectos\IventIA\backend
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
composer install
composer check-platform-reqs
```

`composer install` instala exactamente las dependencias de `composer.lock`. No uses `composer update`.

Abre `backend/.env` únicamente en la computadora del compañero y completa sus valores locales. No compartas ese archivo por el RAR ni lo envíes por un canal público:

```dotenv
APP_URL=http://localhost:8000
DB_CONNECTION=pgsql
DB_HOST=<host-entregado-por-Supabase>
DB_PORT=<puerto-entregado-por-Supabase>
DB_DATABASE=<nombre-de-base-de-datos>
DB_USERNAME=<usuario-postgresql-de-aplicacion>
DB_PASSWORD=<contraseña-individual>
DB_SCHEMA=inventia
DB_SSLMODE=require
```

Los valores exactos de host, puerto, usuario y base se obtienen en la sección **Connect** del proyecto Supabase. Si la red del compañero no permite una conexión directa, el propietario del proyecto debe indicar el método de conexión/pooler adecuado. Mantén SSL habilitado.

Después de configurar la conexión:

```powershell
php artisan key:generate
php artisan jwt:secret
php artisan config:clear
```

Estos comandos generan claves locales. No reutilices las claves de otra computadora.

### Conexión del chatbot

El chatbot consulta las vistas usando la conexión separada `pgsql_readonly`. Solo si también se probará el chatbot, añade al `.env` credenciales de un usuario PostgreSQL de solo lectura:

```dotenv
DB_READONLY_USERNAME=<usuario-postgresql-solo-lectura>
DB_READONLY_PASSWORD=<contraseña-individual>
```

Ese usuario debe tener únicamente los permisos de lectura necesarios para el esquema y las vistas del chatbot. No uses la cuenta propietaria de Supabase ni la cuenta de escritura de la aplicación para esta conexión.

## 5. Preparar la base de datos

InventIA no usa Supabase Auth: el login se realiza contra `inventia.usuarios` mediante JWT. La aplicación espera que la base ya esté preparada. **No ejecutes migraciones, seeders ni comandos que reconstruyan la base.**

Hay dos formas razonables de compartirla:

### Opción A: proyecto Supabase de desarrollo compartido

1. Utiliza un proyecto de desarrollo, separado de producción.
2. Invita a los compañeros al proyecto según el nivel de acceso que realmente necesiten.
3. Entrega a cada uno los parámetros de conexión y credenciales por un gestor de contraseñas o canal privado.
4. Usa una cuenta PostgreSQL de aplicación con los permisos mínimos necesarios y otra cuenta separada, de solo lectura, para el chatbot.
5. Ten presente que todos trabajarán sobre los mismos datos: una operación de prueba puede afectar lo que ven los demás.

No incluyas en el RAR una contraseña de base de datos, la contraseña del propietario ni una clave `service_role` de Supabase. Nunca pongas credenciales de Supabase en el frontend.

### Opción B: copia independiente para cada compañero

Prepara un respaldo de desarrollo sanitizado y restáuralo en un proyecto Supabase separado o en PostgreSQL local compatible. Para que el sistema funcione, el respaldo debe contemplar:

- El esquema `inventia` con las 23 tablas actuales y sus dependencias: claves, índices, secuencias/identidades, funciones, triggers y políticas RLS que use el proyecto.
- Las tres vistas existentes: `inventia.vw_stock_sucursal`, `inventia.vw_producto_busqueda` e `inventia.vw_alertas_stock`.
- Los datos de configuración necesarios: roles, permisos, relaciones `rol_permiso`, sucursales y almacenes.
- Datos ficticios de demostración para poder probar productos, categorías e inventario; opcionalmente clientes, proveedores y operaciones de prueba.
- Los permisos PostgreSQL requeridos para la cuenta de aplicación y el usuario de solo lectura del chatbot.

No exportes datos personales o de producción, contraseñas reales, hashes de usuarios reales, tokens, conversaciones privadas ni registros de auditoría sensibles. Si el respaldo requiere roles o propietarios que solo existen en el Supabase original, el administrador de la base debe adaptarlos antes de distribuirlo.

### Estado que debe verificarse antes de probar

En la última revisión registrada había cinco roles con nombres anteriores a los canónicos, 21 permisos y ningún usuario; no existían `ADMIN_GENERAL` ni `usuarios.gestionar`. Ese estado puede haber cambiado desde entonces. Antes de compartir la base, confirma que:

1. Existe el rol `ADMIN_GENERAL` con el nombre exacto que espera el comando de creación.
2. Existen y están asignados los permisos canónicos que las rutas requieren, incluidos `usuarios.gestionar`, `sucursales.gestionar` y `catalogo.gestionar`.
3. Las vistas están disponibles para la cuenta de solo lectura del chatbot.
4. Hay datos ficticios suficientes para probar los módulos.

El comando `inventia:crear-admin` crea el usuario en la conexión principal `pgsql`; no crea roles ni permisos y no prepara el esquema.

## 6. Crear el administrador inicial

Una vez configurada la base y confirmado que existe `ADMIN_GENERAL`, ejecuta:

```powershell
Set-Location C:\proyectos\IventIA\backend
php artisan inventia:crear-admin
```

Completa los datos en la terminal. La contraseña debe tener al menos 12 caracteres y se almacena usando un hash seguro. No pongas la contraseña en el RAR ni la compartas en un chat. Cada compañero debería tener su propia cuenta de desarrollo cuando la administración de usuarios esté habilitada.

Si aparece que no existe `ADMIN_GENERAL`, detente: el administrador de la base debe preparar ese rol y sus permisos antes de volver a ejecutar el comando. No intentes resolverlo ejecutando migraciones o seeders.

## 7. Iniciar backend y frontend

Abre **dos terminales**.

**Terminal 1 — backend:**

```powershell
Set-Location C:\proyectos\IventIA\backend
php artisan serve --host=127.0.0.1 --port=8000
```

Comprueba en el navegador que `http://localhost:8000/api/health` responda `{"estado":"ok"}`.

**Terminal 2 — frontend:**

```powershell
Set-Location C:\proyectos\IventIA\frontend
if (-not (Test-Path .env.local)) { Copy-Item .env.example .env.local }
npm ci
npm run dev
```

Abre `http://localhost:5173/login`. La configuración CORS del backend permite ese origen; conserva `localhost` y el puerto `5173` al probar localmente.

Inicia sesión con el usuario de desarrollo creado previamente. El formulario no incluye credenciales de prueba y no se debe inventar ni reutilizar una contraseña compartida.

## 8. Comprobaciones y problemas comunes

Para validar cambios:

```powershell
# Backend
Set-Location C:\proyectos\IventIA\backend
php artisan test

# Frontend
Set-Location C:\proyectos\IventIA\frontend
npm run build
npm run test
```

- **Composer indica una versión de PHP incompatible:** comprueba `php -v` y `where.exe php`; asegúrate de que Composer use PHP 8.4.1 o superior.
- **Falla `could not find driver`:** habilita `pdo_pgsql` en el `php.ini` usado por CLI y abre una terminal nueva.
- **Falla la conexión PostgreSQL:** revisa host, puerto, nombre de base, usuario, contraseña, SSL y disponibilidad de red. No compartas la contraseña para pedir ayuda.
- **El login rechaza las credenciales:** confirma que el usuario exista en `inventia.usuarios`, tenga estado activo, un rol válido y una contraseña establecida.
- **El login funciona pero algunas secciones dan 403:** las rutas validan códigos de permisos exactos; verifica las relaciones `rol_permiso` de la base de desarrollo.
- **Chatbot sin conexión:** verifica las credenciales de solo lectura y los permisos para las tres vistas; la conexión de escritura no debe usarse como sustituto.
- **El puerto 8000 o 5173 está ocupado:** detén el proceso que lo usa o configura otro puerto y actualiza `VITE_API_URL`/CORS de forma coordinada.

## 9. Información necesaria para preparar la base compartida

Para decidir cómo compartir la base, confirma:

1. ¿Todos deben usar un único proyecto Supabase de desarrollo o cada compañero tendrá una copia independiente?
2. ¿La copia debe incluir solo estructura y datos de configuración, o también datos ficticios para probar ventas, compras, inventario y transferencias?
3. ¿El chatbot se probará en las computadoras de todos? Si sí, se necesita una cuenta PostgreSQL separada de solo lectura.
4. ¿Puedes proporcionar un respaldo **sanitizado** del esquema `inventia` y sus datos de demostración, sin credenciales ni datos personales?

No envíes por aquí ni agregues al RAR el archivo `.env`, contraseñas, tokens o claves de Supabase. Los parámetros de conexión y las credenciales deben entregarse por separado y de forma segura.
