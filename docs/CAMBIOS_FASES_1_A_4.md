# Registro Técnico de Cambios — Fases 1 a 4 (SmartSACH)

Documento técnico de auditoría, remediación de seguridad, corrección de errores y refactorización arquitectónica ejecutado sobre el repositorio **SmartSACH**, extraído directamente del historial de Git entre el estado previo a la intervención (`a3a7991`) y la refactorización de infraestructura (`71bd181`).

## Historial de Commits Auditados

| Fase | Commit(s) | Resumen |
| :--- | :--- | :--- |
| **Línea Base (Pre-Fase 1)** | `a3a7991` | Estado original previo a la remediación de seguridad y arquitectura. |
| **Fase 1** | `453afa0` | Contención de seguridad crítica: validación real de JWT, CSRF, anti-IDOR y cierre de rutas expuestas. |
| **Fase 2** | `adf5bf5` | Sincronización de `database.sql` (RLS + `sp_procesar_pago_sach`), alineación de modelos y corrección de `ConductorController`. |
| **Fase 3** | `adf5bf5`, `263753a` | Reconstrucción del módulo de Gestor al esquema actual y hardening de cookies, XSS y manejo de excepciones. |
| **Fase 4** | `71bd181` | Adopción de namespaces PSR-4, consolidación MVC sin consultas en vistas y servidor Nginx + PHP-FPM para Railway. |

---

## Fase 1: Contención de Seguridad Crítica

### 1.1 Validación Criptográfica/API de JWT de Supabase y Registro sin Escalación de Rol

- **Tipo de cambio:** Código (Seguridad / Autenticación)
- **Archivo(s) afectado(s):**
  - `backend/src/controllers/AuthController.php`
  - `frontend/src/pages/auth.php`
- **Problema detectado (Antes):** `AuthController::login()` aceptaba `email` y `auth_id` en texto plano por `POST` sin verificar ningún token JWT contra Supabase ni comparar `auth_id` con la base de datos, permitiendo suplantación de identidad (*Account Takeover*) con solo conocer el correo de un usuario. Adicionalmente, `auth.php` enviaba `rol: 'Cliente'` desde el navegador en `supabase.auth.signUp()`, exponiendo un vector de escalación de privilegios si el trigger de BD confiaba en los metadatos del cliente.
- **Solución aplicada (Después):** Se reemplazaron los campos `email`/`auth_id` del formulario oculto por el `access_token` (JWT) emitido por Supabase más token CSRF. En `AuthController::login()` se implementó `verifySupabaseJwt()`, que valida localmente la firma HMAC-SHA256 (`SUPABASE_JWT_SECRET`) o verifica el token contra `GET /auth/v1/user` de Supabase, extrayendo el `sub` (`auth_id`) autenticado antes de regenerar la sesión PHP. Asimismo, se eliminó por completo el atributo `rol` del payload de registro en `auth.php`.
- **Fragmento Antes vs. Después:**

**Antes (`backend/src/controllers/AuthController.php`):**
```php
public function login() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        $authId = htmlspecialchars(trim($_POST['auth_id'] ?? ''), ENT_QUOTES, 'UTF-8');
        try {
            if (!$email || empty($authId)) {
                throw new Exception("Faltan datos de autenticación de Supabase.");
            }
            $user = $this->usuarioModel->findByEmail($email);
```

**Después (`backend/src/controllers/AuthController.php`):**
```php
public function login() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        Csrf::requireValid(false, 'auth?action=login');
        $accessToken = trim($_POST['access_token'] ?? '');
        try {
            if (empty($accessToken)) {
                throw new Exception("Falta el token de autenticación de Supabase.");
            }
            $verified = $this->verifySupabaseJwt($accessToken);
            $user = $this->usuarioModel->findByAuthId($verified['sub']);
```

- **Impacto / Verificación:** Al enviar una petición `POST /auth?action=login` con un token falso, expirado o manipulado, el backend rechaza el inicio de sesión y redirige a `auth?action=login` sin crear sesión PHP. En el registro público ya no viaja el campo `rol` en el payload de red.
- **Sugerencia de captura:** **Sí (DevTools → Pestaña Network).** Capturar la petición `POST /auth?action=login` mostrando que únicamente se envía `access_token` y `csrf_token` (ya no `email` ni `auth_id`), o una prueba con `curl` recibiendo rechazo ante un JWT inválido.

---

### 1.2 Cierre de Ruta Pública `/migrate` y Eliminación de Lectura Arbitraria de Archivos

