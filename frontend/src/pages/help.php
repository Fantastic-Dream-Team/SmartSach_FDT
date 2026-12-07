<?php
use App\Helpers\Csrf;

require_once __DIR__ . '/../components/header.php';

$base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
if (substr($base, -1) !== '/') {
    $base .= '/';
}

$ubicaciones = $ubicaciones ?? [];
$reportes = $reportes ?? [];
$respuestasPorReporte = $respuestasPorReporte ?? [];
$reportSubmitted = $_SESSION['report_submitted'] ?? null;
unset($_SESSION['report_submitted']);

$tiposEtiqueta = [
    'no_paso_camion'     => 'El camión no pasó',
    'desperdicio_en_via' => 'Desperdicios dejados en vía',
    'mala_atencion'      => 'Mala atención',
    'otro'               => 'Otro'
];
?>

<div class="max-w-[1200px] mx-auto px-6 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-extrabold text-primary">Reportes y Ayuda</h1>
        <p class="text-on-surface-variant text-sm mt-1">Colabore con nosotros reportando incidencias de recolección y consulte el estado de sus solicitudes.</p>
    </div>

    <?php if (is_array($reportSubmitted) && !empty($reportSubmitted['id'])): ?>
        <?php $codigoNuevo = 'REP-' . str_pad((string)$reportSubmitted['id'], 4, '0', STR_PAD_LEFT); ?>
        <div class="mb-6 p-5 bg-green-50 border border-green-300 text-green-900 rounded-xl shadow-sm flex items-start gap-3.5" role="status">
            <div class="w-10 h-10 rounded-full bg-[#00c46a]/15 text-[#006e2a] flex items-center justify-center flex-shrink-0">
                <span class="material-symbols-outlined text-2xl">check_circle</span>
            </div>
            <div>
                <h2 class="font-bold text-sm text-[#006e2a]">¡Reporte enviado correctamente! (<?= htmlspecialchars($codigoNuevo, ENT_QUOTES, 'UTF-8') ?>)</h2>
                <p class="text-xs text-green-800/90 mt-1">
                    Hemos registrado tu incidencia en nuestra bandeja de atención. Puedes dar seguimiento a su estado y respuesta del gestor desde la tabla inferior.
                </p>
            </div>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
        <!-- Panel Izquierdo: Información de Contacto -->
        <div class="lg:col-span-1 space-y-6">
            <div id="contacto" class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm">
                <h3 class="text-lg font-bold text-primary mb-5 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">support_agent</span>
                    Canales de Atención
                </h3>
                <div class="space-y-5 text-sm text-on-surface-variant">
                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-full bg-primary/10 text-primary flex items-center justify-center flex-shrink-0">
                            <span class="material-symbols-outlined text-[20px]">call</span>
                        </div>
                        <div>
                            <span class="block text-xs font-semibold text-primary uppercase">Teléfono de Oficina</span>
                            <a href="tel:+5077754321" class="font-bold text-on-surface hover:text-secondary hover:underline transition-colors">
                                +507 775-4321
                            </a>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-full bg-primary/10 text-primary flex items-center justify-center flex-shrink-0">
                            <span class="material-symbols-outlined text-[20px]">mail</span>
                        </div>
                        <div>
                            <span class="block text-xs font-semibold text-primary uppercase">Correo de Soporte</span>
                            <a href="mailto:soporte@smartsach.com" class="font-bold text-on-surface hover:text-secondary hover:underline transition-colors break-all">
                                soporte@smartsach.com
                            </a>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-full bg-primary/10 text-primary flex items-center justify-center flex-shrink-0">
                            <span class="material-symbols-outlined text-[20px]">schedule</span>
                        </div>
                        <div>
                            <span class="block text-xs font-semibold text-primary uppercase">Horario de Atención</span>
                            <span class="font-semibold text-on-surface block">Lunes a Viernes</span>
                            <span class="text-xs text-on-surface-variant">8:00 AM – 5:00 PM</span>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-full bg-primary/10 text-primary flex items-center justify-center flex-shrink-0">
                            <span class="material-symbols-outlined text-[20px]">distance</span>
                        </div>
                        <div>
                            <span class="block text-xs font-semibold text-primary uppercase">Oficina Principal</span>
                            <span class="text-on-surface text-xs leading-relaxed">David Centro, Calle 3era Oeste, Chiriquí</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel Derecho: Formulario de Incidencias e Historial -->
        <div class="lg:col-span-2 space-y-8">
            <!-- Formulario de Reporte -->
            <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm">
                <h3 class="text-xl font-bold text-primary mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">report</span>
                    Reportar Incidencia
                </h3>
                
                <form action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>help?action=submit_report" method="POST" class="space-y-4">
                    <?= Csrf::input() ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-primary mb-1 uppercase">Ubicación Afectada:</label>
                            <select name="ubicacion_id" required class="w-full bg-surface-container/60 border-none rounded-full py-2.5 px-4 text-sm text-on-surface focus:ring-2 focus:ring-primary outline-none">
                                <option value="">-- Seleccionar Ubicación --</option>
                                <?php foreach ($ubicaciones as $u): ?>
                                    <option value="<?= (int)$u['ubicacion_id'] ?>"><?= htmlspecialchars((string)$u['nombre_referencia'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-primary mb-1 uppercase">Tipo de Incidencia:</label>
                            <select name="tipo_incidencia" required class="w-full bg-surface-container/60 border-none rounded-full py-2.5 px-4 text-sm text-on-surface focus:ring-2 focus:ring-primary outline-none">
                                <option value="no_paso_camion">El camión no pasó</option>
                                <option value="desperdicio_en_via">Desperdicios dejados en vía</option>
                                <option value="mala_atencion">Mala Atención</option>
                                <option value="otro">Otro</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-primary mb-1 uppercase">Descripción Detallada del Problema:</label>
                        <textarea name="descripcion" rows="3" placeholder="Describa brevemente la incidencia ocurrida" required class="w-full bg-surface-container/60 border-none rounded-2xl py-3 px-4 text-sm text-on-surface focus:ring-2 focus:ring-primary outline-none"></textarea>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="bg-secondary hover:bg-[#00ab5d] text-white px-8 py-3 rounded-full font-bold shadow-md transition-all active:scale-95 flex items-center gap-2">
                            <span class="material-symbols-outlined">send</span>
                            Enviar Reporte
                        </button>
                    </div>
                </form>
            </div>

            <!-- Historial Real de Reportes -->
            <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm">
                <h3 class="text-xl font-bold text-primary mb-6 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">history</span>
                    Mis Reportes
                </h3>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-surface-container text-on-surface-variant font-semibold">
                                <th class="pb-3 font-medium">ID</th>
                                <th class="pb-3 font-medium">Fecha</th>
                                <th class="pb-3 font-medium">Tipo Incidencia</th>
                                <th class="pb-3 font-medium">Ubicación</th>
                                <th class="pb-3 font-medium text-center">Estado</th>
                                <th class="pb-3 font-medium text-right">Detalle</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($reportes)): ?>
                                <tr>
                                    <td colspan="6" class="py-12 text-center text-on-surface-variant">
                                        <span class="material-symbols-outlined text-4xl text-primary/30 block mb-2">assignment_turned_in</span>
                                        <p class="font-semibold text-sm text-on-surface">No tienes reportes registrados</p>
                                        <p class="text-xs text-on-surface-variant/80 mt-1">Si presentas algún inconveniente con el servicio, utiliza el formulario superior para enviarnos un reporte.</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($reportes as $rep): ?>
                                    <?php
                                    $repId = (int)$rep['reporte_id'];
                                    $repCode = 'REP-' . str_pad((string)$repId, 4, '0', STR_PAD_LEFT);
                                    $fechaRep = date('d/m/Y H:i', strtotime((string)$rep['fecha_reporte']));
                                    $fechaCorta = date('d/m/Y', strtotime((string)$rep['fecha_reporte']));
                                    $tipoKey = (string)($rep['tipo_incidencia'] ?? 'otro');
                                    $tipoTexto = $tiposEtiqueta[$tipoKey] ?? ucwords(str_replace('_', ' ', $tipoKey));
                                    $ubicacionTexto = (string)($rep['nombre_referencia'] ?? 'Ubicación registrada');
                                    $estado = strtolower((string)($rep['estado_reporte'] ?? 'abierto'));

                                    if ($estado === 'resuelto') {
                                        $badgeClass = 'bg-green-100 text-[#00c46a]';
                                        $estadoLabel = 'Resuelto';
                                    } elseif ($estado === 'en_proceso') {
                                        $badgeClass = 'bg-amber-100 text-amber-700';
                                        $estadoLabel = 'En Proceso';
                                    } elseif ($estado === 'cerrado') {
                                        $badgeClass = 'bg-slate-200 text-slate-700';
                                        $estadoLabel = 'Cerrado';
                                    } else {
                                        $badgeClass = 'bg-red-100 text-red-600';
                                        $estadoLabel = 'Abierto';
                                    }

                                    $respGestor = $respuestasPorReporte[$repId] ?? null;
                                    $respuestaTexto = $respGestor
                                        ? (string)$respGestor['mensaje']
                                        : 'Tu reporte está registrado en estado "' . $estadoLabel . '". Te notificaremos aquí cuando el equipo gestor actualice o responda tu caso.';
                                    $respuestaFecha = ($respGestor && !empty($respGestor['fecha']))
                                        ? date('d/m/Y H:i', strtotime((string)$respGestor['fecha']))
                                        : '';
                                    ?>
                                    <tr class="border-b border-surface-container/60 hover:bg-surface-container/30 transition-colors">
                                        <td class="py-4 font-bold text-on-surface whitespace-nowrap"><?= htmlspecialchars($repCode, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="py-4 text-on-surface-variant whitespace-nowrap"><?= htmlspecialchars($fechaCorta, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="py-4 text-on-surface"><?= htmlspecialchars($tipoTexto, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="py-4 text-primary font-semibold"><?= htmlspecialchars($ubicacionTexto, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="py-4 text-center">
                                            <span class="inline-block <?= $badgeClass ?> text-xs font-bold px-3 py-1 rounded-full whitespace-nowrap">
                                                <?= htmlspecialchars($estadoLabel, ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </td>
                                        <td class="py-4 text-right">
                                            <button type="button"
                                                    onclick="openReportModal(this)"
                                                    data-code="<?= htmlspecialchars($repCode, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-fecha="<?= htmlspecialchars($fechaRep, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-tipo="<?= htmlspecialchars($tipoTexto, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-ubicacion="<?= htmlspecialchars($ubicacionTexto, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-estado="<?= htmlspecialchars($estadoLabel, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-badge-class="<?= htmlspecialchars($badgeClass, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-descripcion="<?= htmlspecialchars((string)($rep['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                                    data-respuesta="<?= htmlspecialchars($respuestaTexto, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-respuesta-fecha="<?= htmlspecialchars($respuestaFecha, ENT_QUOTES, 'UTF-8') ?>"
                                                    class="inline-flex items-center gap-1 text-primary hover:text-secondary font-bold text-xs px-3 py-1.5 rounded-full bg-primary/5 hover:bg-primary/10 transition-colors whitespace-nowrap">
                                                <span class="material-symbols-outlined text-[16px]">visibility</span>
                                                Ver detalle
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

<!-- Modal de Detalle de Reporte -->
<div id="report-detail-modal" class="hidden fixed inset-0 z-[1100] bg-black/50 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="modal-rep-title">
    <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl border border-surface-container-high overflow-hidden">
        <div class="bg-primary text-white px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined">description</span>
                <h3 id="modal-rep-title" class="font-bold text-base">Detalle del Reporte</h3>
            </div>
            <button type="button" onclick="closeReportModal()" aria-label="Cerrar modal" class="text-white/80 hover:text-white rounded-full p-1 hover:bg-white/10 transition-colors">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <div class="p-6 space-y-4 text-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-surface-container">
                <div>
                    <span id="modal-rep-code" class="font-extrabold text-primary text-base"></span>
                    <span id="modal-rep-fecha" class="block text-xs text-on-surface-variant mt-0.5"></span>
                </div>
                <span id="modal-rep-estado" class="inline-block text-xs font-bold px-3 py-1 rounded-full"></span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div class="bg-surface-container/40 p-3 rounded-lg">
                    <span class="block uppercase font-semibold text-primary text-[10px]">Tipo de Incidencia</span>
                    <span id="modal-rep-tipo" class="font-bold text-on-surface mt-0.5 block"></span>
                </div>
                <div class="bg-surface-container/40 p-3 rounded-lg">
                    <span class="block uppercase font-semibold text-primary text-[10px]">Ubicación</span>
                    <span id="modal-rep-ubicacion" class="font-bold text-on-surface mt-0.5 block"></span>
                </div>
            </div>

            <div>
                <span class="block text-xs font-semibold text-primary uppercase mb-1">Descripción Enviada</span>
                <p id="modal-rep-descripcion" class="text-xs text-on-surface bg-surface-container/30 p-3.5 rounded-xl leading-relaxed whitespace-pre-wrap"></p>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <span class="block text-xs font-semibold text-primary uppercase">Seguimiento / Respuesta del Gestor</span>
                    <span id="modal-rep-resp-fecha" class="text-[10px] text-on-surface-variant"></span>
                </div>
                <div class="bg-primary/5 border border-primary/15 p-3.5 rounded-xl text-xs text-on-surface leading-relaxed">
                    <p id="modal-rep-respuesta" class="whitespace-pre-wrap"></p>
                </div>
            </div>

            <div class="pt-2 flex justify-end">
                <button type="button" onclick="closeReportModal()" class="bg-primary hover:bg-[#224f3c] text-white px-6 py-2 rounded-full text-xs font-bold transition-colors">
                    Cerrar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function openReportModal(btn) {
        document.getElementById('modal-rep-code').textContent = btn.getAttribute('data-code') || '';
        document.getElementById('modal-rep-fecha').textContent = 'Enviado el ' + (btn.getAttribute('data-fecha') || '');
        document.getElementById('modal-rep-tipo').textContent = btn.getAttribute('data-tipo') || '';
        document.getElementById('modal-rep-ubicacion').textContent = btn.getAttribute('data-ubicacion') || '';
        document.getElementById('modal-rep-descripcion').textContent = btn.getAttribute('data-descripcion') || '';
        document.getElementById('modal-rep-respuesta').textContent = btn.getAttribute('data-respuesta') || '';

        var respFecha = btn.getAttribute('data-respuesta-fecha') || '';
        document.getElementById('modal-rep-resp-fecha').textContent = respFecha ? ('Actualizado: ' + respFecha) : '';

        var estadoEl = document.getElementById('modal-rep-estado');
        estadoEl.textContent = btn.getAttribute('data-estado') || '';
        estadoEl.className = 'inline-block text-xs font-bold px-3 py-1 rounded-full ' + (btn.getAttribute('data-badge-class') || 'bg-slate-100 text-slate-700');

        document.getElementById('report-detail-modal').classList.remove('hidden');
    }

    function closeReportModal() {
        document.getElementById('report-detail-modal').classList.add('hidden');
    }

    document.getElementById('report-detail-modal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeReportModal();
        }
    });
</script>

<?php
require_once __DIR__ . '/../components/footer.php';
?>
