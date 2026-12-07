<?php
/**
 * Enrutador Central de Smartsach (PSR-4).
 */

use App\Controllers\AuthController;
use App\Controllers\ConductorController;
use App\Controllers\DashboardController;
use App\Controllers\GestorController;
use App\Controllers\PaymentController;
use App\Controllers\ProfileController;
use App\Controllers\SupportController;
use App\Models\ReporteIncidencia;

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', realpath(__DIR__ . '/../../..'));
}
require_once ROOT_PATH . '/vendor/autoload.php';

// Configuración segura de cookies de sesión considerando el proxy inverso de Railway
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

ini_set('session.use_only_cookies', '1');
ini_set('session.use_strict_mode', '1');

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'domain'   => '',
    'secure'   => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);

// Iniciar sesión
session_start();

// Enrutador inteligente
$request_uri = $_SERVER['REQUEST_URI'] ?? '/';
$base_path = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));

if ($base_path !== '/' && substr($request_uri, 0, strlen($base_path)) === $base_path) {
    $route = substr($request_uri, strlen($base_path));
} else {
    $route = $request_uri;
}

// Limpiar la ruta para remover parámetros query (e.g. ?action=login)
$route = parse_url($route, PHP_URL_PATH) ?: '/';

// Normalizar la ruta final
if ($route === '' || $route === '/' || $route === '/index.php') {
    $route = '/';
} else {
    $route = '/' . trim($route, '/');
}

// Despacho de rutas
switch ($route) {
    // ==========================================
    // MIGRACIÓN (BLOQUEADA EN WEB POR SEGURIDAD)
    // ==========================================
    case '/migrate':
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo '403 Forbidden - La ruta de migración está deshabilitada por seguridad.';
        exit;

    // ==========================================
    // PÁGINAS PÚBLICAS
    // ==========================================
    case '/':
    case '/home':
        $notifRepliesCount = 0;
        if (isset($_SESSION['user_id']) && ($_SESSION['user_rol'] ?? '') === 'cliente') {
            try {
                $reporteModel = new ReporteIncidencia();
                $notifRepliesCount = $reporteModel->getUnreadRepliesCount((int)$_SESSION['user_id']);
            } catch (\Throwable $e) {
                error_log('Error al cargar contador en /home: ' . $e->getMessage());
            }
        }
        require_once ROOT_PATH . '/frontend/src/pages/home.php';
        break;

    // ==========================================
    // AUTENTICACIÓN
    // ==========================================
    case '/auth':
        $controller = new AuthController();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_GET['action'] ?? '';
            if ($action === 'register') {
                $controller->register();
            } else {
                $controller->login();
            }
        } else {
            require_once ROOT_PATH . '/frontend/src/pages/auth.php';
        }
        break;

    case '/logout':
        $controller = new AuthController();
        $controller->logout();
        break;

    // ==========================================
    // DASHBOARD PRINCIPAL (SEGÚN ROL)
    // ==========================================
    case '/dashboard':
        $rol = $_SESSION['user_rol'] ?? 'cliente';
        if ($rol === 'gestor') {
            $controller = new GestorController();
            $controller->dashboard();
        } elseif ($rol === 'conductor') {
            $controller = new ConductorController();
            $controller->dashboard();
        } else {
            $controller = new DashboardController();
            $controller->index();
        }
        break;

    // ==========================================
    // DASHBOARD DEL CONDUCTOR (RUTAS ESPECÍFICAS)
    // ==========================================
    case '/conductor/dashboard':
        $controller = new ConductorController();
        $controller->dashboard();
        break;

    case '/conductor/clientes':
        $controller = new ConductorController();
        $controller->clientes();
        break;

    case '/conductor/avisos':
        $controller = new ConductorController();
        $controller->avisos();
        break;

    case '/conductor/notificaciones/leida':
        $controller = new ConductorController();
        $controller->marcarNotificacionLeida();
        break;

    // ==========================================
    // PERFIL DEL CONDUCTOR
    // ==========================================
    case '/conductor/profile':
        $controller = new ConductorController();
        $controller->profile();
        break;

    // ==========================================
    // API PARA CONDUCTOR (ENDPOINTS)
    // ==========================================
    case '/api/conductor/clientes':
        $controller = new ConductorController();
        $controller->getClientesPorRuta();
        break;

    case '/api/track':
        $controller = new ConductorController();
        $controller->updateLocation();
        break;

    case '/api/get_truck_position':
        $controller = new DashboardController();
        $controller->getTruckPosition();
        break;

    case '/api/cliente/cancelar_suscripcion':
        $controller = new DashboardController();
        $controller->cancelSubscription();
        break;

    // ==========================================
    // PAGOS
    // ==========================================
    case '/payments':
        $rol = $_SESSION['user_rol'] ?? 'cliente';
        if ($rol !== 'cliente') {
            header("Location: dashboard");
            exit;
        }
        $controller = new PaymentController();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->pay();
        } else {
            $controller->index();
        }
        break;

    // ==========================================
    // PERFIL (CLIENTE, CONDUCTOR Y GESTOR)
    // ==========================================
    case '/profile':
        $rol = $_SESSION['user_rol'] ?? 'cliente';
        if ($rol === 'gestor') {
            $controller = new GestorController();
            $controller->profile();
        } elseif ($rol === 'conductor') {
            $controller = new ConductorController();
            $controller->profile();
        } else {
            $controller = new ProfileController();
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $action = $_GET['action'] ?? '';
                if ($action === 'add_route') {
                    $controller->addRoute();
                } else {
                    $controller->update();
                }
            } else {
                $controller->index();
            }
        }
        break;

    // ==========================================
    // REPORTES Y AYUDA
    // ==========================================
    case '/help':
    case '/report':
        $rol = $_SESSION['user_rol'] ?? 'cliente';
        if ($rol === 'gestor') {
            $controller = new GestorController();
            $controller->reportes();
        } elseif ($rol === 'conductor') {
            header("Location: dashboard");
            exit;
        } else {
            $controller = new SupportController();
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $controller->submitReport();
            } else {
                $controller->index();
            }
        }
        break;

    // ==========================================
    // NOTIFICACIONES (API)
    // ==========================================
    case '/notifications':
        $controller = new SupportController();
        $controller->notifications();
        exit;

    // ==========================================
    // NOTICIAS (GESTOR)
    // ==========================================
    case '/news':
        $rol = $_SESSION['user_rol'] ?? 'cliente';
        if ($rol !== 'gestor') {
            header("Location: dashboard");
            exit;
        }
        $controller = new GestorController();
        $controller->noticias();
        break;

    // ==========================================
    // RUTA NO ENCONTRADA
    // ==========================================
    default:
        header("Location: ./");
        exit;
}
