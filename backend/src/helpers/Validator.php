<?php
namespace App\Helpers;

/**
 * Validaciones y sanitización de formatos institucionales (Panamá).
 */
class Validator {
    public const CEDULA_MAX_LENGTH = 15;

    /**
     * Acepta formatos panameños estándar:
     * - Provinciales/comarcales: 1-123-456, 4-789-1234, 10-1234-123456 (provincias 1 a 13)
     * - Prefijos especiales: PE-12-345, E-8-12345, N-20-1234
     * - Formato numérico continuo de 9 dígitos sin guiones: 478912345
     */
    public const CEDULA_REGEX = '/^(?:(?:PE|E|N|[1-9]|1[0-3])-\d{1,4}-\d{1,6}|\d{9})$/';

    /**
     * Sanitiza una cédula panameña eliminando caracteres inválidos y aplicando límite de longitud.
     */
    public static function sanitizeCedula(string $raw): string {
        $clean = strtoupper(trim($raw));
        $clean = preg_replace('/[^0-9PEN-]/', '', $clean) ?? '';
        $clean = preg_replace('/--+/', '-', $clean) ?? '';
        $clean = ltrim($clean, '-');

        if (strlen($clean) > self::CEDULA_MAX_LENGTH) {
            $clean = substr($clean, 0, self::CEDULA_MAX_LENGTH);
        }

        return $clean;
    }

    /**
     * Valida que la cédula cumpla el formato oficial panameño o los 9 dígitos sin guiones.
     */
    public static function isValidCedulaPanamena(string $cedula): bool {
        $normalized = strtoupper(trim($cedula));
        if ($normalized === '' || strlen($normalized) > self::CEDULA_MAX_LENGTH) {
            return false;
        }
        return preg_match(self::CEDULA_REGEX, $normalized) === 1;
    }
}
