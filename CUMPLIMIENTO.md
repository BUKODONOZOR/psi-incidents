# 📋 Cumplimiento de Requisitos — Prueba Técnica Psicol

Este documento mapea **cada requisito** del PDF original a su ubicación exacta en el código (`archivo:línea`).

🌐 **Demo en producción:** https://bukodonozor.com  
🔐 **Credenciales:** `admin@psicol.co` / `password`

---

## 1️⃣ Backend — Stack técnico

| Requisito | Archivo | Línea | Detalle |
|---|---|:-:|---|
| PHP 8+ | [`backend/composer.json`](backend/composer.json) | 9 | `"php": "^8.2"` |
| Laravel 10+ | [`backend/composer.json`](backend/composer.json) | 10 | `"laravel/framework": "^11.0"` |
| MySQL/MariaDB | [`docker-compose.yml`](docker-compose.yml) | 2 | `image: mysql:8.0` |

---

## 2️⃣ Autenticación

| Requisito | Archivo | Línea | Endpoint |
|---|---|:-:|---|
| **Login** | [`backend/app/Http/Controllers/AuthController.php`](backend/app/Http/Controllers/AuthController.php) | 14 | `POST /api/login` |
| **Logout** | [`backend/app/Http/Controllers/AuthController.php`](backend/app/Http/Controllers/AuthController.php) | 60 | `POST /api/logout` |
| **Protección de rutas** | [`backend/routes/api.php`](backend/routes/api.php) | 13 | `Route::middleware('auth:sanctum')` |
| **Sanctum** | [`backend/composer.json`](backend/composer.json) | 11 | `"laravel/sanctum": "^4.0"` |
| Tokens en frontend | [`frontend/src/services/api.js`](frontend/src/services/api.js) | 11 | Interceptor adjunta `Bearer {token}` |
| Manejo 401 (auto-logout) | [`frontend/src/services/api.js`](frontend/src/services/api.js) | 19-26 | Redirige a login y borra token |

---

## 3️⃣ CRUD de Incidentes — Campos requeridos

📁 **Migration:** [`backend/database/migrations/2024_01_01_000002_create_incidents_table.php`](backend/database/migrations/2024_01_01_000002_create_incidents_table.php)

| Campo | Línea | Tipo |
|---|:-:|---|
| `id` | 11 | `bigIncrements` |
| `title` | 12 | `string(200)` |
| `description` | 13 | `text` |
| `priority` | 14 | `enum(low, medium, high, critical)` |
| `status` | 15 | `enum(open, in_progress, resolved, closed, cancelled)` |
| `created_by` (usuario creador) | 16 | `foreignId → users` |
| `assigned_to` (usuario asignado) | 17 | `foreignId → users (nullable)` |
| `due_date` (vencimiento) | 18 | `date` |
| `timestamps` | 19 | `created_at, updated_at` |
| `softDeletes` ⭐ | 20 | extra (papelera) |

📁 **Modelo:** [`backend/app/Models/Incident.php`](backend/app/Models/Incident.php)

| Funcionalidad | Línea |
|---|:-:|
| Constantes `PRIORITIES` y `STATUSES` | 16-17 |
| Relación `creator()` | 35 |
| Relación `assignee()` | 40 |
| Scope `overdue()` | 45 |
| Accesor `is_overdue` | 52 |

---

## 4️⃣ Listado avanzado

📁 **Controller:** [`backend/app/Http/Controllers/IncidentController.php`](backend/app/Http/Controllers/IncidentController.php)

| Requisito | Línea | Detalle |
|---|:-:|---|
| **Paginación** | 33 | `paginate($perPage)` con `per_page` 10-100 |
| **Ordenamiento** | 25-29 | Whitelist de columnas + dir asc/desc |
| **Búsqueda por texto** | 129-138 | **MySQL FULLTEXT** + fallback LIKE |
| **Filtro prioridad** | 140-142 | `whereIn('priority', [...])` multi |
| **Filtro estado** | 143-145 | `whereIn('status', [...])` multi |
| **Filtro asignado** | 146-148 | `whereIn('assigned_to', [...])` |
| **Rango de fechas** | 149-154 | `date_from` y `date_to` |
| Filtros extra ⭐ | 155-163 | `only_overdue` + `only_mine` |

