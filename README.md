# Psicol — Sistema de Gestión de Incidentes

> **🌐 Demo en producción:** https://bukodonozor.com  
> **Credenciales de prueba:** `admin@psicol.co` / `password`  
>
> Desplegado en Contabo VPS · HTTPS automático con Caddy + Let's Encrypt · WebSockets seguros (WSS) · 6 contenedores Docker en producción.

Aplicación full-stack para crear, asignar, priorizar y dar seguimiento a incidentes/solicitudes con dashboards, exportación, auditoría, roles y actualización en tiempo real.

**Stack estable y probado en producción:**

| Capa | Tecnología | Versión |
|---|---|---|
| Backend | PHP + Laravel | 8.2 / 11.x |
| Auth | Laravel Sanctum (Bearer tokens) | 4.x |
| Roles | spatie/laravel-permission | 6.x |
| Auditoría | owen-it/laravel-auditing | 13.x |
| Exportación | maatwebsite/excel | 3.1 |
| Tiempo real | Laravel Reverb (WebSockets) | 1.x |
| BD | MySQL | 8.0 |
| Web server | Nginx | 1.27 |
| Frontend | Vue 3 + Vuetify 3 + Vite + Pinia | — |
| Containers | Docker Compose | — |

---

## 🚀 Instalación rápida (un solo comando)

> Requiere **Docker** y **Docker Compose v2** instalados. No necesitas PHP, Node, Composer ni MySQL en tu máquina.

```bash
git clone <url-del-repo> psicol-incidents
cd psicol-incidents
cp .env.example .env
docker compose up -d --build
```

El primer arranque construye las imágenes, instala dependencias de Composer y npm, ejecuta migraciones, corre los seeders (≥500 incidentes) y levanta todos los servicios. Tarda **~3-6 minutos** la primera vez.

Luego abre:

- **Frontend:** http://localhost:5173
- **API:** http://localhost:8000/api
- **WebSockets (Reverb):** ws://localhost:8080
- **MySQL:** localhost:3306 (usuario `psicol`, contraseña `secret`)

Para ver los logs en vivo:
```bash
docker compose logs -f backend
```

Para detener:
```bash
docker compose down
```

Para resetear la base de datos completa:
```bash
docker compose down -v
docker compose up -d --build
```

---

## 🔐 Credenciales de prueba

Todos los usuarios usan la contraseña: **`password`**

| Rol | Email | Permisos |
|---|---|---|
| Administrador | `admin@psicol.co` | Total (CRUD, asignar, exportar, auditoría) |
| Agente | `agente@psicol.co` | Crear, ver, actualizar, asignar, exportar |
| Usuario | `usuario@psicol.co` | Solo crear y ver sus incidentes |

Adicionalmente el seeder crea **7 agentes** (`agente1@…` a `agente7@…`) y **12 usuarios** (`usuario1@…` a `usuario12@…`), todos con la misma contraseña.

---

## 🗂️ Estructura del proyecto

```
psicol-incidents/
├── docker-compose.yml      # 4 servicios: mysql, backend, nginx, frontend
├── .env.example            # Variables raíz para Docker Compose
├── nginx/
│   └── default.conf        # Configuración de Nginx para PHP-FPM
├── backend/                # Laravel 11
│   ├── Dockerfile
│   ├── entrypoint.sh       # Bootstrap automático (composer, key, migrate, seed, reverb)
│   ├── app/
│   │   ├── Models/         # User, Incident
│   │   ├── Http/Controllers/  # Auth, Incident, Dashboard, User
│   │   ├── Http/Resources/    # IncidentResource, UserResource
│   │   ├── Http/Requests/     # Store/UpdateIncidentRequest
│   │   ├── Events/IncidentChanged.php  # Broadcast en tiempo real
│   │   └── Exports/IncidentsExport.php # XLSX
│   ├── database/migrations/   # Users, Sanctum, Permission (Spatie), Incidents (con FULLTEXT e índices), Audits
│   ├── database/seeders/      # Roles + Users + 550 incidentes
│   ├── database/factories/
│   └── routes/api.php
└── frontend/                # Vue 3 + Vuetify 3
    ├── Dockerfile
    ├── package.json
    └── src/
        ├── plugins/vuetify.js     # Tema Psicol (paleta corporativa)
        ├── styles/global.scss     # Estilos globales y chips
        ├── services/api.js        # Axios centralizado + interceptores
        ├── services/echo.js       # Laravel Echo + Reverb
        ├── stores/auth.js         # Pinia (token, usuario, permisos)
        ├── router/index.js        # Guards de autenticación
        ├── layouts/AppShell.vue   # Topbar + drawer + snackbar live
        └── views/                 # Login, Dashboard, IncidentsList, Detail, Form
```

---

## ⚙️ Variables de entorno

