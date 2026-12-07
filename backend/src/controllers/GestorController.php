<?php
require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/Ruta.php';
require_once __DIR__ . '/../models/ReporteIncidencia.php';
require_once __DIR__ . '/../models/UbicacionServicio.php';
require_once __DIR__ . '/../models/Suscripcion.php';
require_once __DIR__ . '/../models/CamionRastreo.php';
require_once __DIR__ . '/../models/Noticia.php';
require_once __DIR__ . '/../models/Notificacion.php';
require_once __DIR__ . '/../helpers/Csrf.php';

class GestorController {
    private $usuarioModel;
    private $rutaModel;
    private $reporteModel;
    private $ubicacionModel;
    private $suscripcionModel;
    private $camionModel;
    private $noticiaModel;
    private $notificacionModel;

    public function __construct() {
        $this->requireGestorAuth();

        $this->usuarioModel = new Usuario();
        $this->rutaModel = new Ruta();
        $this->reporteModel = new ReporteIncidencia();
        $this->ubicacionModel = new UbicacionServicio();
        $this->suscripcionModel = new Suscripcion();
        $this->camionModel = new CamionRastreo();
        $this->noticiaModel = new Noticia();
        $this->notificacionModel = new Notificacion();
    }

    /**
     * Determina la ruta base absoluta desde la raíz del servidor.
     */
    private function getBasePath(): string {
        $base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        return rtrim($base, '/') . '/';
    }

    /**
     * Exige sesión activa con rol estricto 'gestor'.
     */
    private function requireGestorAuth(): void {
        if (!isset($_SESSION['user_id']) || ($_SESSION['user_rol'] ?? '') !== 'gestor') {
            $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
            $xhr = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
            if (str_contains($accept, 'application/json') || $xhr === 'xmlhttprequest') {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Acceso restringido al rol gestor.']);
                exit;
            }
            header("Location: " . $this->getBasePath() . "auth");
            exit;
        }
    }

    /**
     * Exige rol 'gestor' y token CSRF válido para cualquier mutación POST.
     */
    private function requireGestorPost(string $redirectRoute): void {
        $this->requireGestorAuth();
        Csrf::requireValid(false, $this->getBasePath() . ltrim($redirectRoute, '/'));
    }

    /**
     * Muestra el panel general de monitoreo global del gestor.
     */
    public function dashboard() {
        try {
            $rutas = $this->rutaModel->getAllRoutes();
            $paradas = $this->rutaModel->getParadasGlobales();
            $camiones = $this->camionModel->getAllWithRuta();
        } catch (Throwable $e) {
            error_log('Error en GestorController::dashboard: ' . $e->getMessage());
            $_SESSION['error'] = 'Ocurrió un error interno al cargar los datos de monitoreo. Intente nuevamente.';
            $rutas = [];
            $paradas = [];
            $camiones = [];
        }

        require_once __DIR__ . '/../../../frontend/src/pages/gestor_dashboard.php';
    }

    /**
     * Muestra y gestiona el listado de reportes de incidencias del sistema.
     */
    public function reportes() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireGestorPost('help');
            $action = $_GET['action'] ?? '';

