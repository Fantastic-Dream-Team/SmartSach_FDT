<?php
namespace App\Models;

use App\Config\Database;
use PDOException;

class Noticia {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * Obtiene todas las noticias ordenadas por fecha de publicación (más recientes primero).
     */
    public function getAllNoticias() {
        try {
            $sql = "SELECT n.*, 
                           (u.nombre || ' ' || COALESCE(u.apellido, '')) AS autor_nombre,
                           r.nombre_ruta
                    FROM public.noticias n
                    LEFT JOIN public.usuarios u ON n.creado_por = u.usuario_id
                    LEFT JOIN public.rutas r ON n.ruta_id = r.ruta_id
                    ORDER BY n.fecha_publicacion DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (PDOException $e) {
            error_log('Error en Noticia::getAllNoticias: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Crea una nueva noticia en el sistema.
     */
    public function create($titulo, $contenido, $creadoPor, $rutaId = null) {
        try {
            $sql = "INSERT INTO public.noticias (titulo, contenido, creado_por, ruta_id) 
                    VALUES (:titulo, :contenido, :creado_por, :ruta_id) RETURNING noticia_id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'titulo' => $titulo,
                'contenido' => $contenido,
                'creado_por' => $creadoPor,
                'ruta_id' => $rutaId ?: null
            ]);
            $result = $stmt->fetch();
            return $result ? $result['noticia_id'] : false;
        } catch (PDOException $e) {
            error_log('Error en Noticia::create: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Actualiza una noticia existente.
     */
    public function update($noticiaId, $titulo, $contenido, $rutaId = null) {
        try {
            $sql = "UPDATE public.noticias
                    SET titulo = :titulo,
                        contenido = :contenido,
                        ruta_id = :ruta_id
                    WHERE noticia_id = :noticia_id";
            $stmt = $this->db->prepare($sql);
            $executed = $stmt->execute([
                'titulo' => $titulo,
                'contenido' => $contenido,
                'ruta_id' => $rutaId ?: null,
                'noticia_id' => $noticiaId
            ]);
            return $executed && $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('Error en Noticia::update: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Elimina una noticia del sistema.
     */
    public function delete($noticiaId) {
        try {
            $sql = "DELETE FROM public.noticias WHERE noticia_id = :noticia_id";
            $stmt = $this->db->prepare($sql);
            $executed = $stmt->execute(['noticia_id' => $noticiaId]);
            return $executed && $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('Error en Noticia::delete: ' . $e->getMessage());
            return false;
        }
    }
}
