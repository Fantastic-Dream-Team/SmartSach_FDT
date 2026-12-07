<?php
use App\Helpers\Csrf;

require_once __DIR__ . '/../components/header.php';

// Determinar ruta base para enlaces
$base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
if (substr($base, -1) !== '/') {
    $base .= '/';
}
?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<div class="max-w-[1200px] mx-auto px-6 py-8">
    <div class="mb-8 flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-extrabold text-primary font-headline-lg">Historial de Pagos y Facturación</h1>
            <p class="text-on-surface-variant text-sm mt-1">Consulte sus recibos anteriores y seleccione una ubicación para procesar su pago.</p>
        </div>
        
        <?php if (!empty($todasLasSuscripciones)): ?>
        <div class="w-full md:w-72">
            <label for="top_suscripcion_id" class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-2">Ubicación Seleccionada</label>
            <select id="top_suscripcion_id" class="w-full p-2.5 rounded-xl border-2 border-surface-container bg-white text-sm font-medium focus:outline-none focus:border-primary transition-colors cursor-pointer" onchange="updateDashboard(this)">
                <option value="" disabled selected>-- Elige una propiedad --</option>
                <?php foreach ($todasLasSuscripciones as $sub): ?>
                    <option value="<?= htmlspecialchars((string)$sub['suscripcion_id'], ENT_QUOTES, 'UTF-8') ?>" 
                            data-estado="<?= htmlspecialchars((string)$sub['estado_pago'], ENT_QUOTES, 'UTF-8') ?>"
                            data-monto="<?= htmlspecialchars((string)$sub['monto_calculado'], ENT_QUOTES, 'UTF-8') ?>"
                            data-nombre="<?= htmlspecialchars((string)($sub['nombre_referencia'] ?? 'Ubicación'), ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars((string)($sub['nombre_referencia'] ?? 'Ubicación'), ENT_QUOTES, 'UTF-8') ?> - $<?= number_format((float)$sub['monto_calculado'], 2) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
    </div>

    <!-- Banner de Mora si aplica -->
    <?php if (isset($tieneDeuda) && $tieneDeuda): ?>
        <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 text-red-800 rounded-r-lg flex items-center gap-3">
            <span class="material-symbols-outlined text-red-500 text-2xl">warning</span>
            <div>
                <strong class="font-bold">Cuenta en Mora:</strong> 
                <span>Tiene un saldo pendiente de $<?= number_format($totalDeuda ?? 15.00, 2) ?>. Realice el pago de sus ubicaciones para evitar suspensión del servicio.</span>
            </div>
        </div>
    <?php endif; ?>

    <!-- Nueva Estructura: 2 Tarjetas Superiores Lado a Lado -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
        <!-- Tarjeta Próximo Pago -->
        <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm flex flex-col justify-between">
            <div>
                <span class="text-xs font-semibold text-on-surface-variant/70 uppercase tracking-wider block">Próximo Pago</span>
                <span id="card-monto" class="text-3xl font-black text-primary mt-2 block">$<?= number_format($totalDeuda ?? 0.00, 2) ?></span>
                <span class="text-xs text-on-surface-variant block mt-1">Próximo corte</span>
            </div>
            <div class="mt-4">
                <span id="card-badge-monto" class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                    Pendiente
                </span>
            </div>
        </div>

        <!-- Tarjeta Estado de Cuenta -->
        <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm flex flex-col justify-between">
            <div>
                <span class="text-xs font-semibold text-on-surface-variant/70 uppercase tracking-wider block">Estado de Cuenta</span>
                <span id="card-estado-texto" class="text-2xl font-black mt-2 block <?= (isset($tieneDeuda) && $tieneDeuda) ? 'text-red-600' : 'text-[#00c46a]' ?>">
                    <?= (isset($tieneDeuda) && $tieneDeuda) ? 'Moroso (Total)' : 'Al Día' ?>
                </span>
                <span class="text-xs text-on-surface-variant block mt-1">Suscripción SmartSACH</span>
            </div>
            <div class="mt-4">
                <span id="card-badge-estado" class="inline-block px-3 py-1 rounded-full text-xs font-bold <?= (isset($tieneDeuda) && $tieneDeuda) ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' ?>">
                    <?= (isset($tieneDeuda) && $tieneDeuda) ? 'Mora' : 'Activo' ?>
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
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
                            Tarjeta de Crédito / Débito
                        </span>
                        <span class="w-4 h-4 rounded-full border border-on-surface-variant/40 flex items-center justify-center" id="radio-tarjeta"></span>
                    </button>
                    
                    <button type="button" onclick="selectMethod('paypal')" id="method-paypal" class="w-full flex items-center justify-between p-3.5 rounded-xl border-2 border-surface-container hover:border-primary transition-all text-sm font-semibold text-on-surface text-left">
                        <span class="flex items-center gap-3">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-[#003087]"><path d="M7.144 19.532l1.049-5.751c.11-.606.691-1.002 1.304-.948.337.027 1.343.149 1.942.149 2.145 0 3.73-.559 4.38-2.671.305-1.026.155-2.062-.355-2.736-.615-.815-1.776-1.12-3.136-1.12H8.761c-.604 0-1.126.43-1.226 1.029L5.05 19.532h2.094z"></path><path d="M10.158 2.22c.11-.606.691-1.002 1.304-.948 1.401.11 3.559.278 4.757.278 2.502 0 4.35-.65 5.109-3.109.355-1.196.181-2.404-.414-3.19-.716-.95-2.072-1.306-3.659-1.306h-4.148c-.705 0-1.314.502-1.43 1.2L9.208 9.48c-.029.155.088.303.245.303h1.831l.874-4.8c.11-.606.691-1.002 1.304-.948.337.027 1.343.149 1.942.149 1.625 0 2.825-.422 3.318-2.023.23-.746.12-1.498-.266-1.99-.441-.584-1.272-.803-2.247-.803H12.75c-.352 0-.657.251-.715.6L10.158 2.22z"></path></svg>
                            PayPal
                        </span>
                        <span class="w-4 h-4 rounded-full border border-on-surface-variant/40 flex items-center justify-center" id="radio-paypal"></span>
                    </button>

                    <button type="button" onclick="selectMethod('ach')" id="method-ach" class="w-full flex items-center justify-between p-3.5 rounded-xl border-2 border-surface-container hover:border-primary transition-all text-sm font-semibold text-on-surface text-left">
                        <span class="flex items-center gap-3">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary"><path d="M3 21h18"></path><path d="M3 10h18"></path><path d="M5 6l7-3 7 3"></path><path d="M4 10v11"></path><path d="M20 10v11"></path><path d="M8 14v3"></path><path d="M12 14v3"></path><path d="M16 14v3"></path></svg>
                            Banco Local (ACH)
                        </span>
                        <span class="w-4 h-4 rounded-full border border-on-surface-variant/40 flex items-center justify-center" id="radio-ach"></span>
                    </button>
                </div>

                <!-- Botón de Pago -->
                <form action="<?= $base ?>payments" method="POST" id="simulated-payment-form" onsubmit="return confirmPayment(event)" class="mt-6" style="display: none;">
                    <?= Csrf::input() ?>
                    <input type="hidden" name="suscripcion_id" id="form_suscripcion_id" value="">
                    <input type="hidden" name="metodo_pago" id="selected-method-val" value="">
                    <button type="submit" id="btn-pagar" class="w-full bg-secondary hover:bg-[#00ab5d] text-white py-3 rounded-full font-bold shadow-md transition-all active:scale-95 flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined">payments</span>
                        Pagar Ahora
                    </button>
                </form>

                <button id="btn-al-dia" disabled class="w-full bg-[#9bb2a8]/30 text-on-surface/50 py-3 rounded-full font-bold mt-6 cursor-not-allowed flex items-center justify-center gap-2" <?= (!isset($tieneDeuda) || !$tieneDeuda) ? '' : 'style="display: none;"' ?>>
                    <span class="material-symbols-outlined">check_circle</span>
                    Al Día / Sin Deudas
                </button>
                
                <button id="btn-seleccionar" disabled class="w-full bg-surface-container-high text-on-surface-variant py-3 rounded-full font-bold mt-6 cursor-not-allowed flex items-center justify-center gap-2" <?= (isset($tieneDeuda) && $tieneDeuda) ? '' : 'style="display: none;"' ?>>
                    <span class="material-symbols-outlined">touch_app</span>
                    Selecciona una propiedad arriba
                </button>
            </div>

            <!-- Informante -->
            <div class="bg-[#163a6c] text-white p-5 rounded-xl shadow-sm">
                <h4 class="font-bold text-sm mb-2 flex items-center gap-2">
                    <span class="material-symbols-outlined">info</span> Informante de Cobro
                </h4>
                <p class="text-[11px] opacity-90 leading-relaxed">
                    Las tarifas se calculan automáticamente según la zona y nivel de acceso de sus propiedades registradas. El cobro se realiza los primeros días de cada mes.
                </p>
            </div>
        </div>

        <!-- Historial de Facturas -->
        <div class="lg:col-span-2">
            <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm">
                <h3 class="text-xl font-bold text-primary mb-6 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">receipt_long</span>
                    Historial de Facturas
                </h3>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-surface-container text-on-surface-variant font-semibold">
                                <th class="pb-3 font-medium">Factura / Concepto</th>
                                <th class="pb-3 font-medium text-center">Referencia</th>
                                <th class="pb-3 font-medium text-center">Estado</th>
                                <th class="pb-3 font-medium text-right">Monto</th>
                                <th class="pb-3 font-medium text-right">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($historial)): ?>
                            <tr>
                                <td colspan="5" class="py-6 text-center text-on-surface-variant">
                                    No hay historial de facturas.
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
                            $nombreCasaLimpio = preg_replace('/[^a-zA-Z0-9_-]/', '', str_replace(' ', '', (string)($pago['nombre_casa'] ?? 'Casa'))) ?: 'Casa';
                            ?>
                            <tr class="border-b border-surface-container/60 hover:bg-surface-container/30 transition-colors">
                                <td class="py-4">
                                    <div class="font-semibold text-on-surface"><?= htmlspecialchars($numFactura, ENT_QUOTES, 'UTF-8') ?> (Servicio smartSACH)</div>
                                    <div class="text-xs text-on-surface-variant mt-0.5">Generado: <?= htmlspecialchars($fechaFmt, ENT_QUOTES, 'UTF-8') ?></div>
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

    function selectMethod(method) {
        selectedMethod = method;
        document.getElementById('selected-method-val').value = method;

        // Reset borders
        document.querySelectorAll('#payment-methods button').forEach(btn => {
            btn.classList.remove('border-primary', 'bg-primary/5');
            btn.classList.add('border-surface-container');
        });
        
        // Reset radio dots
        document.querySelectorAll('#payment-methods button span[id^="radio-"]').forEach(dot => {
            dot.innerHTML = '';
        });

        // Set selected
        const activeBtn = document.getElementById('method-' + method);
        activeBtn.classList.remove('border-surface-container');
        activeBtn.classList.add('border-primary', 'bg-primary/5');

        const activeDot = document.getElementById('radio-' + method);
        activeDot.innerHTML = '<span class="w-2.5 h-2.5 bg-primary rounded-full inline-block"></span>';
    }

    function confirmPayment(e) {
        if (!selectedMethod) {
            alert('Por favor, selecciona un método de pago antes de continuar.');
            return false;
        }
        
        let methodStr = '';
        if (selectedMethod === 'tarjeta') methodStr = 'Tarjeta de Crédito/Débito';
        if (selectedMethod === 'paypal') methodStr = 'PayPal';
        if (selectedMethod === 'ach') methodStr = 'ACH / Banco Local';

        const select = document.getElementById('top_suscripcion_id');
        const option = select.options[select.selectedIndex];
        const ubicacionText = option.getAttribute('data-nombre');
        const monto = parseFloat(option.getAttribute('data-monto')).toFixed(2);

        return confirm(`¿Confirmar pago de ${ubicacionText.trim()} por $${monto} usando ${methodStr}?`);
    }

    function updateDashboard(select) {
        const option = select.options[select.selectedIndex];
        if (!option.value) return;

        const estado = option.getAttribute('data-estado');
        const monto = parseFloat(option.getAttribute('data-monto')).toFixed(2);
        const subId = option.value;

        // Elementos UI
        const cardMonto = document.getElementById('card-monto');
        const cardBadgeMonto = document.getElementById('card-badge-monto');
        const cardEstadoTexto = document.getElementById('card-estado-texto');
        const cardBadgeEstado = document.getElementById('card-badge-estado');
        
        const form = document.getElementById('simulated-payment-form');
        const formSubId = document.getElementById('form_suscripcion_id');
        const btnAlDia = document.getElementById('btn-al-dia');
        const btnSeleccionar = document.getElementById('btn-seleccionar');

        if (estado === 'moroso') {
            cardMonto.textContent = '$' + monto;
            cardBadgeMonto.textContent = 'Pendiente';
            cardBadgeMonto.className = 'inline-block px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800';
            
            cardEstadoTexto.textContent = 'Moroso';
            cardEstadoTexto.className = 'text-2xl font-black mt-2 block text-red-600';
            
            cardBadgeEstado.textContent = 'Mora';
            cardBadgeEstado.className = 'inline-block px-3 py-1 rounded-full text-xs font-bold bg-red-100 text-red-800';

            // Activar pago
            formSubId.value = subId;
            form.style.display = 'block';
            btnAlDia.style.display = 'none';
            if (btnSeleccionar) btnSeleccionar.style.display = 'none';
        } else {
            cardMonto.textContent = '$0.00';
            cardBadgeMonto.textContent = 'Pagado';
            cardBadgeMonto.className = 'inline-block px-3 py-1 rounded-full text-xs font-bold bg-green-100 text-green-800';
            
            cardEstadoTexto.textContent = 'Al Día';
            cardEstadoTexto.className = 'text-2xl font-black mt-2 block text-[#00c46a]';
            
            cardBadgeEstado.textContent = 'Activo';
            cardBadgeEstado.className = 'inline-block px-3 py-1 rounded-full text-xs font-bold bg-green-100 text-green-800';

            // Desactivar pago
            form.style.display = 'none';
            btnAlDia.style.display = 'flex';
            if (btnSeleccionar) btnSeleccionar.style.display = 'none';
        }
    }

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
        const safeMetodo = escapeHtmlPdf(String(metodo || 'N/A').replace('simulacion_', ''));
        const safeSubId = escapeHtmlPdf(subId);
        const safeMonto = escapeHtmlPdf(monto);

        // Generar un div temporal con valores estrictamente sanitizados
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