            try {
                if ($action === 'update_status') {
                    $reporteId = filter_input(INPUT_POST, 'reporte_id', FILTER_VALIDATE_INT);
                    $estado = trim($_POST['estado'] ?? '');
                    $estadosPermitidos = ['abierto', 'en_proceso', 'resuelto', 'cerrado'];

                    if (!$reporteId || !in_array($estado, $estadosPermitidos, true)) {
                        throw new DomainException('Datos de actualización de reporte inválidos.');
                    }

                    $reporte = $this->reporteModel->findById($reporteId);
                    if (!$reporte) {
                        throw new DomainException('El reporte solicitado no existe.');
                    }

                    $updated = $this->reporteModel->updateEstado($reporteId, $estado);
                    if (!$updated) {
                        throw new RuntimeException('Fallo al ejecutar UPDATE en reportes_incidencias.');
                    }

                    // Notificar al usuario sobre el cambio de estado
                    $etiquetaEstado = ucwords(str_replace('_', ' ', $estado));
                    $tituloNotif = 'Actualización de Reporte #' . str_pad((string)$reporteId, 4, '0', STR_PAD_LEFT);
                    $mensajeNotif = "El estado de su reporte para \"" . ($reporte['nombre_referencia'] ?? 'su ubicación') . "\" cambió a: {$etiquetaEstado}.";
                    $this->notificacionModel->create((int)$reporte['usuario_id'], $tituloNotif, $mensajeNotif, 'incidencia');

                    $_SESSION['success'] = "Estado del reporte actualizado a {$etiquetaEstado}.";

                } elseif ($action === 'notify_client') {
                    $reporteId = filter_input(INPUT_POST, 'reporte_id', FILTER_VALIDATE_INT);
                    $mensaje = trim($_POST['mensaje'] ?? '');

                    if (!$reporteId || $mensaje === '') {
                        throw new DomainException('Debe escribir un mensaje válido para notificar al cliente.');
                    }
                    if (mb_strlen($mensaje) > 1000) {
                        throw new DomainException('El mensaje no puede exceder los 1000 caracteres.');
                    }

                    $reporte = $this->reporteModel->findById($reporteId);
                    if (!$reporte) {
                        throw new DomainException('El reporte solicitado no existe.');
                    }

                    $tituloNotif = 'Respuesta a su Reporte #' . str_pad((string)$reporteId, 4, '0', STR_PAD_LEFT);
                    $enviado = $this->notificacionModel->create((int)$reporte['usuario_id'], $tituloNotif, $mensaje, 'incidencia');
                    if (!$enviado) {
                        throw new RuntimeException('Fallo al insertar notificación para el cliente.');
                    }

                    $_SESSION['success'] = 'Notificación enviada exitosamente al cliente.';
                } else {
                    throw new DomainException('Acción de reporte no reconocida.');
                }
            } catch (DomainException $e) {
                $_SESSION['error'] = $e->getMessage();
            } catch (Throwable $e) {
                error_log('Error en GestorController::reportes POST: ' . $e->getMessage());
                $_SESSION['error'] = 'Ocurrió un error interno. Intente nuevamente.';
            }

