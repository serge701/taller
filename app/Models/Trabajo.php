<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;
use InvalidArgumentException;

class Trabajo extends BaseModel
{
    protected string $table    = 'trabajos';
    protected array  $fillable = [
        'cliente_id', 'usuario_id', 'vehiculo_marca', 'vehiculo_modelo', 'vehiculo_anio',
        'vehiculo_color', 'vehiculo_km', 'anticipo', 'estado', 'venta_id', 'cerrado_at',
    ];

    public function todosConDetalle(): array
    {
        $stmt = $this->db->query(
            "SELECT t.*,
                    c.nombre AS cliente_nombre, c.apellido_paterno AS cliente_apellido,
                    u.nombre AS usuario_nombre,
                    (SELECT COUNT(*) FROM trabajo_servicios ts WHERE ts.trabajo_id = t.id) AS total_servicios,
                    (SELECT COUNT(*) FROM trabajo_comentarios tc WHERE tc.trabajo_id = t.id) AS total_comentarios,
                    TIMESTAMPDIFF(SECOND, t.created_at, COALESCE(t.cerrado_at, NOW())) AS segundos_abierto
             FROM trabajos t
             INNER JOIN clientes c ON c.id = t.cliente_id
             INNER JOIN users u ON u.id = t.usuario_id
             ORDER BY (t.estado = 'Abierto') DESC, t.created_at DESC"
        );
        return $stmt->fetchAll();
    }

    /**
     * Trabajos abiertos de un cliente (los cerrados ya se ven como Venta en su
     * historial), para la sección "En curso" de la ficha 360° en /clientes/{id}.
     */
    public function abiertosPorCliente(int $clienteId): array
    {
        $stmt = $this->db->prepare(
            "SELECT t.*, (SELECT COUNT(*) FROM trabajo_servicios ts WHERE ts.trabajo_id = t.id) AS total_servicios
             FROM trabajos t
             WHERE t.cliente_id = :id AND t.estado = 'Abierto'
             ORDER BY t.created_at ASC"
        );
        $stmt->execute(['id' => $clienteId]);
        return $stmt->fetchAll();
    }

    public function findConDetalle(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT t.*,
                    c.nombre AS cliente_nombre, c.apellido_paterno AS cliente_apellido,
                    c.telefono AS cliente_telefono,
                    TIMESTAMPDIFF(SECOND, t.created_at, COALESCE(t.cerrado_at, NOW())) AS segundos_abierto,
                    u.nombre AS usuario_nombre
             FROM trabajos t
             INNER JOIN clientes c ON c.id = t.cliente_id
             INNER JOIN users u ON u.id = t.usuario_id
             WHERE t.id = :id
             LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function servicios(int $trabajoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM trabajo_servicios WHERE trabajo_id = :id ORDER BY id ASC"
        );
        $stmt->execute(['id' => $trabajoId]);
        return $stmt->fetchAll();
    }