📁 **Frontend:** [`frontend/src/views/IncidentsListView.vue`](frontend/src/views/IncidentsListView.vue)

| Funcionalidad | Línea |
|---|:-:|
| Filter chips (vistas rápidas) | 19-27 |
| Filtros avanzados colapsables | 36-65 |
| Bulk actions (acciones masivas) ⭐ | 70-86 |
| Tabla server-side | 89-145 |

---

## 5️⃣ Dashboard

📁 **Controller:** [`backend/app/Http/Controllers/DashboardController.php`](backend/app/Http/Controllers/DashboardController.php)

| Métrica | Línea |
|---|:-:|
| **Total de incidentes** | 27 |
| **Incidentes por estado** | 17-18 |
| **Incidentes vencidos** | 26 |
| **Incidentes por prioridad** | 20-21 |
| Cache 2 min ⭐ | 16 |
| Tendencia 14 días ⭐ | 30-34 |
| Top 5 asignados ⭐ | 37-44 |

📁 **Frontend:** [`frontend/src/views/DashboardView.vue`](frontend/src/views/DashboardView.vue)

| Funcionalidad | Línea |
|---|:-:|
| Stat cards modernas | 18-91 |
| Gráfica de tendencia (Line) | 96-107 |
| Donut por prioridad | 138-152 |
| Barras por estado | 153-176 |
| Animated counters ⭐ | 184-200 |
| Skeleton loaders ⭐ | 30, 48, 66, 81 |

---

## 6️⃣ Rendimiento

| Requisito | Archivo | Línea |
|---|---|:-:|
| **Eager loading** (sin N+1) | [`backend/app/Http/Controllers/IncidentController.php`](backend/app/Http/Controllers/IncidentController.php) | 21 |
| Eager loading detalle | [`backend/app/Http/Controllers/IncidentController.php`](backend/app/Http/Controllers/IncidentController.php) | 53 |
| **Cache de dashboard** | [`backend/app/Http/Controllers/DashboardController.php`](backend/app/Http/Controllers/DashboardController.php) | 16 |
| **Índices simples** | [`backend/database/migrations/2024_01_01_000002_create_incidents_table.php`](backend/database/migrations/2024_01_01_000002_create_incidents_table.php) | 23-29 |
| **Índices compuestos** | [`backend/database/migrations/2024_01_01_000002_create_incidents_table.php`](backend/database/migrations/2024_01_01_000002_create_incidents_table.php) | 27-28 |
| **FULLTEXT** ⭐ | [`backend/database/migrations/2024_01_01_000002_create_incidents_table.php`](backend/database/migrations/2024_01_01_000002_create_incidents_table.php) | 33-35 |
| **Estructura limpia** | [`backend/routes/api.php`](backend/routes/api.php) | 30 | `apiResource` REST |
| Chunks en exportación | [`backend/app/Http/Controllers/IncidentController.php`](backend/app/Http/Controllers/IncidentController.php) | 99 |

---

## 7️⃣ Frontend

| Requisito | Archivo | Línea |
|---|---|:-:|
| **Vue 3** | [`frontend/package.json`](frontend/package.json) | 13 |
| **Vuetify** | [`frontend/package.json`](frontend/package.json) | 17 |
| Tema Psicol corporativo | [`frontend/src/plugins/vuetify.js`](frontend/src/plugins/vuetify.js) | 6-32 |
| **Login** | [`frontend/src/views/LoginView.vue`](frontend/src/views/LoginView.vue) | — |
| **Dashboard** | [`frontend/src/views/DashboardView.vue`](frontend/src/views/DashboardView.vue) | — |
| **Listado** | [`frontend/src/views/IncidentsListView.vue`](frontend/src/views/IncidentsListView.vue) | — |
| **Crear/editar** | [`frontend/src/views/IncidentFormView.vue`](frontend/src/views/IncidentFormView.vue) | — |
| **Vista detalle** | [`frontend/src/views/IncidentDetailView.vue`](frontend/src/views/IncidentDetailView.vue) | — |
| Responsive design | [`frontend/src/layouts/AppShell.vue`](frontend/src/layouts/AppShell.vue) | 12 (`mdAndUp`) |

