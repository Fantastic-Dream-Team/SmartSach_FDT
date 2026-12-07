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
    private $ubicacionModel;
    private $suscripcionModel;
    private $noticiaModel;
    private $reporteModel;
    private $camionModel;

    public function __construct(?array $deps = null) {
        if ($deps !== null) {
            $this->ubicacionModel = $deps['ubicacionModel'] ?? null;
            $this->suscripcionModel = $deps['suscripcionModel'] ?? null;
            $this->noticiaModel = $deps['noticiaModel'] ?? null;
            $this->reporteModel = $deps['reporteModel'] ?? null;
            $this->camionModel = $deps['camionModel'] ?? null;
            return;
        }

        $this->ubicacionModel = new UbicacionServicio();
        $this->suscripcionModel = new Suscripcion();
        $this->noticiaModel = new Noticia();
        $this->reporteModel = new ReporteIncidencia();
        $this->camionModel = null;
    }

    /**
     * Muestra la pantalla principal del panel de usuario.
     */
    public function index() {
        if (!isset($_SESSION['user_id'])) {
            header("Location: auth");
            exit;
        }

        $userId = $_SESSION['user_id'];
        $rutas = [];
        $selectedRuta = null;
        $estadoCuenta = 'Paz y Salvo';
        $saldoPendiente = 0.00;
        $zonaRutas = [];
        $noticias = [];
        $notifRepliesCount = 0;

        try {
            $notifRepliesCount = $this->reporteModel->getUnreadRepliesCount($userId);

            // Obtener suscripciones para mapear el ruta_id correspondiente y el estado de cuenta
            $suscripciones = $this->suscripcionModel->findByUsuarioId($userId);
            $subMap = [];

            if ($suscripciones) {
                foreach ($suscripciones as $sub) {
                    $subMap[$sub['ubicacion_id']] = $sub;
                    if ($sub['estado_pago'] === 'moroso') {
                        $estadoCuenta = 'Moroso';
                    }
                }
            }

            // Obtener ubicaciones y mapear a $rutas
            $ubicaciones = $this->ubicacionModel->findByUsuarioId($userId);

            foreach ($ubicaciones as $u) {
                $sub = $subMap[$u['ubicacion_id']] ?? null;
                if (!$sub) {
                    continue; // Ocultar ubicaciones que ya fueron dadas de baja
                }
                $rutas[] = [
                    'id' => $u['ubicacion_id'],
                    'suscripcion_id' => $sub ? (int)$sub['suscripcion_id'] : null,
                    'ruta_id' => $sub ? (int)$sub['ruta_id'] : 1,
                    'nombre' => $u['nombre_referencia'],
                    'descripcion' => $u['descripcion_direccion'],
                    'latitud' => $u['latitud'],
                    'longitud' => $u['longitud'],
                    'costo' => number_format((float)($sub['monto_calculado'] ?? 15.00), 2),
                    'conductor_nombre' => $sub['nombre_ruta'] ?? 'Ruta asignada',
                    'estado' => 'Activa',
                    'zona_estado' => 'en_ruta'
                ];
            }

            $rutaId = filter_input(INPUT_GET, 'ruta_id', FILTER_VALIDATE_INT);

            if ($rutaId) {
                foreach ($rutas as $r) {
                    if (intval($r['id']) === $rutaId) {
                        $selectedRuta = $r;
                        break;
                    }
                }
            }

            if (!$selectedRuta && !empty($rutas)) {
                $selectedRuta = $rutas[0];
            }

            // Simular zonaRutas para Leaflet Routing Machine
            if ($selectedRuta) {
                $baseLat = floatval($selectedRuta['latitud']);
                $baseLng = floatval($selectedRuta['longitud']);
                $zonaRutas = [
                    ['latitud' => $baseLat + 0.001, 'longitud' => $baseLng + 0.001],
                    ['latitud' => $baseLat - 0.001, 'longitud' => $baseLng - 0.001],
                    ['latitud' => $baseLat + 0.002, 'longitud' => $baseLng - 0.001]
                ];
            }

            // Obtener noticias de reciclaje y anuncios
            $noticiasData = $this->noticiaModel->getAllNoticias();
            if (is_array($noticiasData)) {
                $noticias = $noticiasData;
            }
        } catch (Throwable $e) {
            error_log('Error en DashboardController::index: ' . $e->getMessage());
            $_SESSION['error'] = 'Ocurrió un error interno. Intente nuevamente.';
        }

        // Renderizar la vista
        require_once __DIR__ . '/../../../frontend/src/pages/dashboard.php';
    }

    /**
     * Endpoint API: Obtiene la última posición del camión filtrando por ruta_id (GET).
     * Retorna un JSON limpio con la latitud y longitud.
     */
    public function getTruckPosition() {
        header('Content-Type: application/json');

        $response = $this->resolveTruckPosition($_SESSION ?? [], $_GET ?? []);

        if ($response['status'] !== 200) {
            http_response_code($response['status']);
        }

        echo json_encode($response['body']);
    }

    /**
     * Lógica aislada y testeable de getTruckPosition().
     * Retorna ['status' => int, 'body' => array] preservando exactamente el comportamiento original.
     */
    public function resolveTruckPosition(array $session, array $query): array {
        try {
            if (!isset($session['user_id'])) {
                return [
                    'status' => 401,
                    'body' => [
                        'success' => false,
                        'error' => 'No autorizado. Debe iniciar sesión para consultar el rastreo.'
                    ]
                ];
            }

            $rutaId = isset($query['ruta_id']) ? $query['ruta_id'] : null;
            
            // Validar que ruta_id sea un entero numérico válido
            if ($rutaId === null || !filter_var($rutaId, FILTER_VALIDATE_INT)) {
                return [
                    'status' => 400,
                    'body' => [
                        'success' => false,
                        'error' => 'El parámetro ruta_id es inválido o no numérico.'
                    ]
                ];
            }
            $rutaId = (int)$rutaId;

            $camionModel = $this->camionModel ?? new CamionRastreo();
            $posicion = $camionModel->findByRutaId($rutaId);

            if ($posicion) {
                $lat = floatval($posicion['latitud']);
                $lon = floatval($posicion['longitud']);

                // Geo-fencing de lectura: Ignorar coordenadas antiguas fuera del rango de David
                if ($lat < 8.3800 || $lat > 8.4800 || $lon < -82.4800 || $lon > -82.4000) {
                    return [
                        'status' => 200,
                        'body' => [
                            'success' => false,
                            'message' => 'El camión se encuentra fuera de la zona operativa actual.'
                        ]
                    ];
                }

                return [
                    'status' => 200,
                    'body' => [
                        'success' => true,
                        'posicion' => [
                            'latitud' => $lat,
                            'longitud' => $lon,
                            'ultima_actualizacion' => $posicion['ultima_actualizacion']
                        ]
                    ]
                ];
            } else {
                return [
                    'status' => 200,
                    'body' => [
                        'success' => false,
                        'message' => 'No hay ubicación activa de camión registrada para esta ruta.'
                    ]
                ];
            }

        } catch (Throwable $e) {
            error_log('Error en DashboardController::getTruckPosition: ' . $e->getMessage());
            return [
                'status' => 500,
                'body' => [
                    'success' => false,
                    'error' => 'Ocurrió un error interno. Intente nuevamente.'
                ]
            ];
        }
    }

    /**
     * Da de baja a una suscripción (soft delete).
     */
    public function cancelSubscription() {
        header('Content-Type: application/json');
        
        try {
            if (!isset($_SESSION['user_id'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'No autorizado']);
                return;
            }

            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
                return;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $csrfToken = is_array($input) && isset($input['csrf_token']) ? (string)$input['csrf_token'] : null;
            Csrf::requireValid(true, null, $csrfToken);

            $suscripcionId = is_array($input) ? ($input['suscripcion_id'] ?? null) : null;
            
            if (!$suscripcionId || !filter_var($suscripcionId, FILTER_VALIDATE_INT)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'ID de suscripción inválido']);
                return;
            }

            $userId = (int)$_SESSION['user_id'];
            
            // Verificar en SQL que la suscripción pertenezca al usuario autenticado (anti-IDOR)
            $suscripcion = $this->suscripcionModel->findByIdAndUsuarioId((int)$suscripcionId, $userId);
            if (!$suscripcion) {
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'error' => 'Suscripción no encontrada o no autorizada.'
                ]);
                return;
            }

            if ($suscripcion['estado_pago'] === 'moroso') {
                http_response_code(403);
                echo json_encode([
                    'success' => false, 
                    'error' => 'No puedes darte de baja si tienes un saldo pendiente. Por favor, cancela tu deuda antes de proceder.'
                ]);
                return;
            }

            $resultado = $this->suscripcionModel->cancel((int)$suscripcionId, $userId);
            
            if ($resultado) {
                echo json_encode(['success' => true, 'message' => 'Suscripción dada de baja con éxito']);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Error al dar de baja la suscripción']);
            }
        } catch (Throwable $e) {
            error_log('Error en DashboardController::cancelSubscription: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Error interno del servidor.']);
        }
    }
}

