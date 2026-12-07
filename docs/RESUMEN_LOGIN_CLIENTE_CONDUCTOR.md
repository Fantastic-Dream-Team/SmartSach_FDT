# Resumen Técnico de Cambios — Login, Panel Cliente, Panel Conductor y Despliegue (Fases 5A a 8)

---

## 1. Navbar y Rendimiento

### 1.1 Carga condicional de Leaflet y CDN con versiones fijadas y SRI

- **Tipo de Cambio:** Código
- **Descripción del cambio:** Se condicionó la carga de Leaflet (`1.9.4`) y Leaflet Routing Machine (`3.2.12`) mediante las banderas `$loadLeaflet` y `$loadLeafletRouting` en `frontend/src/components/header.php`, fijando versiones exactas con hashes `integrity` (SRI) y `crossorigin="anonymous"`. Se eliminó la carga duplicada `@latest` de `conductor_dashboard.php`.
- **Por qué se realizó el cambio:** Antes se descargaban librerías de mapas en páginas sin mapa (`home`, `payments`, `help`, `conductor_profile`), degradando el tiempo de carga, y se usaba `@latest` sin verificación de integridad.
- **Antes y Después:**

**Antes (`frontend/src/components/header.php`):**
```php
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet-routing-machine@latest/dist/leaflet-routing-machine.css" />
<script src="https://unpkg.com/leaflet-routing-machine@latest/dist/leaflet-routing-machine.js"></script>
```

**Después (`frontend/src/components/header.php`):**
```php
<?php if ($loadLeaflet): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="anonymous"/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="anonymous"></script>
<?php endif; ?>
<?php if ($loadLeaflet && $loadLeafletRouting): ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet-routing-machine/3.2.12/leaflet-routing-machine.css" integrity="sha512-eD3SR/R7bcJ9YJeaUe7KX8u8naADgalpY/oNJ6AHvp1ODHF3iR8V9W4UgU611SD/jI0GsFbijyDBAzSOg+n+iQ==" crossorigin="anonymous" referrerpolicy="no-referrer"/>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet-routing-machine/3.2.12/leaflet-routing-machine.min.js" integrity="sha512-FW2A4pYfHjQKc2ATccIPeCaQpgSQE1pMrEsZqfHNohWKqooGsMYCo3WOJ9ZtZRzikxtMAJft+Kz0Lybli0cbxQ==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<?php endif; ?>
```

### 1.2 Logo oficial alineado, indicador de pestaña activa y auto-ocultado de alertas

- **Tipo de Cambio:** Visual
- **Descripción del cambio:** Se ajustó el encuadre del logo `/assets/sachlogo.png` junto a `SmartSACH`, se añadió resaltado visual de la ruta activa en escritorio y móvil, y se incorporó botón de cierre (`×`) con auto-ocultado suave tras 5 segundos en el banner verde de alertas en `header.php`.
- **Por qué se realizó el cambio:** El lienzo panorámico (`1024x360`) hacía que el logo se viera muy pequeño, no había indicador visual de la sección actual y las alertas de éxito permanecían fijas sin poder cerrarse.
- **Antes y Después:** [Evidencia visual: Captura Antes / Después]

---

## 2. Inicio

### 2.1 Renovación del Hero, tarjetas de Nuestra Organización e ilustración institucional

- **Tipo de Cambio:** Visual
- **Descripción del cambio:** En `frontend/src/pages/home.php` se sustituyó el círculo parpadeante con URL externa por el emblema oficial `/assets/sachlogo.png`, se añadió elevación suave al pasar el cursor en las tres tarjetas de *Nuestra Organización*, se corrigió el texto de pagos/reportes a redacción de producción y se reemplazó la foto externa en inglés por una ilustración vectorial institucional en español.
- **Por qué se realizó el cambio:** Existían enlaces externos efímeros, textos de modo prueba (*"Realice y simule pagos"*, adjunto de fotos no soportado) y una fotografía con rótulos en inglés ajena a la identidad visual de SmartSACH.
- **Antes y Después:** [Evidencia visual: Captura Antes / Después]

