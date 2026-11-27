# D'esencia: tienda + panel en un solo proyecto

**Laravel 12 + React (Inertia 3) + Filament 4 + Supabase**

```
resources/js/Pages     → páginas de la tienda (React)
resources/js/components→ carrito, tarjetas, menú…
app/Http/Controllers/StoreController.php → datos de cada página
app/Filament           → panel de administración (/admin)
routes/web.php         → direcciones de la tienda
routes/api.php         → buscador, cotización del carrito y pedidos
database/data/catalogo.json → productos de ejemplo
```

## Instalación en tu PC (Windows)

Requisitos: PHP 8.2+, Composer y Node 20+. En `php.ini` activa (quita el `;`):
`extension=pdo_pgsql`, `extension=pgsql`, `extension=intl`, `extension=zip`.

```powershell
# 1) Proyecto Laravel nuevo
cd C:\Users\ELMER\Desktop
composer create-project laravel/laravel desencia-tienda

# 2) Copia ENCIMA los archivos de este zip (carpeta desencia-tienda del zip)
robocopy C:\ruta\donde\descomprimiste\desencia-tienda desencia-tienda /E

cd desencia-tienda

# 3) Paquetes de PHP: Inertia y Filament
composer require "inertiajs/inertia-laravel:^3.0" "filament/filament:^4.0" -W

# 4) Paquetes de JavaScript (React, Inertia, Vite)
npm install
```

5) Abre `.env`, pega al final el contenido de `.env.desencia.example` con tus datos de Supabase
   y tu WhatsApp, y borra las líneas que queden repetidas.

```powershell
# 6) Base de datos, panel y fotos
php artisan filament:assets
php artisan migrate --seed
php artisan storage:link
php artisan tienda:admin tu@correo.com --name="Tu nombre"

# 7) Compilar el React y levantar la tienda
npm run build
php artisan serve
```

- Tienda: **http://127.0.0.1:8000**
- Panel: **http://127.0.0.1:8000/admin**

**Mientras programas:** en vez de `npm run build`, deja `npm run dev` abierto en otra terminal
y cada cambio en el React se ve al instante.

Pruebas automáticas: `php artisan test --filter=TiendaApiTest`

> Puedes borrar `resources/js/app.js`, `resources/js/bootstrap.js` y `resources/views/welcome.blade.php`:
> son de la plantilla de Laravel y no se usan.

## Supabase

- Usa la conexión **Session pooler** (puerto 5432). La directa solo funciona por IPv6.
- `migrate` activa **RLS** en todas las tablas para que la API automática de Supabase no exponga datos.
  Si agregas tablas: `php artisan tienda:supabase-rls`. Mejor aún: desactiva la Data API en
  Supabase > Project Settings > Data API (este proyecto no la usa).

## Fotos

Las fotos que subes en el panel (productos, secciones y banners) se guardan en el servidor, en
`storage/app/public`, y se ven en `/storage/...`. Necesitan `php artisan storage:link` (una sola vez).
Haz copia de esa carpeta de vez en cuando: si se borra, se pierden las fotos.

## Panel /admin

| Menú | Para qué |
|---|---|
| Inicio | Ventas del día y del mes, pedidos por atender, alertas de stock |
| Ventas → Pedidos | Ver pedidos, cambiar estado, WhatsApp al cliente. Cancelar devuelve el stock |
| Ventas → Combos / Cupones | Crear y editar combos y cupones |
| Catálogo → Perfumes y decants | Productos, fotos, tamaños, precios, ofertas y stock. Botón "Crear decant" |
| Inventario → Stock | Reponer, ajustar, alertas de stock bajo |
| Inventario → Movimientos | Historial de cada entrada y salida de stock |
| Sitio web → Banners del inicio | Fotos, textos y botón del carrusel de la página de inicio |

## Publicar en la nube (Laravel Cloud o Railway)

1. Sube el proyecto a un repositorio **privado** de GitHub (el `.gitignore` de Laravel ya excluye `.env`, `vendor` y `node_modules`).
2. Crea la app en Laravel Cloud o Railway y conecta el repositorio.
3. Comando de build: `composer install --no-dev --optimize-autoloader && npm ci && npm run build`
4. Comando al desplegar: `php artisan migrate --force && php artisan optimize && php artisan filament:optimize`
5. Copia las variables de tu `.env` al panel del hosting, con `APP_ENV=production`, `APP_DEBUG=false`,
   `APP_URL=https://tudominio.pe`.
   **Fotos:** se guardan en el disco del servidor. Activa un disco persistente (*volume*) montado en
   `storage/app/public`; si no, las fotos se borran en cada despliegue.
6. Conecta tu dominio. El SSL se activa solo.
