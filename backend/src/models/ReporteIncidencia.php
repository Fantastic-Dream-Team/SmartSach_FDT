<?php
namespace App\Models;

use App\Config\Database;
use PDOException;

/**
 * Modelo consolidado para la gestión de reportes e incidencias (public.reportes_incidencias)
 * y contadores asociados para el usuario y el gestor.
 */
class ReporteIncidencia {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * Obtiene todos los reportes de incidencias con datos de usuario, ubicación y ruta asociada.
     */
    public function getAllReportes() {
        $sql = "SELECT r.*, 
                       u.nombre, u.apellido, u.correo_electronico, u.telefono,
                       us.nombre_referencia, us.descripcion_direccion,
                       rt.nombre_ruta
                FROM public.reportes_incidencias r
                JOIN public.usuarios u ON r.usuario_id = u.usuario_id
                JOIN public.ubicaciones_servicio us ON r.ubicacion_id = us.ubicacion_id
                LEFT JOIN LATERAL (
                    SELECT s.ruta_id
                    FROM public.suscripciones s
                    WHERE s.ubicacion_id = r.ubicacion_id
                      AND (s.estado_suscripcion = 'activa' OR s.estado_suscripcion IS NULL)
                    ORDER BY s.suscripcion_id DESC
                    LIMIT 1
                ) sub ON TRUE
                LEFT JOIN public.rutas rt ON sub.ruta_id = rt.ruta_id
                ORDER BY r.fecha_reporte DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Obtiene un reporte por su ID primario.
     */
    public function findById($reporteId) {
        $sql = "SELECT r.*, u.nombre, u.apellido, us.nombre_referencia
                FROM public.reportes_incidencias r
                JOIN public.usuarios u ON r.usuario_id = u.usuario_id
                JOIN public.ubicaciones_servicio us ON r.ubicacion_id = us.ubicacion_id
                WHERE r.reporte_id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $reporteId]);
        return $stmt->fetch();
    }

    /**
     * Obtiene los reportes de un usuario específico.
     */
    public function findByUsuarioId($usuarioId) {
        $sql = "SELECT r.*, us.nombre_referencia 
                FROM public.reportes_incidencias r
                LEFT JOIN public.ubicaciones_servicio us ON r.ubicacion_id = us.ubicacion_id
                WHERE r.usuario_id = :usuario_id 
                ORDER BY r.fecha_reporte DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['usuario_id' => $usuarioId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Obtiene el total histórico de reportes creados por un usuario.
     */
    public function getTotalCountByUsuario($usuarioId): int {
        try {
            $sql = "SELECT COUNT(*) AS total
                    FROM public.reportes_incidencias
                    WHERE usuario_id = :usuario_id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['usuario_id' => $usuarioId]);
            $result = $stmt->fetch();
            return $result ? (int)$result['total'] : 0;
        } catch (PDOException $e) {
            error_log('Error en ReporteIncidencia::getTotalCountByUsuario: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Obtiene el total de incidencias activas (abiertas o en proceso) para un usuario.
     */
    public function getReportesCountByUsuario($usuarioId): int {
        try {
            $sql = "SELECT COUNT(*) AS total 
                    FROM public.reportes_incidencias 
                    WHERE usuario_id = :usuario_id 
                      AND estado_reporte NOT IN ('cerrado', 'resuelto')";
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['usuario_id' => $usuarioId]);
            $result = $stmt->fetch();
            return $result ? (int)$result['total'] : 0;
        } catch (PDOException $e) {
            error_log('Error en ReporteIncidencia::getReportesCountByUsuario: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Obtiene el conteo de notificaciones no leídas de incidencias para el usuario.
     */
    public function getUnreadRepliesCount($usuarioId): int {
        try {
            $sql = "SELECT COUNT(*) AS total
                    FROM public.notificaciones
                    WHERE usuario_id = :usuario_id
                      AND leido = FALSE
                      AND tipo_notificacion = 'incidencia'";
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['usuario_id' => $usuarioId]);
            $result = $stmt->fetch();
            return $result ? (int)$result['total'] : 0;
        } catch (PDOException $e) {
            error_log('Error en ReporteIncidencia::getUnreadRepliesCount: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Crea un nuevo reporte de incidencia.
     */
    public function create($usuarioId, $ubicacionId, $tipoIncidencia, $descripcion) {
        $sql = "INSERT INTO public.reportes_incidencias (usuario_id, ubicacion_id, tipo_incidencia, descripcion) 
                VALUES (:usuario_id, :ubicacion_id, :tipo_incidencia, :descripcion) RETURNING reporte_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'usuario_id' => $usuarioId,
            'ubicacion_id' => $ubicacionId,
            'tipo_incidencia' => $tipoIncidencia,
            'descripcion' => $descripcion
        ]);
        
        $result = $stmt->fetch();
        return $result ? $result['reporte_id'] : false;
    }

    /**
     * Actualiza el estado del reporte.
     */
    public function updateEstado($reporteId, $estado) {
        $sql = "UPDATE public.reportes_incidencias 
                SET estado_reporte = :estado 
                WHERE reporte_id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'estado' => $estado,
            'id' => $reporteId
        ]);
    }
}
