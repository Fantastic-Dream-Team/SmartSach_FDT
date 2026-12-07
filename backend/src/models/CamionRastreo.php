<?php
namespace App\Models;

use App\Config\Database;
use PDO;

class CamionRastreo {
    private $db;

    public function __construct(?PDO $db = null) {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * Obtiene la ubicación actual de un camión asociado a una ruta.
     */
    public function findByRutaId($rutaId) {
        $sql = "SELECT camion_id, ruta_id, placa_vehiculo, latitud, longitud, ultima_actualizacion 
                FROM public.camiones_rastreo 
                WHERE ruta_id = :ruta_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['ruta_id' => $rutaId]);
        return $stmt->fetch();
    }

    /**
     * Actualiza la ubicación del camión.
     */
    public function updateUbicacion($camionId, $latitud, $longitud) {
        $sql = "UPDATE public.camiones_rastreo 
                SET latitud = :latitud, longitud = :longitud 
                WHERE camion_id = :camion_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'latitud' => $latitud,
            'longitud' => $longitud,
            'camion_id' => $camionId
        ]);
    }

    /**
     * Obtiene todos los camiones registrados junto con la información de su ruta asignada.
     */
    public function getAllWithRuta() {
        $sql = "SELECT c.camion_id, c.ruta_id, c.placa_vehiculo, c.latitud, c.longitud, c.ultima_actualizacion,
                       r.nombre_ruta, r.estado_ruta
                FROM public.camiones_rastreo c
                JOIN public.rutas r ON c.ruta_id = r.ruta_id
                ORDER BY c.camion_id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }
}
