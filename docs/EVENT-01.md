# EVENT-01 — Arquitectura y gestión de eventos (backend)

## 1. Objetivo

Backend para administrar múltiples eventos independientes (XV años, bodas, cumpleaños, bautizos, graduaciones, aniversarios, baby showers y eventos personalizados). Esta fase no incluye vistas: expone endpoints JSON autenticados por sesión web para que ADMIN-01 construya la interfaz.

No se crea ningún evento real ni se incorporan datos de una celebración concreta en la lógica, las factories o las pruebas.

## 2. Modelo de datos

```
users ─┬─< events (owner_id, restrict)
       └─< events (created_by, restrict)

events ──1:1── event_settings
events ──1:N── event_sections        (único: event_id + section_key)
events ──1:N── event_locations
events ──1:N── event_participants
events ──1:N── event_schedule_items ──N:0..1── event_locations (null on delete)
events ──1:N── event_gift_options
```

| Tabla | Responsabilidad |
| --- | --- |
| `events` | Datos generales, propiedad, estado y fechas de transición. |
| `event_settings` | Textos generales y opciones funcionales (RSVP habilitado, mensajes de invitados, canciones, calendario). Uno a uno. |
| `event_sections` | **Única fuente de verdad** de visibilidad y orden de las secciones de la invitación. |
| `event_locations` | Ceremonia, recepción, civil, after party o ubicación personalizada. Dirección, fecha y hora pueden quedar pendientes. |
| `event_participants` | Personas mencionadas (familia, padrinos, anfitriones). Varias por papel, ninguna obligatoria. |
| `event_schedule_items` | Itinerario con orden manual, ubicación opcional del mismo evento y soporte para cruzar medianoche. |
| `event_gift_options` | Mesa de regalos, sobres, lista de deseos, regalo físico, mensaje u opción personalizada. |

### Columnas de `events`

`id`, `uuid` (único), `owner_id`, `created_by`, `type`, `name`, `slug` (único), `celebrant_name`, `description`, `event_date`, `event_time`, `timezone`, `status` (default `draft`), `capacity`, `rsvp_deadline`, `published_at`, `archived_at`, `created_at`, `updated_at`.

Índices: `uuid` (único), `slug` (único), `(owner_id, status, event_date)` (listado del organizador; cubre la llave foránea de `owner_id`), `(status, event_date)` (listado global), `event_date` (orden sin filtro), `created_by` (llave foránea). Verificado en MySQL que no hay índices duplicados.

### Integridad referencial

- `owner_id` y `created_by` → `users` con `restrictOnDelete`: un usuario con eventos no puede eliminarse y un evento nunca desaparece en cascada.
- Hijos → `events` con `cascadeOnDelete`. Como no existe eliminación de eventos, solo aplicaría a una futura purga controlada.
- `event_schedule_items.event_location_id` → `event_locations` con `nullOnDelete`: borrar una ubicación conserva la actividad sin ubicación.
- La pertenencia de la ubicación al mismo evento se valida en `EventScheduleItemRequest` (`exists` acotado por `event_id`).

### Desviaciones justificadas de los campos sugeridos

- `event_locations.references` → `address_references` (`references` es palabra reservada en MySQL).
- `event_settings.show_countdown` no existe: la visibilidad de la cuenta regresiva pertenece a `event_sections` (`countdown`), única fuente de verdad. Se conservan `rsvp_enabled` (acepta respuestas) y `show_calendar` (botón "agregar al calendario") porque son opciones funcionales, no de visibilidad.
- `event_schedule_items.ends_next_day` (booleano) es el mecanismo para actividades que terminan al día siguiente.

## 3. Enumeraciones

| Enum | Valores |
| --- | --- |
| `EventType` | quinceanera, wedding, birthday, baptism, graduation, anniversary, baby_shower, custom |
| `EventStatus` | draft, published, paused, finished, archived |
| `EventLocationType` | ceremony, reception, civil, after_party, custom |
| `EventParticipantRole` | celebrant, father, mother, godfather, godmother, bride, groom, host, custom |
| `EventGiftOptionType` | gift_registry, envelope, wishlist, physical_gift, message, custom |
| `EventSectionKey` | envelope, cover, presentation, countdown, family, ceremony, reception, locations, schedule, dress_code, gifts, rsvp, farewell |
| `ScheduleIconKey` | ceremony, reception, dinner, toast, waltz, dance, music, cake, photo, gift, surprise, transport, party, farewell, generic |