- **Tipo de cambio:** Código (Seguridad / Control de Exposición)
- **Archivo(s) afectado(s):**
  - `backend/src/routes/web.php`
  - `public/index.php`
  - `public/assets/js/supabaseClient.js` *(movido desde `frontend/src/services/supabaseClient.js`)*
  - `frontend/src/pages/auth.php` y `frontend/src/pages/profile.php`
- **Problema detectado (Antes):** La ruta `GET /migrate` en `web.php` era pública y ejecutaba `database.sql` (`DROP TABLE ... CASCADE`), permitiendo borrar la base de datos de producción sin autenticación. Además, `public/index.php` contenía un fallback que ejecutaba `readfile(__DIR__ . '/..' . $uri)` cuando `$uri` iniciaba con `/frontend/` sin normalizar secuencias `..`, habilitando *Path Traversal* y descarga del código fuente PHP.
- **Solución aplicada (Después):** Se bloqueó `/migrate` en `web.php` devolviendo inmediatamente `403 Forbidden` sin tocar la base de datos. Se reubicó `supabaseClient.js` dentro del directorio público `/public/assets/js/supabaseClient.js`, se actualizaron sus `import` en `auth.php` y `profile.php` y se eliminó el bloque `readfile()` en `public/index.php`.
- **Fragmento Antes vs. Después:**

**Antes (`public/index.php` y `backend/src/routes/web.php`):**
```php
// public/index.php
$realPath = __DIR__ . '/..' . $uri;
if ($uri !== '/' && str_starts_with($uri, '/frontend/') && file_exists($realPath) && is_file($realPath)) {
    if (str_ends_with($realPath, '.js')) header('Content-Type: application/javascript');
    readfile($realPath);
    exit;
}
```

**Después (`backend/src/routes/web.php` — `readfile` eliminado de `public/index.php`):**
```php
    case '/migrate':
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo '403 Forbidden - La ruta de migración está deshabilitada por seguridad.';
        exit;
```

- **Impacto / Verificación:** Navegar a `/migrate` devuelve código de estado HTTP `403 Forbidden`, y solicitar rutas como `/frontend/src/pages/auth.php` ya no expone código fuente sino que pasa por el enrutador central.
- **Sugerencia de captura:** **Sí (Navegador + DevTools).** Capturar la pantalla mostrando el mensaje `403 Forbidden - La ruta de migración está deshabilitada por seguridad.` con el código HTTP `403` en la pestaña Network.

---

### 1.3 Protección CSRF, Mitigación Anti-IDOR y Autenticación en API de Rastreo

- **Tipo de cambio:** Código (Seguridad / Control de Acceso)
- **Archivo(s) afectado(s):**
  - `backend/src/helpers/Csrf.php` *(nuevo)*
  - `backend/src/models/Suscripcion.php` y `backend/src/models/UbicacionServicio.php`
  - `backend/src/controllers/DashboardController.php`, `PaymentController.php`, `SupportController.php`, `ProfileController.php`
  - `frontend/src/pages/payments.php`, `dashboard.php`, `profile.php`, `help.php`
- **Problema detectado (Antes):** Los formularios `POST` y endpoints JSON carecían de tokens CSRF. Además, existían vulnerabilidades IDOR en pagos, cancelaciones de suscripción y creación de reportes: se consultaban registros solo por su clave primaria (`findById`) sin comprobar en SQL que pertenecieran al `usuario_id` en sesión. Por último, `/api/get_truck_position` respondía coordenadas sin exigir sesión activa.
- **Solución aplicada (Después):** Se creó el helper `Csrf` (`hash_equals` sobre token de sesión de 256 bits) exigido en formularios y cabeceras `X-CSRF-Token`. Se añadieron los métodos `findByIdAndUsuarioId($id, $usuarioId)` en `Suscripcion` y `UbicacionServicio` para forzar la validación de propiedad directamente en SQL, y se protegió `/api/get_truck_position` devolviendo `401 Unauthorized` en JSON cuando no existe sesión.
- **Fragmento Antes vs. Después:**

**Antes (`backend/src/controllers/DashboardController.php`):**
```php
$input = json_decode(file_get_contents('php://input'), true);
$suscripcionId = $input['suscripcion_id'] ?? null;
// ...
$suscripcion = $this->suscripcionModel->findById((int)$suscripcionId);
if ($suscripcion && $suscripcion['estado_pago'] === 'moroso') {
    http_response_code(403);
```