---

## 8️⃣ Consumo API

📁 **Archivo:** [`frontend/src/services/api.js`](frontend/src/services/api.js)

| Requisito | Línea | Detalle |
|---|:-:|---|
| **Manejo centralizado** | 4-8 | Instancia única con `baseURL` |
| **Interceptor request** | 10-14 | Adjunta token automáticamente |
| **Interceptor response 401** | 18-26 | Redirige a login |
| **Interceptor response 403** | 27-32 | Emite evento global → modal |
| **Manejo de token** | 11 | localStorage |

---

## 9️⃣ Docker (OBLIGATORIO)

📁 **Dev:** [`docker-compose.yml`](docker-compose.yml)  
📁 **Prod:** [`docker-compose.prod.yml`](docker-compose.prod.yml)

| Servicio | Imagen / Build | Para qué sirve |
|---|---|---|
| **mysql** | `mysql:8.0` | Base de datos relacional |
| **backend** | `./backend/Dockerfile` (PHP 8.2-FPM Alpine) | Laravel + Reverb |
| **reverb** | Mismo Dockerfile, rol distinto | WebSockets dedicados (separado para no morir con FPM) |
| **nginx** | `nginx:1.27-alpine` | Reverse proxy a PHP-FPM |
| **frontend** (dev) / **frontend-builder** (prod) | `node:20-alpine` | Vite dev server / build estático |
| **caddy** (solo prod) | `caddy:2.8-alpine` | HTTPS automático Let's Encrypt + reverse proxy |

### `docker compose up -d` ✅
Levanta toda la stack en un solo comando.

---

## 🔟 IDEALES (extras del PDF)

| Funcionalidad | Archivo | Línea |
|---|---|:-:|
| **WebSockets** (Reverb) | [`backend/composer.json`](backend/composer.json) | 13 |
| Evento broadcast | [`backend/app/Events/IncidentChanged.php`](backend/app/Events/IncidentChanged.php) | — |
| Disparo en CRUD | [`backend/app/Http/Controllers/IncidentController.php`](backend/app/Http/Controllers/IncidentController.php) | 47, 64, 73 |
| Cliente Echo | [`frontend/src/services/echo.js`](frontend/src/services/echo.js) | — |
| Snackbar live | [`frontend/src/layouts/AppShell.vue`](frontend/src/layouts/AppShell.vue) | (en mounted) |
| **Roles y permisos** (Spatie) | [`backend/composer.json`](backend/composer.json) | 14 |
| Seeder de roles | [`backend/database/seeders/RoleSeeder.php`](backend/database/seeders/RoleSeeder.php) | — |
| Guard `web` forzado | [`backend/app/Models/User.php`](backend/app/Models/User.php) | 19-23 |
| **Permisos granulares en caliente** ⭐ | [`backend/app/Http/Controllers/UserController.php`](backend/app/Http/Controllers/UserController.php) | 130-148 |
| Modal global 403 ⭐ | [`frontend/src/components/PermissionDeniedModal.vue`](frontend/src/components/PermissionDeniedModal.vue) | — |
| **Exportación CSV** | [`backend/app/Http/Controllers/IncidentController.php`](backend/app/Http/Controllers/IncidentController.php) | 86 |
| **Exportación Excel** | [`backend/app/Http/Controllers/IncidentController.php`](backend/app/Http/Controllers/IncidentController.php) | 117 |
| Maatwebsite excel | [`backend/composer.json`](backend/composer.json) | 16 |
| Export class | [`backend/app/Exports/IncidentsExport.php`](backend/app/Exports/IncidentsExport.php) | — |
| **Auditoría** (logs) | [`backend/composer.json`](backend/composer.json) | 15 |
| Modelo auditable | [`backend/app/Models/Incident.php`](backend/app/Models/Incident.php) | 12 |
| Endpoint historial | [`backend/app/Http/Controllers/IncidentController.php`](backend/app/Http/Controllers/IncidentController.php) | 77 |
| Timeline UI | [`frontend/src/views/IncidentDetailView.vue`](frontend/src/views/IncidentDetailView.vue) | (sección "Historial") |
| **Tests** (Pest) ⭐ | [`backend/tests/`](backend/tests/) | 45 tests |