Todos tienen `label()` en español. `GET /admin/eventos/catalogos` los expone para el frontend.

### Transiciones de estado

`EventStatus::allowedTransitions()` describe el ciclo completo:

| Desde | Hacia |
| --- | --- |
| draft | published, archived |
| published | paused, finished, archived |
| paused | published, finished, archived |
| finished | archived |
| archived | draft |

`EventStatus::isEnabledTarget()` limita los destinos de esta fase a `draft` y `archived`. `Event::transitionTo()` es el único punto que modifica `status`, `published_at` y `archived_at`; rechaza (422) cualquier transición no permitida o no habilitada. No existe ninguna ruta de publicación.

## 4. Matriz de permisos

| Operación | super_admin | organizer propietario | organizer ajeno | collaborator | receptionist | inactivo | invitado |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Listar / catálogos | todos | solo propios | — | 403 | 403 | 401 | 401 |
| Crear borrador | ✔ (propio) | ✔ (propio) | ✔ (propio) | 403 | 403 | 401 | 401 |
| Ver / progreso | ✔ | ✔ | 404 | 403 | 403 | 401 | 401 |
| Editar borrador e hijos | ✔ | ✔ | 404 | 403 | 403 | 401 | 401 |
| Archivar / restaurar | ✔ | ✔ | 404 | 403 | 403 | 401 | 401 |
| Duplicar | ✔ (copia propia) | ✔ (copia propia) | 404 | 403 | 403 | 401 | 401 |
| Eliminar permanentemente | — | — | — | — | — | — | — |

- 403 de colaborador/recepcionista: middleware `can:access-admin` de CORE-02.
- 401 de inactivo: `EnsureAccountIsActive` cierra la sesión.
- 404 de organizador ajeno: `EventPolicy` usa `denyAsNotFound()` para no revelar que el evento existe.
- Un evento no editable (archivado) responde 403 con "Solo se pueden editar eventos en borrador.".
- Listados, búsquedas y conteos usan `Event::visibleTo($user)`.
- Los registros hijos se resuelven con scoped bindings dentro de `$event->locations()`, etc.: un id de otro evento responde 404.

## 5. Rutas

Prefijo `/admin/eventos`, nombre `admin.events.*`, middleware del grupo administrativo de CORE-02 (`auth`, `auth.session`, `EnsureAccountIsActive`, `ShareAuthenticatedUser`, `can:access-admin`). `{event}` es el UUID; los hijos usan su id numérico.

| Método | URI | Nombre | Respuesta |
| --- | --- | --- | --- |
| GET | `/admin/eventos` | `admin.events.index` | 200 lista paginada |
| POST | `/admin/eventos` | `admin.events.store` | 201 evento |
| GET | `/admin/eventos/catalogos` | `admin.events.catalog` | 200 catálogos |
| GET | `/admin/eventos/{event}` | `admin.events.show` | 200 evento |
| PATCH | `/admin/eventos/{event}` | `admin.events.update` | 200 evento |
| POST | `/admin/eventos/{event}/archivar` | `admin.events.archive` | 200 evento |
| POST | `/admin/eventos/{event}/restaurar` | `admin.events.restore` | 200 evento |
| POST | `/admin/eventos/{event}/duplicar` | `admin.events.duplicate` | 201 evento nuevo |
| GET | `/admin/eventos/{event}/progreso` | `admin.events.readiness` | 200 progreso |
| PATCH | `/admin/eventos/{event}/configuracion` | `admin.events.settings.update` | 200 configuración |
| PUT | `/admin/eventos/{event}/secciones` | `admin.events.sections.update` | 200 secciones |
| POST | `/admin/eventos/{event}/secciones/restablecer` | `admin.events.sections.reset` | 200 secciones |
| POST | `/admin/eventos/{event}/ubicaciones` | `admin.events.locations.store` | 201 |
| PUT | `/admin/eventos/{event}/ubicaciones/orden` | `admin.events.locations.reorder` | 200 lista |
| PATCH | `/admin/eventos/{event}/ubicaciones/{location}` | `admin.events.locations.update` | 200 |
| DELETE | `/admin/eventos/{event}/ubicaciones/{location}` | `admin.events.locations.destroy` | 204 |
| … | `/participantes`, `/itinerario`, `/regalos` | `participants.*`, `schedule-items.*`, `gift-options.*` | igual que ubicaciones |