**Después (`backend/src/controllers/DashboardController.php`):**
```php
$input = json_decode(file_get_contents('php://input'), true);
$csrfToken = is_array($input) && isset($input['csrf_token']) ? (string)$input['csrf_token'] : null;
Csrf::requireValid(true, null, $csrfToken);
// ...
$userId = (int)$_SESSION['user_id'];
$suscripcion = $this->suscripcionModel->findByIdAndUsuarioId((int)$suscripcionId, $userId);
if (!$suscripcion) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Suscripción no encontrada o no autorizada.']);
    return;
}
```

- **Impacto / Verificación:** Enviar una cancelación sin cabecera `X-CSRF-Token` devuelve `403 Forbidden`; intentar cancelar o pagar un `suscripcion_id` de otro usuario devuelve error de autorización sin filtrar su estado financiero; consultar `/api/get_truck_position` en ventana privada sin sesión devuelve `401 Unauthorized`.
- **Sugerencia de captura:** **Sí (Navegador / Postman / DevTools).** Capturar una petición sin sesión a `/api/get_truck_position?ruta_id=1` mostrando el JSON `401` y/o el inspector HTML mostrando el `<input type="hidden" name="csrf_token">` inyectado en los formularios.

---

## Fase 2: Sincronización de Base de Datos y Corrección de Bugs Críticos

### 2.1 Políticas RLS, Procedimiento `sp_procesar_pago_sach` y Reparación de `database.sql`

- **Tipo de cambio:** Base de Datos + Código (Seguridad / Integridad Transaccional)
- **Archivo(s) afectado(s):**
  - `database/database.sql`
  - `backend/src/models/Pago.php`
  - `backend/src/controllers/PaymentController.php`
- **Problema detectado (Antes):** El script `database/database.sql` ejecutaba `DROP TABLE IF EXISTS public.spatial_ref_sys CASCADE;` (tabla interna de PostGIS), tenía un error tipográfico en el `CHECK` de incidencias (`'desperficio_en_via'` frente a `'desperdicio_en_via'` en PHP), no incluía el procedimiento `sp_procesar_pago_sach` invocado por `PaymentController` y carecía de políticas *Row Level Security* (RLS) para proteger el acceso vía `SUPABASE_ANON_KEY`.
- **Solución aplicada (Después):** Se eliminó el `DROP` sobre `spatial_ref_sys`, se corrigió el constraint a `'desperdicio_en_via'`, se definió `public.sp_procesar_pago_sach` (acompañado de un fallback atómico con `beginTransaction()`/`commit()`/`rollBack()` en `Pago::procesarPago()`) y se incorporó el bloque completo de RLS con `public.fn_current_usuario_id()`, manteniendo intacto el acceso PDO del backend (`postgres`) mientras se restringe PostgREST al propietario autenticado.
- **Fragmento Antes vs. Después:**

**Antes (`database/database.sql`):**
```sql
DROP TABLE IF EXISTS public.usuarios CASCADE;
DROP TABLE IF EXISTS public.spatial_ref_sys CASCADE;
-- ...
CHECK (tipo_incidencia::text = ANY (ARRAY['no_paso_camion', 'mala_atencion', 'desperficio_en_via', 'otro']::text[])),
-- (Sin sp_procesar_pago_sach ni políticas RLS al final del script)
```

**Después (`database/database.sql`):**
```sql
ALTER TABLE public.usuarios              ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.ubicaciones_servicio  ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.suscripciones         ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.pagos                 ENABLE ROW LEVEL SECURITY;
-- ...
CREATE POLICY "usuarios_select_own" ON public.usuarios FOR SELECT TO authenticated USING (auth_id = auth.uid());
CREATE POLICY "ubicaciones_select_own" ON public.ubicaciones_servicio FOR SELECT TO authenticated USING (usuario_id = public.fn_current_usuario_id());
CREATE POLICY "suscripciones_select_own" ON public.suscripciones FOR SELECT TO authenticated USING (usuario_id = public.fn_current_usuario_id());
```

- **Impacto / Verificación:** El script SQL ejecuta limpiamente sin romper PostGIS, las incidencias de tipo `desperdicio_en_via` se insertan sin violar el `CHECK` constraint, los pagos actualizan atómicamente `pagos` y `suscripciones`, y todas las tablas aparecen con **RLS Enabled** en Supabase.
- **Sugerencia de captura:** **Sí (Panel de Supabase → Authentication / Policies o Table Editor).** Capturar la vista de políticas RLS activas sobre las tablas `public.usuarios`, `public.suscripciones`, `public.pagos` y `public.reportes_incidencias`.

