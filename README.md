# Magic Invitations

Plataforma de invitaciones digitales interactivas, personalizables y administrables, pensada para compartirse principalmente por WhatsApp y optimizada para dispositivos móviles.

> **Estado actual: fase EVENT-01 (backend de eventos).** Existen la fundación técnica de CORE-01, la autenticación y autorización de CORE-02 y el backend JSON de administración de eventos (sin vistas todavía; ver [docs/EVENT-01.md](docs/EVENT-01.md)). Invitados, confirmaciones, publicación y gestión de usuarios no están implementados.

## Stack tecnológico

Versiones realmente instaladas al cierre de CORE-01:

| Capa | Tecnología |
| --- | --- |
| Backend | PHP 8.4, Laravel 13.47, inertiajs/inertia-laravel 3.8 |
| Frontend | Vue 3.5, TypeScript 6.0, @inertiajs/vue3 3.11, Pinia 4.1 |
| Estilos | Tailwind CSS 4.3 (@tailwindcss/vite), fuentes autoalojadas vía `laravel-vite-plugin/fonts` |
| Build | Vite 8.4, laravel-vite-plugin 3.2, @vitejs/plugin-vue 6.1, vue-tsc 3.4 |
| Iconos | @lucide/vue |
| Pruebas | Pest 5.4 + pest-plugin-laravel |
| Herramientas | Laravel Boost, Laravel Pint |

Dependencias instaladas pero **sin uso todavía** (reservadas para fases posteriores y que deberán cargarse bajo demanda con `import()` dinámico): `three`, `@tresjs/core`, `@tresjs/cientos`, `pixi.js`, `@mediapipe/tasks-vision`, `gsap`, `howler`, `canvas-confetti`, `@vueuse/core`.

## Requisitos locales

