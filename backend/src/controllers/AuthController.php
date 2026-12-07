<?php
namespace App\Controllers;

use App\Helpers\Csrf;
use App\Helpers\Validator;
use App\Models\Usuario;
use Exception;

class AuthController {
    private $usuarioModel;

    public function __construct() {
        $this->usuarioModel = new Usuario();
    }

    /**
     * Establece la sesión en el backend únicamente tras verificar el JWT real de Supabase.
     * Espera recibir 'access_token' mediante POST junto con un token CSRF válido.
     */
    public function login() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::requireValid(false, 'auth?action=login');

            $accessToken = trim($_POST['access_token'] ?? '');

            try {
                if (empty($accessToken)) {
                    throw new Exception("Falta el token de autenticación de Supabase.");
                }

                // Verificar criptográficamente o vía Supabase Auth API el JWT recibido
                $verified = $this->verifySupabaseJwt($accessToken);
                $verifiedAuthId = $verified['sub'];
                $verifiedEmail = $verified['email'];

                // Buscar al usuario por auth_id verificado (fuente de verdad)
                $user = $this->usuarioModel->findByAuthId($verifiedAuthId);

                // Fallback controlado por correo verificado solo si el registro aún no tiene auth_id o coincide
                if (!$user && !empty($verifiedEmail)) {
                    $candidate = $this->usuarioModel->findByEmail($verifiedEmail);
                    if ($candidate && (empty($candidate['auth_id']) || $candidate['auth_id'] === $verifiedAuthId)) {
                        $user = $candidate;
                    }
                }

                if (!$user) {
                    throw new Exception("Usuario no encontrado en la base de datos interna. Si acabas de registrarte, espera a que el trigger sincronice tus datos.");
                }

                // Prevenir fijación de sesión regenerando el ID y rotando el token CSRF
                session_regenerate_id(true);
                Csrf::regenerate();

                // Guardar datos en la sesión (INCLUYE ROL leído estrictamente desde la BD)
                $_SESSION['user_id'] = $user['usuario_id'];
                $_SESSION['auth_id'] = $verifiedAuthId;
                $_SESSION['user_nombre'] = $user['nombre'];
                $_SESSION['user_email'] = $user['correo_electronico'];
                $_SESSION['user_rol'] = strtolower($user['rol'] ?: 'cliente');

                // Redirigir según el rol
                if ($_SESSION['user_rol'] === 'conductor') {
                    header("Location: conductor/dashboard");
                } else {
                    header("Location: dashboard");
                }
                exit;
            } catch (Exception $e) {
                error_log('Error en AuthController::login: ' . $e->getMessage());
                $_SESSION['error'] = "No se pudo verificar tu sesión de autenticación. Intenta iniciar sesión nuevamente.";
                header("Location: auth?action=login");
                exit;
            }
        }
    }

    /**
     * Verifica el JWT de Supabase usando SUPABASE_JWT_SECRET (HS256) o el endpoint /auth/v1/user.
     *
     * @return array{sub: string, email: string}
     * @throws Exception
     */
    private function verifySupabaseJwt(string $jwt): array {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            throw new Exception("Formato de token JWT inválido.");
        }

        [$headerB64, $payloadB64, $sigB64] = $parts;
        $header = json_decode($this->base64UrlDecode($headerB64), true);
        $payload = json_decode($this->base64UrlDecode($payloadB64), true);

        if (!is_array($header) || !is_array($payload)) {
            throw new Exception("No se pudo decodificar el token JWT.");
        }

        if (empty($payload['sub']) || !is_string($payload['sub'])) {
            throw new Exception("El token JWT no contiene un identificador de usuario (sub).");
        }

        if (isset($payload['exp']) && time() >= (int)$payload['exp']) {
            throw new Exception("El token JWT ha expirado.");
        }

        $jwtSecret = getenv('SUPABASE_JWT_SECRET') ?: ($_ENV['SUPABASE_JWT_SECRET'] ?? '');
        $alg = $header['alg'] ?? '';

        // 1. Verificación local HS256 si SUPABASE_JWT_SECRET está configurado
        if (!empty($jwtSecret) && $alg === 'HS256') {
            $signature = $this->base64UrlDecode($sigB64);
            $expectedSignature = hash_hmac('sha256', "$headerB64.$payloadB64", $jwtSecret, true);

            if (!hash_equals($expectedSignature, $signature)) {
                throw new Exception("Firma de token JWT inválida.");
            }

            if (isset($payload['aud']) && $payload['aud'] !== 'authenticated') {
                throw new Exception("Audiencia de token JWT no válida.");
            }

            return [
                'sub' => $payload['sub'],
                'email' => (string)($payload['email'] ?? '')
            ];
        }

        // 2. Verificación contra Supabase Auth (/auth/v1/user) - soporta HS256/ES256/RS256 y revocación
        $supabaseUrl = rtrim(getenv('SUPABASE_URL') ?: ($_ENV['SUPABASE_URL'] ?? ''), '/');
        $supabaseAnonKey = getenv('SUPABASE_ANON_KEY') ?: ($_ENV['SUPABASE_ANON_KEY'] ?? '');

        if (empty($supabaseUrl) || empty($supabaseAnonKey)) {
            throw new Exception("Faltan variables de entorno de Supabase para verificar el token.");
        }

        $endpoint = $supabaseUrl . '/auth/v1/user';
        $headers = [
            'Authorization: Bearer ' . $jwt,
            'apikey: ' . $supabaseAnonKey,
            'Accept: application/json'
        ];

        $httpCode = 0;
        $responseBody = false;

        if (function_exists('curl_init')) {
            $ch = curl_init($endpoint);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2
            ]);
            $responseBody = curl_exec($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
        } else {
            $context = stream_context_create([
                'http' => [
                    'method' => 'GET',
                    'header' => implode("\r\n", $headers),
                    'timeout' => 10,
                    'ignore_errors' => true
                ]
            ]);
            $responseBody = @file_get_contents($endpoint, false, $context);
            if (isset($http_response_header[0]) && preg_match('/HTTP\/\S+\s+(\d{3})/', $http_response_header[0], $m)) {
                $httpCode = (int)$m[1];
            }
        }

        if ($httpCode !== 200 || $responseBody === false) {
            throw new Exception("Supabase rechazó el token de acceso (HTTP $httpCode).");
        }

        $userData = json_decode($responseBody, true);
        if (!is_array($userData) || empty($userData['id']) || $userData['id'] !== $payload['sub']) {
            throw new Exception("Respuesta de verificación de usuario inválida.");
        }

        return [
            'sub' => (string)$userData['id'],
            'email' => (string)($userData['email'] ?? '')
        ];
    }

    private function base64UrlDecode(string $input): string {
        $remainder = strlen($input) % 4;
        if ($remainder) {
            $input .= str_repeat('=', 4 - $remainder);
        }
        $decoded = base64_decode(strtr($input, '-_', '+/'), true);
        if ($decoded === false) {
            throw new Exception("Error al decodificar Base64URL.");
        }
        return $decoded;
    }

    /**
     * El registro local no está habilitado; todo registro público se realiza vía Supabase Auth
     * y el rol 'Cliente' se asigna estrictamente del lado del servidor/BD (nunca desde el cliente).
     */
    public function register() {
        if (isset($_POST['cedula'])) {
            $cedulaSanitizada = Validator::sanitizeCedula((string)$_POST['cedula']);
            if (!Validator::isValidCedulaPanamena($cedulaSanitizada)) {
                $_SESSION['error'] = "Formato de cédula panameña inválido. Ejemplos válidos: 4-789-1234, PE-12-345 o 9 dígitos.";
                header("Location: auth?action=register");
                exit;
            }
        }
        $_SESSION['error'] = "El registro debe realizarse a través del formulario de Supabase. Todo nuevo usuario público recibe rol de cliente automáticamente.";
        header("Location: auth?action=register");
        exit;
    }

    /**
     * Cierra la sesión del usuario en el backend.
     */
    public function logout() {
        session_unset();
        session_destroy();
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 3600,
                'path'     => $params['path'] ?? '/',
                'domain'   => $params['domain'] ?? '',
                'secure'   => (bool)($params['secure'] ?? false),
                'httponly' => (bool)($params['httponly'] ?? true),
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        header("Location: ./");
        exit;
    }
}