---

### 2.2 Alineación de Modelos con el Esquema Real de PostgreSQL / PostGIS

- **Tipo de cambio:** Código (Corrección de Bugs SQL)
- **Archivo(s) afectado(s):**
  - `backend/src/models/Noticia.php`
  - `backend/src/models/UbicacionServicio.php`
  - `backend/src/models/Ruta.php`
- **Problema detectado (Antes):** `Noticia.php` consultaba columnas inexistentes (`autor_id` e `id` en lugar de `creado_por` y `noticia_id`), silenciando la excepción y provocando que nunca se listaran ni guardaran noticias. `UbicacionServicio.php` hacía un cast `::geography` sobre una columna declarada como `geometry(Point, 4326)`. `Ruta.php` filtraba `u.rol = 'Cliente'` sensible a mayúsculas, omitiendo registros con `'cliente'`.
- **Solución aplicada (Después):** Se actualizaron todas las sentencias de `Noticia.php` a `creado_por` y `noticia_id`, se eliminó `::geography` en `UbicacionServicio::create()` y `update()`, y se normalizó el filtro en `Ruta::getClientesByRuta()` a `LOWER(u.rol) = 'cliente'`.
- **Fragmento Antes vs. Después:**

**Antes (`backend/src/models/Noticia.php` y `UbicacionServicio.php`):**
```php
// Noticia.php
$sql = "INSERT INTO public.noticias (titulo, contenido, autor_id) 
        VALUES (:titulo, :contenido, :autor_id) RETURNING id";
// UbicacionServicio.php
VALUES (:usuario_id, :nombre_referencia, :descripcion_direccion, 
        ST_SetSRID(ST_MakePoint(:longitud, :latitud), 4326)::geography, :foto_url)
```

**Después (`backend/src/models/Noticia.php` y `UbicacionServicio.php`):**
```php
// Noticia.php
$sql = "INSERT INTO public.noticias (titulo, contenido, creado_por, ruta_id) 
        VALUES (:titulo, :contenido, :creado_por, :ruta_id) RETURNING noticia_id";
// UbicacionServicio.php
VALUES (:usuario_id, :nombre_referencia, :descripcion_direccion, 
        ST_SetSRID(ST_MakePoint(:longitud, :latitud), 4326), :foto_url)
```

- **Impacto / Verificación:** La creación, listado y borrado de noticias persiste y recupera registros reales en `public.noticias`; el registro de nuevas casas inserta geometrías PostGIS sin conflictos de tipo y todos los clientes activos aparecen en el mapa del conductor sin importar capitalización del rol.
- **Sugerencia de captura:** **No indispensable** (se evidencia visualmente junto con el módulo de noticias y mapa del conductor en la Fase 3).

---

### 2.3 Corrección de Respuestas 401 JSON y Redirecciones Seguras en `ConductorController`

- **Tipo de cambio:** Código (Corrección de Bugs en Rutas y Sesión)
- **Archivo(s) afectado(s):**
  - `backend/src/controllers/ConductorController.php`
  - `frontend/src/pages/conductor_profile.php`
  - `backend/src/routes/web.php`
- **Problema detectado (Antes):** Cuando expiraba la sesión o un usuario no autorizado llamaba a `/api/track` o `/api/conductor/clientes`, `ConductorController::__construct()` respondía con `header("Location: auth")` (redirección relativa rota hacia `/api/auth` y HTML inesperado en clientes `fetch`). Además, al ocurrir un error en `dashboard()`, redirigía a `dashboard` generando bucles `ERR_TOO_MANY_REDIRECTS`, y `conductor_profile.php` leía la clave inexistente `$user['email']`.
- **Solución aplicada (Después):** Se agregaron `isApiRequest()` y `getBasePath()` en `ConductorController`: las rutas `/api/*` o peticiones JSON ahora responden `401 Unauthorized` en JSON limpio; las acciones de iniciar/finalizar ruta redirigen con ruta absoluta segura y el bloque `catch` renderiza un estado degradado limpio sin auto-redirección. También se corrigió `$user['correo_electronico']` en `conductor_profile.php` y se retiró la llamada al método inexistente `addComment()` en `web.php`.
- **Fragmento Antes vs. Después:**

**Antes (`backend/src/controllers/ConductorController.php`):**
```php
public function __construct() {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_rol'] !== 'conductor') {
        header("Location: auth");
        exit;
    }
```

