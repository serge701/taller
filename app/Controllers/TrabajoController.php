<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Models\Trabajo;
use App\Models\Cliente;
use App\Models\Servicio;
use App\Models\Venta;
use App\Models\VehiculoMarca;
use App\Models\ClienteVehiculo;
use InvalidArgumentException;

class TrabajoController extends Controller
{
    public function index(array $params): void
    {
        Auth::require();
        $trabajos = (new Trabajo())->todosConDetalle();
        $total = count($trabajos);
        $this->render('trabajos/index', [
            'pageTitle'    => 'Trabajos',
            'pageSubtitle' => $total . ' ' . ($total === 1 ? 'trabajo registrado' : 'trabajos registrados'),
            'pageActions'  => '<a href="' . url('trabajos/nuevo') . '" class="btn btn-primary btn-sm">
                                 <i class="bi bi-tools me-1"></i>Nuevo Trabajo
                               </a>',
            'trabajos'     => $trabajos,
        ]);
    }

    public function create(array $params): void
    {
        Auth::require();
        $this->render('trabajos/create', [
            'pageTitle'      => 'Nuevo Trabajo',
            'servicios'      => (new Servicio())->masRealizados(),
            'vehiculoMarcas' => (new VehiculoMarca())->todasConModelos(),
            'vehiculoColores'=> catalogo_colores_vehiculo(),
            'vehiculoAnios'  => catalogo_anios_vehiculo(),
        ]);
    }

    public function store(array $params): void
    {
        Auth::require();
        Csrf::verify();

        $clienteId = (int) $this->input('cliente_id');
        $anticipo  = (float) str_replace(',', '', (string) $this->input('anticipo', '0'));
        $itemsRaw  = (string) $this->input('items');

        $vehiculo = [
            'marca'  => (string) $this->input('vehiculo_marca'),
            'modelo' => (string) $this->input('vehiculo_modelo'),
            'anio'   => (string) $this->input('vehiculo_anio'),
            'color'  => (string) $this->input('vehiculo_color'),
            'km'     => (string) $this->input('vehiculo_km'),
        ];

        if ($clienteId <= 0 || !(new Cliente())->find($clienteId)) {
            flash('error', 'Selecciona un cliente válido.');
            redirect('trabajos/nuevo');
        }

        $servicios = json_decode($itemsRaw, true);
        if (!is_array($servicios) || $servicios === []) {
            flash('error', 'Agrega al menos un servicio planeado.');
            redirect('trabajos/nuevo');
        }

        try {
            $trabajoId = (new Trabajo())->crearConServicios($clienteId, (int) Auth::id(), $vehiculo, $anticipo, $servicios);
        } catch (InvalidArgumentException $e) {
            flash('error', $e->getMessage());
            redirect('trabajos/nuevo');
        }

        (new ClienteVehiculo())->registrar(
            $clienteId,
            $vehiculo['marca'],
            $vehiculo['modelo'] !== '' ? $vehiculo['modelo'] : null,
            $vehiculo['anio'] !== '' ? (int) $vehiculo['anio'] : null,
            $vehiculo['color'] !== '' ? $vehiculo['color'] : null
        );

        flash('success', 'Trabajo creado correctamente.');
        redirect('trabajos/' . $trabajoId);
    }

    public function show(array $params): void
    {
        Auth::require();
        $trabajoModel = new Trabajo();
        $trabajo = $trabajoModel->findConDetalle((int) $params['id']);
        if (!$trabajo) {
            flash('error', 'Trabajo no encontrado.');
            redirect('trabajos');
        }

        $this->render('trabajos/show', [
            'pageTitle'   => 'Trabajo #' . $trabajo['id'],
            'trabajo'     => $trabajo,
            'servicios'   => $trabajoModel->servicios((int) $trabajo['id']),
            'comentarios' => $trabajoModel->comentarios((int) $trabajo['id']),
            'catalogo'    => $trabajo['estado'] === 'Abierto' ? (new Servicio())->masRealizados() : [],
        ]);
    }

    /**
     * Agrega más servicios planeados a un trabajo abierto (modal en /trabajos/{id}).
     * Deja un comentario automático en la línea de tiempo con lo agregado.
     */
    public function agregarServicios(array $params): void
    {
        Auth::require();
        Csrf::verify();

        $trabajoId = (int) $params['id'];
        $trabajoModel = new Trabajo();
        $trabajo = $trabajoModel->find($trabajoId);
        if (!$trabajo) {
            flash('error', 'Trabajo no encontrado.');
            redirect('trabajos');
        }
        if ($trabajo['estado'] !== 'Abierto') {
            flash('error', 'Este trabajo ya está cerrado.');
            redirect('trabajos/' . $trabajoId);
        }

        $servicios = json_decode((string) $this->input('items'), true);
        if (!is_array($servicios) || $servicios === []) {
            flash('error', 'Agrega al menos un servicio.');
            redirect('trabajos/' . $trabajoId);
        }

        try {
            $agregados = $trabajoModel->agregarServicios($trabajoId, $servicios);
        } catch (InvalidArgumentException $e) {
            flash('error', $e->getMessage());
            redirect('trabajos/' . $trabajoId);
        }

        $lineas = array_map(
            fn ($a) => '• ' . $a['nombre'] . ($a['cantidad'] > 1 ? ' (x' . $a['cantidad'] . ')' : ''),
            $agregados
        );
        $trabajoModel->agregarComentario($trabajoId, (int) Auth::id(), "Servicios agregados:\n" . implode("\n", $lineas));

        flash('success', count($agregados) === 1 ? 'Servicio agregado al trabajo.' : 'Servicios agregados al trabajo.');
        redirect('trabajos/' . $trabajoId);
    }