Las solicitudes deben enviarse con `Accept: application/json`, la cookie de sesión y el token CSRF (`X-XSRF-TOKEN`). No hay API pública, JWT ni páginas Inertia nuevas.

## 6. Contratos JSON

Las respuestas de recurso se envuelven en `data`. Errores de validación: 422 con `message` y `errors` (mensajes en español). Campos protegidos (`id`, `uuid`, `slug`, `event_id`, `owner_id`, `created_by`, `status`, `published_at`, `archived_at`, `sort_order`) se **rechazan con 422** en cualquier cuerpo.

### Listado — `GET /admin/eventos`

Parámetros: `search` (≤100, busca en `name` y `celebrant_name`, comodines escapados), `type`, `status`, `sort` (`event_date` por defecto, `-event_date`, `created_at`, `-created_at`, `name`; fechas vacías al final), `per_page` (1–50, por defecto 15), `page`. Sin `status` se excluyen los archivados.

```json
{
  "data": [{
    "uuid": "0195f2b1-7c2a-7d10-9a51-3f7c2b1e0a11",
    "slug": "fiesta-de-ejemplo-k3d9xa",
    "type": "quinceanera", "type_label": "XV años",
    "name": "Fiesta de ejemplo",
    "celebrant_name": "Persona Ficticia",
    "event_date": "2030-05-18", "event_time": "19:30",
    "timezone": "America/Mexico_City",
    "starts_at_utc": "2030-05-19T01:30:00Z",
    "status": "draft", "status_label": "Borrador",
    "is_owner": true,
    "archived_at": null,
    "created_at": "2026-12-17T00:10:00Z", "updated_at": "2026-12-17T00:10:00Z"
  }],
  "links": { "first": "…", "last": "…", "prev": null, "next": null },
  "meta": {
    "current_page": 1, "per_page": 15, "total": 1, "last_page": 1,
    "counts": { "draft": 1, "published": 0, "paused": 0, "finished": 0, "archived": 0 }
  }
}
```

`owner: { "name": "…" }` solo aparece para el superadministrador. Nunca se expone el id interno, el correo ni otro dato del propietario.

### Crear — `POST /admin/eventos`

```json
{
  "type": "quinceanera",
  "name": "Fiesta de ejemplo",
  "celebrant_name": "Persona Ficticia",
  "description": null,
  "event_date": "2030-05-18",
  "event_time": null,
  "timezone": "America/Mexico_City",
  "capacity": 150,
  "rsvp_deadline": "2030-05-01"
}
```

Solo `type` y `name` son obligatorios. `timezone` es opcional (por defecto `America/Mexico_City`) y debe ser un identificador IANA. `event_date` y `rsvp_deadline`: `YYYY-MM-DD`; `event_time`: `HH:MM`; `capacity`: entero 1–100000; `rsvp_deadline ≤ event_date`.

### Detalle — `GET /admin/eventos/{uuid}`

Campos del listado (incluido `countdown`) más `description`, `capacity`, `rsvp_deadline`, `published_at`, `settings`, `sections`, `locations`, `participants`, `schedule_items`, `gift_options` y:

```json
"permissions": { "update": true, "archive": true, "restore": false, "duplicate": true, "publish": false }
```

`permissions` solo orienta la interfaz; el servidor vuelve a autorizar cada operación.

### Actualizar — `PATCH /admin/eventos/{uuid}`

Mismos campos que la creación, todos opcionales (solo cambia lo enviado). La consistencia de `rsvp_deadline` se evalúa con los valores resultantes.

### Configuración — `PATCH …/configuracion`

```json
{
  "welcome_message": "Texto libre",
  "presentation_message": null,
  "farewell_message": null,
  "dress_code_title": "Código de vestimenta",
  "dress_code_description": "Texto libre",
  "dress_code_notes": null,
  "gift_message": null,
  "rsvp_message": null,
  "rsvp_enabled": true,
  "allow_guest_messages": false,
  "allow_song_requests": false,
  "show_calendar": true
}
```

Textos ≤2000 (título ≤160), texto plano: el frontend debe mostrarlos con interpolación de Vue, nunca `v-html`. `gift_message` rechaza números de tarjeta/cuenta. No hay textos predeterminados.

### Secciones — `PUT …/secciones`

```json
{ "sections": [ { "key": "envelope", "is_enabled": true }, { "key": "cover", "is_enabled": true }, "… las 13 claves, una vez cada una …" ] }
```