- Windows con [Laravel Herd](https://herd.laravel.com) (PHP 8.4)
- Composer 2.9+
- Node.js 24+ y npm 11+
- MySQL 8.0

## Instalación

```powershell
git clone https://github.com/GclSiv/magic-invitations.git
cd magic-invitations
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Crear la base de datos `magic_invitations` en MySQL, ajustar `DB_USERNAME`/`DB_PASSWORD` en `.env` y luego:

```powershell
php artisan migrate
npm install
npm run build
```

## Uso con Laravel Herd

Con el directorio dentro de la carpeta de sitios de Herd, la aplicación queda disponible en `http://magic-invitations.test`. Herd sirve PHP; no es necesario `php artisan serve`.

Para desarrollo de frontend con recarga en caliente:

```powershell
npm run dev
```

## Configuración general

Variables relevantes en `.env` (ver `.env.example`):

```dotenv
APP_NAME="Magic Invitations"
APP_URL=http://magic-invitations.test
APP_LOCALE=es
APP_FALLBACK_LOCALE=es
```

- **Idioma:** el atributo `lang` del HTML sigue a `APP_LOCALE`.
- **Fechas y zonas horarias:** la aplicación almacena y procesa todas las fechas en **UTC** (`config/app.php` → `timezone`). Cada evento tendrá, cuando exista el módulo correspondiente, su propia zona horaria IANA (el primero usará `America/Mexico_City`), que se usará solo para presentar fechas a los invitados. No se debe cambiar la zona horaria global por evento.
- **Variables `VITE_*`:** se incrustan en el bundle público. Nunca deben contener secretos ni datos privados.

## Comandos de desarrollo

| Comando | Descripción |
| --- | --- |
| `npm run dev` | Servidor de Vite con HMR |
| `npm run build` | Build de producción en `public/build` |
| `npm run type-check` | Verificación de tipos con `vue-tsc --noEmit` |
| `vendor/bin/pint --dirty` | Formato de código PHP |
| `php artisan route:list` | Listado de rutas |
| `php artisan magic:create-super-admin` | Crea interactivamente una cuenta nueva de superadministrador |

## Autenticación y autorización (CORE-02)

### Acceso administrativo

- Sesiones con el guard `web` de Laravel (sin JWT ni tokens personales). No existe registro público.
- Rutas: `GET /login`, `POST /login`, `POST /logout` (nunca por GET), `GET /admin` (`admin.dashboard`).
- El correo se normaliza (minúsculas, sin espacios) al guardar, iniciar sesión y recuperar contraseña.
- Tras un acceso correcto se regenera la sesión y se registra `last_login_at`. Las credenciales incorrectas, los correos inexistentes y las cuentas inactivas reciben el mismo mensaje genérico.
- Límite de **5 intentos fallidos por minuto** por combinación de correo e IP; un acceso correcto limpia el contador.
- El cierre de sesión invalida la sesión, regenera el token CSRF y redirige a `/login`.
- El middleware `EnsureAccountIsActive` revisa en cada solicitud administrativa que la cuenta siga activa; si no, cierra la sesión (incluida la de "recordar sesión") y redirige al login con un aviso genérico. `auth.session` cierra las sesiones cuya contraseña cambió.

### Roles y capacidades

Roles globales (`App\Enums\UserRole`, columna `users.role`): `super_admin`, `organizer`, `collaborator`, `receptionist`. Las cuentas existentes y las creadas sin rol explícito reciben `collaborator`, que no concede acceso administrativo. `role`, `is_active` y `last_login_at` no son asignables masivamente.

Capacidades (Gates definidos en `AppServiceProvider` a partir de `App\Enums\Ability`; todas exigen cuenta activa y no se usa `Gate::before`):

| Capacidad | super_admin | organizer | collaborator | receptionist |
| --- | --- | --- | --- | --- |
| `access-admin` | ✔ | ✔ | — | — |
| `manage-platform` | ✔ | — | — | — |
| `manage-own-events` | ✔ | ✔ | — | — |
| `collaborate-on-events` | ✔ | — | — | — |
| `validate-event-passes` | ✔ | — | — | — |

Colaboración y recepción dependerán de asignaciones por evento que todavía no existen; hasta entonces no reciben permisos efectivos. Un usuario autenticado sin `access-admin` recibe una página 403 con opción de cerrar sesión.

### Primer superadministrador

```powershell
php artisan magic:create-super-admin
```

Solicita nombre, correo, contraseña y confirmación (entradas ocultas; nunca como argumento). Valida la política de contraseñas, rechaza correos ya registrados (no modifica ni eleva cuentas existentes) y en producción pide confirmación explícita. No existen credenciales predeterminadas.

### Recuperación de contraseña

- Rutas: `GET|POST /forgot-password`, `GET /reset-password/{token}` (`password.reset`), `POST /reset-password`.
- Usa el Password Broker de Laravel: tokens con vencimiento de 60 minutos, de un solo uso, solo para cuentas activas y con respuesta pública idéntica exista o no la cuenta. Solicitudes limitadas (5/min por correo e IP, 20/min por IP).
- Política de contraseñas: mínimo 12 caracteres, frases permitidas y máximo 72 bytes con bcrypt (se rechaza en lugar de truncar en silencio).
- Al restablecer: se rota `remember_token`, se revocan las sesiones previas y se emite `PasswordReset`.
- **Correo pendiente:** en local `MAIL_MAILER=log` (los enlaces quedan en `storage/logs`). La configuración SMTP real queda pendiente para producción.

## Pruebas

```powershell
php artisan test
```

Suite aislada contra MySQL (solo `magic_invitations_test`):

```powershell
vendor/bin/pest -c phpunit.mysql.xml
```

### Desarrollo vs. pruebas

- **Desarrollo:** base MySQL `magic_invitations` (definida en `.env`).
- **Pruebas:** `phpunit.xml` fuerza SQLite en memoria (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`), por lo que las pruebas nunca tocan la base de desarrollo.
- **Pruebas MySQL:** `phpunit.mysql.xml` fuerza `DB_CONNECTION=mysql` y `DB_DATABASE=magic_invitations_test`; host, usuario y contraseña se leen del `.env` local (no versionado). Crear antes la base vacía `magic_invitations_test`.
- **Protección automática:** antes de migrar o limpiar, `Tests\TestCase` comprueba que el entorno sea `testing` y consulta `SELECT DATABASE()`; aborta si la base efectiva no es exactamente `magic_invitations_test` (o SQLite en memoria). Nunca ejecutar pruebas, `migrate:fresh` ni `db:wipe` contra `magic_invitations`.

## Estructura del frontend

```
resources/
├── css/app.css                  # Tailwind 4 + tokens de la identidad de plataforma
├── views/app.blade.php          # Vista raíz de Inertia
└── js/
    ├── app.ts                   # Punto de entrada: Inertia + Vue + Pinia
    ├── components/
    │   ├── shared/              # Componentes reutilizables de la plataforma
    │   └── ui/                  # Primitivos de formulario (campos, errores, botón)
    ├── layouts/
    │   ├── PublicLayout.vue     # Layout de páginas públicas
    │   ├── AuthLayout.vue       # Layout de acceso y recuperación
    │   └── AdminLayout.vue      # Layout administrativo
    ├── pages/
    │   ├── Public/Home.vue      # Página de validación (ruta "home")
    │   ├── Auth/                # Login, ForgotPassword, ResetPassword
    │   ├── Admin/Dashboard.vue  # Panel provisional
    │   └── Errors/Forbidden.vue # Acceso denegado (403)
    └── types/                   # Tipos globales (env de Vite, props compartidas)
```

Directorios previstos para fases posteriores (se crearán cuando tengan responsabilidad real, no antes):

| Directorio | Propósito |
| --- | --- |
| `components/invitation/` | Piezas de las invitaciones públicas |
| `components/admin/` | Piezas del panel administrativo |
| `pages/Invitation/` | Páginas públicas de invitación |
| `composables/` | Lógica reutilizable con Composition API |
| `stores/` | Stores de Pinia |
| `utils/` | Utilidades puras sin dependencia de Vue |
| `templates/` | Plantillas temáticas por tipo de evento, cada una con sus propios tokens visuales |

## Convenciones de arquitectura

- **Páginas Inertia** en `resources/js/pages/<Área>/<Página>.vue` (directorio `pages` en minúsculas, áreas y componentes en PascalCase). Respetar mayúsculas y minúsculas exactas: el despliegue en Linux distingue entre ellas.
- **Componentes** con `<script setup lang="ts">` y Composition API. Alias `@` → `resources/js`.
- **Carga diferida:** cada página es un chunk independiente (`import.meta.glob` perezoso). Las librerías pesadas (Three.js, TresJS, PixiJS, MediaPipe, GSAP, Howler, confetti) solo deben importarse con `import()` dinámico dentro de la página o componente que las use.
- **Separación de áreas:** las rutas públicas viven en `routes/web.php`; la autenticación en `routes/auth.php` y el área administrativa en `routes/admin.php` (prefijo `/admin`, middleware `auth`, `auth.session`, `EnsureAccountIsActive` y `can:access-admin`). Ambos archivos se cargan desde `web.php` dentro del grupo `web`.
- **Props compartidas:** `HandleInertiaRequests::share()` solo expone una lista explícita y no sensible (`appName` y `errors`). El área administrativa añade `auth` (`id`, `name`, `role`, `roleLabel` y capacidades) mediante `ShareAuthenticatedUser`; las páginas públicas y de acceso no lo reciben. La portada solo recibe además `canAccessAdmin` (booleano) para mostrar "Iniciar sesión" o "Mi panel". Los avisos de un solo uso viajan como flash de Inertia (`page.flash.status`). Mantener `resources/js/types/inertia.d.ts` sincronizado. Nunca compartir modelos completos, configuración ni secretos.
- **Traducciones:** `lang/es` contiene solo los mensajes de validación, autenticación y recuperación que usa la aplicación.

### Privacidad y seguridad

Las invitaciones contendrán información de menores, fotografías familiares y datos de invitados:

- Todo lo que se envía por Inertia o se incluye en el bundle es visible en el navegador. Enviar solo los campos estrictamente necesarios.
- El contenido privado (por ejemplo, la futura carta privada) **deberá protegerse con autorización real en Laravel** (policies, rutas firmadas o tokens verificados en el servidor). Ocultar información con CSS o JavaScript no constituye protección de acceso.
- Se mantiene la protección CSRF de Laravel y no se desactiva ningún mecanismo de seguridad.
- No versionar credenciales: `.env` está en `.gitignore`.

## Estado actual de implementación

Implementado (CORE-01):

- Integración Laravel 13 + Inertia 3 + Vue 3 + TypeScript estricto + Pinia + Tailwind 4.
- Ruta pública `GET /` (`home`) renderizando `Public/Home`.
- Página de validación con identidad provisional de la plataforma, accesible y mobile first.
- Pruebas Feature de la página principal y de las props compartidas.

Implementado (CORE-02):

- Inicio y cierre de sesión administrativa, recuperación de contraseña, roles globales, Gates, middleware de cuenta activa y página 403.
- Comando `magic:create-super-admin`.
- Panel administrativo provisional (`/admin`) sin métricas ni módulos.
- Pruebas Feature por responsabilidad, ejecutables en SQLite en memoria y en MySQL aislado.

Limitaciones actuales:

- El correo SMTP real no está configurado (local usa `log`).
- No hay gestión de usuarios desde la interfaz: las cuentas adicionales y los cambios de rol se harán en una fase posterior.
- No existen asignaciones por evento; colaboradores y recepcionistas no tienen permisos efectivos sobre eventos.
- No se verifica la contraseña contra filtraciones públicas (`uncompromised`) para no depender de un servicio externo.

Implementado (EVENT-01, solo backend): eventos en borrador con ubicaciones, participantes, itinerario, regalos, configuración, secciones, archivado, restauración, duplicación y progreso de preparación, expuestos como endpoints JSON en `/admin/eventos` (contratos en [docs/EVENT-01.md](docs/EVENT-01.md)). Las migraciones de eventos quedan pendientes de ejecutar en desarrollo (`php artisan migrate`).

Pendiente (fases posteriores): vistas administrativas de eventos (ADMIN-01), usuarios, plantillas, multimedia, invitaciones por familia, confirmaciones, acompañantes, pases QR, libro de deseos, experiencias interactivas y contenido privado.
