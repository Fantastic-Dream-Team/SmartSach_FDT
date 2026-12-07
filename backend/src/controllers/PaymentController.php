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

    public function __construct(?array $deps = null) {
        if ($deps !== null) {
            $this->pagoModel = $deps['pagoModel'] ?? null;
            $this->suscripcionModel = $deps['suscripcionModel'] ?? null;
            $this->reporteModel = $deps['reporteModel'] ?? null;
            return;
        }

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

        $summary = $this->buildAccountSummary((int)$_SESSION['user_id']);
        $historial = $summary['historial'];
        $tieneDeuda = $summary['tieneDeuda'];
        $suscripcionesMorosas = $summary['suscripcionesMorosas'];
        $todasLasSuscripciones = $summary['todasLasSuscripciones'];
        $totalDeuda = $summary['totalDeuda'];
        $notifRepliesCount = $summary['notifRepliesCount'];

        if ($summary['error'] !== null) {
            $_SESSION['error'] = $summary['error'];
        }

        require_once __DIR__ . '/../../../frontend/src/pages/payments.php';
    }

    /**
     * Lógica aislada y testeable de index() para construir el estado de cuenta y tarifas.
     */
    public function buildAccountSummary(int $userId): array {
        $historial = [];
        $tieneDeuda = false;
        $suscripcionesMorosas = [];
        $todasLasSuscripciones = [];
        $totalDeuda = 0.0;
        $notifRepliesCount = 0;
        $error = null;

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
            $error = 'Ocurrió un error interno. Intente nuevamente.';
        }

        return [
            'historial' => $historial,
            'tieneDeuda' => $tieneDeuda,
            'suscripcionesMorosas' => $suscripcionesMorosas,
            'todasLasSuscripciones' => $todasLasSuscripciones,
            'totalDeuda' => $totalDeuda,
            'notifRepliesCount' => $notifRepliesCount,
            'error' => $error,
        ];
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

            $result = $this->processPaymentRequest($userId, $suscripcionId, $_POST);

            if ($result['success']) {
                $_SESSION['success'] = $result['message'];
            } else {
                $_SESSION['error'] = $result['error'];
            }

            header("Location: payments");
            exit;
        }
    }

    /**
     * Lógica aislada y testeable de pay().
     * Preserva exactamente las validaciones, cálculo de monto y manejo de excepciones originales.
     */
    public function processPaymentRequest(int $userId, mixed $rawSuscripcionId, array $postData): array {
        $suscripcionId = is_int($rawSuscripcionId)
            ? $rawSuscripcionId
            : filter_var($rawSuscripcionId, FILTER_VALIDATE_INT);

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
            $metodoRaw = strtolower(trim($postData['metodo_pago'] ?? ''));
            $metodosPermitidos = ['tarjeta', 'yappy', 'ach', 'paypal'];
            if ($metodoRaw === '' || !in_array($metodoRaw, $metodosPermitidos, true)) {
                throw new DomainException("Debe seleccionar un método de pago válido.");
            }

            $metodo = 'pago_' . $metodoRaw;
            $this->pagoModel->procesarPago((int)$suscripcionId, $monto, $metodo);

            return [
                'success' => true,
                'message' => '¡Pago realizado con éxito! Tu cuenta está ahora al día.',
                'monto' => $monto,
                'metodo' => $metodo,
            ];
        } catch (DomainException $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        } catch (Throwable $e) {
            error_log('Error en PaymentController::pay: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Ocurrió un error interno. Intente nuevamente.',
            ];
        }
    }
}

