<?php
namespace App\Models;

use App\Config\Database;
use PDO;

class Suscripcion {
    private $db;

    public function __construct(?PDO $db = null) {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * Obtiene las suscripciones de un usuario que estén activas, incluyendo tarifa calculada desde BD.
     */
    public function findByUsuarioId($usuarioId) {
        $sql = "SELECT s.*, u.nombre_referencia, u.descripcion_direccion, r.nombre_ruta,
                       CASE
                           WHEN LOWER(COALESCE(u.nombre_referencia, '')) LIKE '%david%'
                             OR LOWER(COALESCE(u.descripcion_direccion, '')) LIKE '%david%'
                           THEN 10.00
                           ELSE 15.00
                       END AS monto_calculado
                FROM public.suscripciones s
                LEFT JOIN public.ubicaciones_servicio u ON s.ubicacion_id = u.ubicacion_id
                LEFT JOIN public.rutas r ON s.ruta_id = r.ruta_id
                WHERE s.usuario_id = :usuario_id 
                AND (s.estado_suscripcion = 'activa' OR s.estado_suscripcion IS NULL)
                ORDER BY CASE WHEN s.estado_pago = 'moroso' THEN 0 ELSE 1 END, s.suscripcion_id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['usuario_id' => $usuarioId]);
        return $stmt->fetchAll();
    }

    /**
     * Da de baja (soft delete) a una suscripción verificando propiedad del usuario.
     */
    public function cancel($suscripcionId, $usuarioId) {
        $sql = "UPDATE public.suscripciones 
                SET estado_suscripcion = 'inactiva' 
                WHERE suscripcion_id = :id AND usuario_id = :uid";
        $stmt = $this->db->prepare($sql);
        $executed = $stmt->execute(['id' => $suscripcionId, 'uid' => $usuarioId]);
        return $executed && $stmt->rowCount() > 0;
    }

    /**
     * Obtiene una suscripción por su ID.
     */
    public function findById($id) {
        $sql = "SELECT s.*, u.nombre_referencia, u.descripcion_direccion, r.nombre_ruta 
                FROM public.suscripciones s
                LEFT JOIN public.ubicaciones_servicio u ON s.ubicacion_id = u.ubicacion_id
                LEFT JOIN public.rutas r ON s.ruta_id = r.ruta_id
                WHERE s.suscripcion_id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Obtiene una suscripción verificando estrictamente que pertenezca al usuario (anti-IDOR),
     * incluyendo la tarifa mensual calculada directamente en SQL.
     */
    public function findByIdAndUsuarioId($id, $usuarioId) {
        $sql = "SELECT s.*, u.nombre_referencia, u.descripcion_direccion, r.nombre_ruta,
                       CASE
                           WHEN LOWER(COALESCE(u.nombre_referencia, '')) LIKE '%david%'
                             OR LOWER(COALESCE(u.descripcion_direccion, '')) LIKE '%david%'
                           THEN 10.00
                           ELSE 15.00
                       END AS monto_calculado
                FROM public.suscripciones s
                LEFT JOIN public.ubicaciones_servicio u ON s.ubicacion_id = u.ubicacion_id
                LEFT JOIN public.rutas r ON s.ruta_id = r.ruta_id
                WHERE s.suscripcion_id = :id
                  AND s.usuario_id = :usuario_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'id' => $id,
            'usuario_id' => $usuarioId
        ]);
        return $stmt->fetch();
    }
    /**
     * Crea una nueva suscripción asociada a una ubicación.
     */
    public function create($usuarioId, $ubicacionId, $rutaId = 1, $estadoPago = 'moroso') {
        $sql = "INSERT INTO public.suscripciones (usuario_id, ubicacion_id, ruta_id, fecha_activacion, proximo_vencimiento, estado_pago) 
                VALUES (:usuario_id, :ubicacion_id, :ruta_id, CURRENT_DATE, (CURRENT_DATE + INTERVAL '30 days'), :estado_pago)
                RETURNING suscripcion_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'usuario_id' => $usuarioId,
            'ubicacion_id' => $ubicacionId,
            'ruta_id' => $rutaId,
            'estado_pago' => $estadoPago
        ]);
        $result = $stmt->fetch();
        return $result ? $result['suscripcion_id'] : false;
    }

    /**
     * Actualiza la ruta asignada a una suscripción existente.
     */
    public function updateRuta($suscripcionId, $rutaId) {
        $sql = "UPDATE public.suscripciones SET ruta_id = :ruta_id WHERE suscripcion_id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'ruta_id' => $rutaId,
            'id' => $suscripcionId
        ]);
    }
}
