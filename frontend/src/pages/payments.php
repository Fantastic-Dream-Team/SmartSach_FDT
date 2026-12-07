<?php
use App\Helpers\Csrf;

require_once __DIR__ . '/../components/header.php';

// Determinar ruta base para enlaces
$base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
if (substr($base, -1) !== '/') {
    $base .= '/';
}

$todasLasSuscripciones = $todasLasSuscripciones ?? [];
$suscripcionesMorosas = $suscripcionesMorosas ?? [];
$historial = $historial ?? [];
$tieneDeuda = !empty($tieneDeuda);
$totalDeuda = (float)($totalDeuda ?? 0.00);
$totalPropiedades = count($todasLasSuscripciones);
$totalMorosas = count($suscripcionesMorosas);

// Preseleccionar automáticamente la primera propiedad morosa (o la primera disponible si todas están al día)
$preselectedId = null;
foreach ($todasLasSuscripciones as $sub) {
    if (($sub['estado_pago'] ?? '') === 'moroso') {
        $preselectedId = (int)$sub['suscripcion_id'];
        break;
    }
}
if ($preselectedId === null && !empty($todasLasSuscripciones)) {
    $preselectedId = (int)$todasLasSuscripciones[0]['suscripcion_id'];
}

$formatearFechaCorte = static function (?string $fecha): string {
    if (empty($fecha)) {
        return 'Sin fecha registrada';
    }
    $ts = strtotime($fecha);
    if (!$ts) {
        return 'Sin fecha registrada';
    }
    $meses = [
        1 => 'ene', 2 => 'feb', 3 => 'mar', 4 => 'abr',
        5 => 'may', 6 => 'jun', 7 => 'jul', 8 => 'ago',
        9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dic'
    ];
    return date('d', $ts) . ' ' . ($meses[(int)date('n', $ts)] ?? date('M', $ts)) . ' ' . date('Y', $ts);
};

$subtituloCuenta = $tieneDeuda
    ? ($totalMorosas . ' de ' . $totalPropiedades . ($totalPropiedades === 1 ? ' propiedad' : ' propiedades') . ' con saldo pendiente')
    : ($totalPropiedades > 0 ? 'Todas tus propiedades están al día' : 'Sin suscripciones activas');
?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