**Después (`backend/src/controllers/ConductorController.php`):**
```php
public function __construct() {
    if (!isset($_SESSION['user_id']) || ($_SESSION['user_rol'] ?? '') !== 'conductor') {
        if ($this->isApiRequest()) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'No autorizado. Se requiere sesión activa de conductor.']);
            exit;
        }
        header("Location: " . $this->getBasePath() . "auth");
        exit;
    }
```

- **Impacto / Verificación:** Iniciar y finalizar rutas en `/conductor/dashboard` redirige limpiamente sin bucles `ERR_TOO_MANY_REDIRECTS`, el perfil del conductor muestra su correo real sin *Undefined array key*, y `/api/track` sin sesión retorna `401` JSON.
- **Sugerencia de captura:** **Sí (Interfaz Web — Perfil y Consola del Conductor).** Capturar `/conductor/dashboard` con una ruta activa en tránsito y `/conductor/profile` mostrando el correo electrónico correctamente cargado.

---

## Fase 3: Reconstrucción del Módulo de Gestor y Hardening Adicional

### 3.1 Refactorización Integral del Módulo de Gestor al Esquema Actual

- **Tipo de cambio:** Código + Visual Funcional (Backend y Vistas del Gestor)
- **Archivo(s) afectado(s):**
  - `backend/src/controllers/GestorController.php`
  - `backend/src/models/Ruta.php`, `CamionRastreo.php`, `ReporteIncidencia.php`, `Usuario.php`, `Suscripcion.php`, `UbicacionServicio.php`
  - `frontend/src/pages/gestor_dashboard.php`, `gestor_reportes.php`, `gestor_profile.php`, `gestor_noticias.php`
- **Problema detectado (Antes):** Las cuatro vistas del Gestor dependían de tablas y columnas obsoletas del esquema antiguo (`zonas`, `zona_estado`, `visto_gestor`, `getComentarios()`, `longitude`), provocando errores fatales en `gestor_reportes.php`, coordenadas `NaN` en `gestor_dashboard.php` y formularios sin acción implementada en `gestor_profile.php` y `gestor_noticias.php`.
- **Solución aplicada (Después):** Se reconstruyó `GestorController` exigiendo rol `gestor` y validación CSRF (`requireGestorPost()`) en todas las acciones `POST`, conectado al 100% con `public.rutas`, `public.suscripciones`, `public.ubicaciones_servicio`, `public.camiones_rastreo`, `public.reportes_incidencias`, `public.noticias` y `public.notificaciones`. Se actualizaron las cuatro vistas eliminando columnas heredadas y corrigiendo el anidamiento HTML de formularios.
- **Fragmento Antes vs. Después:**

**Antes (`backend/src/controllers/GestorController.php`):**
```php
public function dashboard() {
    $routes = $this->rutaModel->getAllRoutes();
    require_once __DIR__ . '/../../../frontend/src/pages/gestor_dashboard.php';
}
```

**Después (`backend/src/controllers/GestorController.php`):**
```php
public function dashboard() {
    try {
        $rutas = $this->rutaModel->getAllRoutes();
        $paradas = $this->rutaModel->getParadasGlobales();
        $camiones = $this->camionModel->getAllWithRuta();
    } catch (Throwable $e) {
        error_log('Error en GestorController::dashboard: ' . $e->getMessage());
        $_SESSION['error'] = 'Ocurrió un error interno al cargar los datos de monitoreo. Intente nuevamente.';
        $rutas = []; $paradas = []; $camiones = [];
    }
    require_once __DIR__ . '/../../../frontend/src/pages/gestor_dashboard.php';
}
```

- **Impacto / Verificación:** El Gestor puede supervisar en el mapa global las paradas y camiones activos (`/dashboard`), cambiar estados y enviar notificaciones en reportes (`/help`), crear/editar/eliminar noticias (`/news`) y administrar rutas, conductores y ubicaciones de clientes (`/profile`).
- **Sugerencia de captura:** **Sí (Interfaz Web — Rol Gestor).** Tomar capturas de las 4 pantallas operativas del Gestor: Consola de Monitoreo Global con marcadores, Bandeja de Incidencias, Gestión de Noticias y Consola de Administración de Rutas/Conductores.

---

### 3.2 Hardening de Cookies de Sesión tras Proxy Inverso (Railway)

- **Tipo de cambio:** Código / Infraestructura (Seguridad de Sesiones)
- **Archivo(s) afectado(s):**
  - `backend/src/routes/web.php`
  - `backend/src/controllers/AuthController.php`