    public function comentarios(int $trabajoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT tc.*, u.nombre AS usuario_nombre
             FROM trabajo_comentarios tc
             INNER JOIN users u ON u.id = tc.usuario_id
             WHERE tc.trabajo_id = :id
             ORDER BY tc.created_at DESC"
        );
        $stmt->execute(['id' => $trabajoId]);
        return $stmt->fetchAll();
    }

    /**
     * Crea un trabajo junto con la lista de servicios planeados.
     * $servicios = [['servicio_id' => int, 'cantidad' => int], ...]
     */
    public function crearConServicios(int $clienteId, int $usuarioId, array $vehiculo, float $anticipo, array $servicios): int
    {
        $anio = (int) ($vehiculo['anio'] ?? 0);
        if (
            trim((string) ($vehiculo['marca'] ?? '')) === ''
            || trim((string) ($vehiculo['modelo'] ?? '')) === ''
            || $anio <= 0
            || trim((string) ($vehiculo['color'] ?? '')) === ''
        ) {
            throw new InvalidArgumentException('Marca, modelo, año y color del vehículo son obligatorios.');
        }
        if ($servicios === []) {
            throw new InvalidArgumentException('Agrega al menos un servicio planeado.');
        }

        $this->db->beginTransaction();
        try {
            $trabajoId = $this->create([
                'cliente_id'      => $clienteId,
                'usuario_id'      => $usuarioId,
                'vehiculo_marca'  => trim((string) $vehiculo['marca']),
                'vehiculo_modelo' => trim((string) $vehiculo['modelo']),
                'vehiculo_anio'   => $anio,
                'vehiculo_color'  => trim((string) $vehiculo['color']),
                'vehiculo_km'     => normalizar_km($vehiculo['km'] ?? null),
                'anticipo'        => max(0, round($anticipo, 2)),
                'estado'          => 'Abierto',
            ]);

            $this->insertarServicios($trabajoId, $servicios);

            $this->db->commit();
            return $trabajoId;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Agrega servicios a un trabajo ya abierto. Si el servicio ya estaba
     * planeado, solo suma la cantidad en vez de duplicar la línea.
     * Devuelve lo agregado (nombre + cantidad) para dejar rastro en la línea de tiempo.
     */
    public function agregarServicios(int $trabajoId, array $servicios): array
    {
        $this->db->beginTransaction();
        try {
            $agregados = $this->insertarServicios($trabajoId, $servicios);
            $this->db->commit();
            return $agregados;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Inserta o fusiona servicios planeados (sin transacción propia: la abre quien llama).
     * $servicios = [['servicio_id' => int, 'cantidad' => int], ...]
     * El nombre se toma del catálogo, no de lo que mande el navegador.
     * Si el trabajo ya tiene ese servicio_id, se suma la cantidad a la línea existente.
     */
    private function insertarServicios(int $trabajoId, array $servicios): array
    {
        $catalogo = $this->db->prepare("SELECT nombre FROM servicios WHERE id = :id LIMIT 1");
        $buscar   = $this->db->prepare(
            "SELECT id FROM trabajo_servicios WHERE trabajo_id = :trabajo_id AND servicio_id = :servicio_id LIMIT 1"
        );
        $sumar    = $this->db->prepare(
            "UPDATE trabajo_servicios SET cantidad = cantidad + :cantidad WHERE id = :id"
        );
        $insertar = $this->db->prepare(
            "INSERT INTO trabajo_servicios (trabajo_id, servicio_id, nombre_servicio, cantidad)
             VALUES (:trabajo_id, :servicio_id, :nombre_servicio, :cantidad)"
        );

        $agregados = [];
        foreach ($servicios as $s) {
            $servicioId = (int) ($s['servicio_id'] ?? 0);
            $cantidad   = max(1, min(999, (int) ($s['cantidad'] ?? 1)));
            if ($servicioId <= 0) {
                continue;
            }

            $catalogo->execute(['id' => $servicioId]);
            $nombre = $catalogo->fetchColumn();
            if ($nombre === false) {
                throw new InvalidArgumentException('Uno de los servicios seleccionados ya no existe.');
            }

            $buscar->execute(['trabajo_id' => $trabajoId, 'servicio_id' => $servicioId]);
            $existenteId = $buscar->fetchColumn();

            if ($existenteId !== false) {
                $sumar->execute(['cantidad' => $cantidad, 'id' => (int) $existenteId]);
            } else {
                $insertar->execute([
                    'trabajo_id'      => $trabajoId,
                    'servicio_id'     => $servicioId,
                    'nombre_servicio' => $nombre,
                    'cantidad'        => $cantidad,
                ]);
            }
            $agregados[] = ['nombre' => (string) $nombre, 'cantidad' => $cantidad];
        }

        if ($agregados === []) {
            throw new InvalidArgumentException('Agrega al menos un servicio.');
        }
        return $agregados;
    }

    public function agregarComentario(int $trabajoId, int $usuarioId, string $texto): void
    {
        $this->db->prepare(
            "INSERT INTO trabajo_comentarios (trabajo_id, usuario_id, comentario) VALUES (:trabajo_id, :usuario_id, :comentario)"
        )->execute([
            'trabajo_id' => $trabajoId,
            'usuario_id' => $usuarioId,
            'comentario' => $texto,
        ]);
    }

    /**
     * Marca el trabajo como Cerrado SOLO si sigue Abierto, en un único UPDATE atómico.
     * Devuelve false si otra petición ya lo cerró (doble clic, dos pestañas), para no
     * generar dos ventas del mismo trabajo. Se llama ANTES de crear la venta.
     */
    public function apartarParaCierre(int $trabajoId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE trabajos SET estado = 'Cerrado', cerrado_at = NOW() WHERE id = :id AND estado = 'Abierto'"
        );
        $stmt->execute(['id' => $trabajoId]);
        return $stmt->rowCount() === 1;
    }

    /** Deshace apartarParaCierre() si la venta no se pudo crear. */
    public function revertirCierre(int $trabajoId): void
    {
        $this->db->prepare(
            "UPDATE trabajos SET estado = 'Abierto', cerrado_at = NULL, venta_id = NULL WHERE id = :id AND venta_id IS NULL"
        )->execute(['id' => $trabajoId]);
    }

    /** Liga la venta generada al trabajo ya apartado/cerrado. */
    public function cerrar(int $trabajoId, int $ventaId): void
    {
        $this->db->prepare(
            "UPDATE trabajos SET estado = 'Cerrado', venta_id = :venta_id, cerrado_at = COALESCE(cerrado_at, NOW()) WHERE id = :id"
        )->execute(['venta_id' => $ventaId, 'id' => $trabajoId]);
    }

    /**
     * Resumen de trabajos abiertos para el dashboard: cuántos hay, cuánto suman
     * de anticipo, y cuántos llevan abiertos más de una semana (posible foco de atención).
     */
    public function estadisticasAbiertos(): array
    {
        $stmt = $this->db->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(anticipo), 0) AS anticipos,
                    SUM(CASE WHEN created_at <= NOW() - INTERVAL 7 DAY THEN 1 ELSE 0 END) AS atrasados
             FROM trabajos WHERE estado = 'Abierto'"
        );
        return $stmt->fetch() ?: ['total' => 0, 'anticipos' => 0, 'atrasados' => 0];
    }

    /**
     * Trabajos creados hoy (cualquier estado: si alguno ya se cerró en el día
     * también aparece, con su estado), el más reciente primero. Para la tarjeta
     * "Trabajos abiertos hoy" del dashboard. Rango por índice-friendly en vez de DATE().
     */
    public function creadosHoy(): array
    {
        $stmt = $this->db->query(
            "SELECT t.*,
                    c.nombre AS cliente_nombre, c.apellido_paterno AS cliente_apellido,
                    u.nombre AS usuario_nombre,
                    TIMESTAMPDIFF(SECOND, t.created_at, COALESCE(t.cerrado_at, NOW())) AS segundos_abierto,
                    (SELECT COUNT(*) FROM trabajo_servicios ts WHERE ts.trabajo_id = t.id) AS total_servicios
             FROM trabajos t
             INNER JOIN clientes c ON c.id = t.cliente_id
             INNER JOIN users u ON u.id = t.usuario_id
             WHERE t.created_at >= CURDATE() AND t.created_at < CURDATE() + INTERVAL 1 DAY
             ORDER BY t.created_at DESC"
        );
        return $stmt->fetchAll();
    }

    /**
     * Trabajos abiertos, del que lleva más tiempo esperando al más reciente,
     * para destacarlos en el dashboard.
     */
    public function abiertosOrdenados(int $limite = 6): array
    {
        $stmt = $this->db->prepare(
            "SELECT t.*,
                    c.nombre AS cliente_nombre, c.apellido_paterno AS cliente_apellido,
                    DATEDIFF(NOW(), t.created_at) AS dias_abierto,
                    TIMESTAMPDIFF(HOUR, t.created_at, NOW()) AS horas_abierto,
                    TIMESTAMPDIFF(SECOND, t.created_at, NOW()) AS segundos_abierto,
                    (SELECT COUNT(*) FROM trabajo_servicios ts WHERE ts.trabajo_id = t.id) AS total_servicios
             FROM trabajos t
             INNER JOIN clientes c ON c.id = t.cliente_id
             WHERE t.estado = 'Abierto'
             ORDER BY t.created_at ASC
             LIMIT :limite"
        );
        $stmt->bindValue('limite', $limite, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