---

## 3. Login

### 3.1 Validación de cédula panameña en Frontend y Backend

- **Tipo de Cambio:** Código
- **Descripción del cambio:** Se creó `backend/src/helpers/Validator.php` (`App\Helpers\Validator`) y se actualizó la máscara y regex en `frontend/src/pages/auth.php` y `backend/src/controllers/AuthController.php` para aceptar formatos panameños estándar (`1-13`, `PE`, `E`, `N`) y 9 dígitos continuos sin guiones, con límite de 15 caracteres.
- **Por qué se realizó el cambio:** La regex anterior (`^\d{1,2}-\d{3}-\d{3}$` con `maxlength="10"`) rechazaba cédulas panameñas válidas de 4 dígitos finales (ej. `4-789-1234`) y prefijos oficiales (`PE`, `E`, `N`).
- **Antes y Después:**

**Antes (`frontend/src/pages/auth.php`):**
```javascript
const cedulaRegex = /^\d{1,2}-\d{3}-\d{3}$/;
if (!cedula) {
    showFieldError('cedula', 'La cédula es obligatoria.');
    hasError = true;
} else if (!cedulaRegex.test(cedula)) {
    showFieldError('cedula', 'Formato inválido. Debe ser X-XXX-XXX ó XX-XXX-XXX.');
    hasError = true;
}
```

**Después (`frontend/src/pages/auth.php` y `backend/src/helpers/Validator.php`):**
```javascript
const cedulaRegex = /^(?:(?:PE|E|N|[1-9]|1[0-3])-\d{1,4}-\d{1,6}|\d{9})$/;
if (!cedula) {
    showFieldError('cedula', 'La cédula es obligatoria.');
    hasError = true;
} else if (!cedulaRegex.test(cedula)) {
    showFieldError('cedula', 'Formato inválido. Ejemplos: 4-789-1234, PE-12-345, E-8-12345 o 9 dígitos.');
    hasError = true;
}
```

### 3.2 Recuperación de contraseña con Supabase Auth

- **Tipo de Cambio:** Funcional
- **Descripción del cambio:** Se añadió el enlace `¿Olvidaste tu contraseña?` debajo del campo de contraseña en `frontend/src/pages/auth.php`, conectado a `supabase.auth.resetPasswordForEmail(email)`.
- **Por qué se realizó el cambio:** Los usuarios no contaban con un flujo de autogestión para recuperar el acceso si olvidaban su contraseña.
- **Antes y Después:**

**Antes (`frontend/src/pages/auth.php`):**
```html
<!-- Sin enlace ni flujo de recuperación de contraseña en #login-form -->
```

**Después (`frontend/src/pages/auth.php`):**
```javascript
const { error } = await supabase.auth.resetPasswordForEmail(email);
if (error) {
    showMessage('error', 'No se pudo enviar el correo de recuperación: ' + error.message);
} else {
    showMessage('success', '¡Listo! Revisa tu bandeja de entrada en ' + email + ' para restablecer tu contraseña.');
}
```

### 3.3 Identidad visual, bienvenida y alineación de campos en Login

- **Tipo de Cambio:** Visual
- **Descripción del cambio:** Se corrigió la marca a `SmartSACH`, se reemplazaron los íconos temporales por `/assets/sachlogo.png`, se actualizó la bienvenida a *"Bienvenido a SmartSACH"* con subtítulo de Chiriquí y se alinearon a la izquierda los campos de correo y contraseña con íconos sutiles (`mail`, `lock`).
- **Por qué se realizó el cambio:** El texto centrado en inputs y el branding inconsistente (*"Smartsach"*, *"Bienvenidos panameños"*) restaban claridad y profesionalismo al acceso.
- **Antes y Después:** [Evidencia visual: Captura Antes / Después]

---

## 4. Dashboard Cliente

### 4.1 Formato dinámico de distancia (m / km) y control de centrado rápido

