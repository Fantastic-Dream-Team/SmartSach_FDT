<?php
/**
 * Enrutador Central de Smartsach.
 */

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

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../helpers/Csrf.php';

// Enrutador inteligente
$request_uri = $_SERVER['REQUEST_URI'];
$base_path = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));

if (substr($request_uri, 0, strlen($base_path)) === $base_path) {
    $route = substr($request_uri, strlen($base_path));
} else {
    $route = $request_uri;
}

// Limpiar la ruta para remover parámetros query (e.g. ?action=login)
$route = parse_url($route, PHP_URL_PATH);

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
        require_once __DIR__ . '/../../../frontend/src/pages/home.php';
        break;

    // ==========================================
    // AUTENTICACIÓN
    // ==========================================
    case '/auth':
        require_once __DIR__ . '/../controllers/AuthController.php';
        $controller = new AuthController();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_GET['action'] ?? '';
            if ($action === 'register') {
                $controller->register();
            } else {
                $controller->login();
            }
        } else {
            require_once __DIR__ . '/../../../frontend/src/pages/auth.php';
        }
        break;

    case '/logout':
        require_once __DIR__ . '/../controllers/AuthController.php';
        $controller = new AuthController();
        $controller->logout();
        break;

    // ==========================================
    // DASHBOARD PRINCIPAL (SEGÚN ROL)
    // ==========================================
    case '/dashboard':
        $rol = $_SESSION['user_rol'] ?? 'cliente';
        if ($rol === 'gestor') {
            require_once __DIR__ . '/../controllers/GestorController.php';
            $controller = new GestorController();
            $controller->dashboard();
        } elseif ($rol === 'conductor') {
            require_once __DIR__ . '/../controllers/ConductorController.php';
            $controller = new ConductorController();
            $controller->dashboard();
        } else {
            require_once __DIR__ . '/../controllers/DashboardController.php';
            $controller = new DashboardController();
            $controller->index();
        }
        break;

    // ==========================================
    // DASHBOARD DEL CONDUCTOR (RUTAS ESPECÍFICAS)
    // ==========================================
    case '/conductor/dashboard':
        require_once __DIR__ . '/../controllers/ConductorController.php';
        $controller = new ConductorController();
        $controller->dashboard();
        break;

    // ==========================================
    // PERFIL DEL CONDUCTOR
    // ==========================================
    case '/conductor/profile':
        require_once __DIR__ . '/../controllers/ConductorController.php';
        $controller = new ConductorController();
        $controller->profile();
        break;

    // ==========================================
    // API PARA CONDUCTOR (ENDPOINTS)
    // ==========================================
    case '/api/conductor/clientes':
        require_once __DIR__ . '/../controllers/ConductorController.php';
        $controller = new ConductorController();
        $controller->getClientesPorRuta();
        break;

    case '/api/track':
        require_once __DIR__ . '/../controllers/ConductorController.php';
        $controller = new ConductorController();
        $controller->updateLocation();
        break;

    case '/api/get_truck_position':
        require_once __DIR__ . '/../controllers/DashboardController.php';
        $controller = new DashboardController();
        $controller->getTruckPosition();
        break;

    case '/api/cliente/cancelar_suscripcion':
        require_once __DIR__ . '/../controllers/DashboardController.php';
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
        require_once __DIR__ . '/../controllers/PaymentController.php';
        $controller = new PaymentController();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->pay();
        } else {
            $controller->index();
        }
        break;

    // ==========================================
    // PERFIL (CLIENTE Y GESTOR)
    // ==========================================
    case '/profile':
        $rol = $_SESSION['user_rol'] ?? 'cliente';
        if ($rol === 'gestor') {
            require_once __DIR__ . '/../controllers/GestorController.php';
            $controller = new GestorController();
            $controller->profile();
        } elseif ($rol === 'conductor') {
            require_once __DIR__ . '/../controllers/ConductorController.php';
            $controller = new ConductorController();
            $controller->profile();
        } else {
            require_once __DIR__ . '/../controllers/ProfileController.php';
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
            require_once __DIR__ . '/../controllers/GestorController.php';
            $controller = new GestorController();
            $controller->reportes();
        } elseif ($rol === 'conductor') {
            header("Location: dashboard");
            exit;
        } else {
            require_once __DIR__ . '/../controllers/SupportController.php';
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
        header('Content-Type: application/json');
        if (!isset($_SESSION['user_id']) || $_SESSION['user_rol'] !== 'cliente') {
            http_response_code(401);
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
            exit;
        }
        try {
            require_once __DIR__ . '/../models/Reporte.php';
            $reporteModel = new Reporte();
            $unread = $reporteModel->getUnreadRepliesCount($_SESSION['user_id']);
            echo json_encode(['status' => 'success', 'unread_count' => $unread]);
        } catch (Throwable $e) {
            error_log('Error en /notifications: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Ocurrió un error interno. Intente nuevamente.']);
        }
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
        require_once __DIR__ . '/../controllers/GestorController.php';
        $controller = new GestorController();
        $controller->noticias();
        break;

    // ==========================================
    // RUTA NO ENCONTRADA
    // ==========================================
    default:
        // Redirigir a Home en caso de ruta no encontrada
        header("Location: ./");
        exit;
}