La posición define el orden. Se rechazan claves duplicadas, desconocidas, faltantes o atributos extra. `POST …/secciones/restablecer` vuelve a todas habilitadas en el orden del enum.

### Ubicación — `POST|PATCH …/ubicaciones[/{id}]`

```json
{
  "type": "reception",
  "name": "Salón de ejemplo",
  "address": "Calle Ficticia 123, Ciudad",
  "address_references": "Frente al parque",
  "latitude": 19.4326077, "longitude": -99.133208,
  "google_maps_url": "https://maps.app.goo.gl/ejemplo",
  "waze_url": "https://waze.com/ul?ll=19.43,-99.13",
  "location_date": "2030-05-18", "location_time": "20:00",
  "instructions": "Estacionamiento en la parte trasera",
  "is_enabled": true
}
```

Coordenadas: latitud −90..90, longitud −180..180, hasta 7 decimales, siempre en pareja (también al actualizar parcialmente). Google Maps admite `google.com`, `google.com.mx`, `maps.app.goo.gl`, `goo.gl` y subdominios; Waze admite `waze.com` y subdominios; ambos solo HTTPS y sin credenciales. Nunca se consultan los enlaces.

### Participante — `POST|PATCH …/participantes[/{id}]`

```json
{ "role": "godmother", "name": "Nombre Ficticio", "custom_label": null, "is_visible": true }
```

`custom` exige `custom_label`. Un participante `celebrant` no puede repetir `celebrant_name` del evento (sin distinguir mayúsculas ni espacios).

### Actividad — `POST|PATCH …/itinerario[/{id}]`

```json
{
  "title": "Baile",
  "description": null,
  "event_location_id": 12,
  "scheduled_date": "2030-05-18",
  "start_time": "22:00", "end_time": "02:00",
  "ends_next_day": true,
  "icon_key": "dance",
  "is_enabled": true
}
```

Respuesta incluye `end_date` calculado (`2030-05-19`). `icon_key` solo de `ScheduleIconKey`.

### Regalo — `POST|PATCH …/regalos[/{id}]`

```json
{ "type": "gift_registry", "title": "Mesa de regalos", "description": null, "external_url": "https://tienda.example.com/mesa/123", "is_enabled": true }
```

### Reordenar — `PUT …/{ubicaciones|participantes|itinerario|regalos}/orden`

```json
{ "ids": [14, 12, 13] }
```

Debe contener exactamente una vez cada registro del evento; ids duplicados o ajenos → 422. Respuesta: la lista ordenada.

### Duplicar — `POST …/duplicar`

```json
{
  "name": "Nuevo evento",
  "include_settings": true,
  "include_sections": true,
  "include_locations": false,
  "include_schedule": false,
  "include_gifts": false,
  "include_messages": false,
  "include_participants": false
}
```

Todos opcionales; los valores mostrados son los predeterminados (EVENT-01-R1). Deben ser booleanos (`true`, `false`, `1`, `0`); otro valor → 422. Sin `name`, la copia se llama "Borrador duplicado ({tipo})", por ejemplo "Borrador duplicado (XV años)": nunca incluye el nombre del evento original.

### Progreso — `GET …/progreso`

```json
{ "data": {
  "percentage": 25, "completed": 4, "total": 16,
  "draft_requirements": [
    { "key": "general.type", "label": "Tipo de celebración", "status": "complete" },
    { "key": "general.name", "label": "Nombre del evento", "status": "complete" },
    { "key": "general.timezone", "label": "Zona horaria", "status": "complete" }
  ],
  "required_pending": [ { "key": "gifts.options", "label": "Al menos una opción de regalo habilitada", "section": "gifts", "level": "review" } ],
  "publication_pending": [ { "key": "rsvp.deadline", "label": "Fecha límite de confirmación", "section": "rsvp", "level": "publication" } ],
  "optional_pending": [ { "key": "general.event_time", "label": "Hora del evento (puede quedar sin confirmar)", "section": null, "level": "optional" } ],
  "sections": [ { "key": "cover", "label": "Portada", "is_enabled": true, "status": "module_pending", "pending": [], "module": "media" } ],
  "modules_pending": [ { "key": "media", "label": "Fotografías y multimedia (MEDIA-01)" } ],
  "ready_for_review": false
} }
```

### Cuenta regresiva — campo `countdown` (listado y detalle)

Se calcula con `event_date`, `event_time` y `timezone`; no existen columnas adicionales.