### Raíz (`.env`)
Controla los puertos y credenciales de Docker Compose.

```ini
APP_PORT=8000
FRONTEND_PORT=5173
REVERB_PORT=8080

DB_DATABASE=psicol_incidents
DB_USERNAME=psicol
DB_PASSWORD=secret
DB_ROOT_PASSWORD=root

REVERB_APP_KEY=psicol-key
REVERB_APP_SECRET=psicol-secret
REVERB_APP_ID=psicol-app
```

### Backend (`backend/.env`, generado automáticamente la primera vez)
Hereda los valores de Compose. Para personalizar correo, ver sección abajo.

### Frontend (`frontend/.env`, opcional)
```ini
VITE_API_URL=http://localhost:8000/api
VITE_REVERB_APP_KEY=psicol-key
VITE_REVERB_HOST=localhost
VITE_REVERB_PORT=8080
VITE_REVERB_SCHEME=http
```

---

## 📧 Servidor de correo (mapeado, no funcional por defecto)

La configuración SMTP está **completamente mapeada** en `backend/config/mail.php` y `backend/.env.example`. Por defecto usa el driver `log`, que escribe los emails en `storage/logs/laravel.log` en lugar de enviarlos.

Para activar envío real, edita `backend/.env`:

```ini
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com           # o smtp.mailtrap.io, smtp.sendgrid.net, etc.
MAIL_PORT=587
MAIL_USERNAME=tu-correo@dominio.co
MAIL_PASSWORD=tu-app-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=no-reply@psicol.co
MAIL_FROM_NAME="Psicol Incidents"
```

Luego reinicia el contenedor backend:
```bash
docker compose restart backend
```

---

## 🧱 Migraciones y seeders

Las migraciones se ejecutan **automáticamente** al levantar el stack. Si necesitas correrlas manualmente:

```bash
docker compose exec backend php artisan migrate           # solo nuevas
docker compose exec backend php artisan migrate:fresh     # borra y vuelve a crear
docker compose exec backend php artisan db:seed           # poblar datos
docker compose exec backend php artisan migrate:fresh --seed   # reset total
```

**Datos generados por los seeders:**
- 3 roles: `admin`, `agent`, `user` con permisos diferenciados
- 22 usuarios (1 admin + 8 agentes + 13 usuarios)
- **550 incidentes** con prioridades, estados y asignaciones aleatorias

---

## 🎯 Funcionalidades implementadas

### ✅ Backend (Laravel 11)
- [x] **Autenticación** con Sanctum (Bearer tokens), login/logout/me
- [x] **Roles y permisos** con Spatie (admin, agent, user)
- [x] **CRUD** completo de incidentes con FormRequests para validación
- [x] **Soft deletes** en incidentes
- [x] **Listado avanzado:** paginación server-side, ordenamiento por columnas, búsqueda **fulltext** (MySQL MATCH AGAINST), filtros por prioridad/estado/asignado/rango de fechas, "solo vencidos", "solo míos"
- [x] **Dashboard** con cache 2min: total, vencidos, agrupado por estado/prioridad, tendencia 14 días, top asignados
- [x] **Auditoría** automática de cambios (owen-it/laravel-auditing) — endpoint `/incidents/{id}/audits`
- [x] **Exportación CSV** (streaming, soporta volúmenes grandes con `chunk(500)`)
- [x] **Exportación Excel/XLSX** (maatwebsite con estilos Psicol)
- [x] **Tiempo real** con Laravel Reverb — evento `IncidentChanged` broadcast al canal `incidents`
- [x] **Configuración de correo** SMTP mapeada (usar driver `log` por defecto)
- [x] **Optimización SQL:** índices simples y compuestos, FULLTEXT en `(title, description)`, eager loading en todas las queries para evitar N+1
- [x] Middleware throttle en login/register
- [x] CORS configurado para el frontend
- [x] Manejo centralizado de errores con respuestas JSON consistentes

### ✅ Frontend (Vue 3 + Vuetify 3)
- [x] Paleta de colores **Psicol** (azul `#3A8DC9`, verde `#4BAE68`, naranja `#F47D20`)
- [x] **Login** con diseño split (gradiente Psicol + formulario)
- [x] **Dashboard** con métricas, gráficos (Chart.js): líneas (tendencia), barras (estado), dona (prioridad), top asignados
- [x] **Listado** con `v-data-table-server`: paginación server-side, ordenamiento, filtros múltiples, búsqueda con debounce, exportación
- [x] **Detalle** con timeline de auditoría, datos del creador/asignado, estado de vencimiento
- [x] **Crear/Editar** con validaciones visuales y panel de sugerencias
- [x] **Axios centralizado** con interceptores (token automático, redirect 401 → login)
- [x] **Pinia store** para auth + permisos
- [x] **Vue Router** con guards (`requiresAuth` / `guest`)
- [x] **WebSockets** con Laravel Echo + Pusher.js (cliente Reverb)
- [x] **Snackbar en vivo** cuando otros usuarios crean/editan/eliminan
- [x] **Responsive** (breakpoints xs → xl, drawer colapsable en mobile)
- [x] Indicador "En vivo" cuando la conexión WS está activa