    public function comentario(array $params): void
    {
        Auth::require();
        Csrf::verify();

        $trabajoId = (int) $params['id'];
        $trabajoModel = new Trabajo();
        $trabajo = $trabajoModel->find($trabajoId);
        if (!$trabajo) {
            flash('error', 'Trabajo no encontrado.');
            redirect('trabajos');
        }
        if ($trabajo['estado'] !== 'Abierto') {
            flash('error', 'Este trabajo ya está cerrado.');
            redirect('trabajos/' . $trabajoId);
        }

        $texto = trim((string) $this->input('comentario'));
        if ($texto === '') {
            flash('error', 'Escribe un comentario.');
            redirect('trabajos/' . $trabajoId);
        }

        $trabajoModel->agregarComentario($trabajoId, (int) Auth::id(), $texto);
        flash('success', 'Comentario agregado.');
        redirect('trabajos/' . $trabajoId);
    }

    public function finalizar(array $params): void
    {
        Auth::require();
        $trabajoId = (int) $params['id'];
        $trabajoModel = new Trabajo();
        $trabajo = $trabajoModel->findConDetalle($trabajoId);
        if (!$trabajo) {
            flash('error', 'Trabajo no encontrado.');
            redirect('trabajos');
        }
        if ($trabajo['estado'] !== 'Abierto') {
            flash('error', 'Este trabajo ya está cerrado.');
            redirect('trabajos/' . $trabajoId);
        }

        $this->render('trabajos/finalizar', [
            'pageTitle'          => 'Finalizar Trabajo #' . $trabajo['id'],
            'trabajo'            => $trabajo,
            'serviciosPlaneados' => $trabajoModel->servicios($trabajoId),
            'servicios'          => (new Servicio())->activos(),
            'serviciosRapidos'   => (new Servicio())->masRealizados(),
        ]);
    }

    public function finalizarStore(array $params): void
    {
        Auth::require();
        Csrf::verify();

        $trabajoId = (int) $params['id'];
        $trabajoModel = new Trabajo();
        $trabajo = $trabajoModel->find($trabajoId);
        if (!$trabajo) {
            flash('error', 'Trabajo no encontrado.');
            redirect('trabajos');
        }
        if ($trabajo['estado'] !== 'Abierto') {
            flash('error', 'Este trabajo ya está cerrado.');
            redirect('trabajos/' . $trabajoId);
        }

        $metodoPago  = (string) $this->input('metodo_pago');
        $comentarios = (string) $this->input('comentarios');
        $itemsRaw    = (string) $this->input('items');
        $factura     = $this->input('factura', '') === '1';

        $metodosValidos = ['Efectivo', 'Tarjeta de Débito', 'Tarjeta de Crédito', 'Transferencia'];
        if (!in_array($metodoPago, $metodosValidos, true)) {
            flash('error', 'Selecciona un método de pago válido.');
            redirect('trabajos/' . $trabajoId . '/finalizar');
        }

        $items = json_decode($itemsRaw, true);
        if (!is_array($items) || $items === []) {
            flash('error', 'Agrega al menos un servicio a la venta.');
            redirect('trabajos/' . $trabajoId . '/finalizar');
        }

        $vehiculo = [
            'marca'  => $trabajo['vehiculo_marca'],
            'modelo' => $trabajo['vehiculo_modelo'],
            'anio'   => $trabajo['vehiculo_anio'],
            'color'  => $trabajo['vehiculo_color'],
            'km'     => $trabajo['vehiculo_km'],
        ];

        // Apartar el trabajo antes de crear la venta: si llega un segundo envío
        // (doble clic / otra pestaña) este UPDATE no afecta filas y no se duplica la venta.
        if (!$trabajoModel->apartarParaCierre($trabajoId)) {
            flash('error', 'Este trabajo ya fue finalizado.');
            redirect('trabajos/' . $trabajoId);
        }

        try {
            $ventaId = (new Venta())->crearConDetalle(
                (int) $trabajo['cliente_id'],
                (int) Auth::id(),
                $metodoPago,
                $comentarios,
                $items,
                $factura,
                $vehiculo
            );
        } catch (InvalidArgumentException $e) {
            $trabajoModel->revertirCierre($trabajoId);
            flash('error', $e->getMessage());
            redirect('trabajos/' . $trabajoId . '/finalizar');
        } catch (\Throwable $e) {
            $trabajoModel->revertirCierre($trabajoId);
            throw $e;
        }

        $trabajoModel->cerrar($trabajoId, $ventaId);

        (new ClienteVehiculo())->registrar(
            (int) $trabajo['cliente_id'],
            (string) $vehiculo['marca'],
            $vehiculo['modelo'] !== '' && $vehiculo['modelo'] !== null ? $vehiculo['modelo'] : null,
            !empty($vehiculo['anio']) ? (int) $vehiculo['anio'] : null,
            $vehiculo['color'] !== '' && $vehiculo['color'] !== null ? $vehiculo['color'] : null
        );

        flash('success', 'Trabajo finalizado: se generó la venta #' . $ventaId . '.');
        redirect('ventas/' . $ventaId);
    }

    public function destroy(array $params): void
    {
        Auth::requireAdmin();
        Csrf::verify();

        $trabajoId = (int) $params['id'];
        $trabajoModel = new Trabajo();
        $trabajo = $trabajoModel->find($trabajoId);

        if ($trabajo && $trabajo['estado'] !== 'Abierto') {
            flash('error', 'No se puede eliminar un trabajo ya cerrado.');
            redirect('trabajos');
        }

        $trabajoModel->delete($trabajoId);
        flash('success', 'Trabajo eliminado.');
        redirect('trabajos');
    }
}