```json
"countdown": {
  "state": "date_only",
  "event_date": "2027-01-30",
  "event_time": null,
  "timezone": "America/Mexico_City",
  "starts_at_utc": null,
  "local_today": "2027-01-20",
  "days_remaining": 10,
  "is_past": false
}
```

| `state` | Significado | `starts_at_utc` | `days_remaining` |
| --- | --- | --- | --- |
| `unscheduled` | Sin fecha configurada | `null` | `null` |
| `date_only` | Fecha confirmada sin hora | `null` | días civiles hasta la fecha (0 el mismo día) |
| `scheduled` | Fecha y hora confirmadas | instante UTC (cuenta completa) | días civiles hasta la fecha |
| `past` | Fecha transcurrida | según el caso | `null` |

- `local_today` es la fecha actual en la zona del evento; `days_remaining` = días entre `local_today` y `event_date`.
- Sin hora, el evento pasa a `past` cuando empieza el día civil siguiente en la zona del evento. Con hora, desde el instante `starts_at_utc`.
- Ejemplo verificado (America/Mexico_City, UTC−6): 30/01/2027 19:00 → `starts_at_utc` `2027-01-31T01:00:00Z`; a las 03:00 UTC del 30/01 `local_today` todavía es 29/01 y `days_remaining` = 1.
- El frontend calcula horas, minutos y segundos solo cuando `state = scheduled`, a partir de `starts_at_utc`; en `date_only` muestra únicamente días.

## 7. Reglas para borradores

- Solo `type` y `name` son obligatorios al crear; nada se completa con valores ficticios.
- Una hora desconocida queda en `null` (nunca 00:00); `starts_at_utc` es `null` mientras falte fecha u hora. La hora puede permanecer sin confirmar.
- UUID (v7), slug, propietario y creador los genera el servidor. El slug (`nombre-xxxxxx`, sufijo aleatorio) no cambia al renombrar.
- Al crear: configuración predeterminada y las 13 secciones habilitadas, en una transacción.
- Solo los borradores son editables; un evento archivado debe restaurarse antes (incluidos sus registros hijos, configuración y secciones).
- No existe eliminación permanente de eventos (DELETE sobre el evento → 405). Los hijos de un borrador sí pueden eliminarse.

## 8. Reglas de duplicación (`App\Actions\Events\DuplicateEvent`)

- Transacción única: cualquier fallo revierte todo (probado).
- Nuevo UUID, nuevo slug, `draft`, `published_at`/`archived_at` nulos; propietario y creador = usuario que duplica (un superadministrador que duplica queda como propietario de la copia).
- **Predeterminado (privado):** se conservan solo el tipo de celebración, la zona horaria, las opciones funcionales no sensibles (`rsvp_enabled`, `allow_guest_messages`, `allow_song_requests`, `show_calendar`) y la visibilidad y el orden de las secciones (las nuevas se agregan al final). Nombre genérico.
- **Excluido por privacidad en la duplicación predeterminada:** nombre del festejado, nombres de participantes, direcciones, coordenadas, referencias de domicilio, enlaces de navegación, indicaciones particulares, descripción, enlaces y textos de regalos, actividades del itinerario, mensajes personalizados (incluido el código de vestimenta).
- **Por selección explícita:** `include_locations` (direcciones, coordenadas, referencias, enlaces, indicaciones y hora), `include_schedule` (actividades; se reasignan a las ubicaciones copiadas o quedan sin ubicación), `include_gifts` (con sus enlaces), `include_messages` (descripción y mensajes), `include_participants` (participantes y nombre del festejado).
- **Nunca se copian**, ni con selección: fecha y hora del evento, fecha límite de confirmación, capacidad, y las fechas civiles de ubicaciones y actividades.
- Nunca se copian invitados, confirmaciones, QR, tokens, estadísticas, fotografías, dedicatorias, cartas privadas ni historial (no existen en esta fase y la acción no los conoce).
- Los registros copiados pertenecen solo a la copia; ninguno apunta al evento original (probado).

## 9. Reglas de preparación (`App\Services\EventReadinessService`)

Se recalcula en cada consulta; no se guardan porcentajes y nunca cambia el estado ni publica.