            header("Location: " . $this->getBasePath() . "help");
            exit;
        }

        try {
            $reportes = $this->reporteModel->getAllReportes();
        } catch (Throwable $e) {
            error_log('Error en GestorController::reportes GET: ' . $e->getMessage());
            $_SESSION['error'] = 'Ocurrió un error interno al cargar los reportes. Intente nuevamente.';
            $reportes = [];
        }

        require_once __DIR__ . '/../../../frontend/src/pages/gestor_reportes.php';
    }

    /**
     * Consola administrativa: Gestión de Rutas, Conductores y Ubicaciones/Suscripciones de Clientes.
     */
    public function profile() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireGestorPost('profile');
            $action = $_GET['action'] ?? '';

            try {
                if ($action === 'create_ruta') {
                    $nombreRuta = trim($_POST['nombre_ruta'] ?? '');
                    $zonaSector = trim($_POST['zona_sector'] ?? '');
                    $horarioEstimado = trim($_POST['horario_estimado'] ?? '');

                    if ($nombreRuta === '') {
                        throw new DomainException('El nombre de la ruta es obligatorio.');
                    }
                    if (mb_strlen($nombreRuta) > 150) {
                        throw new DomainException('El nombre de la ruta excede la longitud máxima permitida.');
                    }

                    $rutaId = $this->rutaModel->create($nombreRuta, $zonaSector, $horarioEstimado);
                    if (!$rutaId) {
                        throw new RuntimeException('No se pudo insertar la nueva ruta.');
                    }
                    $_SESSION['success'] = 'Ruta de recolección creada exitosamente.';

                } elseif ($action === 'toggle_ruta') {
                    $rutaId = filter_input(INPUT_POST, 'ruta_id', FILTER_VALIDATE_INT);
                    $estado = trim($_POST['estado_ruta'] ?? '');
                    $estadosValidos = ['activa', 'inactiva', 'mantenimiento'];

                    if (!$rutaId || !in_array($estado, $estadosValidos, true)) {
                        throw new DomainException('Parámetros de estado de ruta inválidos.');
                    }

                    $ruta = $this->rutaModel->findById($rutaId);
                    if (!$ruta) {
                        throw new DomainException('La ruta seleccionada no existe.');
                    }

                    $this->rutaModel->updateEstado($rutaId, $estado);
                    $_SESSION['success'] = 'Estado operativo de la ruta actualizado a "' . ucfirst($estado) . '".';

                } elseif ($action === 'assign_conductor') {
                    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
                    if (!$email) {
                        throw new DomainException('Ingrese un correo electrónico válido.');
                    }

                    $targetUser = $this->usuarioModel->findByEmail($email);
                    if (!$targetUser) {
                        throw new DomainException('No existe un usuario registrado con ese correo. El conductor debe registrarse primero en la plataforma.');
                    }
                    if (strtolower($targetUser['rol'] ?? '') === 'gestor') {
                        throw new DomainException('No se puede cambiar el rol de otro gestor desde este formulario.');
                    }

                    $this->usuarioModel->updateRol((int)$targetUser['usuario_id'], 'conductor');
                    $this->usuarioModel->updateVerificationStatus((int)$targetUser['usuario_id'], 'activo');
                    $_SESSION['success'] = 'Rol de conductor asignado correctamente a ' . $targetUser['nombre'] . '.';

                } elseif ($action === 'update_conductor') {
                    $driverId = filter_input(INPUT_POST, 'driver_id', FILTER_VALIDATE_INT);
                    $nombre = trim($_POST['nombre'] ?? '');
                    $apellido = trim($_POST['apellido'] ?? '');
                    $telefono = trim($_POST['telefono'] ?? '');
                    $estadoVerif = trim($_POST['estado_verificacion'] ?? 'activo');
                    $estadosVerifValidos = ['pendiente', 'activo', 'suspendido'];

                    if (!$driverId || $nombre === '' || $apellido === '' || !in_array($estadoVerif, $estadosVerifValidos, true)) {
                        throw new DomainException('Datos del conductor incompletos o inválidos.');
                    }

                    $driver = $this->usuarioModel->findById($driverId);
                    if (!$driver || strtolower($driver['rol'] ?? '') !== 'conductor') {
                        throw new DomainException('Conductor no encontrado.');
                    }

                    $this->usuarioModel->updateProfile($driverId, $nombre, $apellido, $telefono, $driver['direccion'] ?? '');
                    $this->usuarioModel->updateVerificationStatus($driverId, $estadoVerif);
                    $_SESSION['success'] = 'Datos del conductor actualizados correctamente.';

                } elseif ($action === 'revoke_conductor') {
                    $driverId = filter_input(INPUT_POST, 'driver_id', FILTER_VALIDATE_INT);
                    if (!$driverId) {
                        throw new DomainException('ID de conductor inválido.');
                    }

                    $driver = $this->usuarioModel->findById($driverId);
                    if (!$driver || strtolower($driver['rol'] ?? '') !== 'conductor') {
                        throw new DomainException('Conductor no encontrado.');
                    }

                    $this->usuarioModel->updateRol($driverId, 'Cliente');
                    $_SESSION['success'] = 'El usuario fue dado de baja como conductor y regresó al rol Cliente.';

                } elseif ($action === 'create_ubicacion') {
                    $clienteEmail = filter_input(INPUT_POST, 'cliente_email', FILTER_VALIDATE_EMAIL);
                    $nombre = trim($_POST['nombre'] ?? '');
                    $descripcion = trim($_POST['descripcion'] ?? '');
                    $rutaId = filter_input(INPUT_POST, 'ruta_id', FILTER_VALIDATE_INT);
                    $latitud = filter_input(INPUT_POST, 'latitud', FILTER_VALIDATE_FLOAT);
                    $longitud = filter_input(INPUT_POST, 'longitud', FILTER_VALIDATE_FLOAT);

                    if (!$clienteEmail || $nombre === '' || !$rutaId || $latitud === false || $latitud === null || $longitud === false || $longitud === null) {
                        throw new DomainException('Complete todos los datos requeridos y marque un punto en el mapa.');
                    }

                    if ($latitud < -90 || $latitud > 90 || $longitud < -180 || $longitud > 180) {
                        throw new DomainException('Las coordenadas seleccionadas están fuera de rango.');
                    }

                    $cliente = $this->usuarioModel->findByEmail($clienteEmail);
                    if (!$cliente) {
                        throw new DomainException('No existe ningún usuario registrado con ese correo electrónico.');
                    }

                    $ruta = $this->rutaModel->findById($rutaId);
                    if (!$ruta) {
                        throw new DomainException('La ruta seleccionada no es válida.');
                    }

                    $ubicacionId = $this->ubicacionModel->create((int)$cliente['usuario_id'], $nombre, $descripcion, $latitud, $longitud);
                    if (!$ubicacionId) {
                        throw new RuntimeException('No se pudo crear la ubicación de servicio.');
                    }

                    $subId = $this->suscripcionModel->create((int)$cliente['usuario_id'], (int)$ubicacionId, $rutaId, 'al_dia');
                    if (!$subId) {
                        throw new RuntimeException('No se pudo crear la suscripción asociada.');
                    }

                    $_SESSION['success'] = 'Ubicación y suscripción registradas exitosamente para el cliente.';

                } elseif ($action === 'edit_ubicacion') {
                    $ubicacionId = filter_input(INPUT_POST, 'ubicacion_id', FILTER_VALIDATE_INT);
                    $suscripcionId = filter_input(INPUT_POST, 'suscripcion_id', FILTER_VALIDATE_INT);
                    $nombre = trim($_POST['nombre'] ?? '');
                    $descripcion = trim($_POST['descripcion'] ?? '');
                    $rutaId = filter_input(INPUT_POST, 'ruta_id', FILTER_VALIDATE_INT);

                    if (!$ubicacionId || !$suscripcionId || $nombre === '' || !$rutaId) {
                        throw new DomainException('Datos de modificación de ubicación incompletos.');
                    }

                    $subActual = $this->suscripcionModel->findById($suscripcionId);
                    if (!$subActual || (int)$subActual['ubicacion_id'] !== $ubicacionId) {
                        throw new DomainException('La suscripción o ubicación indicada no coincide.');
                    }

                    $rutaActual = $this->rutaModel->findById((int)$subActual['ruta_id']);
                    if ($rutaActual && ($rutaActual['estado_ruta'] ?? '') === 'activa') {
                        throw new DomainException('No se puede modificar una ubicación cuya ruta se encuentra activa en tránsito.');
                    }

                    $nuevaRuta = $this->rutaModel->findById($rutaId);
                    if (!$nuevaRuta) {
                        throw new DomainException('La ruta de destino seleccionada no existe.');
                    }

                    $this->ubicacionModel->updateDetalles($ubicacionId, $nombre, $descripcion);
                    $this->suscripcionModel->updateRuta($suscripcionId, $rutaId);

                    $_SESSION['success'] = 'Ubicación y ruta asignada actualizadas correctamente.';
                } else {
                    throw new DomainException('Acción administrativa no reconocida.');
                }
            } catch (DomainException $e) {
                $_SESSION['error'] = $e->getMessage();
            } catch (Throwable $e) {
                error_log('Error en GestorController::profile POST: ' . $e->getMessage());
                $_SESSION['error'] = 'Ocurrió un error interno. Intente nuevamente.';
            }

            header("Location: " . $this->getBasePath() . "profile");
            exit;
        }

        try {
            $user = $this->usuarioModel->findById((int)$_SESSION['user_id']);
            $conductores = $this->usuarioModel->findByRol('conductor');
            $rutas = $this->rutaModel->getAllRoutes();
            $paradas = $this->rutaModel->getParadasGlobales();
        } catch (Throwable $e) {
            error_log('Error en GestorController::profile GET: ' . $e->getMessage());
            $_SESSION['error'] = 'Ocurrió un error interno al cargar la consola administrativa. Intente nuevamente.';
            $user = null;
            $conductores = [];
            $rutas = [];
            $paradas = [];
        }

        require_once __DIR__ . '/../../../frontend/src/pages/gestor_profile.php';
    }

    /**
     * Gestión de Noticias (publicar, editar y eliminar comunicados).
     */
    public function noticias() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireGestorPost('news');
            $action = $_GET['action'] ?? '';

            try {
                if ($action === 'create') {
                    $titulo = trim($_POST['titulo'] ?? '');
                    $contenido = trim($_POST['contenido'] ?? '');
                    $rutaRaw = $_POST['ruta_id'] ?? '';
                    $rutaId = ($rutaRaw !== '' && filter_var($rutaRaw, FILTER_VALIDATE_INT)) ? (int)$rutaRaw : null;

                    if ($titulo === '' || $contenido === '') {
                        throw new DomainException('El título y el contenido son obligatorios.');
                    }

                    $createdId = $this->noticiaModel->create($titulo, $contenido, (int)$_SESSION['user_id'], $rutaId);
                    if (!$createdId) {
                        throw new RuntimeException('Fallo al insertar la noticia en la base de datos.');
                    }
                    $_SESSION['success'] = 'Noticia publicada exitosamente.';

                } elseif ($action === 'update') {
                    $noticiaId = filter_input(INPUT_POST, 'noticia_id', FILTER_VALIDATE_INT);
                    $titulo = trim($_POST['titulo'] ?? '');
                    $contenido = trim($_POST['contenido'] ?? '');
                    $rutaRaw = $_POST['ruta_id'] ?? '';
                    $rutaId = ($rutaRaw !== '' && filter_var($rutaRaw, FILTER_VALIDATE_INT)) ? (int)$rutaRaw : null;

                    if (!$noticiaId || $titulo === '' || $contenido === '') {
                        throw new DomainException('Datos de edición de noticia incompletos.');
                    }

                    $updated = $this->noticiaModel->update($noticiaId, $titulo, $contenido, $rutaId);
                    if (!$updated) {
                        throw new DomainException('No se pudo actualizar la noticia seleccionada.');
                    }
                    $_SESSION['success'] = 'Noticia actualizada correctamente.';

                } elseif ($action === 'delete') {
                    $noticiaId = filter_input(INPUT_POST, 'noticia_id', FILTER_VALIDATE_INT);
                    if (!$noticiaId) {
                        throw new DomainException('ID de noticia inválido.');
                    }

                    $deleted = $this->noticiaModel->delete($noticiaId);
                    if (!$deleted) {
                        throw new DomainException('No se encontró la noticia a eliminar.');
                    }
                    $_SESSION['success'] = 'Noticia eliminada correctamente.';
                } else {
                    throw new DomainException('Acción de noticias no reconocida.');
                }
            } catch (DomainException $e) {
                $_SESSION['error'] = $e->getMessage();
            } catch (Throwable $e) {
                error_log('Error en GestorController::noticias POST: ' . $e->getMessage());
                $_SESSION['error'] = 'Ocurrió un error interno. Intente nuevamente.';
            }

            header("Location: " . $this->getBasePath() . "news");
            exit;
        }

        try {
            $noticias = $this->noticiaModel->getAllNoticias();
            $rutas = $this->rutaModel->getAllRoutes();
        } catch (Throwable $e) {
            error_log('Error en GestorController::noticias GET: ' . $e->getMessage());
            $_SESSION['error'] = 'Ocurrió un error interno al cargar las noticias. Intente nuevamente.';
            $noticias = [];
            $rutas = [];
        }

        require_once __DIR__ . '/../../../frontend/src/pages/gestor_noticias.php';
    }
}
