<?php
namespace App\Controllers;

use App\Config\Database;
use App\Helpers\Csrf;
use App\Models\CamionRastreo;
use App\Models\HistorialRecorrido;
use App\Models\Noticia;
use App\Models\Notificacion;
use App\Models\Ruta;
use App\Models\UbicacionServicio;
use App\Models\Usuario;
use Exception;
use Throwable;

class ConductorController {
    private $usuarioModel;
    private $rutaModel;
    private $ubicacionModel;
    private $camionModel;
    private $historialModel;
    private $noticiaModel;
    private $notificacionModel;
    private $db;

    public function __construct(?array $deps = null) {
        if ($deps !== null) {
            $this->usuarioModel = $deps['usuarioModel'] ?? null;
            $this->rutaModel = $deps['rutaModel'] ?? null;
            $this->ubicacionModel = $deps['ubicacionModel'] ?? null;
            $this->camionModel = $deps['camionModel'] ?? null;
            $this->historialModel = $deps['historialModel'] ?? null;
            $this->noticiaModel = $deps['noticiaModel'] ?? null;
            $this->notificacionModel = $deps['notificacionModel'] ?? null;
            $this->db = $deps['db'] ?? null;
            return;
        }

        // Verificar autenticación y rol
        if (!isset($_SESSION['user_id']) || ($_SESSION['user_rol'] ?? '') !== 'conductor') {
            if ($this->isApiRequest()) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'error' => 'No autorizado. Se requiere sesión activa de conductor.'
                ]);
                exit;
            }
            header("Location: " . $this->getBasePath() . "auth");
            exit;
        }
        $this->usuarioModel = new Usuario();
        $this->rutaModel = new Ruta();
        $this->ubicacionModel = new UbicacionServicio();
        $this->camionModel = new CamionRastreo();
        $this->historialModel = new HistorialRecorrido();
        $this->noticiaModel = new Noticia();
        $this->notificacionModel = new Notificacion();
    }

    /**
     * Determina la ruta base absoluta desde la raíz del servidor (ej. '/' o '/SmartSach_FDT/public/').
     */
    private function getBasePath(): string {
        $base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        return rtrim($base, '/') . '/';
    }

    /**
     * Detecta si la petición actual corresponde a un endpoint API o llamada AJAX/JSON.
     */
    private function isApiRequest(): bool {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $xhr = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        return str_contains($uri, '/api/')
            || str_contains($accept, 'application/json')
            || str_contains($contentType, 'application/json')
            || $xhr === 'xmlhttprequest';
    }

    /**
     * Muestra el dashboard del conductor con el mapa y selector de rutas.
     */
    public function dashboard() {
        try {
            $conductorId = $_SESSION['user_id'];
            
            // Obtener todas las rutas disponibles para el selector
            $rutasDisponibles = $this->rutaModel->findAll();
            
            // Obtener la ruta seleccionada (por GET o la primera disponible)
            $rutaId = isset($_GET['ruta_id']) ? (int)$_GET['ruta_id'] : null;
            if (!$rutaId && !empty($rutasDisponibles)) {
                $rutaId = $rutasDisponibles[0]['ruta_id'];
            }
            
            // Obtener los clientes de la ruta seleccionada
            $clientes = [];
            $selectedRuta = null;
            if ($rutaId) {
                $clientes = $this->rutaModel->getClientesByRuta($rutaId);
                $selectedRuta = $this->rutaModel->findById($rutaId);
            }

            // Procesar acciones POST (Iniciar/Finalizar ruta)
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $action = $_GET['action'] ?? '';
                
                if ($action === 'start' && $rutaId) {
                    $this->rutaModel->updateEstado($rutaId, 'activa');
                    try {
                        $this->historialModel->iniciarTurno((int)$rutaId, (int)$conductorId);
                    } catch (Throwable $histErr) {
                        error_log('Error al registrar inicio de turno en historial_recorridos: ' . $histErr->getMessage());
                    }
                    $_SESSION['success'] = "¡Ruta iniciada! La recolección ha comenzado y se registró en su bitácora.";
                } elseif ($action === 'finish' && $rutaId) {
                    $this->rutaModel->updateEstado($rutaId, 'inactiva');
                    try {
                        $this->historialModel->finalizarTurno((int)$rutaId, (int)$conductorId);
                    } catch (Throwable $histErr) {
                        error_log('Error al registrar fin de turno en historial_recorridos: ' . $histErr->getMessage());
                    }
                    $_SESSION['success'] = "Servicio de recolección finalizado y guardado en su bitácora.";
                }
                // Redirección absoluta segura para evitar ERR_TOO_MANY_REDIRECTS
                header("Location: " . $this->getBasePath() . "conductor/dashboard?ruta_id=" . (int)$rutaId);
                exit;
            }

            // Cargar la vista
            require_once __DIR__ . '/../../../frontend/src/pages/conductor_dashboard.php';
            
        } catch (Exception $e) {
            error_log('Error en ConductorController::dashboard: ' . $e->getMessage());
            $_SESSION['error'] = "Error al cargar el dashboard del conductor. Intente nuevamente.";
            // Renderizar estado seguro en lugar de redirigir a sí mismo (evita ERR_TOO_MANY_REDIRECTS)
            $rutasDisponibles = [];
            $clientes = [];
            $selectedRuta = null;
            $rutaId = null;
            require_once __DIR__ . '/../../../frontend/src/pages/conductor_dashboard.php';
        }
    }

    /**
     * Muestra la lista de clientes y paradas asignadas a la ruta seleccionada.
     */
    public function clientes() {
        $rutasDisponibles = [];
        $clientes = [];
        $selectedRuta = null;
        $rutaId = null;
        $totalClientes = 0;
        $clientesAlDia = 0;
        $clientesMorosos = 0;

        try {
            $rutasDisponibles = $this->rutaModel->findAll();

            $rutaId = filter_input(INPUT_GET, 'ruta_id', FILTER_VALIDATE_INT);
            if (!$rutaId && !empty($rutasDisponibles)) {
                $rutaId = (int)$rutasDisponibles[0]['ruta_id'];
            }

            if ($rutaId) {
                $selectedRuta = $this->rutaModel->findById($rutaId);
                if ($selectedRuta) {
                    $clientes = $this->rutaModel->getClientesByRuta($rutaId) ?: [];
                    $totalClientes = count($clientes);
                    foreach ($clientes as $c) {
                        if (($c['estado_financiero'] ?? '') === 'moroso') {
                            $clientesMorosos++;
                        } else {
                            $clientesAlDia++;
                        }
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('Error en ConductorController::clientes: ' . $e->getMessage());
            $_SESSION['error'] = 'Ocurrió un error interno al cargar la lista de clientes. Intente nuevamente.';
        }

        require_once __DIR__ . '/../../../frontend/src/pages/conductor_clientes.php';
    }

    /**
     * Muestra la sección de Avisos, Comunicados y Bitácora de Turnos del conductor.
     */
    public function avisos() {
        $conductorId = (int)$_SESSION['user_id'];
        $notificaciones = [];
        $noLeidasCount = 0;
        $noticias = [];
        $historialTurnos = [];
        $turnosMes = 0;
        $turnoActivo = null;
        $ultimoTurno = null;

        try {
            $notificaciones = $this->notificacionModel->findByUsuarioId($conductorId) ?: [];
            foreach ($notificaciones as $n) {
                if (empty($n['leido'])) {
                    $noLeidasCount++;
                }
            }

            $todasNoticias = $this->noticiaModel->getAllNoticias();
            $noticias = is_array($todasNoticias) ? array_slice($todasNoticias, 0, 6) : [];

            $historialTurnos = $this->historialModel->findByConductorId($conductorId, 50);
            $turnosMes = $this->historialModel->countCompletedThisMonth($conductorId);
            $turnoActivo = $this->historialModel->findActiveByConductorId($conductorId);
            $ultimoTurno = !empty($historialTurnos) ? $historialTurnos[0] : null;
        } catch (Throwable $e) {
            error_log('Error en ConductorController::avisos: ' . $e->getMessage());
            $_SESSION['error'] = 'Ocurrió un error interno al cargar los avisos y la bitácora. Intente nuevamente.';
        }

        require_once __DIR__ . '/../../../frontend/src/pages/conductor_avisos.php';
    }

    /**
     * Endpoint POST protegido por CSRF para marcar una notificación del conductor como leída.
     */
    public function marcarNotificacionLeida() {
        $redirectUrl = $this->getBasePath() . 'conductor/avisos';

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . $redirectUrl);
            exit;
        }

        Csrf::requireValid(false, $redirectUrl);

        try {
            $notificacionId = filter_input(INPUT_POST, 'notificacion_id', FILTER_VALIDATE_INT);
            if (!$notificacionId) {
                $_SESSION['error'] = 'Identificador de notificación inválido.';
            } else {
                $updated = $this->notificacionModel->markAsReadForUsuario((int)$notificacionId, (int)$_SESSION['user_id']);
                if ($updated) {
                    $_SESSION['success'] = 'Notificación marcada como leída.';
                } else {
                    $_SESSION['error'] = 'No se encontró la notificación indicada.';
                }
            }
        } catch (Throwable $e) {
            error_log('Error en ConductorController::marcarNotificacionLeida: ' . $e->getMessage());
            $_SESSION['error'] = 'Ocurrió un error interno. Intente nuevamente.';
        }

        header('Location: ' . $redirectUrl);
        exit;
    }

    /**
     * Endpoint API: Obtiene los clientes de una ruta específica (formato JSON).
     */
    public function getClientesPorRuta() {
        try {
            header('Content-Type: application/json');
            
            $rutaId = isset($_GET['ruta_id']) ? (int)$_GET['ruta_id'] : 0;
            if ($rutaId <= 0) {
                echo json_encode(['error' => 'ID de ruta inválido']);
                return;
            }
            
            $clientes = $this->rutaModel->getClientesByRuta($rutaId);
            echo json_encode(['success' => true, 'clientes' => $clientes]);
            
        } catch (Throwable $e) {
            error_log('Error en ConductorController::getClientesPorRuta: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Ocurrió un error interno. Intente nuevamente.']);
        }
    }

    /**
     * Muestra el perfil de solo lectura del conductor.
     */
    public function profile() {
        try {
            $user = $this->usuarioModel->findById($_SESSION['user_id']);
            $rutasDisponibles = $this->rutaModel->findAll();
            $rutaAsignada = null;
            foreach ($rutasDisponibles as $rt) {
                if (($rt['estado_ruta'] ?? '') === 'activa') {
                    $rutaAsignada = $rt;
                    break;
                }
            }
            if (!$rutaAsignada && !empty($rutasDisponibles)) {
                $rutaAsignada = $rutasDisponibles[0];
            }
            require_once __DIR__ . '/../../../frontend/src/pages/conductor_profile.php';
        } catch (Exception $e) {
            error_log('Error en ConductorController::profile: ' . $e->getMessage());
            $_SESSION['error'] = "Error al cargar el perfil del conductor.";
            header("Location: " . $this->getBasePath() . "conductor/dashboard");
            exit;
        }
    }

    /**
     * Endpoint API: Actualiza la ubicación del camión en tiempo real (POST).
     * Envuelve la lógica en try-catch y realiza validación estricta de tipos.
     */
    public function updateLocation() {
        header('Content-Type: application/json');

        $rawInput = file_get_contents('php://input');
        $response = $this->processUpdateLocation($rawInput === false ? '' : $rawInput);

        if ($response['status'] !== 200) {
            http_response_code($response['status']);
        }

        echo json_encode($response['body']);
    }

    /**
     * Lógica aislada y testeable de updateLocation().
     * Retorna ['status' => int, 'body' => array] preservando exactamente el comportamiento original.
     */
    public function processUpdateLocation(string $rawInput): array {
        try {
            // Leer el cuerpo de la petición (JSON)
            $input = json_decode($rawInput, true);
            
            if (!$input) {
                return [
                    'status' => 400,
                    'body' => [
                        'success' => false,
                        'error' => 'No se recibieron datos JSON válidos.'
                    ]
                ];
            }

            // Validar ruta_id
            $rutaId = isset($input['ruta_id']) ? $input['ruta_id'] : null;
            if ($rutaId === null || !filter_var($rutaId, FILTER_VALIDATE_INT)) {
                return [
                    'status' => 400,
                    'body' => [
                        'success' => false,
                        'error' => 'El campo ruta_id es inválido o no provisto.'
                    ]
                ];
            }
            $rutaId = (int)$rutaId;

            // Validar latitud y longitud (validación estricta de tipos)
            $latitud = isset($input['latitud']) ? $input['latitud'] : null;
            $longitud = isset($input['longitud']) ? $input['longitud'] : null;

            if ($latitud === null || $longitud === null || !is_numeric($latitud) || !is_numeric($longitud)) {
                // Si no se envían coordenadas (inicialización), establecer por defecto
                $latitud = 8.444901056161243;
                $longitud = -82.42998653395294;
            } else {
                $latitud = floatval($latitud);
                $longitud = floatval($longitud);
                
                // Validar límites geográficos de David, Chiriquí (Geo-fencing)
                if ($latitud < 8.3800 || $latitud > 8.4800 || $longitud < -82.4800 || $longitud > -82.4000) {
                    return [
                        'status' => 400,
                        'body' => [
                            'success' => false,
                            'error' => 'Coordenadas fuera de rango. El servicio solo opera en David, Chiriquí.'
                        ]
                    ];
                }
            }

            // Verificar si ya existe un registro de camión para la ruta
            $camion = $this->camionModel->findByRutaId($rutaId);
            
            if ($camion) {
                // Sentencia preparada por PDO encapsulada en el modelo
                $resultado = $this->camionModel->updateUbicacion($camion['camion_id'], $latitud, $longitud);
                if (!$resultado) {
                    throw new Exception("Error al actualizar las coordenadas en la base de datos.");
                }
            } else {
                // Si no existe, insertar un registro inicial con placa simulada
                $db = $this->db ?? Database::getConnection();
                $sql = "INSERT INTO public.camiones_rastreo (ruta_id, placa_vehiculo, latitud, longitud) 
                        VALUES (:ruta_id, :placa, :latitud, :longitud)";
                $stmt = $db->prepare($sql);
                $placa = 'CAM-' . $rutaId;
                $resultado = $stmt->execute([
                    'ruta_id' => $rutaId,
                    'placa' => $placa,
                    'latitud' => $latitud,
                    'longitud' => $longitud
                ]);
                if (!$resultado) {
                    throw new Exception("Error al insertar la ubicación inicial del camión.");
                }
            }

            return [
                'status' => 200,
                'body' => [
                    'success' => true,
                    'message' => 'Ubicación actualizada con éxito.',
                    'posicion' => [
                        'latitud' => $latitud,
                        'longitud' => $longitud
                    ]
                ]
            ];

        } catch (Throwable $e) {
            error_log('Error en ConductorController::updateLocation: ' . $e->getMessage());
            return [
                'status' => 500,
                'body' => [
                    'success' => false,
                    'error' => 'Ocurrió un error interno. Intente nuevamente.'
                ]
            ];
        }
    }
}