- **Problema detectado (Antes):** La cookie de sesión solo activaba el atributo `Secure` cuando `$_SERVER['HTTPS'] === 'on'`. En Railway el cifrado TLS termina en el balanceador/proxy inverso (que reenvía tráfico interno por HTTP con la cabecera `X-Forwarded-Proto: https`), dejando la cookie sin bandera `Secure`. Tampoco se configuraban `SameSite=Lax` ni `session.use_strict_mode`.
- **Solución aplicada (Después):** Se calculó `$isHttps` evaluando tanto `$_SERVER['HTTPS']` como `$_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https'`, aplicando `session_set_cookie_params()` con `httponly => true`, `samesite => 'Lax'`, `secure => $isHttps` y `session.use_strict_mode = 1`.
- **Fragmento Antes vs. Después:**

**Antes (`backend/src/routes/web.php`):**
```php
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    ini_set('session.cookie_secure', 1);
}
session_start();
```

**Después (`backend/src/routes/web.php`):**
```php
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'lifetime' => 0, 'path' => '/', 'domain' => '',
    'secure' => $isHttps, 'httponly' => true, 'samesite' => 'Lax',
]);
session_start();
```

- **Impacto / Verificación:** En producción sobre HTTPS (Railway), la cookie `PHPSESSID` se emite siempre con las banderas `HttpOnly`, `Secure` y `SameSite=Lax`, rechazando además IDs de sesión no inicializados por el servidor.
- **Sugerencia de captura:** **Sí (DevTools → Application → Cookies).** Capturar la fila de la cookie `PHPSESSID` en el despliegue HTTPS mostrando marcados los checks de `HttpOnly`, `Secure` y `SameSite: Lax`.

---

### 3.3 Mitigación de XSS en Popups Leaflet / PDF y Ocultamiento de Errores Internos

- **Tipo de cambio:** Código (Seguridad AppSec — Prevención de XSS y Fuga de Información)
- **Archivo(s) afectado(s):**
  - `frontend/src/pages/gestor_dashboard.php`, `dashboard.php`, `conductor_dashboard.php`, `payments.php`
  - Todos los controladores en `backend/src/controllers/`
- **Problema detectado (Antes):** En `gestor_dashboard.php` se concatenaban nombres de clientes y direcciones directamente en `bindPopup()` sin escapar; en `payments.php` se interpolaban cadenas PHP dentro de un atributo `onclick="descargarFactura(...)"` y luego dentro de `div.innerHTML` al generar el recibo PDF. Además, varios bloques `catch` concatenaban `$e->getMessage()` en respuestas JSON o mensajes de sesión, exponiendo detalles internos de PostgreSQL/PDO.
- **Solución aplicada (Después):** Se reemplazó la interpolación inline del botón PDF por atributos `data-*` escapados con `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` y sanitización `escapeHtmlPdf()` previo a `div.innerHTML`; en todos los mapas Leaflet se codificaron los datos con `json_encode(..., JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)` más `escapeHtml()` en JS. En todos los controladores se separaron validaciones de negocio (`DomainException`) de errores internos (`Throwable`), registrando el detalle real únicamente en `error_log()`.
- **Fragmento Antes vs. Después:**

**Antes (`frontend/src/pages/gestor_dashboard.php`):**
```javascript
var houses = <?= json_encode($routes) ?>;
houses.forEach(function(h) {
    var popupContent = "<b>" + h.nombre + "</b><br>" +
                       "Cliente: " + h.cliente_nombre + "<br>" +
                       "Zona: " + (h.nombre_zona ? h.nombre_zona : "Sin Zona");
    L.marker([lat, lon], {icon: icon}).addTo(map).bindPopup(popupContent);
});
```

**Después (`frontend/src/pages/gestor_dashboard.php`):**
```javascript
var paradas = <?= json_encode($paradas, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
paradas.forEach(function(h) {
    var popupContent = "<b>" + escapeHtml(h.nombre_referencia || 'Ubicación') + "</b><br>" +
                       "Cliente: " + escapeHtml(h.cliente_nombre || 'N/A') + "<br>" +
                       "Ruta: " + escapeHtml(h.nombre_ruta || 'Sin Ruta');
    L.marker([lat, lon], {icon: icon}).addTo(map).bindPopup(popupContent);
});
```