<div class="max-w-[1200px] mx-auto px-6 py-8">
    <div class="mb-8 flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-extrabold text-primary">Historial de Pagos y Facturación</h1>
            <p class="text-on-surface-variant text-sm mt-1">Consulte sus recibos anteriores y seleccione una ubicación para realizar su pago en línea.</p>
        </div>
        
        <?php if (!empty($todasLasSuscripciones)): ?>
        <div class="w-full md:w-80">
            <label for="top_suscripcion_id" class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-2">Ubicación Seleccionada</label>
            <select id="top_suscripcion_id" class="w-full p-2.5 rounded-xl border-2 border-surface-container bg-white text-sm font-medium focus:outline-none focus:border-primary transition-colors cursor-pointer" onchange="updateDashboard(this)">
                <?php foreach ($todasLasSuscripciones as $sub): ?>
                    <?php
                    $subId = (int)$sub['suscripcion_id'];
                    $esMorosoSub = (($sub['estado_pago'] ?? '') === 'moroso');
                    $nombreProp = (string)($sub['nombre_referencia'] ?? 'Ubicación');
                    $montoFmt = number_format((float)$sub['monto_calculado'], 2);
                    $fechaVencFmt = $formatearFechaCorte($sub['proximo_vencimiento'] ?? null);
                    $labelOption = $esMorosoSub
                        ? ($nombreProp . ' - $' . $montoFmt . ' (Moroso)')
                        : ($nombreProp . ' - Al día');
                    ?>
                    <option value="<?= $subId ?>"
                            <?= ($preselectedId === $subId) ? 'selected' : '' ?>
                            data-estado="<?= htmlspecialchars((string)$sub['estado_pago'], ENT_QUOTES, 'UTF-8') ?>"
                            data-monto="<?= htmlspecialchars((string)$sub['monto_calculado'], ENT_QUOTES, 'UTF-8') ?>"
                            data-vencimiento="<?= htmlspecialchars($fechaVencFmt, ENT_QUOTES, 'UTF-8') ?>"
                            data-nombre="<?= htmlspecialchars($nombreProp, ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($labelOption, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
    </div>

    <!-- Banner de Mora si aplica -->
    <?php if ($tieneDeuda): ?>
        <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 text-red-800 rounded-r-lg flex items-center gap-3">
            <span class="material-symbols-outlined text-red-500 text-2xl flex-shrink-0">warning</span>
            <div class="text-sm">
                <strong class="font-bold">Cuenta en Mora:</strong>
                <span>Tiene un saldo pendiente total de $<?= number_format($totalDeuda, 2) ?> (<?= htmlspecialchars($subtituloCuenta, ENT_QUOTES, 'UTF-8') ?>). Realice su pago en línea para mantener el servicio activo.</span>
            </div>
        </div>
    <?php endif; ?>

    <!-- Tarjetas Superiores Lado a Lado -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
        <!-- Tarjeta Próximo Pago -->
        <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm flex flex-col justify-between">
            <div>
                <span class="text-xs font-semibold text-on-surface-variant/70 uppercase tracking-wider block">Próximo Pago</span>
                <span id="card-monto" class="text-3xl font-black text-primary mt-2 block">$<?= number_format($totalDeuda, 2) ?></span>
                <span id="card-vencimiento" class="text-xs text-on-surface-variant flex items-center gap-1 mt-1.5">
                    <span class="material-symbols-outlined text-[15px] text-primary">event</span>
                    <span>Vencimiento: <?= htmlspecialchars(!empty($todasLasSuscripciones) ? $formatearFechaCorte($todasLasSuscripciones[0]['proximo_vencimiento'] ?? null) : 'Sin fecha', ENT_QUOTES, 'UTF-8') ?></span>
                </span>
            </div>
            <div class="mt-4">
                <span id="card-badge-monto" class="inline-block px-3 py-1 rounded-full text-xs font-bold <?= $tieneDeuda ? 'bg-amber-100 text-amber-800' : 'bg-green-100 text-green-800' ?>">
                    <?= $tieneDeuda ? 'Pendiente' : 'Pagado' ?>
                </span>
            </div>
        </div>

        <!-- Tarjeta Estado de Cuenta -->
        <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm flex flex-col justify-between">
            <div>
                <span class="text-xs font-semibold text-on-surface-variant/70 uppercase tracking-wider block">Estado de Cuenta</span>
                <span id="card-estado-texto" class="text-2xl font-black mt-2 block <?= $tieneDeuda ? 'text-red-600' : 'text-[#00c46a]' ?>">
                    <?= $tieneDeuda ? 'Moroso' : 'Al Día' ?>
                </span>
                <span id="card-estado-subtitulo" class="text-xs text-on-surface-variant block mt-1.5">
                    <?= htmlspecialchars($subtituloCuenta, ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>
            <div class="mt-4">
                <span id="card-badge-estado" class="inline-block px-3 py-1 rounded-full text-xs font-bold <?= $tieneDeuda ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' ?>">
                    <?= $tieneDeuda ? 'Mora' : 'Activo' ?>
                </span>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Columna Izquierda: Selección de Método de Pago -->
        <div class="lg:col-span-1 space-y-6">
            <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm">
                <h3 class="text-base font-bold text-primary mb-4">Selecciona tu método de pago</h3>
                
                <!-- Métodos de Pago Interactivos -->
                <div class="space-y-3" id="payment-methods">
                    <button type="button" onclick="selectMethod('tarjeta')" id="method-tarjeta" class="w-full flex items-center justify-between p-3.5 rounded-xl border-2 border-surface-container hover:border-primary transition-all text-sm font-semibold text-on-surface text-left">
                        <span class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-primary">credit_card</span>
                            Tarjeta de Crédito / Débito
                        </span>
                        <span class="w-4 h-4 rounded-full border border-on-surface-variant/40 flex items-center justify-center flex-shrink-0" id="radio-tarjeta"></span>
                    </button>

                    <button type="button" onclick="selectMethod('yappy')" id="method-yappy" class="w-full flex items-center justify-between p-3.5 rounded-xl border-2 border-surface-container hover:border-primary transition-all text-sm font-semibold text-on-surface text-left">
                        <span class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-[#00a9e0]">smartphone</span>
                            Yappy (Banco General)
                        </span>
                        <span class="w-4 h-4 rounded-full border border-on-surface-variant/40 flex items-center justify-center flex-shrink-0" id="radio-yappy"></span>
                    </button>

                    <button type="button" onclick="selectMethod('ach')" id="method-ach" class="w-full flex items-center justify-between p-3.5 rounded-xl border-2 border-surface-container hover:border-primary transition-all text-sm font-semibold text-on-surface text-left">
                        <span class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-primary">account_balance</span>
                            Banco Local (ACH)
                        </span>
                        <span class="w-4 h-4 rounded-full border border-on-surface-variant/40 flex items-center justify-center flex-shrink-0" id="radio-ach"></span>
                    </button>
                </div>

                <!-- Botón de Pago (visiblemente deshabilitado hasta elegir propiedad morosa y método) -->
                <form action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>payments" method="POST" id="simulated-payment-form" onsubmit="return confirmPayment(event)" class="mt-6">
                    <?= Csrf::input() ?>
                    <input type="hidden" name="suscripcion_id" id="form_suscripcion_id" value="">
                    <input type="hidden" name="metodo_pago" id="selected-method-val" value="">
                    <button type="submit" id="btn-pagar" disabled class="w-full bg-slate-200 text-slate-500 py-3 rounded-full font-bold transition-all cursor-not-allowed flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined">payments</span>
                        <span id="btn-pagar-label">Selecciona un método de pago</span>
                    </button>
                </form>

                <button id="btn-al-dia" type="button" disabled class="w-full bg-[#9bb2a8]/30 text-on-surface/60 py-3 rounded-full font-bold mt-6 cursor-not-allowed flex items-center justify-center gap-2" style="display: none;">
                    <span class="material-symbols-outlined text-secondary">check_circle</span>
                    Propiedad Al Día
                </button>
            </div>

            <!-- Información de Cobro (Verde Institucional smartSACH) -->
            <div class="bg-primary text-white p-5 rounded-xl shadow-sm border border-primary/20">
                <h4 class="font-bold text-sm mb-2 flex items-center gap-2">
                    <span class="material-symbols-outlined text-[#69ff87]">info</span>
                    Información de Cobro
                </h4>
                <p class="text-xs text-white/90 leading-relaxed">
                    Las tarifas se calculan automáticamente según el sector de sus propiedades registradas ($10.00 en David, $15.00 en otros sectores). El ciclo mensual se renueva 30 días tras cada pago confirmado.
                </p>
            </div>
        </div>

        <!-- Historial de Facturas -->
        <div class="lg:col-span-2">
            <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-6">
                    <div>
                        <h3 class="text-xl font-bold text-primary flex items-center gap-2">
                            <span class="material-symbols-outlined text-primary">receipt_long</span>
                            Historial de Facturas
                        </h3>
                        <p class="text-xs text-on-surface-variant mt-0.5">
                            Mostrando comprobantes consolidados de todas tus propiedades registradas.
                        </p>
                    </div>
                    <?php if (!empty($historial)): ?>
                        <span class="inline-flex items-center gap-1 bg-primary/10 text-primary text-[11px] font-bold px-3 py-1 rounded-full self-start sm:self-center">
                            <?= count($historial) ?> <?= count($historial) === 1 ? 'recibo' : 'recibos' ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-surface-container text-on-surface-variant font-semibold">
                                <th class="pb-3 font-medium">Factura / Propiedad</th>
                                <th class="pb-3 font-medium text-center">Referencia</th>
                                <th class="pb-3 font-medium text-center">Estado</th>
                                <th class="pb-3 font-medium text-right">Monto</th>
                                <th class="pb-3 font-medium text-right">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($historial)): ?>
                            <tr>
                                <td colspan="5" class="py-12 text-center text-on-surface-variant">
                                    <span class="material-symbols-outlined text-4xl text-primary/30 block mb-2">receipt_long</span>
                                    <p class="font-semibold text-sm text-on-surface">Sin facturas registradas</p>
                                    <p class="text-xs text-on-surface-variant/80 mt-1">Cuando realices tu primer pago en línea, tus recibos en PDF aparecerán aquí.</p>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($historial as $pago): ?>
                            <?php
                            $numFactura = 'FCT-' . date('Y', strtotime((string)$pago['fecha_pago'])) . '-' . str_pad((string)$pago['pago_id'], 4, '0', STR_PAD_LEFT);
                            $montoFmt = number_format((float)$pago['monto'], 2);
                            $metodoSafe = (string)($pago['metodo_pago'] ?? 'N/A');
                            $dateStr = date('Ymd', strtotime((string)$pago['fecha_pago']));
                            $fechaFmt = date('d/m/Y', strtotime((string)$pago['fecha_pago']));
                            $nombreCasaReal = (string)($pago['nombre_casa'] ?? 'Propiedad');
                            $nombreCasaLimpio = preg_replace('/[^a-zA-Z0-9_-]/', '', str_replace(' ', '', $nombreCasaReal)) ?: 'Casa';
                            ?>
                            <tr class="border-b border-surface-container/60 hover:bg-surface-container/30 transition-colors">
                                <td class="py-4">
                                    <div class="font-semibold text-on-surface"><?= htmlspecialchars($numFactura, ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="text-xs text-on-surface-variant mt-0.5">
                                        <?= htmlspecialchars($nombreCasaReal, ENT_QUOTES, 'UTF-8') ?> • <?= htmlspecialchars($fechaFmt, ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                </td>
                                <td class="py-4 text-center font-mono text-xs text-on-surface-variant">REF-<?= (int)$pago['suscripcion_id'] ?></td>
                                <td class="py-4 text-center">
                                    <span class="inline-block bg-green-100 text-[#00c46a] text-xs font-bold px-3 py-1 rounded-full">Pagado</span>
                                </td>
                                <td class="py-4 text-right font-bold text-on-surface">$<?= htmlspecialchars($montoFmt, ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="py-4 text-right">
                                    <button type="button"
                                            onclick="descargarFacturaDesdeBoton(this)"
                                            data-pago-id="<?= (int)$pago['pago_id'] ?>"
                                            data-num-factura="<?= htmlspecialchars($numFactura, ENT_QUOTES, 'UTF-8') ?>"
                                            data-monto="<?= htmlspecialchars($montoFmt, ENT_QUOTES, 'UTF-8') ?>"
                                            data-metodo="<?= htmlspecialchars($metodoSafe, ENT_QUOTES, 'UTF-8') ?>"
                                            data-date-str="<?= htmlspecialchars($dateStr, ENT_QUOTES, 'UTF-8') ?>"
                                            data-sub-id="<?= (int)$pago['suscripcion_id'] ?>"
                                            data-fecha-format="<?= htmlspecialchars($fechaFmt, ENT_QUOTES, 'UTF-8') ?>"
                                            data-nombre-casa="<?= htmlspecialchars($nombreCasaLimpio, ENT_QUOTES, 'UTF-8') ?>"
                                            class="text-secondary hover:underline font-bold text-xs inline-flex items-center gap-1">
                                        <span class="material-symbols-outlined text-sm">download</span> PDF
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let selectedMethod = '';
    let selectedPropertyIsMoroso = false;

    function updatePayButtonState() {
        const btnPagar = document.getElementById('btn-pagar');
        const btnPagarLabel = document.getElementById('btn-pagar-label');
        const form = document.getElementById('simulated-payment-form');
        const btnAlDia = document.getElementById('btn-al-dia');
        const select = document.getElementById('top_suscripcion_id');
        const hasProperty = !!(select && select.value);

        if (!hasProperty) {
            form.style.display = 'block';
            btnAlDia.style.display = 'none';
            btnPagar.disabled = true;
            btnPagar.className = 'w-full bg-slate-200 text-slate-500 py-3 rounded-full font-bold transition-all cursor-not-allowed flex items-center justify-center gap-2';
            btnPagarLabel.textContent = 'Sin propiedades registradas';
            return;
        }

        if (!selectedPropertyIsMoroso) {
            form.style.display = 'none';
            btnAlDia.style.display = 'flex';
            return;
        }

        form.style.display = 'block';
        btnAlDia.style.display = 'none';

        if (selectedMethod) {
            btnPagar.disabled = false;
            btnPagar.className = 'w-full bg-secondary hover:bg-[#00ab5d] text-white py-3 rounded-full font-bold shadow-md transition-all active:scale-95 flex items-center justify-center gap-2 cursor-pointer';
            btnPagarLabel.textContent = 'Pagar Ahora';
        } else {
            btnPagar.disabled = true;
            btnPagar.className = 'w-full bg-slate-200 text-slate-500 py-3 rounded-full font-bold transition-all cursor-not-allowed flex items-center justify-center gap-2';
            btnPagarLabel.textContent = 'Selecciona un método de pago';
        }
    }

    function selectMethod(method) {
        selectedMethod = method;
        document.getElementById('selected-method-val').value = method;

        document.querySelectorAll('#payment-methods button').forEach(btn => {
            btn.classList.remove('border-primary', 'bg-primary/5');
            btn.classList.add('border-surface-container');
        });
        
        document.querySelectorAll('#payment-methods button span[id^="radio-"]').forEach(dot => {
            dot.innerHTML = '';
        });

        const activeBtn = document.getElementById('method-' + method);
        if (activeBtn) {
            activeBtn.classList.remove('border-surface-container');
            activeBtn.classList.add('border-primary', 'bg-primary/5');
        }

        const activeDot = document.getElementById('radio-' + method);
        if (activeDot) {
            activeDot.innerHTML = '<span class="w-2.5 h-2.5 bg-primary rounded-full inline-block"></span>';
        }

        updatePayButtonState();
    }

    function confirmPayment(e) {
        const select = document.getElementById('top_suscripcion_id');
        if (!select || !select.value) {
            alert('Por favor, selecciona una propiedad antes de continuar.');
            return false;
        }
        if (!selectedMethod) {
            alert('Por favor, selecciona un método de pago antes de continuar.');
            return false;
        }

        const methodLabels = {
            tarjeta: 'Tarjeta de Crédito/Débito',
            yappy: 'Yappy',
            ach: 'ACH / Banco Local'
        };
        const methodStr = methodLabels[selectedMethod] || selectedMethod;

        const option = select.options[select.selectedIndex];
        const ubicacionText = option.getAttribute('data-nombre') || 'Propiedad';
        const monto = parseFloat(option.getAttribute('data-monto') || '0').toFixed(2);

        return confirm(`¿Confirmar pago en línea de ${ubicacionText.trim()} por $${monto} usando ${methodStr}?`);
    }

    function updateDashboard(select) {
        if (!select || select.selectedIndex < 0) {
            selectedPropertyIsMoroso = false;
            updatePayButtonState();
            return;
        }
        const option = select.options[select.selectedIndex];
        if (!option || !option.value) return;

        const estado = option.getAttribute('data-estado');
        const monto = parseFloat(option.getAttribute('data-monto') || '0').toFixed(2);
        const vencimiento = option.getAttribute('data-vencimiento') || 'Sin fecha';
        const subId = option.value;

        const cardMonto = document.getElementById('card-monto');
        const cardVencimiento = document.getElementById('card-vencimiento');
        const cardBadgeMonto = document.getElementById('card-badge-monto');
        const formSubId = document.getElementById('form_suscripcion_id');

        formSubId.value = subId;
        selectedPropertyIsMoroso = (estado === 'moroso');

        if (cardVencimiento) {
            const labelSpan = cardVencimiento.querySelector('span:last-child');
            if (labelSpan) {
                labelSpan.textContent = 'Vencimiento: ' + vencimiento;
            }
        }

        if (selectedPropertyIsMoroso) {
            cardMonto.textContent = '$' + monto;
            cardBadgeMonto.textContent = 'Pendiente';
            cardBadgeMonto.className = 'inline-block px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800';
        } else {
            cardMonto.textContent = '$0.00';
            cardBadgeMonto.textContent = 'Pagado';
            cardBadgeMonto.className = 'inline-block px-3 py-1 rounded-full text-xs font-bold bg-green-100 text-green-800';
        }

        updatePayButtonState();
    }

    document.addEventListener('DOMContentLoaded', function() {
        const select = document.getElementById('top_suscripcion_id');
        if (select) {
            updateDashboard(select);
        } else {
            updatePayButtonState();
        }
    });

    function escapeHtmlPdf(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function descargarFacturaDesdeBoton(btn) {
        descargarFactura(
            btn.getAttribute('data-pago-id'),
            btn.getAttribute('data-num-factura'),
            btn.getAttribute('data-monto'),
            btn.getAttribute('data-metodo'),
            btn.getAttribute('data-date-str'),
            btn.getAttribute('data-sub-id'),
            btn.getAttribute('data-fecha-format'),
            btn.getAttribute('data-nombre-casa') || 'Casa'
        );
    }

    function descargarFactura(pagoId, numFactura, monto, metodo, dateStr, subId, fechaFormat, nombreCasa = 'Casa') {
        const safeNumFactura = escapeHtmlPdf(numFactura);
        const safeFecha = escapeHtmlPdf(fechaFormat);
        const safeMetodo = escapeHtmlPdf(String(metodo || 'N/A').replace(/^(simulacion_|pago_)/, '').toUpperCase());
        const safeSubId = escapeHtmlPdf(subId);
        const safeMonto = escapeHtmlPdf(monto);

        const div = document.createElement('div');
        div.style.padding = '40px';
        div.style.fontFamily = 'sans-serif';
        div.style.color = '#1f2937';
        div.style.backgroundColor = '#ffffff';
        div.innerHTML = `
            <div style="border-bottom: 2px solid #00c46a; padding-bottom: 20px; margin-bottom: 30px;">
                <h1 style="color: #004b34; margin: 0; font-size: 28px;">SmartSACH</h1>
                <p style="margin: 5px 0 0 0; color: #4b5563;">Recibo de Pago de Servicios Ambientales</p>
            </div>
            <div style="margin-bottom: 30px;">
                <h2 style="font-size: 20px; margin-bottom: 10px;">Detalles de la Factura</h2>
                <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
                    <tr><td style="padding: 8px 0; font-weight: bold; width: 40%;">Número de Factura:</td><td style="padding: 8px 0;">${safeNumFactura}</td></tr>
                    <tr><td style="padding: 8px 0; font-weight: bold;">Fecha de Pago:</td><td style="padding: 8px 0;">${safeFecha}</td></tr>
                    <tr><td style="padding: 8px 0; font-weight: bold;">Método de Pago:</td><td style="padding: 8px 0;">${safeMetodo}</td></tr>
                    <tr><td style="padding: 8px 0; font-weight: bold;">ID de Referencia (Ruta/Casa):</td><td style="padding: 8px 0;">REF-${safeSubId}</td></tr>
                </table>
            </div>
            <div style="background-color: #f3f4f6; padding: 20px; border-radius: 8px; margin-top: 40px; text-align: right;">
                <p style="margin: 0; font-size: 16px; color: #4b5563;">Monto Total Pagado:</p>
                <p style="margin: 5px 0 0 0; font-size: 32px; font-weight: bold; color: #00c46a;">$${safeMonto}</p>
            </div>
            <div style="margin-top: 50px; text-align: center; color: #6b7280; font-size: 12px;">
                <p>Gracias por contribuir al medio ambiente manteniendo su cuenta al día.</p>
                <p>SmartSACH - Chiriquí, Panamá</p>
            </div>
        `;

        const userName = <?= json_encode(isset($_SESSION['user_nombre']) ? (preg_replace('/[^a-zA-Z0-9]/', '', (string)$_SESSION['user_nombre']) ?: 'Usuario') : 'Usuario', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        const safeCasaFile = String(nombreCasa || 'Casa').replace(/[^a-zA-Z0-9_-]/g, '') || 'Casa';
        const safeDateFile = String(dateStr || '').replace(/[^0-9]/g, '');
        const fileName = `${safeDateFile}-${userName}-${safeCasaFile}.pdf`;

        const opt = {
            margin:       1,
            filename:     fileName,
            image:        { type: 'jpeg', quality: 0.98 },
            html2canvas:  { scale: 2 },
            jsPDF:        { unit: 'in', format: 'letter', orientation: 'portrait' }
        };

        html2pdf().set(opt).from(div).save();
    }
</script>

<?php
require_once __DIR__ . '/../components/footer.php';
?>