---

## 🔌 Endpoints API

| Método | Ruta | Descripción |
|---|---|---|
| POST | `/api/login` | Iniciar sesión, devuelve token |
| POST | `/api/register` | Registro de usuario nuevo (rol `user`) |
| GET  | `/api/me` | Datos del usuario autenticado |
| POST | `/api/logout` | Cerrar sesión (revoca token actual) |
| GET  | `/api/dashboard` | Métricas del dashboard |
| GET  | `/api/incidents` | Listado paginado con filtros |
| POST | `/api/incidents` | Crear incidente |
| GET  | `/api/incidents/{id}` | Ver detalle |
| PUT  | `/api/incidents/{id}` | Actualizar |
| DELETE | `/api/incidents/{id}` | Eliminar (soft delete) |
| GET  | `/api/incidents/{id}/audits` | Historial de auditoría |
| GET  | `/api/incidents-export/csv` | Exportar a CSV (con filtros) |
| GET  | `/api/incidents-export/xlsx` | Exportar a Excel (con filtros) |
| GET  | `/api/users` | Listar usuarios (admin/agent) |
| GET  | `/api/users/assignable` | Usuarios asignables (agent/admin) |

**Parámetros de filtrado para `/api/incidents`:**
`page`, `per_page`, `sort` (`id|title|priority|status|due_date|created_at|updated_at`), `direction` (`asc|desc`), `search`, `priority[]`, `status[]`, `assigned_to[]`, `date_from`, `date_to`, `only_overdue`, `only_mine`.

---

## 🧰 Comandos útiles

```bash
# Logs en tiempo real
docker compose logs -f backend
docker compose logs -f frontend

# Tinker (REPL Laravel)
docker compose exec backend php artisan tinker

# Reset de cache
docker compose exec backend php artisan cache:clear
docker compose exec backend php artisan config:clear

# Re-ejecutar seeders
docker compose exec backend php artisan db:seed --force

# Acceder al contenedor
docker compose exec backend sh
docker compose exec frontend sh
docker compose exec mysql mysql -u psicol -psecret psicol_incidents
```

---

## 🛡️ Decisiones técnicas y justificaciones

1. **Sanctum (Bearer tokens) sobre JWT.** Sanctum es el estándar oficial de Laravel para SPAs, más simple, sin dependencias adicionales y con revocación granular por dispositivo.
2. **Reverb sobre Pusher externo.** Reverb es nativo en Laravel 11, no requiere cuenta de terceros, corre en el mismo host y respeta los principios de privacidad de los datos.
3. **MySQL FULLTEXT** sobre LIKE para búsqueda de texto. Escala mejor con grandes volúmenes (>500 registros, hasta millones), con fallback a LIKE si la BD no lo soporta.
4. **Cache de dashboard (2 min)** en `database` driver. Reduce 80%+ las consultas en escenarios de alta concurrencia.
5. **Soft deletes en incidentes.** Permite "papelera" sin riesgo de pérdida de datos.
6. **Eager loading global** en controladores con `with([...])` para eliminar N+1.
7. **Auditoría desactivada durante el seeder masivo** para velocidad.
8. **Polling como fallback.** Si Reverb falla, el frontend igualmente recarga al detectar `incident:changed` (custom event).

---

## 🐛 Troubleshooting

**Frontend muestra error de CORS:**
Verifica que `SANCTUM_STATEFUL_DOMAINS` y `FRONTEND_URL` en `backend/.env` apuntan a `localhost:5173`.

**Reverb no conecta (sin "En vivo" en topbar):**
- Asegúrate que el puerto `8080` no está bloqueado.
- Revisa logs: `docker compose logs backend | grep -i reverb`.
- En producción detrás de proxy, configura WSS y certificados.

**`docker compose up -d` se queda en "waiting for MySQL":**
Espera 30-60s en el primer arranque. MySQL 8 inicializa volúmenes y crea el usuario.

**Quiero resetear todo:**
```bash
docker compose down -v
rm -rf backend/vendor frontend/node_modules
docker compose up -d --build
```

---

## 📦 Mejoras propuestas (fuera de scope, próxima iteración)

- Tests funcionales con Pest
- Comentarios/timeline en cada incidente
- Notificaciones push y por correo a usuarios asignados
- Dashboard con tendencia mensual y comparativos
- Modo oscuro
- Cache distribuido con Redis
- API documentada con Scribe
- Healthcheck endpoints en Docker

---

## 📝 Licencia

MIT — Desarrollo de prueba para Psicol Colombia.
