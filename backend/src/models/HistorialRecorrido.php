<?php
namespace App\Models;

use App\Config\Database;
use PDO;
use PDOException;

/**
 * Modelo para la bitácora y registro de turnos de recolección del conductor
 * (tabla public.historial_recorridos).
 */
class HistorialRecorrido {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * Inicia un nuevo turno en_curso para el conductor y la ruta indicados.
     * Evita duplicados si ya existe un recorrido abierto (en_curso) para esa misma ruta y conductor.
     */
    public function iniciarTurno(int $rutaId, int $conductorId, ?string $observaciones = null) {
        $checkSql = "SELECT recorrido_id
                     FROM public.historial_recorridos
                     WHERE ruta_id = :ruta_id
                       AND conductor_id = :conductor_id
                       AND estado = 'en_curso'
                     ORDER BY fecha_inicio DESC
                     LIMIT 1";
        $checkStmt = $this->db->prepare($checkSql);
        $checkStmt->execute([
            'ruta_id' => $rutaId,
            'conductor_id' => $conductorId
        ]);
        $existing = $checkStmt->fetch();
        if ($existing) {
            return (int)$existing['recorrido_id'];
        }

        $sql = "INSERT INTO public.historial_recorridos (ruta_id, conductor_id, estado, observaciones)
                VALUES (:ruta_id, :conductor_id, 'en_curso', :observaciones)
                RETURNING recorrido_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'ruta_id' => $rutaId,
            'conductor_id' => $conductorId,
            'observaciones' => $observaciones
        ]);
        $result = $stmt->fetch();
        return $result ? (int)$result['recorrido_id'] : false;
    }

    /**
     * Finaliza el recorrido en_curso más reciente del conductor y ruta indicados.
     */
    public function finalizarTurno(int $rutaId, int $conductorId): bool {
        $sql = "UPDATE public.historial_recorridos
                SET fecha_fin = CURRENT_TIMESTAMP,
                    estado = 'finalizado'
                WHERE recorrido_id = (
                    SELECT recorrido_id
                    FROM public.historial_recorridos
                    WHERE ruta_id = :ruta_id
                      AND conductor_id = :conductor_id
                      AND estado = 'en_curso'
                    ORDER BY fecha_inicio DESC
                    LIMIT 1
                )";
        $stmt = $this->db->prepare($sql);
        $executed = $stmt->execute([
            'ruta_id' => $rutaId,
            'conductor_id' => $conductorId
        ]);
        return $executed && $stmt->rowCount() > 0;
    }

    /**
     * Obtiene el historial de turnos del conductor con el nombre y sector de la ruta.
     */
    public function findByConductorId(int $conductorId, int $limit = 50): array {
        try {
            $sql = "SELECT h.recorrido_id,
                           h.ruta_id,
                           h.conductor_id,
                           h.fecha_inicio,
                           h.fecha_fin,
                           h.estado,
                           h.observaciones,
                           r.nombre_ruta,
                           r.zona_sector
                    FROM public.historial_recorridos h
                    JOIN public.rutas r ON h.ruta_id = r.ruta_id
                    WHERE h.conductor_id = :conductor_id
                    ORDER BY h.fecha_inicio DESC
                    LIMIT :limit";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':conductor_id', $conductorId, PDO::PARAM_INT);
            $stmt->bindValue(':limit', max(1, min($limit, 200)), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (PDOException $e) {
            error_log('Error en HistorialRecorrido::findByConductorId: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Cuenta los turnos finalizados por el conductor en el mes calendario actual.
     */
    public function countCompletedThisMonth(int $conductorId): int {
        try {
            $sql = "SELECT COUNT(*) AS total
                    FROM public.historial_recorridos
                    WHERE conductor_id = :conductor_id
                      AND estado = 'finalizado'
                      AND date_trunc('month', fecha_inicio) = date_trunc('month', CURRENT_TIMESTAMP)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['conductor_id' => $conductorId]);
            $result = $stmt->fetch();
            return $result ? (int)$result['total'] : 0;
        } catch (PDOException $e) {
            error_log('Error en HistorialRecorrido::countCompletedThisMonth: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Obtiene el turno actualmente en_curso del conductor, si existe.
     */
    public function findActiveByConductorId(int $conductorId) {
        try {
            $sql = "SELECT h.recorrido_id,
                           h.ruta_id,
                           h.fecha_inicio,
                           h.estado,
                           r.nombre_ruta,
                           r.zona_sector
                    FROM public.historial_recorridos h
                    JOIN public.rutas r ON h.ruta_id = r.ruta_id
                    WHERE h.conductor_id = :conductor_id
                      AND h.estado = 'en_curso'
                    ORDER BY h.fecha_inicio DESC
                    LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['conductor_id' => $conductorId]);
            return $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            error_log('Error en HistorialRecorrido::findActiveByConductorId: ' . $e->getMessage());
            return null;
        }
    }
}
