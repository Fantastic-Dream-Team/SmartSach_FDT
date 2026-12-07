<?php
namespace App\Controllers;

use App\Helpers\Csrf;
use App\Models\Notificacion;
use App\Models\ReporteIncidencia;
use App\Models\UbicacionServicio;
use DomainException;
use RuntimeException;
use Throwable;

class SupportController {
    private $reporteModel;
    private $ubicacionModel;
    private $notificacionModel;

    public function __construct() {
        $this->reporteModel = new ReporteIncidencia();
        $this->ubicacionModel = new UbicacionServicio();
        $this->notificacionModel = new Notificacion();
    }

    /**
     * Muestra la página de ayuda y reportes.
     */
    public function index() {
        if (!isset($_SESSION['user_id'])) {
            header("Location: auth");
            exit;
        }

        $userId = $_SESSION['user_id'];
        $ubicaciones = [];
        $reportes = [];
        $respuestasPorReporte = [];
        $notifRepliesCount = 0;

        try {
            $ubicaciones = $this->ubicacionModel->findByUsuarioId($userId);
            $reportes = $this->reporteModel->findByUsuarioId($userId);
            $notifRepliesCount = $this->reporteModel->getUnreadRepliesCount($userId);

            // Vincular notificaciones de seguimiento del gestor con cada reporte por código (#00XX)
            $notificaciones = $this->notificacionModel->findByUsuarioId($userId);
            foreach ($notificaciones as $notif) {
                if (($notif['tipo_notificacion'] ?? '') !== 'incidencia') {
                    continue;
                }
                if (preg_match('/#(\d+)/', (string)($notif['titulo'] ?? ''), $matches)) {
                    $repIdMatch = (int)$matches[1];
                    if (!isset($respuestasPorReporte[$repIdMatch])) {
                        $respuestasPorReporte[$repIdMatch] = [
                            'titulo'  => (string)($notif['titulo'] ?? ''),
                            'mensaje' => (string)($notif['mensaje'] ?? ''),
                            'fecha'   => (string)($notif['fecha_envio'] ?? '')
                        ];
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('Error en SupportController::index: ' . $e->getMessage());
            $_SESSION['error'] = 'Ocurrió un error interno. Intente nuevamente.';
        }

        require_once __DIR__ . '/../../../frontend/src/pages/help.php';
    }

    /**
     * Endpoint API JSON para consultar notificaciones de incidencias no leídas del cliente.
     */
    public function notifications() {
        header('Content-Type: application/json');
        if (!isset($_SESSION['user_id']) || ($_SESSION['user_rol'] ?? '') !== 'cliente') {
            http_response_code(401);
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
            return;
        }
        try {
            $unread = $this->reporteModel->getUnreadRepliesCount((int)$_SESSION['user_id']);
            echo json_encode(['status' => 'success', 'unread_count' => $unread]);
        } catch (Throwable $e) {
            error_log('Error en SupportController::notifications: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Ocurrió un error interno. Intente nuevamente.']);
        }
    }

    /**
     * Procesa la creación de un nuevo reporte de servicio.
     */
    public function submitReport() {
        if (!isset($_SESSION['user_id'])) {
            header("Location: auth");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::requireValid(false, 'help');

            $userId = (int)$_SESSION['user_id'];
            $ubicacionId = filter_input(INPUT_POST, 'ubicacion_id', FILTER_VALIDATE_INT);
            $tipoIncidencia = htmlspecialchars(trim($_POST['tipo_incidencia'] ?? 'otro'), ENT_QUOTES, 'UTF-8');
            $descripcion = htmlspecialchars(trim($_POST['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8');

            try {
                if (empty($descripcion)) {
                    throw new DomainException("La descripción del problema es obligatoria.");
                }
                
                if (!$ubicacionId) {
                    throw new DomainException("Debe seleccionar una ubicación de servicio relacionada.");
                }

                // Verificar en SQL que la ubicación pertenezca al usuario autenticado (anti-IDOR)
                $ubicacion = $this->ubicacionModel->findByIdAndUsuarioId($ubicacionId, $userId);
                if (!$ubicacion) {
                    throw new DomainException("Ubicación no encontrada o no autorizada.");
                }

                // Tipos permitidos por el esquema: 'no_paso_camion', 'mala_atencion', 'desperdicio_en_via', 'otro'
                $validTipos = ['no_paso_camion', 'mala_atencion', 'desperdicio_en_via', 'otro'];
                if (!in_array($tipoIncidencia, $validTipos)) {
                    $tipoIncidencia = 'otro';
                }

                $reportId = $this->reporteModel->create($userId, $ubicacionId, $tipoIncidencia, $descripcion);
                if (!$reportId) {
                    throw new RuntimeException("Error al guardar el reporte.");
                }

                $_SESSION['report_submitted'] = [
                    'id' => (int)$reportId,
                    'tipo' => $tipoIncidencia
                ];
                header("Location: help");
                exit;
            } catch (DomainException $e) {
                $_SESSION['error'] = $e->getMessage();
                header("Location: help");
                exit;
            } catch (Throwable $e) {
                error_log('Error en SupportController::submitReport: ' . $e->getMessage());
                $_SESSION['error'] = "Ocurrió un error interno. Intente nuevamente.";
                header("Location: help");
                exit;
            }
        }
    }
}