- **Tipo de Cambio:** Código
- **Descripción del cambio:** En `frontend/src/pages/dashboard.php` se incorporó `formatDistance(meters)` para mostrar metros por debajo de 1000 m y kilómetros con 1 decimal a partir de 1000 m, además de botones discretos (`Mi Casa` y `Camión`) usando `map.flyTo()`.
- **Por qué se realizó el cambio:** Mostrar distancias grandes únicamente en metros (ej. `2640 metros`) dificultaba la lectura y el usuario no tenía un acceso rápido para reenfocar su casa o el camión en el mapa.
- **Antes y Después:**

**Antes (`frontend/src/pages/dashboard.php`):**
```javascript
var distanceM = Math.round(userLatLng.distanceTo(truckLatLng));
statusSubtext.innerText = "El camión está a aproximadamente " + distanceM + " metros de su casa.";
```

**Después (`frontend/src/pages/dashboard.php`):**
```javascript
function formatDistance(meters) {
    if (meters < 1000) return Math.round(meters) + " m";
    return (meters / 1000).toFixed(1) + " km";
}
var distanceM = userLatLng.distanceTo(truckLatLng);
statusSubtext.innerText = "Distancia aproximada a su casa: " + formatDistance(distanceM) + ".";
```

### 4.2 Posición de tarjeta flotante, coherencia financiera y noticias reales centradas

- **Tipo de Cambio:** Visual
- **Descripción del cambio:** Se movió la tarjeta flotante de estado a la esquina inferior izquierda para liberar los controles `+ / -` de Leaflet, se deshabilitó visualmente *"Dar de baja esta suscripción"* cuando la propiedad está morosa mostrando el aviso de saldo pendiente, se cambió el texto a *"realiza tus pagos en línea"* y se eliminó la noticia simulada centrando la cuadrícula real con fecha en español.
- **Por qué se realizó el cambio:** La tarjeta tapaba el zoom del mapa, el enlace de baja generaba confusión al fallar por deuda y existían datos ficticios residuales en noticias y saldo.
- **Antes y Después:** [Evidencia visual: Captura Antes / Después]

---

## 5. Pagos

### 5.1 Unificación del cálculo de tarifas en SQL y soporte de Yappy en backend

- **Tipo de Cambio:** Código
- **Descripción del cambio:** Se centralizó el cálculo de `monto_calculado` directamente en las consultas SQL de `backend/src/models/Suscripcion.php` (`findByUsuarioId` y `findByIdAndUsuarioId`), consumiéndolo en `PaymentController.php`, `DashboardController.php` y `ProfileController.php`, y se agregó `yappy` a los métodos de pago validados en servidor.
- **Por qué se realizó el cambio:** Evitar discrepancias de montos entre el Dashboard y la sección de Pagos, y ofrecer un método de pago local ampliamente utilizado en Panamá.
- **Antes y Después:**

**Antes (`backend/src/models/Suscripcion.php`):**
```sql
SELECT s.*, u.nombre_referencia, u.descripcion_direccion, r.nombre_ruta
FROM public.suscripciones s
LEFT JOIN public.ubicaciones_servicio u ON s.ubicacion_id = u.ubicacion_id
WHERE s.usuario_id = :usuario_id
```

**Después (`backend/src/models/Suscripcion.php`):**
```sql
SELECT s.*, u.nombre_referencia, u.descripcion_direccion, r.nombre_ruta,
       CASE
           WHEN LOWER(COALESCE(u.nombre_referencia, '')) LIKE '%david%'
             OR LOWER(COALESCE(u.descripcion_direccion, '')) LIKE '%david%'
           THEN 10.00 ELSE 15.00
       END AS monto_calculado
FROM public.suscripciones s
LEFT JOIN public.ubicaciones_servicio u ON s.ubicacion_id = u.ubicacion_id
WHERE s.usuario_id = :usuario_id
ORDER BY CASE WHEN s.estado_pago = 'moroso' THEN 0 ELSE 1 END, s.suscripcion_id ASC
```

