<?php
namespace App\Controllers;

use App\Helpers\Csrf;
use App\Models\Pago;
use App\Models\ReporteIncidencia;
use App\Models\Suscripcion;
use DomainException;
use Throwable;

class PaymentController {
    private $pagoModel;
    private $suscripcionModel;
    private $reporteModel;

    public function __construct() {
        $this->pagoModel = new Pago();
        $this->suscripcionModel = new Suscripcion();
        $this->reporteModel = new ReporteIncidencia();
    }

    /**
     * Muestra el historial y estado de cuenta de pagos.
     */
    public function index() {
        if (!isset($_SESSION['user_id'])) {
            header("Location: auth");
            exit;
        }

        $userId = $_SESSION['user_id'];
        $historial = [];
        $tieneDeuda = false;
        $suscripcionesMorosas = [];
        $todasLasSuscripciones = [];
        $totalDeuda = 0.0;
        $notifRepliesCount = 0;

        try {
            $notifRepliesCount = $this->reporteModel->getUnreadRepliesCount($userId);
            $historial = $this->pagoModel->findByUsuarioId($userId);
            $suscripciones = $this->suscripcionModel->findByUsuarioId($userId);

            foreach ($suscripciones as $sub) {
                $monto = isset($sub['monto_calculado']) ? (float)$sub['monto_calculado'] : 15.00;
                $sub['monto_calculado'] = $monto;
                $todasLasSuscripciones[] = $sub;

                if (($sub['estado_pago'] ?? '') === 'moroso') {
                    $tieneDeuda = true;
                    $suscripcionesMorosas[] = $sub;
                    $totalDeuda += $monto;
                }
            }
        } catch (Throwable $e) {
            error_log('Error en PaymentController::index: ' . $e->getMessage());
            $_SESSION['error'] = 'Ocurrió un error interno. Intente nuevamente.';
        }

        require_once __DIR__ . '/../../../frontend/src/pages/payments.php';
    }

    /**
     * Procesa la simulación de pago.
     */
    public function pay() {
        if (!isset($_SESSION['user_id'])) {
            header("Location: auth");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::requireValid(false, 'payments');

            $userId = (int)$_SESSION['user_id'];
            $suscripcionId = filter_input(INPUT_POST, 'suscripcion_id', FILTER_VALIDATE_INT);
            
            try {
                if (!$suscripcionId) {
                    throw new DomainException("ID de suscripción inválido.");
                }

                // Verificar en SQL que la suscripción exista y pertenezca al usuario autenticado (anti-IDOR)
                $subData = $this->suscripcionModel->findByIdAndUsuarioId($suscripcionId, $userId);
                if (!$subData) {
                    throw new DomainException("Suscripción no encontrada o no autorizada.");
                }

                $monto = isset($subData['monto_calculado']) ? (float)$subData['monto_calculado'] : 15.00;

                // Validación estricta de tipos: asegurar que el monto es estrictamente numérico
                if (!is_numeric($monto) || $monto <= 0) {
                    throw new DomainException("El monto calculado no es un valor numérico válido.");
                }

                // Validar método de pago permitido (incluyendo Yappy)
                $metodoRaw = strtolower(trim($_POST['metodo_pago'] ?? ''));
                $metodosPermitidos = ['tarjeta', 'yappy', 'ach', 'paypal'];
                if ($metodoRaw === '' || !in_array($metodoRaw, $metodosPermitidos, true)) {
                    throw new DomainException("Debe seleccionar un método de pago válido.");
                }

                $metodo = 'pago_' . $metodoRaw;
                $this->pagoModel->procesarPago((int)$suscripcionId, $monto, $metodo);

                $_SESSION['success'] = "¡Pago realizado con éxito! Tu cuenta está ahora al día.";
                header("Location: payments");
                exit;
            } catch (DomainException $e) {
                $_SESSION['error'] = $e->getMessage();
                header("Location: payments");
                exit;
            } catch (Throwable $e) {
                error_log('Error en PaymentController::pay: ' . $e->getMessage());
                $_SESSION['error'] = "Ocurrió un error interno. Intente nuevamente.";
                header("Location: payments");
                exit;
            }
        }
    }
}

