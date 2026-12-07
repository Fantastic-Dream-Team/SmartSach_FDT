<?php
// Definir la raíz absoluta del proyecto para inclusiones seguras
define('ROOT_PATH', realpath(__DIR__ . '/..'));

/**
 * Front Controller de Smartsach.
 * En entornos locales con PHP built-in server devuelve estáticos directos de public/;
 * en producción (Nginx / Apache) las reglas de reescritura sirven /assets directamente.
 */
if (PHP_SAPI === 'cli-server') {
    $uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    if ($uri !== '/' && file_exists(__DIR__ . $uri) && is_file(__DIR__ . $uri)) {
        return false;
    }
}

// Cargar dependencias de Composer (Autoload PSR-4)
require_once ROOT_PATH . '/vendor/autoload.php';

// Delegar al enrutador principal en el backend
require_once ROOT_PATH . '/backend/src/routes/web.php';