### 5.2 Selector con preselección de mora, vencimiento real, Yappy e Información de Cobro

- **Tipo de Cambio:** Visual
- **Descripción del cambio:** En `frontend/src/pages/payments.php` se muestra el estado en cada opción del selector preseleccionando la primera propiedad morosa, se exhibe la fecha real `proximo_vencimiento`, se reemplazó `Moroso (Total)` por `Moroso` con subtítulo de propiedades en mora, se sumó la tarjeta de **Yappy**, se mantiene el botón de pago deshabilitado hasta elegir propiedad y método, se corrigió el título a **Información de Cobro** en verde institucional y se aclaró el alcance del historial de facturas con estado vacío ilustrado.
- **Por qué se realizó el cambio:** Reducir fricción en el flujo de pago, evitar clics inválidos antes de seleccionar método y alinear el tono y colores con la marca SmartSACH.
- **Antes y Después:** [Evidencia visual: Captura Antes / Después]

---

## 6. Reportes y Ayuda

### 6.1 Vinculación de respuestas del gestor y confirmación con código de reporte

- **Tipo de Cambio:** Funcional
- **Descripción del cambio:** En `backend/src/controllers/SupportController.php` se integró `App\Models\Notificacion` para cruzar las notificaciones de tipo `incidencia` con cada reporte (`#00XX`) y se guardó `$_SESSION['report_submitted']` con el ID generado para mostrar un banner de confirmación explícito y alimentar el modal *"Ver detalle"* en `frontend/src/pages/help.php`.
- **Por qué se realizó el cambio:** El cliente necesitaba confirmación clara al enviar un reporte y poder consultar la descripción enviada junto con la respuesta o actualización realizada por el gestor.
- **Antes y Después:**

**Antes (`backend/src/controllers/SupportController.php`):**
```php
$ubicaciones = $this->ubicacionModel->findByUsuarioId($userId);
$reportes = $this->reporteModel->findByUsuarioId($userId);
// ...
$_SESSION['success'] = "Reporte enviado exitosamente. Estaremos atendiendo su caso a la brevedad.";
```

**Después (`backend/src/controllers/SupportController.php`):**
```php
$notificaciones = $this->notificacionModel->findByUsuarioId($userId);
foreach ($notificaciones as $notif) {
    if (($notif['tipo_notificacion'] ?? '') === 'incidencia' && preg_match('/#(\d+)/', (string)$notif['titulo'], $m)) {
        $respuestasPorReporte[(int)$m[1]] ??= ['mensaje' => (string)$notif['mensaje'], 'fecha' => (string)$notif['fecha_envio']];
    }
}
// Al crear reporte:
$_SESSION['report_submitted'] = ['id' => (int)$reportId, 'tipo' => $tipoIncidencia];
```

### 6.2 Canales clicables, eliminación de filas ficticias y modal de detalle

- **Tipo de Cambio:** Visual
- **Descripción del cambio:** En `frontend/src/pages/help.php` se convirtieron teléfono (`tel:`) y correo (`mailto:`) en enlaces clicables, se añadió el horario de atención (*Lunes a Viernes, 8:00 AM – 5:00 PM*), se eliminaron los registros simulados (`REP-1029`, `REP-1042`) conectando la tabla al 100% a registros reales con estado vacío limpio, y se agregó el botón **Ver detalle** con modal seguro (`textContent`).
- **Por qué se realizó el cambio:** Los registros ficticios confundían a usuarios nuevos haciéndoles creer que tenían reportes abiertos y faltaba información detallada de seguimiento.
- **Antes y Después:** [Evidencia visual: Captura Antes / Después]

---

## 7. Perfil Cliente

### 7.1 Avatar de iniciales, tarjeta de Seguridad y tarjetas de rutas sin coordenadas crudas

