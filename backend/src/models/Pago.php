<?php
namespace App\Models;

use App\Config\Database;
use PDO;
use PDOException;
use Throwable;

class Pago {
    private $db;

    public function __construct(?PDO $db = null) {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * Obtiene todos los pagos registrados.
     */
    public function getAllPagos() {
        $sql = "SELECT p.*, s.usuario_id, u.nombre, u.apellido 
                FROM public.pagos p
                JOIN public.suscripciones s ON p.suscripcion_id = s.suscripcion_id
                JOIN public.usuarios u ON s.usuario_id = u.usuario_id
                ORDER BY p.fecha_pago DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Obtiene los pagos realizados por un usuario a través de sus suscripciones.
     */
    public function findByUsuarioId($usuarioId) {
        $sql = "SELECT p.*, s.ruta_id, ub.nombre_referencia as nombre_casa 
                FROM public.pagos p
                JOIN public.suscripciones s ON p.suscripcion_id = s.suscripcion_id
                LEFT JOIN public.ubicaciones_servicio ub ON s.ubicacion_id = ub.ubicacion_id
                WHERE s.usuario_id = :usuario_id 
                ORDER BY p.fecha_pago DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['usuario_id' => $usuarioId]);
        return $stmt->fetchAll();
    }

    /**
     * Registra un pago. 
     * Idealmente se debería usar el Procedimiento Almacenado sp_procesar_pago_sach,
     * pero aquí ofrecemos la inserción básica.
     */
    public function create($suscripcionId, $monto, $metodoPago = 'efectivo', $comprobanteUrl = null) {
        $sql = "INSERT INTO public.pagos (suscripcion_id, monto, metodo_pago, comprobante_url) 
                VALUES (:suscripcion_id, :monto, :metodo_pago, :comprobante_url) RETURNING pago_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'suscripcion_id' => $suscripcionId,
            'monto' => $monto,
            'metodo_pago' => $metodoPago,
            'comprobante_url' => $comprobanteUrl
        ]);
        
        $result = $stmt->fetch();
        return $result ? $result['pago_id'] : false;
    }

    /**
     * Procesa un pago invocando sp_procesar_pago_sach y, si el procedimiento aún no existe
     * en la base de datos (SQLSTATE 42883), ejecuta un fallback atómico dentro de una transacción PDO.
     */
    public function procesarPago(int $suscripcionId, float $monto, string $metodoPago = 'simulacion_web'): bool {
        try {
            $sql = "CALL public.sp_procesar_pago_sach(:suscripcion_id, :monto, :metodo)";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                'suscripcion_id' => $suscripcionId,
                'monto' => $monto,
                'metodo' => $metodoPago
            ]);
        } catch (PDOException $e) {
            // 42883 = undefined_function / procedure does not exist en PostgreSQL
            if ($e->getCode() !== '42883') {
                throw $e;
            }
        }

        // Fallback atómico en transacción PDO si sp_procesar_pago_sach aún no existe en BD
        try {
            $this->db->beginTransaction();

            $insertSql = "INSERT INTO public.pagos (suscripcion_id, monto, metodo_pago)
                          VALUES (:suscripcion_id, :monto, :metodo_pago)";
            $insertStmt = $this->db->prepare($insertSql);
            $insertStmt->execute([
                'suscripcion_id' => $suscripcionId,
                'monto' => $monto,
                'metodo_pago' => $metodoPago
            ]);

            $updateSql = "UPDATE public.suscripciones
                          SET estado_pago = 'al_dia',
                              proximo_vencimiento = (GREATEST(COALESCE(proximo_vencimiento, CURRENT_DATE), CURRENT_DATE) + INTERVAL '30 days')::date
                          WHERE suscripcion_id = :suscripcion_id";
            $updateStmt = $this->db->prepare($updateSql);
            $updateStmt->execute(['suscripcion_id' => $suscripcionId]);

            $this->db->commit();
            return true;
        } catch (Throwable $txException) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $txException;
        }
    }
}