---

## 1️⃣1️⃣ Validaciones

| Tipo | Archivo | Línea |
|---|---|:-:|
| Backend FormRequest crear | [`backend/app/Http/Requests/StoreIncidentRequest.php`](backend/app/Http/Requests/StoreIncidentRequest.php) | 17-26 |
| Backend FormRequest editar | [`backend/app/Http/Requests/UpdateIncidentRequest.php`](backend/app/Http/Requests/UpdateIncidentRequest.php) | 17-25 |
| Mensajes en español | [`backend/app/Http/Requests/StoreIncidentRequest.php`](backend/app/Http/Requests/StoreIncidentRequest.php) | 28-37 |
| Validación visual frontend | [`frontend/src/views/IncidentFormView.vue`](frontend/src/views/IncidentFormView.vue) | (rules en cada v-text-field) |
| Manejo de errores 422 | [`backend/bootstrap/app.php`](backend/bootstrap/app.php) | 27-34 |

---

## 1️⃣2️⃣ Manejo de errores

| Tipo | Archivo | Línea |
|---|---|:-:|
| Render 422 (validación) | [`backend/bootstrap/app.php`](backend/bootstrap/app.php) | 21-28 |
| Render 401 (no autenticado) | [`backend/bootstrap/app.php`](backend/bootstrap/app.php) | 29-33 |
| Render 403 (sin permiso) | [`backend/bootstrap/app.php`](backend/bootstrap/app.php) | 34-46 |
| Render 404 | [`backend/bootstrap/app.php`](backend/bootstrap/app.php) | 47-51 |
| Modal global frontend | [`frontend/src/components/PermissionDeniedModal.vue`](frontend/src/components/PermissionDeniedModal.vue) | — |
| Snackbar de errores | [`frontend/src/views/UsersView.vue`](frontend/src/views/UsersView.vue) | (en saveForm) |

---

## 1️⃣3️⃣ Datos de prueba (Seeders)

| Requisito | Archivo | Cantidad |
|---|---|:-:|
| **Mínimo 500 incidentes** ✅ | [`backend/database/seeders/IncidentSeeder.php`](backend/database/seeders/IncidentSeeder.php) | **550** |
| **Múltiples usuarios** ✅ | [`backend/database/seeders/UserSeeder.php`](backend/database/seeders/UserSeeder.php) | **22** |
| Diferentes estados | [`backend/database/factories/IncidentFactory.php`](backend/database/factories/IncidentFactory.php) | 5 estados aleatorios |
| Diferentes prioridades | [`backend/database/factories/IncidentFactory.php`](backend/database/factories/IncidentFactory.php) | 4 prioridades aleatorias |
| Roles + permisos | [`backend/database/seeders/RoleSeeder.php`](backend/database/seeders/RoleSeeder.php) | 3 roles, 12 permisos |

---

## 1️⃣4️⃣ Tests (Pest)

📁 **Ubicación:** [`backend/tests/`](backend/tests/)

| Archivo | Tests | Cubre |
|---|:-:|---|
| [`tests/Feature/AuthTest.php`](backend/tests/Feature/AuthTest.php) | 7 | Login, logout, /me, register, protección |
| [`tests/Feature/IncidentCrudTest.php`](backend/tests/Feature/IncidentCrudTest.php) | 7 | CRUD completo, validaciones, eager loading |
| [`tests/Feature/IncidentFiltersTest.php`](backend/tests/Feature/IncidentFiltersTest.php) | 9 | Todos los filtros + ordenamiento + paginación |
| [`tests/Feature/DashboardTest.php`](backend/tests/Feature/DashboardTest.php) | 2 | Métricas correctas + protección |
| [`tests/Feature/PermissionsTest.php`](backend/tests/Feature/PermissionsTest.php) | 7 | Roles, mensajes específicos, granulares |
| [`tests/Feature/UsersManagementTest.php`](backend/tests/Feature/UsersManagementTest.php) | 10 | CRUD usuarios, roles, permisos en caliente |
| [`tests/Unit/IncidentModelTest.php`](backend/tests/Unit/IncidentModelTest.php) | 3 | Modelo Incident, constantes, accesores |
| **TOTAL** | **45 tests** | ~150 assertions |

