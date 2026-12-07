<?php
// Definir la raíz absoluta del proyecto para inclusiones seguras
define('ROOT_PATH', realpath(__DIR__ . '/..'));
/**
 * Front Controller de Smartsach.
 * Delega el enrutamiento y la lógica de backend al router.
 */
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if ($uri !== '/' && file_exists(__DIR__ . $uri) && is_file(__DIR__ . $uri)) {
    return false;
}

// Cargar dependencias de Composer (Autoload PSR-4)
require_once __DIR__ . '/../vendor/autoload.php';

// Delegar al enrutador principal en el backend
require_once __DIR__ . '/../backend/src/routes/web.php';
