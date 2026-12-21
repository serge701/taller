<div class="row g-3">

    <div class="col-lg-7">
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-4">
                    <div>
                        <h5 class="fw-semibold mb-1">Trabajo #<?= (int) $trabajo['id'] ?></h5>
                        <small class="text-muted"><?= fecha_legible($trabajo['created_at']) ?> · Abrió: <?= e($trabajo['usuario_nombre']) ?></small>
                    </div>
                    <div class="text-end">
                        <?= trabajo_estado_badge($trabajo['estado']) ?>
                        <div class="small mt-1">
                            <?php if ($trabajo['estado'] === 'Abierto'): ?>
                                <?= contador_abierto((int) $trabajo['segundos_abierto']) ?>
                            <?php else: ?>
                                <span class="text-muted" title="Tiempo que estuvo abierto">Duró <?= formato_duracion((int) $trabajo['segundos_abierto']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="text-muted small mb-1">Cliente</div>
                        <div class="fw-semibold"><?= e($trabajo['cliente_nombre'] . ' ' . $trabajo['cliente_apellido']) ?></div>
                        <?php if (!empty($trabajo['cliente_telefono'])): ?>
                        <div class="small text-muted"><i class="bi bi-telephone me-1"></i><?= e($trabajo['cliente_telefono']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small mb-1">Vehículo</div>
                        <div class="fw-semibold"><?= e(vehiculo_resumen($trabajo)) ?></div>
                        <?php if (formato_km($trabajo['vehiculo_km'] ?? null) !== ''): ?>
                        <div class="small text-muted"><i class="bi bi-speedometer2 me-1"></i><?= formato_km($trabajo['vehiculo_km']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="text-muted small mb-1">Anticipo</div>
                        <div class="fw-semibold"><?= (float) $trabajo['anticipo'] > 0 ? formato_moneda($trabajo['anticipo']) : '<span class="text-muted">Sin anticipo</span>' ?></div>
                    </div>
                    <?php if ($trabajo['estado'] === 'Cerrado' && !empty($trabajo['venta_id'])): ?>
                    <div class="col-md-6">
                        <div class="text-muted small mb-1">Venta generada</div>
                        <a href="<?= url('ventas/' . $trabajo['venta_id']) ?>" class="fw-semibold text-decoration-none">
                            Venta #<?= (int) $trabajo['venta_id'] ?> <i class="bi bi-arrow-up-right-square ms-1"></i>
                        </a>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="mb-2">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="text-muted small">Servicios planeados</div>
                        <?php if ($trabajo['estado'] === 'Abierto' && !empty($catalogo)): ?>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalAgregarServicios">
                            <i class="bi bi-plus-circle me-1"></i>Agregar servicios
                        </button>
                        <?php endif; ?>
                    </div>
                    <?php if (empty($servicios)): ?>
                    <span class="text-muted small">Sin servicios registrados.</span>
                    <?php else: ?>
                    <ul class="list-group list-group-flush border rounded-3">
                        <?php foreach ($servicios as $s): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center py-2">
                            <span class="small"><i class="bi bi-wrench-adjustable me-2 text-muted"></i><?= e($s['nombre_servicio']) ?></span>
                            <span class="badge rounded-pill text-bg-light border">x<?= (int) ($s['cantidad'] ?? 1) ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </div>

                <?php if ($trabajo['estado'] === 'Abierto'): ?>
                <div class="d-flex gap-2 mt-4">
                    <a href="<?= url('trabajos/' . $trabajo['id'] . '/finalizar') ?>" class="btn btn-primary">
                        <i class="bi bi-flag me-1"></i>Finalizar y generar venta
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Línea de tiempo -->
    <div class="col-lg-5">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h6 class="fw-semibold mb-3"><i class="bi bi-clock-history me-2" style="color:#2563eb"></i>Avance del trabajo</h6>

                <?php if ($trabajo['estado'] === 'Abierto'): ?>
                <form method="POST" action="<?= url('trabajos/' . $trabajo['id'] . '/comentarios') ?>" class="mb-4">
                    <?= csrf_field() ?>
                    <textarea name="comentario" class="form-control mb-2" rows="2" required
                              placeholder="Ej: Se desmontó el motor, esperando refacción..."></textarea>
                    <button type="submit" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-plus-circle me-1"></i>Agregar comentario
                    </button>
                </form>
                <?php endif; ?>

                <?php if (empty($comentarios)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-chat-square-text fs-1 d-block mb-2 opacity-25"></i>
                    Aún no hay comentarios.
                </div>
                <?php else: ?>
                <div class="d-flex flex-column gap-3" style="max-height:520px;overflow-y:auto;">
                    <?php foreach ($comentarios as $c): ?>
                    <div class="border-start border-3 ps-3" style="border-color:#2563eb !important;">
                        <div class="d-flex justify-content-between align-items-baseline">
                            <span class="fw-semibold small"><?= e($c['usuario_nombre']) ?></span>
                            <span class="text-muted" style="font-size:.72rem;"><?= fecha_legible($c['created_at']) ?></span>
                        </div>
                        <div class="small"><?= nl2br(e($c['comentario'])) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<?php if ($trabajo['estado'] === 'Abierto' && !empty($catalogo)): ?>
<style>
    .resultados-buscar {
        border: 1px solid #bfdbfe;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 10px 25px rgba(15, 23, 42, .12);
    }
    .resultados-buscar .list-group-item {
        background: #eff6ff;
        border-color: #dbeafe;
        color: #1e3a8a;
    }
    .resultados-buscar .list-group-item:hover,
    .resultados-buscar .list-group-item:focus {
        background: #dbeafe;
    }
</style>

<!-- Modal: agregar más servicios planeados al trabajo -->
<div class="modal fade" id="modalAgregarServicios" tabindex="-1" aria-labelledby="modalAgregarServiciosLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="<?= url('trabajos/' . $trabajo['id'] . '/servicios') ?>" id="formAgregarServicios">
                <?= csrf_field() ?>
                <input type="hidden" name="items" id="inputItemsAgregar">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalAgregarServiciosLabel">
                        <i class="bi bi-plus-circle me-2" style="color:#2563eb"></i>Agregar servicios al Trabajo #<?= (int) $trabajo['id'] ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <div id="servicioBuscador" class="mb-3">
                                <div class="input-group">
                                    <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                                    <input type="text" id="servicioSearch" class="form-control" placeholder="Busca un servicio por nombre...">
                                </div>
                                <div id="servicioResultados" class="list-group resultados-buscar mt-2" style="display:none;position:relative;z-index:10;"></div>
                            </div>

                            <div class="text-muted small mb-2">O elige uno de los más realizados:</div>
                            <div class="row g-2">
                                <?php foreach ($catalogo as $s): ?>
                                <div class="col-sm-6">
                                    <button type="button" class="btn btn-outline-secondary btn-sm w-100 text-start py-2 btn-agregar-servicio"
                                            data-id="<?= (int) $s['id'] ?>"
                                            data-nombre="<?= e($s['nombre']) ?>">
                                        <i class="bi bi-plus-circle me-2"></i><?= e($s['nombre']) ?>
                                    </button>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="col-md-5">
                            <div class="fw-semibold small mb-2">Por agregar</div>
                            <div id="agregarVacio" class="text-center py-4 text-muted small border rounded-3">
                                <i class="bi bi-list-check fs-2 d-block mb-1 opacity-25"></i>
                                Elige uno o más servicios.
                            </div>
                            <div id="agregarLista"></div>
                            <div class="form-text">
                                <i class="bi bi-info-circle me-1"></i>Si el servicio ya estaba planeado, se suma la cantidad.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="btnAgregarServicios" disabled>
                        <i class="bi bi-check-circle me-1"></i>Agregar al trabajo
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
window.URL_SERVICIOS_BUSCAR = <?= json_encode(url('servicios/buscar')) ?>;
</script>

<?php $pageScript = <<<'HTML'
<script>
(function () {
    let items = [];

    const lista  = document.getElementById('agregarLista');
    const vacio  = document.getElementById('agregarVacio');
    const btn    = document.getElementById('btnAgregarServicios');

    function agregar(id, nombre) {
        const ex = items.find(i => i.id === id);
        if (ex) { ex.cantidad += 1; } else { items.push({ id: id, nombre: nombre, cantidad: 1 }); }
        render();
    }

    function cambiar(id, delta) {
        const it = items.find(i => i.id === id);
        if (!it) return;
        it.cantidad += delta;
        if (it.cantidad <= 0) items = items.filter(i => i.id !== id);
        render();
    }

    function render() {
        vacio.classList.toggle('d-none', items.length > 0);
        btn.disabled = items.length === 0;
        lista.innerHTML = '';
        items.forEach(it => {
            const row = document.createElement('div');
            row.className = 'd-flex justify-content-between align-items-center border rounded-3 p-2 mb-2';
            row.innerHTML =
                '<span class="small fw-medium me-2">' + escapeHtml(it.nombre) + '</span>' +
                '<div class="d-flex align-items-center gap-2 flex-shrink-0">' +
                    '<div class="input-group input-group-sm" style="width:92px;">' +
                        '<button type="button" class="btn btn-outline-secondary btn-menos" data-id="' + it.id + '">-</button>' +
                        '<span class="form-control text-center px-1">' + it.cantidad + '</span>' +
                        '<button type="button" class="btn btn-outline-secondary btn-mas" data-id="' + it.id + '">+</button>' +
                    '</div>' +
                    '<button type="button" class="btn btn-sm btn-link text-danger p-0 btn-quitar" data-id="' + it.id + '"><i class="bi bi-trash"></i></button>' +
                '</div>';
            lista.appendChild(row);
        });
        lista.querySelectorAll('.btn-menos').forEach(b => b.addEventListener('click', () => cambiar(parseInt(b.dataset.id, 10), -1)));
        lista.querySelectorAll('.btn-mas').forEach(b => b.addEventListener('click', () => cambiar(parseInt(b.dataset.id, 10), 1)));
        lista.querySelectorAll('.btn-quitar').forEach(b => b.addEventListener('click', () => {
            const id = parseInt(b.dataset.id, 10);
            items = items.filter(i => i.id !== id);
            render();
        }));
    }

    document.querySelectorAll('.btn-agregar-servicio').forEach(b => {
        b.addEventListener('click', () => agregar(parseInt(b.dataset.id, 10), b.dataset.nombre));
    });

    // ---- Buscador ----
    const searchInput  = document.getElementById('servicioSearch');
    const resultsBox   = document.getElementById('servicioResultados');
    const buscadorBox  = document.getElementById('servicioBuscador');
    let debounce = null;

    searchInput.addEventListener('input', function () {
        clearTimeout(debounce);
        const q = this.value.trim();
        if (q.length < 1) { resultsBox.style.display = 'none'; resultsBox.innerHTML = ''; return; }
        debounce = setTimeout(() => buscar(q), 250);
    });
    // Enter en el buscador no debe enviar el formulario.
    searchInput.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });

    document.addEventListener('click', function (e) {
        if (!buscadorBox.contains(e.target)) resultsBox.style.display = 'none';
    });

    function buscar(q) {
        fetch(window.URL_SERVICIOS_BUSCAR + '?q=' + encodeURIComponent(q))
            .then(r => r.json())
            .then(data => {
                resultsBox.innerHTML = '';
                if (!data.length) {
                    resultsBox.innerHTML = '<div class="list-group-item text-muted small">Sin resultados</div>';
                } else {
                    data.forEach(s => {
                        const item = document.createElement('button');
                        item.type = 'button';
                        item.className = 'list-group-item list-group-item-action';
                        item.textContent = s.nombre;
                        item.addEventListener('click', function () {
                            agregar(parseInt(s.id, 10), s.nombre);
                            resultsBox.style.display = 'none';
                            searchInput.value = '';
                        });
                        resultsBox.appendChild(item);
                    });
                }
                resultsBox.style.display = 'block';
            });
    }

    document.getElementById('formAgregarServicios').addEventListener('submit', function (e) {
        if (items.length === 0) { e.preventDefault(); return; }
        btn.disabled = true;
        document.getElementById('inputItemsAgregar').value = JSON.stringify(
            items.map(i => ({ servicio_id: i.id, cantidad: i.cantidad }))
        );
    });

    // Al cerrar sin guardar, limpiar la selección.
    document.getElementById('modalAgregarServicios').addEventListener('hidden.bs.modal', function () {
        items = [];
        searchInput.value = '';
        resultsBox.style.display = 'none';
        render();
    });

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str == null ? '' : str;
        return div.innerHTML;
    }
})();
</script>
HTML;
?>
<?php endif; ?>