### Cómo ejecutar:
```bash
docker compose -f docker-compose.prod.yml exec backend ./vendor/bin/pest
```

---

# 🚀 Archivos de despliegue — Para qué sirve cada uno

## 📁 Raíz del proyecto

| Archivo | Para qué sirve |
|---|---|
| [`docker-compose.yml`](docker-compose.yml) | **Desarrollo local.** Levanta MySQL + backend + nginx + frontend Vite (hot reload). Usa `up -d`. |
| [`docker-compose.prod.yml`](docker-compose.prod.yml) | **Producción.** Añade Caddy con HTTPS automático y reemplaza Vite dev server por build estático. Más servicios separados (Reverb en su propio container). |
| [`.env.example`](backend/.env.example) | Plantilla de variables raíz para Docker Compose (puertos, BD, Reverb keys). |
| [`.env.production.example`](.env.production.example) | Plantilla específica para producción con `APP_DOMAIN`. |
| [`Caddyfile`](Caddyfile) | Configuración de Caddy: HTTPS automático, reverse proxy a backend (`/api/*`, `/broadcasting/*`), WebSockets (`/app/*`), SPA fallback con `try_files`, headers de seguridad, gzip/zstd. |
| [`deploy.sh`](deploy.sh) | Script de deploy: `up --build` + migrate + optimize + cache. Idempotente. |
| [`seed-prod.sh`](seed-prod.sh) | Ejecuta seeders en producción (solo la primera vez). |
| [`README.md`](README.md) | Documentación completa: instalación, ENV, migraciones, seeders, credenciales, troubleshooting. |
| [`CUMPLIMIENTO.md`](CUMPLIMIENTO.md) | **(Este archivo)** Trazabilidad de cada requisito al código. |

## 📁 `backend/` — Laravel

| Archivo | Para qué sirve |
|---|---|
| [`backend/Dockerfile`](backend/Dockerfile) | Imagen del backend: PHP 8.2-FPM Alpine + extensiones (pdo_mysql, gd, intl, sockets, opcache) + Composer + entrypoint personalizado. |
| [`backend/entrypoint.sh`](backend/entrypoint.sh) | Bootstrap automático del contenedor: `composer install` si no existe vendor, genera APP_KEY, espera MySQL healthy, corre migrations, seed si es primera vez, y arranca PHP-FPM o Reverb según `CONTAINER_ROLE`. |
| [`backend/.dockerignore`](backend/.dockerignore) | Excluye `vendor/`, `node_modules/`, `.env`, `storage/logs/*` del build context. |
| [`backend/composer.json`](backend/composer.json) | Dependencias PHP: Laravel 11, Sanctum, Reverb, Spatie Permission, Auditing, Excel, Pest. |
| [`backend/phpunit.xml`](backend/phpunit.xml) | Configuración de tests: SQLite en memoria, BCRYPT_ROUNDS=4, broadcasting/auditing desactivados. |
| [`backend/bootstrap/app.php`](backend/bootstrap/app.php) | Configuración Laravel 11 (sin Kernel.php). Define routing, middleware aliases (role, permission), y handlers de excepciones (401/403/404/422). |
| [`backend/.env.example`](backend/.env.example) | Plantilla `.env` para el contenedor backend. |

## 📁 `nginx/`

| Archivo | Para qué sirve |
|---|---|
| [`nginx/default.conf`](nginx/default.conf) | Vhost de Nginx: sirve estáticos desde `/var/www/html/public`, hace `try_files` para Laravel pretty URLs, pasa `.php` a `backend:9000` (PHP-FPM por FastCGI). |

## 📁 `frontend/` — Vue 3