- **Tipo de Cambio:** Visual
- **Descripción del cambio:** En `frontend/src/pages/profile.php` (con soporte de `estado_pago` y `monto_calculado` desde `ProfileController.php`) se eliminó el correo duplicado bajo el nombre sustituyéndolo por una insignia de rol (`Cliente`), se reemplazó el avatar genérico por iniciales en paleta verde, se añadió la tarjeta **Seguridad de la Cuenta** conectada a `resetPasswordForEmail`, se ocultaron las coordenadas `Lat/Lon` mostrando estado de pago, tarifa mensual y enlace **Ver en mapa**, se renombró el botón a **Gestionar rutas** y se deshabilitó **Dar de baja** en propiedades morosas.
- **Por qué se realizó el cambio:** Equilibrar visualmente las dos columnas, reemplazar datos técnicos irrelevantes para el cliente (`Lat/Lon`) por información útil y mantener coherencia con las reglas de mora.
- **Antes y Después:** [Evidencia visual: Captura Antes / Después]

---

## 8. Consola Conductor - Mi Ruta

### 8.1 Enfoque automático de parada desde parámetros URL (`focus_lat`, `focus_lng`, `focus_name`)

- **Tipo de Cambio:** Código
- **Descripción del cambio:** En `frontend/src/pages/conductor_dashboard.php` se añadió lectura y validación de los parámetros `focus_lat`, `focus_lng` y `focus_name` mediante `URLSearchParams`, centrando el mapa con zoom cercano (`17`), expandiendo el cluster (`zoomToShowLayer`) y abriendo el popup escapado con `htmlspecialchars()`.
- **Por qué se realizó el cambio:** Permitir que el conductor pase directamente desde cualquier parada de la lista de *Clientes* a su ubicación exacta en el mapa de *Mi Ruta* sin riesgo de XSS.
- **Antes y Después:**

**Antes (`frontend/src/pages/conductor_dashboard.php`):**
```javascript
var map = L.map('driver-map').setView([centerLat, centerLon], 14);
// ...
map.addLayer(markers);
```

**Después (`frontend/src/pages/conductor_dashboard.php`):**
```javascript
var urlParams = new URLSearchParams(window.location.search);
var focusLat = parseFloat(urlParams.get('focus_lat')), focusLng = parseFloat(urlParams.get('focus_lng'));
var hasFocus = !isNaN(focusLat) && !isNaN(focusLng) && Math.abs(focusLat) <= 90 && Math.abs(focusLng) <= 180;
var map = L.map('driver-map').setView(hasFocus ? [focusLat, focusLng] : [centerLat, centerLon], hasFocus ? 17 : 14);
// Tras map.addLayer(markers):
if (hasFocus && matchedItem) {
    markers.zoomToShowLayer(matchedItem.marker, function() { matchedItem.marker.openPopup(); });
}
```

### 8.2 Control de Recorrido / GPS, botón Pausar Recorrido y resumen integrado

- **Tipo de Cambio:** Visual
- **Descripción del cambio:** En `frontend/src/pages/conductor_dashboard.php` se renombró el título a **CONTROL DE RECORRIDO / GPS**, se cambió *Interrumpir* por **Pausar Recorrido** en tono ámbar legible y se integraron los contadores (*Al Día*, *Morosos*, *Paradas*) dentro del panel lateral eliminando la tarjeta inferior duplicada.
- **Por qué se realizó el cambio:** Eliminar redundancia visual, igualar la altura del panel lateral con el mapa y usar etiquetas operativas más claras y con mejor contraste.
- **Antes y Después:** [Evidencia visual: Captura Antes / Después]

---

## 9. Perfil Conductor

### 9.1 Rediseño en dos columnas con Asignación Operativa y Seguridad de la Cuenta

- **Tipo de Cambio:** Visual
- **Descripción del cambio:** En `frontend/src/pages/conductor_profile.php` (nutrido con la ruta asignada real desde `ConductorController::profile()`) se reemplazó el título genérico por el nombre real del conductor con avatar de iniciales, se eliminó el correo duplicado, se cambió la insignia *Personal Operativo* a tono verde/esmeralda y se organizó la pantalla en dos columnas: datos personales en solo lectura a la izquierda, y tarjetas de **Asignación Operativa** y **Seguridad de la Cuenta** (Supabase Auth) a la derecha.
- **Por qué se realizó el cambio:** Dar paridad visual con el perfil del cliente y ofrecer al conductor visibilidad inmediata de su ruta, sector, horario y recuperación de contraseña.
- **Antes y Después:** [Evidencia visual: Captura Antes / Después]

