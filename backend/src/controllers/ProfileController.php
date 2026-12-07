<?php
namespace App\Controllers;

use App\Helpers\Csrf;
use App\Models\ReporteIncidencia;
use App\Models\Ruta;
use App\Models\Suscripcion;
use App\Models\UbicacionServicio;
use App\Models\Usuario;
use DomainException;
use RuntimeException;
use Throwable;

class ProfileController {
    private $usuarioModel;
    private $ubicacionModel;
    private $rutaModel;
    private $reporteModel;

    public function __construct() {
        $this->usuarioModel = new Usuario();
        $this->ubicacionModel = new UbicacionServicio();
        $this->rutaModel = new Ruta();
        $this->reporteModel = new ReporteIncidencia();
    }

    /**
     * Muestra la página de perfil.
     */
    public function index() {
        if (!isset($_SESSION['user_id'])) {
            header("Location: auth");
            exit;
        }

        $userId = $_SESSION['user_id'];
        $ubicaciones = [];
        $rutasDisponibles = [];
        $zonas = [];
        $totalReportes = 0;
        $notifRepliesCount = 0;

        try {
            $user = $this->usuarioModel->findById($userId);
            $totalReportes = $this->reporteModel->getTotalCountByUsuario($userId);
            $notifRepliesCount = $this->reporteModel->getUnreadRepliesCount($userId);

            if (!$user) {
                $user = [
                    'usuario_id' => $userId,
                    'nombre' => $_SESSION['user_nombre'] ?? 'Usuario',
                    'apellido' => 'Supabase',
                    'correo_electronico' => $_SESSION['user_email'] ?? 'correo@ejemplo.com',
                    'telefono' => '6000-0000',
                    'direccion' => 'David, Chiriquí',
                    'cedula' => '0-000-0000'
                ];
            }

            // Obtener ubicaciones del usuario
            $ubicacionesRaw = $this->ubicacionModel->findByUsuarioId($userId);

            $suscripcionModel = new Suscripcion();
            $suscripciones = $suscripcionModel->findByUsuarioId($userId);
            $subMap = [];
            foreach ($suscripciones as $sub) {
                $subMap[$sub['ubicacion_id']] = $sub;
            }

            foreach ($ubicacionesRaw as $u) {
                $sub = $subMap[$u['ubicacion_id']] ?? null;
                if ($sub) {
                    $u['suscripcion_id'] = (int)$sub['suscripcion_id'];
                    $u['estado_pago'] = (string)($sub['estado_pago'] ?? 'al_dia');
                    $u['monto_calculado'] = isset($sub['monto_calculado']) ? (float)$sub['monto_calculado'] : 15.00;
                    $u['nombre_ruta'] = (string)($sub['nombre_ruta'] ?? '');
                    $ubicaciones[] = $u;
                }
            }

            $rutasDisponibles = $this->rutaModel->getAllRoutes();
        } catch (Throwable $e) {
            error_log('Error en ProfileController::index: ' . $e->getMessage());
            $_SESSION['error'] = 'Ocurrió un error interno. Intente nuevamente.';
            $user = [
                'usuario_id' => $userId,
                'nombre' => $_SESSION['user_nombre'] ?? 'Usuario',
                'apellido' => '',
                'correo_electronico' => $_SESSION['user_email'] ?? '',
                'telefono' => '',
                'direccion' => '',
                'cedula' => ''
            ];
        }

        require_once __DIR__ . '/../../../frontend/src/pages/profile.php';
    }

    /**
     * Actualiza la información personal.
     */
    public function update() {
        if (!isset($_SESSION['user_id'])) {
            header("Location: auth");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::requireValid(false, 'profile');

            $userId = $_SESSION['user_id'];
            $nombre = htmlspecialchars(trim($_POST['nombre'] ?? ''), ENT_QUOTES, 'UTF-8');
            $apellido = htmlspecialchars(trim($_POST['apellido'] ?? ''), ENT_QUOTES, 'UTF-8');
            $telefono = htmlspecialchars(trim($_POST['telefono'] ?? ''), ENT_QUOTES, 'UTF-8');
            $direccion = htmlspecialchars(trim($_POST['direccion'] ?? ''), ENT_QUOTES, 'UTF-8');

            try {
                if (empty($nombre) || empty($apellido)) {
                    throw new DomainException("El nombre y apellido son requeridos.");
                }

                $this->usuarioModel->updateProfile($userId, $nombre, $apellido, $telefono, $direccion);
                
                $_SESSION['user_nombre'] = $nombre;
                $_SESSION['success'] = "Perfil actualizado correctamente.";
                
                header("Location: profile");
                exit;
            } catch (DomainException $e) {
                $_SESSION['error'] = $e->getMessage();
                header("Location: profile");
                exit;
            } catch (Throwable $e) {
                error_log('Error en ProfileController::update: ' . $e->getMessage());
                $_SESSION['error'] = "Ocurrió un error interno. Intente nuevamente.";
                header("Location: profile");
                exit;
            }
        }
    }

    /**
     * Agrega una nueva ubicación de servicio con ruta seleccionada.
     */
    public function addRoute() {
        if (!isset($_SESSION['user_id'])) {
            header("Location: auth");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::requireValid(false, 'profile');

            $userId = $_SESSION['user_id'];
            $nombreReferencia = htmlspecialchars(trim($_POST['nombre'] ?? ''), ENT_QUOTES, 'UTF-8');
            $descripcion = htmlspecialchars(trim($_POST['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8');
            $latitud = filter_input(INPUT_POST, 'latitud', FILTER_VALIDATE_FLOAT);
            $longitud = filter_input(INPUT_POST, 'longitud', FILTER_VALIDATE_FLOAT);
            $rutaId = filter_input(INPUT_POST, 'ruta_id', FILTER_VALIDATE_INT);

            try {
                if (empty($nombreReferencia)) {
                    throw new DomainException("El nombre de la referencia es obligatorio.");
                }
                if ($latitud === false || $latitud === null || $longitud === false || $longitud === null) {
                    throw new DomainException("Debes marcar una ubicación válida en el mapa.");
                }
                if (!$rutaId) {
                    throw new DomainException("Debes seleccionar una ruta de recolección.");
                }

                // Crear ubicación
                $ubicacionId = $this->ubicacionModel->create($userId, $nombreReferencia, $descripcion, $latitud, $longitud);
                if (!$ubicacionId) {
                    throw new RuntimeException("Error al guardar la nueva dirección.");
                }

                // Crear suscripción CON LA RUTA SELECCIONADA
                $suscripcionModel = new Suscripcion();
                $suscripcionModel->create($userId, $ubicacionId, $rutaId, 'moroso');

                $_SESSION['success'] = "Ubicación registrada correctamente. Suscripción creada con la ruta seleccionada.";
                header("Location: profile");
                exit;
            } catch (DomainException $e) {
                $_SESSION['error'] = $e->getMessage();
                header("Location: profile");
                exit;
            } catch (Throwable $e) {
                error_log('Error en ProfileController::addRoute: ' . $e->getMessage());
                $_SESSION['error'] = "Ocurrió un error interno. Intente nuevamente.";
                header("Location: profile");
                exit;
            }
        }
    }
}