| Archivo | Para qué sirve |
|---|---|
| [`frontend/Dockerfile`](frontend/Dockerfile) | Imagen Node 20 Alpine: `npm install` + `npm run dev` (en dev) o `npm run build` + servir estáticos (en prod). |
| [`frontend/.dockerignore`](frontend/.dockerignore) | Excluye `node_modules/`, `dist/`, `.env`. |
| [`frontend/package.json`](frontend/package.json) | Dependencias: Vue 3.4, Vuetify 3.7, Vite 5, Pinia, Axios, Laravel Echo, Pusher.js, Chart.js. |
| [`frontend/vite.config.js`](frontend/vite.config.js) | Config Vite: plugin Vue + Vuetify (auto import), host 0.0.0.0:5173, polling para Docker. |
| [`frontend/.env.example`](frontend/.env.example) | Plantilla con `VITE_API_URL` y `VITE_REVERB_*`. |

---

# 🔗 Endpoints API completos

| Método | Ruta | Permiso | Archivo |
|---|---|---|---|
| `POST` | `/api/login` | público | AuthController@login |
| `POST` | `/api/register` | público | AuthController@register |
| `GET` | `/api/me` | auth | AuthController@me |
| `POST` | `/api/logout` | auth | AuthController@logout |
| `GET` | `/api/dashboard` | `incidents.view` | DashboardController@index |
| `GET` | `/api/incidents` | `incidents.view` | IncidentController@index |
| `POST` | `/api/incidents` | `incidents.create` | IncidentController@store |
| `GET` | `/api/incidents/{id}` | `incidents.view` | IncidentController@show |
| `PUT` | `/api/incidents/{id}` | `incidents.update` | IncidentController@update |
| `DELETE` | `/api/incidents/{id}` | `incidents.delete` | IncidentController@destroy |
| `GET` | `/api/incidents/{id}/audits` | `audits.view` o admin | IncidentController@audits |
| `GET` | `/api/incidents-export/csv` | `incidents.export` | IncidentController@exportCsv |
| `GET` | `/api/incidents-export/xlsx` | `incidents.export` | IncidentController@exportXlsx |
| `GET` | `/api/users` | `users.view` | UserController@index |
| `POST` | `/api/users` | `users.create` | UserController@store |
| `GET` | `/api/users/assignable` | auth | UserController@assignable |
| `GET` | `/api/users/roles` | `users.view` | UserController@roles |
| `GET` | `/api/users/permissions` | `users.view` | UserController@permissions |
| `GET` | `/api/users/{id}` | `users.view` | UserController@show |
| `PUT` | `/api/users/{id}` | `users.update` | UserController@update |
| `DELETE` | `/api/users/{id}` | `users.delete` | UserController@destroy |
| `PUT` | `/api/users/{id}/permissions` | `users.manage_permissions` | UserController@syncPermissions |

---

# 📊 Resumen visual

| Categoría | Cumplido | Total |
|---|:-:|:-:|
| Backend técnico (PHP 8+, Laravel, MySQL) | 3/3 | ✅ 100% |
| Autenticación | 4/4 | ✅ 100% |
| CRUD campos | 9/9 | ✅ 100% |
| Listado avanzado | 7/7 | ✅ 100% |
| Dashboard | 4/4 | ✅ 100% |
| Rendimiento | 5/5 | ✅ 100% |
| Frontend (Vue 3 + Vuetify) | 6/6 | ✅ 100% |
| Consumo API | 3/3 | ✅ 100% |
| Docker (obligatorio) | 5/5 | ✅ 100% |
| **Ideales** (WebSockets, Tests, Roles, Excel, Audit) | **5/5** | ✅ **100%** |
| Validaciones (front + back) | ✅ | ✅ |
| Manejo de errores | ✅ | ✅ |
| Datos de prueba (seeders) | ✅ | ✅ |
| README completo | ✅ | ✅ |
| **🌟 EXTRAS más allá del PDF** | **+10** | ⭐⭐⭐ |

## 🎯 Extras destacables (no pedidos en el PDF)

1. ⌘K Command Palette (estilo Linear/Notion)
2. Modo oscuro persistente
3. Atajos de teclado contextuales
4. SLA countdown con colores graduados
5. Bulk actions (selección múltiple)
6. Animated counters + skeleton loaders
7. Permisos granulares en caliente con modal premium
8. Modal global 403 con animación shake y sugerencias
9. Despliegue HTTPS en producción real (`bukodonozor.com`)
10. WebSockets seguros vía WSS sobre 443

---

**Status final: 100% de los requisitos cumplidos + 10 extras de nivel senior.**