---

## 10. Nueva Sección: Clientes / Paradas

### 10.1 Ruta `/conductor/clientes`, controlador y persistencia de checklist diario en `localStorage`

- **Tipo de Cambio:** Funcional
- **Descripción del cambio:** Se registró `/conductor/clientes` en `backend/src/routes/web.php`, se agregó `us.nombre_referencia` en `Ruta::getClientesByRuta()`, se implementó `ConductorController::clientes()` y se creó `frontend/src/pages/conductor_clientes.php` con filtros en tiempo real (*Todos*, *Al Día*, *Morosos*), búsqueda rápida, enlace **Ver en mapa** y checklist **Recolectado** persistido por fecha y ruta en `localStorage` (`smartsach_paradas_YYYY-MM-DD_rutaID`).
- **Por qué se realizó el cambio:** Brindar al conductor una lista operativa ágil para ubicar referencias de viviendas, filtrar morosos y llevar control del progreso diario sin alterar la base de datos.
- **Antes y Después:**

**Antes (`backend/src/routes/web.php`):**
```php
case '/conductor/dashboard':
    $controller = new ConductorController();
    $controller->dashboard();
    break;
```

**Después (`backend/src/routes/web.php` y `frontend/src/pages/conductor_clientes.php`):**
```php
case '/conductor/clientes':
    $controller = new ConductorController();
    $controller->clientes();
    break;
```
```javascript
var storageKey = 'smartsach_paradas_' + yyyy + '-' + mm + '-' + dd + '_' + rutaId;
localStorage.setItem(storageKey, JSON.stringify(Array.from(checkedSet)));
```

---

## 11. Nueva Sección: Avisos y Bitácora de Turnos

### 11.1 Tabla `public.historial_recorridos`, índice y política RLS en `database.sql`

- **Tipo de Cambio:** Base de Datos
- **Descripción del cambio:** Se añadió a `database/database.sql` la tabla `public.historial_recorridos`, el índice compuesto `idx_historial_recorridos_conductor_fecha` y la política RLS `historial_recorridos_select_own` filtrando por `conductor_id = public.fn_current_usuario_id()`.
- **Por qué se realizó el cambio:** Persistir de forma auditable y segura el inicio, finalización y duración real de los turnos de recolección de cada conductor en Supabase.
- **Antes y Después:**

**Antes (`database/database.sql`):**
```sql
-- No existía tabla de bitácora ni historial de turnos de conductores.
```

**Después (`database/database.sql`):**
```sql
CREATE TABLE IF NOT EXISTS public.historial_recorridos (
    recorrido_id   SERIAL PRIMARY KEY,
    ruta_id        INTEGER NOT NULL REFERENCES public.rutas(ruta_id) ON DELETE CASCADE,
    conductor_id   INTEGER NOT NULL REFERENCES public.usuarios(usuario_id) ON DELETE CASCADE,
    fecha_inicio   TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    fecha_fin      TIMESTAMPTZ NULL,
    estado         VARCHAR(20) NOT NULL DEFAULT 'en_curso' CHECK (estado IN ('en_curso', 'finalizado')),
    observaciones  TEXT NULL
);
CREATE INDEX IF NOT EXISTS idx_historial_recorridos_conductor_fecha
    ON public.historial_recorridos (conductor_id, fecha_inicio DESC);
ALTER TABLE public.historial_recorridos ENABLE ROW LEVEL SECURITY;
CREATE POLICY "historial_recorridos_select_own" ON public.historial_recorridos
    FOR SELECT TO authenticated USING (conductor_id = public.fn_current_usuario_id());
```

### 11.2 Registro automático de turnos, endpoint CSRF de notificaciones y vista `conductor_avisos.php`

