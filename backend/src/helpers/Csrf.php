<?php
namespace App\Helpers;

/**
 * Helper simple de protección CSRF basado en sesión.
 */
class Csrf {
    /**
     * Obtiene o genera el token CSRF de la sesión actual.
     */
    public static function token(): string {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Rota el token CSRF (recomendado tras autenticación).
     */
    public static function regenerate(): string {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        return $_SESSION['csrf_token'];
    }

    /**
     * Devuelve el campo input oculto listo para insertar en formularios HTML.
     */
    public static function input(): string {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * Valida el token CSRF recibido vía POST, cabecera HTTP_X_CSRF_TOKEN o parámetro explícito.
     */
    public static function validate(?string $token = null): bool {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            return false;
        }
        if ($token === null) {
            $token = $_POST['csrf_token']
                ?? $_SERVER['HTTP_X_CSRF_TOKEN']
                ?? '';
        }
        if (!is_string($token) || $token === '') {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Exige un token CSRF válido o detiene la ejecución con HTTP 403.
     */
    public static function requireValid(bool $isJson = false, ?string $redirectTo = null, ?string $token = null): void {
        if (self::validate($token)) {
            return;
        }

        http_response_code(403);
        if ($isJson) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'error' => 'Token CSRF inválido o expirado. Recargue la página e intente nuevamente.'
            ]);
            exit;
        }

        $_SESSION['error'] = 'Solicitud rechazada por seguridad (token CSRF inválido). Recargue la página e intente nuevamente.';
        if ($redirectTo !== null) {
            header('Location: ' . $redirectTo);
            exit;
        }

        echo '403 Forbidden - Token CSRF inválido.';
        exit;
    }
}