| Nivel | Significado | Comprobaciones | Efecto |
| --- | --- | --- | --- |
| `draft` | Obligatorio para guardar | tipo, nombre, zona horaria | Siempre cumplido; se informa en `draft_requirements`; no cuenta en el porcentaje |
| `review` | Necesario para revisión | nombre del festejado, fecha; y por sección habilitada: presentación (mensaje), familia (participante visible), ceremonia (ceremonia o civil con dirección), recepción (recepción con dirección), ubicaciones (alguna ubicación con dirección), itinerario (una actividad), vestimenta (título o descripción), regalos (una opción), despedida (mensaje) | Pendientes en `required_pending`; bloquean `ready_for_review` |
| `publication` | Pendiente para la futura publicación | fecha límite de confirmación (solo si la sección `rsvp` está habilitada y `rsvp_enabled = true`) | Pendientes en `publication_pending`; no bloquean la revisión |
| `optional` | Recomendado | hora del evento, descripción, capacidad, mensaje de bienvenida, enlaces o coordenadas de ubicaciones, hora de inicio de actividades, mensaje de RSVP | Pendientes en `optional_pending`; nunca bloquean |

- Secciones deshabilitadas: sus comprobaciones quedan `disabled`, sin pendientes y sin penalizar (p. ej., un evento sin ceremonia o sin recepción).
- Ubicaciones: no hay una regla general de ubicación. `ceremony`, `reception` y `locations` exigen cada una lo suyo; si las tres están deshabilitadas, no se exige ninguna ubicación.
- `countdown` reutiliza la comprobación de fecha (la hora es opcional).
- `envelope` (plantillas) y `cover` (MEDIA-01) se informan como `module_pending` y no cuentan; `modules_pending` lista además invitados y publicación.
- `percentage = round(completed / total × 100)` sobre las comprobaciones `review`, `publication` y `optional` que aplican; si `total = 0`, 0. `ready_for_review = total > 0 y sin pendientes de nivel review`.
- Es distinto del futuro porcentaje de confirmaciones de invitados.

## 10. Manejo de horarios

- `event_date`, `location_date`, `scheduled_date`, `rsvp_deadline`: fechas civiles `YYYY-MM-DD` (cast `LocalDate`, se guardan sin hora en MySQL y SQLite).
- `event_time`, `location_time`, `start_time`, `end_time`: horas civiles `HH:MM` (cast `LocalTime`; MySQL guarda `HH:MM:00`).
- Todas se interpretan en `events.timezone` (IANA). `Event::startsAt()` convierte fecha + hora locales a un instante UTC (respeta cambios de horario); se expone como `starts_at_utc` (ISO 8601 con `Z`). `Event::countdown()` construye el contrato de cuenta regresiva (§6).
- Fecha sin horario confirmado: `event_time` y `starts_at_utc` permanecen `null`; la cuenta regresiva usa días civiles de la zona del evento.
- `published_at`, `archived_at`, `created_at`, `updated_at`: instantes reales en UTC (zona global de la aplicación).
- `rsvp_deadline` es una fecha civil: se entiende hasta el final de ese día en la zona del evento (la aplicación concreta se hará en el módulo de confirmaciones).
- Actividad que cruza medianoche: `ends_next_day = true` y `end_time ≤ start_time`. Actividad que empieza después de medianoche: `scheduled_date` del día siguiente.

## 11. Limitaciones actuales

- Sin vistas (ADMIN-01), sin publicación, enlaces públicos ni acceso externo.
- Colaboradores y recepcionistas sin acceso hasta que existan asignaciones por evento.
- La detección de datos bancarios es heurística (12+ dígitos seguidos) y solo aplica a regalos.
- La validación de enlaces de mapas se basa en dominio; no verifica que el enlace exista.
- La lista de iconos del itinerario es fija (`ScheduleIconKey`); ADMIN-01 debe mapear cada clave a su icono.
- Sin control de concurrencia optimista: dos ediciones simultáneas aplican la última.

## 12. Integración futura

**ADMIN-01:** consumir estos endpoints con el cliente HTTP de Inertia v3 (`useHttp`) o `fetch` con cookie de sesión y `X-XSRF-TOKEN`; usar `catalogos` para opciones y etiquetas; usar `permissions` solo para mostrar u ocultar acciones; mostrar mensajes de validación de `errors`; mostrar textos sin `v-html`.

**MEDIA-01:** agregará portada y fotografías (tablas propias con `event_id`, almacenamiento privado y autorización por `EventPolicy`). Al existir, `EventReadinessService` debe reemplazar el estado `module_pending` de `cover` por comprobaciones reales, y `DuplicateEvent` debe seguir sin copiar fotografías privadas.