- **Tipo de Cambio:** Funcional
- **Descripción del cambio:** Se creó el modelo `App\Models\HistorialRecorrido`, se añadió `Notificacion::markAsReadForUsuario()` (anti-IDOR), se registraron `/conductor/avisos` y `/conductor/notificaciones/leida` en `web.php`, se automatizó el registro de `iniciarTurno()` y `finalizarTurno()` en `ConductorController::dashboard()` y se creó `frontend/src/pages/conductor_avisos.php` con pestañas de *Avisos y Comunicados* y *Bitácora de Turnos*.
- **Por qué se realizó el cambio:** Centralizar notificaciones operativas, comunicados recientes y el registro automático de turnos con duración calculada sin intervención manual del conductor.
- **Antes y Después:**

**Antes (`backend/src/controllers/ConductorController.php`):**
```php
if ($action === 'start' && $rutaId) {
    $this->rutaModel->updateEstado($rutaId, 'activa');
    $_SESSION['success'] = "¡Ruta iniciada! La recolección ha comenzado.";
} elseif ($action === 'finish' && $rutaId) {
    $this->rutaModel->updateEstado($rutaId, 'inactiva');
    $_SESSION['success'] = "Servicio de recolección finalizado.";
}
```

**Después (`backend/src/controllers/ConductorController.php`):**
```php
if ($action === 'start' && $rutaId) {
    $this->rutaModel->updateEstado($rutaId, 'activa');
    $this->historialModel->iniciarTurno((int)$rutaId, (int)$conductorId);
    $_SESSION['success'] = "¡Ruta iniciada! La recolección ha comenzado y se registró en su bitácora.";
} elseif ($action === 'finish' && $rutaId) {
    $this->rutaModel->updateEstado($rutaId, 'inactiva');
    $this->historialModel->finalizarTurno((int)$rutaId, (int)$conductorId);
    $_SESSION['success'] = "Servicio de recolección finalizado y guardado en su bitácora.";
}
```

---

## 12. Despliegue Railway

### 12.1 Migración a `Dockerfile` (`php:8.3-apache`) sin dependencia de Node.js

- **Tipo de Cambio:** Infraestructura
- **Descripción del cambio:** Se eliminaron `Procfile`, `nixpacks.toml` y `nginx.template.conf`, y se añadieron `Dockerfile` (basado en `php:8.3-apache` con `pdo_pgsql`, `mod_rewrite`, `DocumentRoot` en `/var/www/html/public`, `composer install --no-dev --optimize-autoloader` y enlace dinámico a `$PORT`) junto con `.dockerignore` y `DirectoryIndex index.php` en `public/.htaccess`.
- **Por qué se realizó el cambio:** El arranque anterior de Nixpacks fallaba en bucle en Railway con `/bin/bash: line 1: node: command not found` al invocar `prestart.mjs`. El `Dockerfile` ofrece un entorno PHP 8.3 + Apache determinista, multiproceso y sin dependencias externas.
- **Antes y Después:**

**Antes (`Procfile` — eliminado):**
```procfile
web: node /assets/scripts/prestart.mjs /assets/nginx.template.conf /nginx.conf && (php-fpm -y /assets/php-fpm.conf & nginx -c /nginx.conf)
```

**Después (`Dockerfile` — extracto de arranque y configuración):**
```dockerfile
FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev unzip git \
    && docker-php-ext-install -j"$(nproc)" pdo pdo_pgsql pgsql \
    && a2enmod rewrite headers && rm -rf /var/lib/apt/lists/*
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress \
    && chown -R www-data:www-data /var/www/html
CMD ["bash", "-c", "PORT=${PORT:-8080}; sed -ri \"s/^Listen [0-9]+/Listen ${PORT}/\" /etc/apache2/ports.conf; sed -ri \"s/<VirtualHost \\*:[0-9]+>/<VirtualHost *:${PORT}>/\" /etc/apache2/sites-available/000-default.conf; exec apache2-foreground"]
```
