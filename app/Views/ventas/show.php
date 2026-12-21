<?php
$negocio   = negocio();
$folio     = str_pad((string) (int) $venta['id'], 6, '0', STR_PAD_LEFT);
$esFactura = (int) $venta['factura'] === 1;
$anticipo  = (float) ($venta['anticipo'] ?? 0);
$total     = (float) $venta['total'];
$saldo     = $total - $anticipo;          // lo que se cobró al entregar
$aFavor    = $saldo < 0 ? abs($saldo) : 0; // anticipo mayor que el total (raro, pero posible)

// Afinación en la venta → recomendar el siguiente mantenimiento a 6 meses de la fecha de venta.
$tieneAfinacion = false;
foreach ($items as $it) {
    if (es_servicio_afinacion($it['nombre_servicio'])) { $tieneAfinacion = true; break; }
}
$proximoMantenimiento = $tieneAfinacion ? (new DateTime($venta['created_at']))->modify('+6 months') : null;
?>
<style>
    /* En pantalla solo se ve la tarjeta; el recibo (#reciboImprimible) existe
       oculto y se revela únicamente al imprimir. */
    #reciboImprimible { display: none; }

    @media print {
        @page { size: letter; margin: 11mm 12mm; }

        .app-sidebar, .app-header, .app-footer, .app-content-header,
        .no-print, .modal, .alert { display: none !important; }
        .app-main, .app-content, .container-fluid, .app-wrapper { margin: 0 !important; padding: 0 !important; }
        html, body, .app-wrapper, .app-main, .app-content, .container-fluid { background: #fff !important; }

        #reciboImprimible { display: block !important; }
    }

    /* ── Recibo ───────────────────────────────────────────────────────── */
    .recibo {
        --rc-acento: #1e3a8a;
        --rc-acento-suave: #eef2ff;
        --rc-borde: #d6dbe4;
        --rc-texto: #111827;
        --rc-gris: #6b7280;
        color: var(--rc-texto);
        font-family: "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        font-size: 12px;
        line-height: 1.35;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    .recibo * { box-sizing: border-box; }
    .rc-header { display: flex; justify-content: space-between; align-items: stretch; gap: 16px; }
    .rc-negocio { display: flex; gap: 14px; align-items: center; }
    .rc-negocio img { width: 78px; height: 78px; object-fit: contain; }
    .rc-negocio-nombre { font-size: 20px; font-weight: 800; letter-spacing: .01em; color: var(--rc-acento); line-height: 1.1; margin-bottom: 4px; }
    .rc-negocio-dato { font-size: 10.5px; color: var(--rc-gris); }
    .rc-doc { border: 1.5px solid var(--rc-acento); border-radius: 8px; min-width: 190px; overflow: hidden; text-align: center; }
    .rc-doc-titulo { background: var(--rc-acento); color: #fff; font-weight: 700; font-size: 12px; letter-spacing: .14em; padding: 6px 10px; }
    .rc-doc-folio { font-size: 20px; font-weight: 800; color: var(--rc-acento); padding: 6px 10px 0; letter-spacing: .04em; }
    .rc-doc-fecha { font-size: 10.5px; color: var(--rc-gris); padding: 0 10px 7px; }
    .rc-doc-sello { display: inline-block; margin: 0 0 8px; font-size: 9.5px; font-weight: 700; letter-spacing: .1em; color: var(--rc-acento); border: 1px solid var(--rc-acento); border-radius: 4px; padding: 1px 6px; }
    .rc-barra { height: 4px; background: linear-gradient(90deg, var(--rc-acento) 0%, var(--rc-acento) 65%, #f59e0b 65%, #f59e0b 100%); border-radius: 2px; margin: 12px 0 14px; }

    .rc-bloques { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 12px; }
    .rc-bloque { border: 1px solid var(--rc-borde); border-radius: 8px; padding: 8px 10px; }
    .rc-etiqueta { font-size: 9.5px; font-weight: 700; color: var(--rc-acento); text-transform: uppercase; letter-spacing: .08em; margin-bottom: 4px; }
    .rc-principal { font-weight: 700; font-size: 12.5px; margin-bottom: 2px; }
    .rc-linea { font-size: 11px; }
    .rc-linea span { color: var(--rc-gris); }

    .rc-fiscal { border: 1px dashed var(--rc-borde); border-radius: 8px; padding: 7px 10px; margin-bottom: 12px; font-size: 11px; }

    .rc-tabla { width: 100%; border-collapse: separate; border-spacing: 0; margin-bottom: 10px; }
    .rc-tabla thead th { border: 0; box-shadow: 0 0 0 .6px var(--rc-acento); background: var(--rc-acento); color: #fff; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; padding: 7px 8px; }
    .rc-tabla thead th:first-child { border-top-left-radius: 6px; }
    .rc-tabla thead th:last-child  { border-top-right-radius: 6px; }
    .rc-tabla tbody td { padding: 7px 8px; border-bottom: 1px solid var(--rc-borde); vertical-align: top; }
    .rc-tabla tbody tr:nth-child(even) td { background: #f8fafc; }
    .rc-num { text-align: right; white-space: nowrap; }
    .rc-cen { text-align: center; }

    .rc-pie-tabla { display: flex; justify-content: space-between; gap: 16px; align-items: flex-start; margin-bottom: 12px; }
    .rc-letras { flex: 1; font-size: 10.5px; }
    .rc-letras-monto { font-weight: 700; background: var(--rc-acento-suave); border-radius: 6px; padding: 6px 8px; margin-top: 2px; }
    .rc-totales { width: 250px; border-collapse: separate; border-spacing: 0; }
    .rc-totales td { padding: 4px 8px; }
    .rc-totales td:last-child { text-align: right; white-space: nowrap; }
    .rc-totales .rc-t-gris td { color: var(--rc-gris); }
    .rc-totales .rc-t-total td { box-shadow: 0 0 0 .6px var(--rc-acento); background: var(--rc-acento); color: #fff; font-size: 15px; font-weight: 800; padding: 7px 8px; }
    .rc-totales .rc-t-total td:first-child { border-radius: 6px 0 0 6px; }
    .rc-totales .rc-t-total td:last-child  { border-radius: 0 6px 6px 0; }
    .rc-totales .rc-t-anticipo td { color: #15803d; padding-top: 6px; }
    .rc-totales .rc-t-saldo td { font-weight: 800; border-top: 1.5px solid var(--rc-texto); font-size: 13px; }

    .rc-aviso { display: flex; gap: 10px; align-items: flex-start; border: 1.5px solid #f59e0b; background: #fffbeb; border-radius: 8px; padding: 9px 12px; margin-bottom: 12px; }
    .rc-aviso-icono { font-size: 20px; line-height: 1; color: #b45309; }
    .rc-aviso-titulo { font-weight: 800; color: #92400e; font-size: 12px; margin-bottom: 1px; }
    .rc-aviso-texto { font-size: 11px; color: #78350f; }

    .rc-comentarios { border-left: 3px solid var(--rc-acento); padding: 2px 0 2px 10px; margin-bottom: 12px; font-size: 11px; }

    .rc-firmas { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin: 34px 20px 14px; }
    .rc-firma { border-top: 1px solid var(--rc-texto); text-align: center; padding-top: 4px; font-size: 10.5px; }
    .rc-firma small { display: block; color: var(--rc-gris); font-size: 9.5px; }

    .rc-footer { border-top: 1px solid var(--rc-borde); padding-top: 8px; text-align: center; font-size: 10px; color: var(--rc-gris); }
    .rc-footer strong { color: var(--rc-acento); font-size: 11.5px; display: block; margin-bottom: 2px; }
</style>

<!-- ═══════════ Vista en pantalla ═══════════ -->
<div class="row justify-content-center no-print">
<div class="col-lg-7">
<div class="card shadow-sm border-0">
    <div class="card-body p-4">

        <div class="d-flex justify-content-between align-items-start mb-4">
            <div>
                <h5 class="fw-semibold mb-1">Venta #<?= (int) $venta['id'] ?></h5>
                <small class="text-muted"><?= fecha_legible($venta['created_at']) ?> · Atendió: <?= e($venta['usuario_nombre']) ?></small>
                <?php if (!empty($venta['trabajo_id'])): ?>
                <div class="small mt-1">
                    <a href="<?= url('trabajos/' . $venta['trabajo_id']) ?>" class="text-decoration-none">
                        <i class="bi bi-hourglass-split me-1"></i>Generada desde el Trabajo #<?= (int) $venta['trabajo_id'] ?>
                    </a>
                </div>
                <?php endif; ?>
            </div>
            <div class="text-end">
                <?= metodo_pago_badge($venta['metodo_pago']) ?>
                <?php if ($esFactura): ?>
                <span class="badge text-bg-dark ms-1"><i class="bi bi-receipt me-1"></i>Facturado</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="text-muted small mb-1">Cliente</div>
                <div class="fw-semibold"><?= e($venta['cliente_nombre'] . ' ' . $venta['cliente_apellido']) ?></div>
                <?php if (!empty($venta['cliente_telefono'])): ?>
                <div class="small text-muted"><i class="bi bi-telephone me-1"></i><?= e($venta['cliente_telefono']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <div class="text-muted small mb-1">Vehículo</div>
                <div class="fw-semibold"><?= e(vehiculo_resumen($venta)) ?></div>
                <?php if (formato_km($venta['vehiculo_km'] ?? null) !== ''): ?>
                <div class="small text-muted"><i class="bi bi-speedometer2 me-1"></i><?= formato_km($venta['vehiculo_km']) ?></div>
                <?php endif; ?>
                <?php if (!empty($venta['trabajo_ingreso'])): ?>
                <div class="small text-muted">Ingresó: <?= fecha_legible($venta['trabajo_ingreso']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($esFactura && !empty($venta['cliente_rfc'])): ?>
        <div class="border rounded-3 p-3 bg-light mb-3">
            <div class="text-muted small mb-1"><i class="bi bi-receipt me-1"></i>Datos fiscales</div>
            <div class="fw-semibold"><?= e($venta['cliente_razon_social'] ?? '') ?></div>
            <div class="small text-muted">RFC: <?= e($venta['cliente_rfc']) ?></div>
        </div>
        <?php endif; ?>

        <?php if (!empty($venta['comentarios'])): ?>
        <div class="mb-4">
            <div class="text-muted small mb-1">Comentarios</div>
            <div><?= nl2br(e($venta['comentarios'])) ?></div>
        </div>
        <?php endif; ?>

        <table class="table align-middle mb-0">
            <thead>
                <tr class="table-light">
                    <th>Servicio</th>
                    <th class="text-center">Cant.</th>
                    <th class="text-end">Precio</th>
                    <th class="text-end">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $it): ?>
                <tr>
                    <td><?= e($it['nombre_servicio']) ?></td>
                    <td class="text-center"><?= (int) $it['cantidad'] ?></td>
                    <td class="text-end"><?= formato_moneda($it['precio']) ?></td>
                    <td class="text-end fw-semibold"><?= formato_moneda($it['subtotal']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <?php if ($esFactura): ?>
                <tr>
                    <td colspan="3" class="text-end text-muted border-0">Subtotal</td>
                    <td class="text-end border-0"><?= formato_moneda($venta['subtotal']) ?></td>
                </tr>
                <tr>
                    <td colspan="3" class="text-end text-muted border-0">IVA (16%)</td>
                    <td class="text-end border-0"><?= formato_moneda($venta['iva']) ?></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <td colspan="3" class="text-end fw-semibold fs-5 border-0">Total</td>
                    <td class="text-end fw-bold fs-5 border-0" style="color:#2563eb;"><?= formato_moneda($total) ?></td>
                </tr>
                <?php if ($anticipo > 0): ?>
                <tr>
                    <td colspan="3" class="text-end text-success border-0">Anticipo recibido</td>
                    <td class="text-end text-success border-0">&minus; <?= formato_moneda($anticipo) ?></td>
                </tr>
                <tr>
                    <td colspan="3" class="text-end fw-semibold border-0"><?= $aFavor > 0 ? 'Saldo a favor del cliente' : 'Saldo pagado al entregar' ?></td>
                    <td class="text-end fw-bold border-0"><?= formato_moneda($aFavor > 0 ? $aFavor : $saldo) ?></td>
                </tr>
                <?php endif; ?>
            </tfoot>
        </table>

        <?php if ($proximoMantenimiento): ?>
        <div class="alert alert-warning d-flex gap-2 align-items-start mt-3 mb-0">
            <i class="bi bi-calendar-check fs-5"></i>
            <div class="small">
                <strong>Próximo mantenimiento recomendado: <?= fecha_larga($proximoMantenimiento) ?></strong><br>
                Se imprime en el recibo: afinación cada 6 meses, independientemente del uso del vehículo.
            </div>
        </div>
        <?php endif; ?>

        <div class="d-flex gap-2 mt-4">
            <a href="<?= url('ventas') ?>" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Volver al listado
            </a>
            <button type="button" class="btn btn-primary" onclick="window.print()">
                <i class="bi bi-printer me-1"></i>Imprimir recibo
            </button>
        </div>

    </div>
</div>
</div>
</div>

<!-- ═══════════ Recibo imprimible (solo visible al imprimir) ═══════════ -->
<div id="reciboImprimible" class="recibo">

    <div class="rc-header">
        <div class="rc-negocio">
            <img src="<?= asset('img/logo.png') ?>" alt="<?= e($negocio['nombre_taller']) ?>">
            <div>
                <div class="rc-negocio-nombre"><?= e($negocio['nombre_taller']) ?></div>
                <?php if (!empty($negocio['direccion'])): ?>
                <div class="rc-negocio-dato"><?= e($negocio['direccion']) ?></div>
                <?php endif; ?>
                <?php
                    $contacto = array_filter([
                        !empty($negocio['telefono']) ? 'Tel. ' . $negocio['telefono'] : null,
                        $negocio['email'] ?? null,
                    ]);
                ?>
                <?php if ($contacto): ?>
                <div class="rc-negocio-dato"><?= e(implode('  ·  ', $contacto)) ?></div>
                <?php endif; ?>
                <?php if (!empty($negocio['rfc'])): ?>
                <div class="rc-negocio-dato">RFC: <?= e($negocio['rfc']) ?><?= !empty($negocio['regimen_fiscal']) ? '  ·  ' . e($negocio['regimen_fiscal']) : '' ?></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="rc-doc">
            <div class="rc-doc-titulo">NOTA DE VENTA</div>
            <div class="rc-doc-folio">N° <?= $folio ?></div>
            <div class="rc-doc-fecha"><?= fecha_larga($venta['created_at']) ?> · <?= e(date('H:i', strtotime($venta['created_at']))) ?> h</div>
            <?php if ($esFactura): ?>
            <div class="rc-doc-sello">CON FACTURA</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="rc-barra"></div>

    <div class="rc-bloques">
        <div class="rc-bloque">
            <div class="rc-etiqueta">Cliente</div>
            <div class="rc-principal"><?= e($venta['cliente_nombre'] . ' ' . $venta['cliente_apellido']) ?></div>
            <?php if (!empty($venta['cliente_telefono'])): ?>
            <div class="rc-linea"><span>Tel.</span> <?= e($venta['cliente_telefono']) ?></div>
            <?php endif; ?>
            <?php if (!empty($venta['cliente_email'])): ?>
            <div class="rc-linea"><?= e($venta['cliente_email']) ?></div>
            <?php endif; ?>
            <?php if (!empty($venta['cliente_direccion'])): ?>
            <div class="rc-linea"><?= e($venta['cliente_direccion']) ?></div>
            <?php endif; ?>
        </div>
        <div class="rc-bloque">
            <div class="rc-etiqueta">Vehículo</div>
            <div class="rc-principal"><?= e(trim(($venta['vehiculo_marca'] ?? '') . ' ' . ($venta['vehiculo_modelo'] ?? ''))) ?></div>
            <?php if (!empty($venta['vehiculo_anio'])): ?>
            <div class="rc-linea"><span>Año:</span> <?= (int) $venta['vehiculo_anio'] ?></div>
            <?php endif; ?>
            <?php if (!empty($venta['vehiculo_color'])): ?>
            <div class="rc-linea"><span>Color:</span> <?= e($venta['vehiculo_color']) ?></div>
            <?php endif; ?>
            <?php if (formato_km($venta['vehiculo_km'] ?? null) !== ''): ?>
            <div class="rc-linea"><span>Kilometraje:</span> <?= formato_km($venta['vehiculo_km']) ?></div>
            <?php endif; ?>
        </div>
        <div class="rc-bloque">
            <div class="rc-etiqueta">Detalles</div>
            <?php if (!empty($venta['trabajo_id'])): ?>
            <div class="rc-linea"><span>Orden de trabajo:</span> #<?= (int) $venta['trabajo_id'] ?></div>
            <div class="rc-linea"><span>Ingreso:</span> <?= fecha_legible($venta['trabajo_ingreso']) ?></div>
            <div class="rc-linea"><span>Entrega:</span> <?= fecha_legible($venta['created_at']) ?></div>
            <?php endif; ?>
            <div class="rc-linea"><span>Método de pago:</span> <?= e($venta['metodo_pago']) ?></div>
            <div class="rc-linea"><span>Atendió:</span> <?= e($venta['usuario_nombre']) ?></div>
        </div>
    </div>

    <?php if ($esFactura && !empty($venta['cliente_rfc'])): ?>
    <div class="rc-fiscal">
        <div class="rc-etiqueta">Datos fiscales del cliente</div>
        <strong><?= e($venta['cliente_razon_social'] ?? '') ?></strong>
        &nbsp;·&nbsp; RFC: <?= e($venta['cliente_rfc']) ?>
        <?php if (!empty($venta['cliente_cp_fiscal'])): ?>&nbsp;·&nbsp; C.P. <?= e($venta['cliente_cp_fiscal']) ?><?php endif; ?>
        <?php if (!empty($venta['cliente_regimen_fiscal'])): ?><br><?= e($venta['cliente_regimen_fiscal']) ?><?php endif; ?>
    </div>
    <?php endif; ?>

    <table class="rc-tabla">
        <thead>
            <tr>
                <th class="rc-cen" style="width:34px;">#</th>
                <th style="text-align:left;">Descripción del servicio</th>
                <th class="rc-cen" style="width:60px;">Cant.</th>
                <th class="rc-num" style="width:100px;">P. unitario</th>
                <th class="rc-num" style="width:110px;">Importe</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $i => $it): ?>
            <tr>
                <td class="rc-cen" style="color:#6b7280;"><?= $i + 1 ?></td>
                <td><?= e($it['nombre_servicio']) ?></td>
                <td class="rc-cen"><?= (int) $it['cantidad'] ?></td>
                <td class="rc-num"><?= formato_moneda($it['precio']) ?></td>
                <td class="rc-num" style="font-weight:700;"><?= formato_moneda($it['subtotal']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="rc-pie-tabla">
        <div class="rc-letras">
            <div class="rc-etiqueta">Importe con letra</div>
            <div class="rc-letras-monto">(<?= e(monto_en_letras($total)) ?>)</div>
        </div>
        <table class="rc-totales">
            <?php if ($esFactura): ?>
            <tr class="rc-t-gris"><td>Subtotal</td><td><?= formato_moneda($venta['subtotal']) ?></td></tr>
            <tr class="rc-t-gris"><td>IVA (16%)</td><td><?= formato_moneda($venta['iva']) ?></td></tr>
            <?php endif; ?>
            <tr class="rc-t-total"><td>TOTAL</td><td><?= formato_moneda($total) ?></td></tr>
            <?php if ($anticipo > 0): ?>
            <tr class="rc-t-anticipo"><td>Anticipo recibido</td><td>&minus; <?= formato_moneda($anticipo) ?></td></tr>
            <tr class="rc-t-saldo">
                <td><?= $aFavor > 0 ? 'Saldo a favor' : 'Saldo pagado' ?></td>
                <td><?= formato_moneda($aFavor > 0 ? $aFavor : $saldo) ?></td>
            </tr>
            <?php endif; ?>
        </table>
    </div>

    <?php if ($proximoMantenimiento): ?>
    <div class="rc-aviso">
        <div class="rc-aviso-icono">&#9888;</div>
        <div>
            <div class="rc-aviso-titulo">Próximo mantenimiento recomendado: <?= fecha_larga($proximoMantenimiento) ?></div>
            <div class="rc-aviso-texto">
                Le recomendamos realizar la siguiente afinación dentro de <strong>6 meses</strong>,
                independientemente del kilometraje o del uso de su vehículo, para mantener el motor en óptimas condiciones.
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($venta['comentarios'])): ?>
    <div class="rc-comentarios">
        <div class="rc-etiqueta">Observaciones</div>
        <?= nl2br(e($venta['comentarios'])) ?>
    </div>
    <?php endif; ?>

    <div class="rc-firmas">
        <div class="rc-firma">
            <?= e($venta['cliente_nombre'] . ' ' . $venta['cliente_apellido']) ?>
            <small>Recibí mi vehículo y los servicios a mi entera satisfacción</small>
        </div>
        <div class="rc-firma">
            <?= e($venta['usuario_nombre']) ?>
            <small>Por <?= e($negocio['nombre_taller']) ?></small>
        </div>
    </div>

    <div class="rc-footer">
        <strong>¡Gracias por su preferencia!</strong>
        <?php if ($contacto): ?>Para cualquier aclaración, comuníquese con nosotros: <?= e(implode(' · ', $contacto)) ?><br><?php endif; ?>
        Este documento es una nota de venta y no constituye un comprobante fiscal (CFDI).
    </div>

</div>
