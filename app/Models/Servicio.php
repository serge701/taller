<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

class Servicio extends BaseModel
{
    protected string $table    = 'servicios';
    protected array  $fillable = [
        'nombre', 'descripcion', 'precio', 'activo',
    ];

    public function activos(): array
    {
        return $this->all(['activo' => 1], 'nombre ASC', 1000);
    }

    /**
     * Servicios activos más realizados (veces que aparecen en ventas), para los
     * botones de acceso rápido. Si hay menos de $limite con ventas, se completan
     * con el resto en orden alfabético. Los demás siguen disponibles en el buscador.
     */
    public function masRealizados(int $limite = 20): array
    {
        $stmt = $this->db->prepare(
            "SELECT s.*,
                    (SELECT COUNT(*) FROM venta_detalle vd WHERE vd.servicio_id = s.id) AS veces_realizado
             FROM {$this->table} s
             WHERE s.activo = 1
             ORDER BY veces_realizado DESC, s.nombre ASC
             LIMIT :limite"
        );
        $stmt->bindValue('limite', $limite, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function buscar(string $q): array
    {
        $like = "%{$q}%";
        $stmt = $this->db->prepare(
            "SELECT * FROM {$this->table} WHERE activo = 1 AND nombre LIKE ? ORDER BY nombre ASC LIMIT 20"
        );
        $stmt->execute([$like]);
        return $stmt->fetchAll();
    }
}