- **Impacto / Verificación:** Si el nombre de una ubicación contiene etiquetas como `<img src=x onerror=alert(1)>`, tanto el popup del mapa como el recibo PDF descargado lo renderizan como texto literal inofensivo sin ejecutar JavaScript. Ante fallos de BD, el cliente solo recibe `'Ocurrió un error interno. Intente nuevamente.'`.
- **Sugerencia de captura:** **Opcional (Interfaz / PDF descargado).** Capturar un popup de Leaflet o un recibo PDF generado en `/payments` verificando su correcta visualización.

---

## Fase 4: Refactorización Arquitectónica e Infraestructura

### 4.1 Adopción de Namespaces y Autoload Estándar PSR-4

- **Tipo de cambio:** Código / Arquitectura
- **Archivo(s) afectado(s):**
  - `composer.json`
  - `backend/config/Database.php` *(renombrado desde `database.php`)*
  - `backend/src/helpers/Csrf.php`
  - Todos los modelos en `backend/src/models/*` y controladores en `backend/src/controllers/*`
  - `backend/src/routes/web.php` y `public/index.php`
- **Problema detectado (Antes):** Aunque `composer.json` declaraba `"App\\": "backend/src/"`, ninguna clase del proyecto utilizaba `namespace` y todos los archivos dependían de cadenas manuales de `require_once __DIR__ . '/...'`. Además, `database.php` estaba en minúscula mientras la clase se llamaba `Database`, lo que rompe el autoload PSR-4 en sistemas de archivos *case-sensitive* (Linux en Railway).
- **Solución aplicada (Después):** Se definieron en `composer.json` los prefijos PSR-4 explícitos (`App\Controllers\`, `App\Models\`, `App\Helpers\`, `App\Config\`), se renombró `Database.php` con mayúscula inicial, se añadieron declaraciones `namespace` y `use` en las 18 clases del backend y se centralizó la carga en `require_once ROOT_PATH . '/vendor/autoload.php';`, eliminando por completo los `require_once` manuales de clases.
- **Fragmento Antes vs. Después:**

**Antes (`composer.json` y `backend/src/controllers/DashboardController.php`):**
```php
// composer.json: "psr-4": { "App\\": "backend/src/" }

// DashboardController.php
<?php
require_once __DIR__ . '/../models/UbicacionServicio.php';
require_once __DIR__ . '/../models/Suscripcion.php';
require_once __DIR__ . '/../models/Noticia.php';
require_once __DIR__ . '/../helpers/Csrf.php';

class DashboardController {
```

**Después (`composer.json` y `backend/src/controllers/DashboardController.php`):**
```php
// composer.json: "App\\Controllers\\": "backend/src/controllers/", "App\\Models\\": "backend/src/models/", "App\\Config\\": "backend/config/"

// DashboardController.php
<?php
namespace App\Controllers;

use App\Helpers\Csrf;
use App\Models\CamionRastreo;
use App\Models\Noticia;
use App\Models\ReporteIncidencia;
use App\Models\Suscripcion;
use App\Models\UbicacionServicio;
use Throwable;

class DashboardController {
```

- **Impacto / Verificación:** Ningún controlador, modelo ni ruta contiene `require_once` hacia archivos de clases; Composer resuelve todas las dependencias automáticamente tanto en Windows como en contenedores Linux de producción.
- **Sugerencia de captura:** **No amerita captura de interfaz** (puede acompañarse de captura de terminal ejecutando `composer dump-autoload -o` sin advertencias PSR-4).

---

### 4.2 Consolidación de Modelos y Desacoplamiento MVC de `header.php` y Vistas

- **Tipo de cambio:** Código / Arquitectura MVC
- **Archivo(s) afectado(s):**
  - `backend/src/models/ReporteIncidencia.php` *(consolidado)*
  - Eliminados: `backend/src/models/Reporte.php`, `backend/src/models/Zona.php`, `database/databasebeta.sql`
  - `frontend/src/components/header.php`, `frontend/src/pages/profile.php`, `frontend/src/pages/help.php`
  - `backend/src/controllers/DashboardController.php`, `PaymentController.php`, `ProfileController.php`, `SupportController.php`
- **Problema detectado (Antes):** Existían dos modelos solapados (`Reporte.php` y `ReporteIncidencia.php`) apuntando a incidencias, además de archivos muertos del prototipo beta (`Zona.php`, `databasebeta.sql`). Asimismo, `header.php`, `profile.php` y `help.php` rompían la separación MVC instanciando modelos y ejecutando consultas SQL directamente durante el renderizado HTML.
- **Solución aplicada (Después):** Se fusionaron los contadores (incluyendo notificaciones no leídas desde `public.notificaciones`) en `App\Models\ReporteIncidencia` y se eliminaron los tres archivos obsoletos. Los contadores `$notifRepliesCount` y `$totalReportes` ahora se calculan en los controladores correspondientes y se inyectan como variables simples a las vistas, dejando `frontend/` libre al 100% de consultas a base de datos.
- **Fragmento Antes vs. Después:**

**Antes (`frontend/src/components/header.php`):**
```php
$notifReportesCount = 0;
$notifRepliesCount = 0;
if (isset($_SESSION['user_id']) && $_SESSION['user_rol'] === 'cliente') {
    require_once ROOT_PATH . '/backend/src/models/Reporte.php';
    $headerReporteModel = new Reporte();
    $notifReportesCount = $headerReporteModel->getReportesCountByUsuario($_SESSION['user_id']);
    $notifRepliesCount = $headerReporteModel->getUnreadRepliesCount($_SESSION['user_id']);
}
```

**Después (`frontend/src/components/header.php`):**
```php
// Contador de notificaciones provisto por los controladores (sin consultas en vista)
$notifRepliesCount = (int)($notifRepliesCount ?? 0);
```

- **Impacto / Verificación:** Una búsqueda global en `frontend/` confirma cero instancias de modelos (`new ...Model`) y cero llamadas a base de datos, manteniendo funcionando el badge dinámico de notificaciones en la barra superior y el contador de reportes en `/profile`.
- **Sugerencia de captura:** **No amerita captura adicional** (cambio interno de desacoplamiento arquitectónico sin alteración visual).

---

### 4.3 Servidor de Producción Nginx + PHP-FPM y Reglas de Reescritura en Railway

- **Tipo de cambio:** Infraestructura / DevOps
- **Archivo(s) afectado(s):**
  - `Procfile`
  - `nixpacks.toml` *(nuevo)*
  - `nginx.template.conf` *(nuevo)*
  - `public/.htaccess` *(nuevo)*
  - `public/index.php`
- **Problema detectado (Antes):** El archivo `Procfile` desplegaba la aplicación en producción utilizando `php -S 0.0.0.0:$PORT -t public/`, el servidor embebido monohilo de desarrollo de PHP. Bajo peticiones concurrentes (polling GPS cada 5s + polling de notificaciones cada 10s + navegación de usuarios), un solo proceso bloqueaba la cola completa de peticiones y procesaba incluso archivos estáticos por PHP.
- **Solución aplicada (Después):** Se reemplazó `Procfile` y se añadió `nixpacks.toml` para arrancar **Nginx + PHP-FPM** multiproceso en Railway. Se incorporó `nginx.template.conf` (y `public/.htaccess` para paridad local en Apache/XAMPP) de modo que `/assets/...` se sirva directamente desde Nginx con cabeceras de caché (`Cache-Control: public, immutable`), las rutas limpias (`/auth`, `/dashboard`, `/api/...`) hagan `try_files` hacia `/index.php?$query_string`, se bloquee cualquier otro `.php` o archivo oculto (`.env`, `.git`) y se añadan cabeceras de seguridad (`X-Frame-Options`, `X-Content-Type-Options`).
- **Fragmento Antes vs. Después:**

**Antes (`Procfile`):**
```procfile
web: php -S 0.0.0.0:$PORT -t public/
```

**Después (`Procfile` y extracto clave de `nginx.template.conf`):**
```procfile
web: node /assets/scripts/prestart.mjs /assets/nginx.template.conf /nginx.conf && (php-fpm -y /assets/php-fpm.conf & nginx -c /nginx.conf)
```
```nginx
location ^~ /assets/ {
    try_files $uri =404;
    expires 7d;
    access_log off;
}
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

- **Impacto / Verificación:** Railway levanta workers concurrentes de Nginx + PHP-FPM sin cuellos de botella por polling simultáneo; los recursos bajo `/assets/` responden directamente desde Nginx sin invocar PHP, y las rutas limpias (`/dashboard`, `/api/get_truck_position`) resuelven sin exponer archivos internos.
- **Sugerencia de captura:** **Sí (Panel de Railway → Deploy Logs + DevTools → Network Headers).** Capturar los logs de despliegue exitoso en Railway iniciando `php-fpm` y `nginx`, y las cabeceras de respuesta HTTP mostrando `Server: nginx` y `X-Content-Type-Options: nosniff`.
